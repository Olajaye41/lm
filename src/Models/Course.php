<?php

namespace App\Models;

use App\Database;
use PDO;
use App\Auth;

class Course
{
    public int $id;
    public string $fullname;
    public string $shortname;
    public string $format; // topics, weeks, social, singleactivity
    public string $summary;
    public int $startdate;
    public int $enddate;
    public int $coursedisplay; // 0 = all sections, 1 = one per page
    public string $singleactivity_type;
    public int $enablecompletion;
    public int $public_access_enabled;
    public ?string $public_access_token;

    public function __construct(array $data)
    {
        $this->id = (int)$data['id'];
        $this->fullname = $data['fullname'];
        $this->shortname = $data['shortname'];
        $this->format = $data['format'];
        $this->summary = $data['summary'] ?? '';
        $this->startdate = (int)$data['startdate'];
        $this->enddate = (int)($data['enddate'] ?? 0);
        $this->coursedisplay = (int)($data['coursedisplay'] ?? 0);
        $this->singleactivity_type = $data['singleactivity_type'] ?? '';
        $this->enablecompletion = (int)($data['enablecompletion'] ?? 1);
        $this->public_access_enabled = (int)($data['public_access_enabled'] ?? 0);
        $this->public_access_token = $data['public_access_token'] ?? null;
    }

    public static function find(int $id): ?self
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM courses WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? new self($row) : null;
    }

    public static function all(): array
    {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM courses ORDER BY id ASC");
        $courses = [];
        while ($row = $stmt->fetch()) {
            $courses[] = new self($row);
        }
        return $courses;
    }

    public static function accessibleTo(User $user): array
    {
        if (Auth::isAdmin($user) || $user->account_source !== 'course_registration_api') {
            return self::all();
        }

        $db = Database::getConnection();
        $stmt = $db->prepare(
            'SELECT c.* FROM courses c INNER JOIN user_course_enrollments e ON e.course_id = c.id WHERE e.user_id = ? ORDER BY c.id ASC'
        );
        $stmt->execute([$user->id]);
        $courses = [];
        while ($row = $stmt->fetch()) {
            $courses[] = new self($row);
        }
        return $courses;
    }

    public static function createPublicAccessToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function findByPublicAccessToken(string $token): ?self
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM courses WHERE public_access_enabled = 1 AND public_access_token = ? LIMIT 1');
        $stmt->execute([$token]);
        $row = $stmt->fetch();
        return $row ? new self($row) : null;
    }

    public static function updatePublicAccess(int $id, string $action): ?self
    {
        if (!in_array($action, ['enable', 'rotate', 'disable'], true)) {
            throw new \InvalidArgumentException('Unsupported public access action.');
        }

        $course = self::find($id);
        if (!$course) {
            return null;
        }

        $db = Database::getConnection();
        if ($action === 'disable') {
            $db->prepare('UPDATE courses SET public_access_enabled = 0 WHERE id = ?')->execute([$id]);
        } else {
            $token = $action === 'rotate' || !$course->public_access_token
                ? self::createPublicAccessToken()
                : $course->public_access_token;
            $db->prepare('UPDATE courses SET public_access_enabled = 1, public_access_token = ? WHERE id = ?')
                ->execute([$token, $id]);
        }

        return self::find($id);
    }

    public function getSections(): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM course_sections WHERE course_id = ? ORDER BY section_num ASC");
        $stmt->execute([$this->id]);
        $sections = [];
        while ($row = $stmt->fetch()) {
            $sections[] = new Section($row);
        }
        return $sections;
    }

    public function getModules(): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM course_modules WHERE course_id = ? ORDER BY section_id ASC, sortorder ASC, id ASC");
        $stmt->execute([$this->id]);
        $modules = [];
        while ($row = $stmt->fetch()) {
            $modules[] = new Activity($row);
        }
        return $modules;
    }
}
