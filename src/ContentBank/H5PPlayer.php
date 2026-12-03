<?php

namespace App\ContentBank;

use App\Models\ContentItem;
use App\Models\User;
use App\Models\Activity;
use App\Completion\CompletionManager;

class H5PPlayer
{
    /**
     * Build the H5P player runtime payload.
     */
    public static function buildPlayerPayload(ContentItem $item, ?User $user = null, ?Activity $activity = null): array
    {
        return [
            'contentId' => $item->id,
            'title' => $item->name,
            'library' => $item->contenttype_plugin,
            'params' => $item->config_json,
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->fullname,
                'email' => $user->email
            ] : null,
            'activityId' => $activity?->id,
            'passingGrade' => $activity?->passinggrade ?? 70,
            'endpoints' => [
                'xapi' => '/api/h5p/xapi',
                'complete' => '/api/activity/complete'
            ]
        ];
    }

    /**
     * Process xAPI statement submitted by client player.
     */
    public static function handleXapiStatement(array $statement, User $user, ?Activity $activity = null): array
    {
        $verb = $statement['verb']['id'] ?? '';
        $rawScore = $statement['result']['score']['raw'] ?? null;
        $maxScore = $statement['result']['score']['max'] ?? 100;
        $scaledScore = $statement['result']['score']['scaled'] ?? null;

        $scoredVerbs = [
            'http://adlnet.gov/expapi/verbs/completed',
            'http://adlnet.gov/expapi/verbs/passed',
            'http://adlnet.gov/expapi/verbs/failed',
            'http://adlnet.gov/expapi/verbs/answered',
            'http://adlnet.gov/expapi/verbs/scored',
        ];

        $scorePercent = 0.0;
        if ($scaledScore !== null) {
            $scorePercent = round($scaledScore * 100, 1);
        } elseif ($rawScore !== null && $maxScore > 0) {
            $scorePercent = round(($rawScore / $maxScore) * 100, 1);
        }

        if ($activity && in_array($verb, $scoredVerbs, true)) {
            CompletionManager::recordGrade($user, $activity, $scorePercent);
        }

        return [
            'status' => 'success',
            'score_percent' => $scorePercent,
            'user_id' => $user->id,
            'verb' => $verb
        ];
    }
}
