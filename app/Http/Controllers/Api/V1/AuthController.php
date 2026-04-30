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
            return response()->json(['authenticated' => true]);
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

        $code = isset($payload['code']) ? intval($payload['code']) : null;
        $pdata = $payload['data'] ?? null;
        $redirectUrl = getenv('FRONT_END_URL') ?? null;
        dd($code, $pdata, $redirectUrl);

        switch ($code) {
            case 0:
                // Success - create or update user and login
                if (!is_array($pdata) || empty($pdata['email'])) {
                    // lacking required info
                    return redirect($redirectUrl.'/login?error=unknown');
                }

                // Only allow mass-assign of known fields
                $allowed = array_flip((new User())->getFillable());
                $attrs = array_intersect_key($pdata, $allowed);

                // If password not provided, generate a random one (never exposed)
                if (empty($attrs['password'])) {
                    $attrs['password'] = bcrypt(Str::random(32));
                }

                // Find by email and update/create
                $user = User::updateOrCreate(['email' => $pdata['email']], $attrs);

                // Log the user in using the session guard
                Auth::login($user);

                return redirect($redirectUrl.'/');

            case 2:
                return redirect($redirectUrl.'/login?error=cancelled');

            case 3:
                return redirect($redirectUrl.'/login?error=restricted');

            default:
                return redirect($redirectUrl.'/login?error=unknown');
        }
    }
}



