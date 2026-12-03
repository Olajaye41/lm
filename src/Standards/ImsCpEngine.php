<?php

namespace App\Standards;

use App\Models\Activity;

class ImsCpEngine
{
    /**
     * Parse and structure IMS Content Package navigation tree and items.
     */
    public static function getPackageStructure(Activity $activity): array
    {
        $extra = $activity->extra_data;

        // Chapters may be stored as simple titles, or as {title, content} objects
        $rawChapters = $extra['chapters'] ?? [];
        $items = [];

        foreach ($rawChapters as $index => $chapter) {
            if (is_array($chapter)) {
                $rawTitle = (string)($chapter['title'] ?? 'Chapter ' . ($index + 1));
                $content  = $chapter['content'] ?? '';
            } else {
                $rawTitle = (string)$chapter;
                $content  = '';
            }

            $safeTitle = htmlspecialchars($rawTitle);
            $items[] = [
                'identifier' => 'item_' . ($index + 1),
                'title'   => $rawTitle,
                'content' => $content
                    ? "<h2>{$safeTitle}</h2>" . $content
                    : "<h2>{$safeTitle}</h2><p class=\"text-muted\">No content has been added for this chapter yet.</p>"
            ];
        }

        // If no chapters were configured at all, show a single placeholder item
        if (empty($items)) {
            $items[] = [
                'identifier' => 'item_1',
                'title' => htmlspecialchars($activity->name),
                'content' => '<h2>' . htmlspecialchars($activity->name) . '</h2><p>' . htmlspecialchars($activity->intro ?? '') . '</p>'
            ];
        }

        return [
            'package_file' => $extra['package_file'] ?? 'ims_package.zip',
            'title' => $activity->name,
            'items' => $items
        ];
    }
}
