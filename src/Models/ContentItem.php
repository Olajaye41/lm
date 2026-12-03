<?php

namespace App\Models;

use App\Database;
use PDO;

class ContentItem
{
    public int $id;
    public int $user_id;
    public string $name;
    public string $contenttype;
    public string $contenttype_plugin;
    public int $visibility;
    public array $config_json;
    public int $version;
    public string $created_at;
    public string $updated_at;

    public function __construct(array $data)
    {
        $this->id = (int)$data['id'];
        $this->user_id = (int)$data['user_id'];
        $this->name = $data['name'];
        $this->contenttype = $data['contenttype'];
        $this->contenttype_plugin = $data['contenttype_plugin'];
        $this->visibility = (int)($data['visibility'] ?? 1);
        $this->config_json = is_string($data['config_json'] ?? null) ? json_decode($data['config_json'], true) ?: [] : (array)($data['config_json'] ?? []);
        $this->version = (int)($data['version'] ?? 1);
        $this->created_at = $data['created_at'] ?? '';
        $this->updated_at = $data['updated_at'] ?? '';
    }

    public static function find(int $id): ?self
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM content_bank WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? new self($row) : null;
    }

    public static function all(): array
    {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM content_bank ORDER BY updated_at DESC");
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = new self($row);
        }
        return $items;
    }
}
