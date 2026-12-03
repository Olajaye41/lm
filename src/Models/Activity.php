<?php

namespace App\Models;

use App\Database;
use PDO;

class Activity
{
    public int $id;
    public int $course_id;
    public int $section_id;
    public string $modname;
    public int $instance_id;
    public string $name;
    public string $intro;
    public int $visible;
    public int $completion;
    public int $completionview;
    public int $completiongrade;
    public float $passinggrade;
    public ?string $availability;
    public int $sortorder;
    public array $extra_data;

    public function __construct(array $data)
    {
        $this->id = (int)$data['id'];
        $this->course_id = (int)$data['course_id'];
        $this->section_id = (int)$data['section_id'];
        $this->modname = $data['modname'];
        $this->instance_id = (int)($data['instance_id'] ?? 0);
        $this->name = $data['name'];
        $this->intro = $data['intro'] ?? '';
        $this->visible = (int)($data['visible'] ?? 1);
        $this->completion = (int)($data['completion'] ?? 0);
        $this->completionview = (int)($data['completionview'] ?? 0);
        $this->completiongrade = (int)($data['completiongrade'] ?? 0);
        $this->passinggrade = (float)($data['passinggrade'] ?? 0.0);
        $this->availability = $data['availability'] ?? null;
        $this->sortorder = (int)($data['sortorder'] ?? 0);
        $this->extra_data = is_string($data['extra_data'] ?? null) ? json_decode($data['extra_data'], true) ?: [] : (array)($data['extra_data'] ?? []);
    }

    public static function find(int $id): ?self
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM course_modules WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? new self($row) : null;
    }

    public static function findInCourse(int $id, int $courseId): ?self
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM course_modules WHERE id = ? AND course_id = ? LIMIT 1');
        $stmt->execute([$id, $courseId]);
        $row = $stmt->fetch();
        return $row ? new self($row) : null;
    }

    public function getIcon(): string
    {
        return match ($this->modname) {
            'scorm' => '📦',
            'h5pactivity' => '⚡',
            'lti' => '🔗',
            'imscp' => '📚',
            'quiz' => '📝',
            'page' => '📄',
            'resource' => '🎥',
            'subsection' => '📁',
            default => '📌'
        };
    }
}
