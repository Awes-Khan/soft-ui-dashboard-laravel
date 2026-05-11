<?php

use Illuminate\Support\Facades\Storage;

if (! function_exists('pid_encode')) {
    /**
     * Encode a PID to base64url (no padding).
     * @param string $pid
     * @return string
     */
    function pid_encode(string $pid): string
    {
        return rtrim(strtr(base64_encode((string)$pid), '+/', '-_'), '=');
    }
}

if (! function_exists('pid_decode')) {
    /**
     * Decode a base64url-encoded PID. Returns null on invalid input.
     * @param string $b64url
     * @return string|null
     */
    function pid_decode(string $b64url): ?string
    {
        // Convert from base64url to regular base64
        $b64 = strtr($b64url, '-_', '+/');
        // Add padding if necessary
        $pad = strlen($b64) % 4;
        if ($pad) {
            $b64 .= str_repeat('=', 4 - $pad);
        }

        $decoded = base64_decode($b64, true);
        if ($decoded === false) return null;
        return (string)$decoded;
    }
}

if (! function_exists('media_url')) {
    /**
     * Resolve a storage path to a public URL using the S3 disk.
     * Returns the input if it is already an absolute URL.
     *
     * @param string|null $path
     * @param string $disk
     * @return string|null
     */
    function media_url(?string $path, string $disk = 's3'): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return Storage::disk($disk)->url(ltrim($path, '/'));
    }
}
