<?php

namespace App\Standards\LtiAdvantage;

use App\Models\User;
use App\Models\Course;
use App\Models\Activity;

class LtiConsumer
{
    /**
     * Build the LTI 1.3 ResourceLinkRequest launch payload.
     */
    public static function createLaunchPayload(User $user, Course $course, Activity $activity, string $targetUrl = ''): array
    {
        $now = time();
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
        $baseUrl = 'http://' . $host;
        $targetLinkUri = $targetUrl ?: ($activity->extra_data['launch_url'] ?? "{$baseUrl}/lti/tool-endpoint");
        $clientId = $activity->extra_data['client_id'] ?? 'client-sandbox-7890';
        $deploymentId = 'dep-' . $course->id . '-' . $activity->id;

        $role = \App\Auth::isAdmin($user)
            ? 'http://purl.imsglobal.org/vocab/lis/v2/membership#Instructor'
            : 'http://purl.imsglobal.org/vocab/lis/v2/membership#Learner';

        $payload = [
            'iss' => $baseUrl,
            'sub' => (string)$user->id,
            'aud' => $clientId,
            'exp' => $now + 3600,
            'iat' => $now,
            'nonce' => bin2hex(random_bytes(16)),
            'https://purl.imsglobal.org/spec/lti/claim/message_type' => 'LtiResourceLinkRequest',
            'https://purl.imsglobal.org/spec/lti/claim/version' => '1.3.0',
            'https://purl.imsglobal.org/spec/lti/claim/deployment_id' => $deploymentId,
            'https://purl.imsglobal.org/spec/lti/claim/target_link_uri' => $targetLinkUri,
            'https://purl.imsglobal.org/spec/lti/claim/resource_link' => [
                'id' => 'link_' . $activity->id,
                'title' => $activity->name,
                'description' => $activity->intro,
            ],
            'https://purl.imsglobal.org/spec/lti/claim/context' => [
                'id' => 'course_' . $course->id,
                'label' => $course->shortname,
                'title' => $course->fullname,
                'type' => ['http://purl.imsglobal.org/vocab/lis/v2/course#CourseOffering'],
            ],
            'https://purl.imsglobal.org/spec/lti/claim/roles' => [$role],
            'name' => $user->fullname,
            'given_name' => explode(' ', $user->fullname)[0],
            'email' => $user->email,
            // LTI Advantage Services: Assignment and Grade Services (AGS) claim
            'https://purl.imsglobal.org/spec/lti-ags/claim/endpoint' => [
                'scope' => [
                    'https://purl.imsglobal.org/spec/lti-ags/scope/lineitem',
                    'https://purl.imsglobal.org/spec/lti-ags/scope/score'
                ],
                'lineitem' => "{$baseUrl}/api/lti/ags/lineitems/{$activity->id}",
                'lineitems' => "{$baseUrl}/api/lti/ags/lineitems"
            ],
            // LTI Advantage Services: Names and Role Provisioning Services (NRPS) claim
            'https://purl.imsglobal.org/spec/lti-nrps/claim/namesroleservice' => [
                'context_memberships_url' => "{$baseUrl}/api/lti/nrps/courses/{$course->id}/memberships",
                'service_versions' => ['2.0']
            ]
        ];

        $jwt = LtiService::signJwt($payload);

        return [
            'target_link_uri' => $targetLinkUri,
            'id_token' => $jwt,
            'state' => bin2hex(random_bytes(12)),
            'payload_claims' => $payload
        ];
    }
}
