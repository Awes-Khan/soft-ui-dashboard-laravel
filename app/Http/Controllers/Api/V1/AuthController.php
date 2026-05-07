<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Schema;
use App\Utils\Pid;

class AuthController extends Controller
{
    /**
     * Check authentication and, if unauthenticated, provide partner redirect URL.
     */
    public function check(Request $request)
    {
        // If user is already authenticated, return simple JSON
        if ($request->user() || Auth::check()) {
            $user = $request->user() ?? Auth::user();

            return response()->json([
                'authenticated' => true,
                'pid' => $user->pid ?? null,
            ]);
        }

        $timestamp = (string) time();

        $psk = Config::get('services.partner.psk');
        $partnerId = Config::get('services.partner.id');
        $partnerUrl = rtrim(Config::get('services.partner.url', 'https://example.com/partner/login'), '\/');

        // PSK must be configured
        if (empty($psk) || empty($partnerId) || empty($partnerUrl)) {
            // Do not expose details - return generic 500
            return response()->json([
                'authenticated' => false,
                'error' => 'internal_error',
                'message' => 'Partner authentication not configured',
                'details' => [
                    'psk' => empty($psk) ? 'missing' : 'configured',
                    'partner_id' => empty($partnerId) ? 'missing' : 'configured',
                    'partner_url' => empty($partnerUrl) ? 'missing' : 'configured',
                ]
            ]);
//            abort(500);
        }

        $signature = hash('sha256', $psk . $timestamp);

        $redirectUrl = $partnerUrl . '?partner=' . urlencode($partnerId) . '&ts=' . $timestamp . '&hash=' . $signature;

        return response()->json([
            'authenticated' => false,
            'redirect_url' => $redirectUrl,
        ]);
    }

    /**
     * Callback endpoint invoked by partner after authentication attempt.
     * Validates signature and timestamp before trusting payload.
     */
    public function callback(Request $request)
    {
        // Required params
        $ts = $request->query('ts');
        $dataB64 = $request->query('data');
        $hash = $request->query('hash');

        if (empty($ts) || empty($dataB64) || empty($hash)) {
            abort(400);
        }

        // Base64 decode the payload (do not json_decode before verification)
        $decoded = base64_decode($dataB64, true);
        if ($decoded === false) {
            abort(400);
        }

        $psk = Config::get('services.partner.psk');
        if (empty($psk)) {
            abort(500);
        }

        // Verify signature: PSK + ts + decodedPayload
        $expected = hash('sha256', $psk . $ts . $decoded);
        if (!hash_equals($expected, $hash)) {
            // signature mismatch - don't give details
            abort(401);
        }

        // Validate timestamp (5 minute tolerance)
        $tsInt = intval($ts);
        if (abs(time() - $tsInt) > 300) {
            abort(401);
        }

        // Now parse JSON payload
        $payload = json_decode($decoded, true);
        if (!is_array($payload)) {
            abort(400);
        }

        // accept both lower and upper-case keys
        $code = isset($payload['code']) ? intval($payload['code']) : (isset($payload['Code']) ? intval($payload['Code']) : null);
        $message = $payload['msg'] ?? ($payload['MSG'] ?? null);
        $pdata = $payload['data'] ?? ($payload['Data'] ?? null);
        $redirectUrl = getenv('FRONT_END_URL') ?? null;
//        dd($code, $pdata, $payload, $redirectUrl);

//      Code values sent by partner (not all may be used):
//        0 => Success, data returned
//        1 =>(not used)
//        2 => User cancelled the login session, no data returned
//        3 =>User failed restriction requirements, no data returned





        switch ($code) {
            case 0:
                // Success - create or update user and login
                if (!is_array($pdata)) {
                    return response()->json(['authenticated' => false, 'error' => 'invalid_payload'], 400);
                }

                // map partner fields (accept different key casings)
                $pid = $pdata['ID'] ?? ($pdata['Id'] ?? ($pdata['id'] ?? null));
                $first = $pdata['FIRST_NAME'] ?? ($pdata['first_name'] ?? null);
                $last = $pdata['LAST_NAME'] ?? ($pdata['last_name'] ?? null);
                $company = $pdata['COMPANY_NAME'] ?? ($pdata['company_name'] ?? null);
                $title = $pdata['TITLE'] ?? ($pdata['title'] ?? null);
                $email = $pdata['EMAIL'] ?? ($pdata['email'] ?? null);

                if (empty($pid)) {
                    return response()->json(['authenticated' => false, 'error' => 'missing_pid'], 400);
                }

                // Build attributes to persist
                $attrs = [
                    'pid' => $pid,
                    'first_name' => $first,
                    'last_name' => $last,
                    'company_name' => $company,
                    'title' => $title,
                    'name' => trim(($first ?? '') . ' ' . ($last ?? '')),
                ];

                // partner may not provide email - synthesize one to satisfy users.email non-null constraint
                if (!empty($email)) {
                    $attrs['email'] = $email;
                } else {
                    $attrs['email'] = $pid . '@partner.local';
                }

                // password: if partner provided password use it, otherwise generate a random one
                if (!empty($pdata['password'])) {
                    $attrs['password'] = bcrypt($pdata['password']);
                } else {
                    $attrs['password'] = bcrypt(Str::random(40));
                }

                // Update or create by pid
                $user = User::updateOrCreate(['pid' => $pid], $attrs);

                // update last_login_time
                $user->last_login_time = now();
                $user->save();

                // Log the user in using the web/session guard and regenerate the session
                // Note: these routes must run under the 'web' middleware so the session cookie is set.
                $remember = false;
                if ($request->query('remember') || $request->has('remember')) {
                    $remember = true;
                }
                Auth::guard('web')->login($user, $remember);

                // Regenerate session ID to prevent fixation attacks and ensure the session is stored
                try {
                    $request->session()->regenerate();
                } catch (\Exception $e) {
                    // If session isn't available (e.g. route not under web middleware), ignore here.
                }

                $encodedId = rtrim(
                    strtr(base64_encode((string)$pid), '+/', '-_'),
                    '='
                );

                // Create a personal access token so non-browser clients can use it
                try {
                    $plainToken = $user->createToken('partner-callback',['*'],now()->addHours(12))->plainTextToken;
                } catch (\Exception $e) {
                    // Token creation failure should not break session login
                    $plainToken = null;
                }

                // If API client expects JSON, return pid, token and authenticated flag
                if ($request->wantsJson() || $request->expectsJson()) {
                    return response()->json([
                        'authenticated' => true,
                        'pid' => $pid,
                        'user_id' => $user->id,
                        'token' => $plainToken,
                    ]);
                }

                // Otherwise redirect back to frontend with pid and token as query params
                $query = 'pid=' . urlencode($encodedId);
                if (!empty($plainToken)) {
                    $query .= '&token=' . urlencode($plainToken);
                }

//                return response()->json([
//                        'authenticated' => true,
//                        'pid' => $pid,
//                        'user_id' => $user->id,
//                        'token' => $plainToken,
//                        'user' => $user->toArray()
//                    ]
//                );
                return redirect($redirectUrl.'/?'.$query);

            case 2:
                if ($request->wantsJson() || $request->expectsJson()) {
                    return response()->json(['authenticated' => false, 'error' => 'cancelled'], 200);
                }
                return redirect($redirectUrl.'/?error=cancelled');

            case 3:
                if ($request->wantsJson() || $request->expectsJson()) {
                    return response()->json(['authenticated' => false, 'error' => 'restricted'], 200);
                }
                return redirect($redirectUrl.'/?error=restricted');

            default:
                if ($request->wantsJson() || $request->expectsJson()) {
                    return response()->json(['authenticated' => false, 'error' => 'unknown'], 400);
                }
                return redirect($redirectUrl.'/?error=unknown');
        }
    }

    /**
     * Validate a personal access token (POST) and return the authenticated user's details.
     * Accepts token in Authorization: Bearer <token> or request body 'token'.
     */
    public function checkToken(Request $request)
    {
        $token = $request->bearerToken() ?? $request->input('token');
        $pidParam = $request->input('pid');

        // If pid is provided, prefer returning user by pid (pid is expected base64url-encoded in input)
        if (!empty($pidParam) && empty($token)) {
            // decode PID (base64url)
            $decodedPid = pid_decode($pidParam);
            if ($decodedPid === null) {
                return response()->json(['authenticated' => false, 'error' => 'invalid_pid_encoding'], 400);
            }

            $user = User::where('pid', $decodedPid)->first();
            if (! $user) {
                return response()->json(['authenticated' => false, 'error' => 'invalid_pid'], 404);
            }

            $encodedPid = pid_encode((string)$user->pid);

            $data = [
                'id' => $user->id,
                'pid' => $encodedPid,
                'first_name' => $user->first_name ?? null,
                'last_name' => $user->last_name ?? null,
                'company_name' => $user->company_name ?? null,
                'title' => $user->title ?? null,
                'last_login_time' => isset($user->last_login_time) ? $user->last_login_time->toDateTimeString() : null,
            ];

            return response()->json([
                'authenticated' => true,
                'user' => $data,
            ]);
        }

        if (empty($token)) {
            return response()->json(['authenticated' => false, 'error' => 'missing_token_or_pid'], 400);
        }

        // Find token via Sanctum
        $pat = PersonalAccessToken::findToken($token);
        if (! $pat || ! $pat->tokenable) {
            return response()->json(['authenticated' => false, 'error' => 'invalid_token'], 401);
        }

        $user = $pat->tokenable;
        if (! $user instanceof User) {
            return response()->json(['authenticated' => false, 'error' => 'invalid_token_owner'], 401);
        }

        $encodedPid = $user->pid ? pid_encode((string)$user->pid) : null;

        $data = [
            'id' => $user->id,
            'pid' => $encodedPid,
            'first_name' => $user->first_name ?? null,
            'last_name' => $user->last_name ?? null,
            'company_name' => $user->company_name ?? null,
            'title' => $user->title ?? null,
            'last_login_time' => isset($user->last_login_time) ? $user->last_login_time->toDateTimeString() : null,
        ];

        return response()->json([
            'authenticated' => true,
            'user' => $data,
        ]);
    }
}



