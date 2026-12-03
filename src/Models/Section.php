<?php

namespace App\Models;

use App\Database;
use PDO;

class Section
{
    public int $id;
    public int $course_id;
    public int $section_num;
    public string $name;
    public string $summary;
    public ?int $parent_section_id;
    public int $visible;
    public ?string $availability;

    public function __construct(array $data)
    {
        $this->id = (int)$data['id'];
        $this->course_id = (int)$data['course_id'];
        $this->section_num = (int)$data['section_num'];
        $this->name = $data['name'];
        $this->summary = $data['summary'] ?? '';
        $this->parent_section_id = isset($data['parent_section_id']) && $data['parent_section_id'] !== null ? (int)$data['parent_section_id'] : null;
        $this->visible = (int)($data['visible'] ?? 1);
        $this->availability = $data['availability'] ?? null;
    }

    public static function find(int $id): ?self
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM course_sections WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? new self($row) : null;
    }

    public function isSubsection(): bool
    {
        return $this->parent_section_id !== null;
    }

    public function getSubsections(): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM course_sections WHERE parent_section_id = ? ORDER BY section_num ASC");
        $stmt->execute([$this->id]);
        $subsections = [];
        while ($row = $stmt->fetch()) {
            $subsections[] = new self($row);
        }
        return $subsections;
    }

    public function getModules(): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM course_modules WHERE section_id = ? ORDER BY sortorder ASC, id ASC");
        $stmt->execute([$this->id]);
        $modules = [];
        while ($row = $stmt->fetch()) {
            $modules[] = new Activity($row);
        }
        return $modules;
    }
}
