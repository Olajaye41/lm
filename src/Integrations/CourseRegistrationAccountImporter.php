<?php

namespace App\Integrations;

use PDO;
use PDOException;
use RuntimeException;

final class CourseRegistrationAccountImporter
{
    public function __construct(
        private readonly PDO $db,
        private readonly string $defaultPassword
    ) {
        if ($this->defaultPassword === '') {
            throw new RuntimeException('The registration default password is not configured.');
        }
    }

    /**
     * @param array<int, array<string, mixed>> $registrations
     * @return array{received:int,created:int,existing:int,invalid:int}
     */
    public function import(array $registrations): array
    {
        $result = ['received' => count($registrations), 'created' => 0, 'existing' => 0, 'invalid' => 0, 'enrolled' => 0, 'unmatched_course' => 0];
        $startedTransaction = !$this->db->inTransaction();
        if ($startedTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $find = $this->db->prepare('SELECT id, account_source, username, department FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?) LIMIT 1');
            $classifyStudent = $this->db->prepare("UPDATE users SET account_source = 'course_registration_api', department = 'Student' WHERE id = ?");
            $insert = $this->db->prepare(
                'INSERT INTO users (username, password_hash, fullname, email, department, cohort_ids, account_source) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $findCourse = $this->db->prepare('SELECT id FROM courses WHERE LOWER(TRIM(shortname)) = LOWER(TRIM(?)) LIMIT 1');
            $findEnrollment = $this->db->prepare('SELECT 1 FROM user_course_enrollments WHERE user_id = ? AND course_id = ?');
            $enroll = $this->db->prepare('INSERT INTO user_course_enrollments (user_id, course_id, source) VALUES (?, ?, ?)');

            foreach ($registrations as $registration) {
                $account = $this->normalize($registration);
                if ($account === null) {
                    $result['invalid']++;
                    continue;
                }

                $find->execute([$account['email'], $account['username']]);
                $existingUser = $find->fetch(PDO::FETCH_ASSOC);
                if ($existingUser) {
                    $userId = (int)$existingUser['id'];
                    $result['existing']++;
                    if ($existingUser['account_source'] !== 'course_registration_api'
                        && !$this->looksAdministrative((string)$existingUser['username'], (string)$existingUser['department'])) {
                        $classifyStudent->execute([$userId]);
                    }
                } else {
                    try {
                        $insert->execute([
                            $account['username'],
                            password_hash($this->defaultPassword, PASSWORD_DEFAULT),
                            $account['fullname'],
                            $account['email'],
                            'Student',
                            '[]',
                            'course_registration_api',
                        ]);
                        $find->execute([$account['email'], $account['username']]);
                        $createdUser = $find->fetch(PDO::FETCH_ASSOC);
                        $userId = (int)($createdUser['id'] ?? 0);
                        $result['created']++;
                    } catch (PDOException $exception) {
                        if (!$this->isUniqueConstraintViolation($exception)) {
                            throw $exception;
                        }
                        $find->execute([$account['email'], $account['username']]);
                        $createdUser = $find->fetch(PDO::FETCH_ASSOC);
                        $userId = (int)($createdUser['id'] ?? 0);
                        $result['existing']++;
                    }
                }

                $findCourse->execute([$account['course_code']]);
                $courseId = (int)($findCourse->fetchColumn() ?: 0);
                if ($courseId <= 0) {
                    $result['unmatched_course']++;
                    continue;
                }

                $findEnrollment->execute([$userId, $courseId]);
                if (!$findEnrollment->fetchColumn()) {
                    $enroll->execute([$userId, $courseId, 'course_registration_api']);
                    $result['enrolled']++;
                }
            }

            if ($startedTransaction) {
                $this->db->commit();
            }
            return $result;
        } catch (\Throwable $exception) {
            if ($startedTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /** @return array{username:string,fullname:string,email:string,course_code:string}|null */
    private function normalize(array $registration): ?array
    {
        foreach (['user', 'customer', 'attendee', 'participant'] as $nestedKey) {
            if (isset($registration[$nestedKey]) && is_array($registration[$nestedKey])) {
                $registration = array_merge($registration[$nestedKey], $registration);
            }
        }

        $email = strtolower(trim((string)$this->firstValue($registration, ['email', 'email_address', 'user_email', 'attendee_email'])));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $fullname = trim((string)$this->firstValue($registration, ['full_name', 'fullname', 'name', 'display_name', 'attendee_name']));
        if ($fullname === '') {
            $firstName = trim((string)$this->firstValue($registration, ['first_name', 'firstname', 'given_name']));
            $lastName = trim((string)$this->firstValue($registration, ['last_name', 'lastname', 'surname', 'family_name']));
            $fullname = trim($firstName . ' ' . $lastName);
        }
        if ($fullname === '') {
            $fullname = ucwords(str_replace(['.', '_', '-'], ' ', strstr($email, '@', true) ?: $email));
        }

        $course = $registration['course'] ?? null;
        $courseCode = is_array($course)
            ? (string)$this->firstValue($course, ['code', 'shortname', 'name'])
            : (is_string($course) ? $course : '');
        if (trim($courseCode) === '') {
            $courseCode = (string)$this->firstValue($registration, ['course_code', 'course_shortname', 'course_name']);
        }

        return [
            'username' => $email,
            'fullname' => $fullname,
            'email' => $email,
            'course_code' => trim($courseCode),
        ];
    }

    private function firstValue(array $data, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '') {
                return $data[$key];
            }
        }
        return '';
    }

    private function isUniqueConstraintViolation(PDOException $exception): bool
    {
        return in_array((string)$exception->getCode(), ['23000', '23505'], true)
            || str_contains(strtolower($exception->getMessage()), 'unique constraint');
    }

    private function looksAdministrative(string $username, string $department): bool
    {
        $identity = strtolower($username . ' ' . $department);
        return str_contains($identity, 'admin') || str_contains($identity, 'instructor') || str_contains($identity, 'teacher');
    }
}
