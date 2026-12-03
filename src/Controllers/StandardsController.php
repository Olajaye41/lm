<?php

namespace App\Controllers;

use App\Models\Activity;
use App\Models\Course;
use App\Models\User;
use App\Standards\ScormEngine;
use App\Standards\ImsCpEngine;
use App\Standards\LtiAdvantage\LtiService;
use App\Standards\LtiAdvantage\LtiConsumer;
use App\Standards\LtiAdvantage\LtiProvider;
use App\Completion\CompletionManager;
use App\Access\CourseAccess;

class StandardsController extends BaseController
{
    public function scormPlayer(array $params): void
    {
        $user = $this->requireAuth();
        $cmId = (int)($params['id'] ?? 0);

        $activity = Activity::find($cmId);

        if (!$activity) {
            http_response_code(404);
            echo "SCORM Activity not found.";
            return;
        }
        $course = Course::find($activity->course_id);
        if (!$course || !CourseAccess::canAccess($user, $course)) {
            http_response_code(403);
            echo 'Course access denied.';
            return;
        }

        CompletionManager::triggerActivityViewed($user, $activity);
        $tracks = ScormEngine::getTracks($user->id, $cmId);
        $version = $activity->extra_data['version'] ?? '1.2';

        require __DIR__ . '/../../views/scorm_player.php';
    }

    public function imscpViewer(array $params): void
    {
        $currentUser = $this->requireAuth();
        $cmId = (int)($params['id'] ?? 0);
        $activity = Activity::find($cmId);

        if (!$activity) {
            http_response_code(404);
            echo "IMS Content Package not found.";
            return;
        }
        $course = Course::find($activity->course_id);
        if (!$course || !CourseAccess::canAccess($currentUser, $course)) {
            http_response_code(403);
            echo 'Course access denied.';
            return;
        }

        CompletionManager::triggerActivityViewed($currentUser, $activity);
        $package = ImsCpEngine::getPackageStructure($activity);
        require __DIR__ . '/../../views/imscp_viewer.php';
    }

    public function ltiLaunch(array $params): void
    {
        $user = $this->requireAuth();
        $cmId = (int)($params['id'] ?? 0);

        $activity = Activity::find($cmId);
        $course = $activity ? Course::find($activity->course_id) : null;

        if (!$activity || !$user || !$course) {
            http_response_code(404);
            echo "LTI context not found.";
            return;
        }
        if (!CourseAccess::canAccess($user, $course)) {
            http_response_code(403);
            echo 'Course access denied.';
            return;
        }

        CompletionManager::triggerActivityViewed($user, $activity);
        $targetUrl = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:8080') . '/lti/tool-emulator';
        $launchData = LtiConsumer::createLaunchPayload($user, $course, $activity, $targetUrl);

        require __DIR__ . '/../../views/lti_launch.php';
    }

    public function ltiToolEmulator(): void
    {
        $this->requireAuth();
        $idToken = $_POST['id_token'] ?? $_GET['id_token'] ?? '';
        $tokenData = null;

        if (!empty($idToken)) {
            $tokenData = LtiProvider::decodeLaunchToken($idToken);
        }

        require __DIR__ . '/../../views/lti_tool_emulator.php';
    }

    public function jwks(): void
    {
        header('Content-Type: application/json');
        echo json_encode(LtiService::getJwks(), JSON_PRETTY_PRINT);
    }
}
