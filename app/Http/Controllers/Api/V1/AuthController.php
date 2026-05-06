<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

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
            abort(500);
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
                    $plainToken = $user->createToken('partner-callback')->plainTextToken;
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
}



