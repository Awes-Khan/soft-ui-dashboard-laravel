<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class PolicyController extends Controller
{
    /**
     * Display the specified policy.
     *
     * @param  string  $name
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($name)
    {
        $policy = Cache::remember("policies:{$name}", now()->addMinutes(5), function () use ($name) {
            return Section::where('name', $name)->firstOrFail();
        });

        return response()->json([
            'title' => $policy->title,
            'content' => $policy->content,
        ]);
    }

    /**
     * Accept one or more policies for a user identified by PID.
     *
     * Request body example:
     * {
     *   "pid": "partner-123",
     *   "policies": {
     *     "ai_usage": {"accepted": true, "accepted_at": "2026-06-06T22:05:00Z"},
     *     "privacy": {"accepted": true}
     *   }
     * }
     *
     * Notes:
     * - If "accepted_at" is omitted, server time will be used.
     * - Only accepted=true entries are stored/updated.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function accept(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pid' => 'required|string',
            'policies' => 'required|array|min:1',
            'policies.*' => 'array',
            'policies.*.accepted' => 'sometimes|boolean',
            'policies.*.accepted_at' => 'sometimes|date',
            'policies.*.version' => 'sometimes|string',
            'policies.*.ip' => 'sometimes|ip',
            'policies.*.user_agent' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $pid = $request->input('pid');
        $user = User::where('pid', pid_decode($pid))->first();
        if (!$user) {
            return response()->json([
                'message' => 'User not found for provided PID',
            ], 404);
        }

        $incoming = $request->input('policies', []);
        $current = $user->policy_acceptances ?? [];
        $nowIso = now()->toISOString();
        $saved = [];

        // Allowed fields to update or add
        $allowedFields = ['accepted', 'accepted_at', 'version', 'ip', 'user_agent'];

        foreach ($incoming as $policyName => $data) {
            if (!is_array($data)) {
                // skip invalid structure silently to be tolerant; validation should catch most
                continue;
            }

            // Keep only allowed fields
            $data = array_intersect_key($data, array_flip($allowedFields));
            if (empty($data)) {
                // nothing allowed to process
                continue;
            }

            $exists = array_key_exists($policyName, $current) && is_array($current[$policyName]);
            $existingEntry = $exists ? $current[$policyName] : [];

            // Determine whether we are allowed to create/update this policy
            $hasAccepted = array_key_exists('accepted', $data);
            $hasAcceptedAt = array_key_exists('accepted_at', $data);

            if (!$exists) {
                // For new policies, require accepted=true to create the entry
                if (!$hasAccepted || !$data['accepted']) {
                    continue;
                }
            } else {
                // For existing policies: if 'accepted' is present and false, ignore the update entirely (do not un-accept)
                if ($hasAccepted && !$data['accepted']) {
                    continue;
                }
                // If neither accepted nor accepted_at is present, we still allow metadata updates on existing entries
                // per requirements, but only for allowed fields below.
            }

            $updated = $existingEntry;

            // Handle accepted flag
            if ($hasAccepted && $data['accepted']) {
                $updated['accepted'] = true;
            }

            // Handle accepted_at with idempotency (keep the latest)
            if ($hasAcceptedAt) {
                $incomingAtIso = date(DATE_ATOM, strtotime($data['accepted_at']));
                $existingAt = $existingEntry['accepted_at'] ?? null;
                if ($existingAt) {
                    $existingTs = strtotime($existingAt);
                    $incomingTs = strtotime($incomingAtIso);
                    if ($incomingTs !== false && $existingTs !== false && $incomingTs > $existingTs) {
                        $updated['accepted_at'] = $incomingAtIso;
                    }
                } else {
                    // if creating new or existing without timestamp, use incoming if present, else now when accepted true
                    $updated['accepted_at'] = $incomingAtIso;
                }
            } else if (!$exists && $hasAccepted && $data['accepted']) {
                // New acceptance without accepted_at: set to server time
                $updated['accepted_at'] = $nowIso;
            }

            // Merge allowed metadata fields (add if new, update if present)
            foreach (['version', 'ip', 'user_agent'] as $metaField) {
                if (array_key_exists($metaField, $data)) {
                    $updated[$metaField] = $data[$metaField];
                }
            }

            // If we reached here, we have a change to save
            $current[$policyName] = $updated;
            $saved[] = $policyName;
        }

        $user->policy_acceptances = $current;
        $user->save();

        return response()->json([
            'message' => 'Policy acceptances recorded',
            'pid' => $pid,
            'saved' => $saved,
            'policy_acceptances' => $user->policy_acceptances,
        ]);
    }
}
