<?php

namespace App\ContentBank;

use App\Database;
use App\Models\ContentItem;

class ContentBankManager
{
    public static function getAllItems(): array
    {
        return ContentItem::all();
    }

    public static function createItem(int $userId, string $name, string $pluginType, array $config): ContentItem
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO content_bank (user_id, name, contenttype, contenttype_plugin, visibility, config_json, version, created_at, updated_at)
            VALUES (?, ?, 'h5p', ?, 1, ?, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([$userId, $name, $pluginType, json_encode($config)]);
        $id = (int)$db->lastInsertId();
        return ContentItem::find($id);
    }

    public static function updateItem(int $id, string $name, array $config): ?ContentItem
    {
        $db = Database::getConnection();
        $item = ContentItem::find($id);
        if (!$item) {
            return null;
        }

        $stmt = $db->prepare("
            UPDATE content_bank 
            SET name = ?, config_json = ?, version = version + 1, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([$name, json_encode($config), $id]);
        return ContentItem::find($id);
    }
}
