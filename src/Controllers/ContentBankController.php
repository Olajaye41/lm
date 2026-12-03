<?php

namespace App\Controllers;

use App\Models\ContentItem;
use App\Models\User;
use App\ContentBank\ContentBankManager;
use App\ContentBank\H5PPlayer;
use App\Access\CourseAccess;

class ContentBankController extends BaseController
{
    public function index(): void
    {
        // Content Bank is part of Admin UI
        $user = $this->requireAdmin();
        $items = ContentBankManager::getAllItems();

        require __DIR__ . '/../../views/contentbank.php';
    }

    public function view(array $params): void
    {
        $user = $this->requireAuth();
        $id = (int)($params['id'] ?? 0);

        $item = ContentItem::find($id);
        if (!$item) {
            http_response_code(404);
            echo "Content Bank item not found.";
            return;
        }

        $activityId = isset($_GET['activity_id']) ? (int)$_GET['activity_id'] : null;
        $activity = $activityId ? \App\Models\Activity::find($activityId) : null;
        if (!CourseAccess::canAccessActivity($user, $activity)) {
            http_response_code(403);
            echo 'Course access denied.';
            return;
        }

        $playerPayload = H5PPlayer::buildPlayerPayload($item, $user, $activity);
        require __DIR__ . '/../../views/h5p_player.php';
    }
}
