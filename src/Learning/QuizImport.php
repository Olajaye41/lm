<?php
namespace App\Learning;

use InvalidArgumentException;

final class QuizImport
{
    public const MAX_BYTES = 1048576;
    public const MAX_QUESTIONS = 500;

    public static function parse(string $content, string $format): array
    {
        if (strlen($content) > self::MAX_BYTES) throw new InvalidArgumentException('The file exceeds 1 MB.');
        if (!preg_match('//u', $content) || str_contains($content, "\0")) throw new InvalidArgumentException('Use a UTF-8 text file without null bytes.');
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if ($format === 'json') {
            try { $questions = json_decode($content, true, 32, JSON_THROW_ON_ERROR); }
            catch (\JsonException $e) { throw new InvalidArgumentException('Invalid JSON: ' . $e->getMessage()); }
        } elseif ($format === 'csv') {
            $questions = self::csv($content);
        } else {
            throw new InvalidArgumentException('Choose a .csv or .json file.');
        }
        return self::validate($questions);
    }

    public static function validate(mixed $questions): array
    {
        if (!is_array($questions) || !array_is_list($questions) || !$questions || count($questions) > self::MAX_QUESTIONS) {
            throw new InvalidArgumentException('Provide between 1 and 500 questions as an array.');
        }
        $result = [];
        foreach ($questions as $i => $question) {
            $row = $i + 1;
            if (!is_array($question) || !is_string($question['q'] ?? null) || str_contains($question['q'], "\0") || trim($question['q']) === '' || strlen($question['q']) > 10000) {
                throw new InvalidArgumentException("Question {$row}: provide question text (maximum 10,000 bytes).");
            }
            $opts = $question['opts'] ?? null;
            if (!is_array($opts) || !array_is_list($opts) || count($opts) < 2 || count($opts) > 10) {
                throw new InvalidArgumentException("Question {$row}: provide 2–10 options.");
            }
            foreach ($opts as &$option) {
                if (!is_string($option) || str_contains($option, "\0") || trim($option) === '' || strlen($option) > 2000) throw new InvalidArgumentException("Question {$row}: options must contain text (maximum 2,000 bytes).");
                $option = trim($option);
            }
            unset($option);
            if (count(array_unique(array_map('strtolower', $opts))) !== count($opts)) throw new InvalidArgumentException("Question {$row}: duplicate options are not allowed.");
            $answer = $question['a'] ?? null;
            if (!is_int($answer) || $answer < 0 || $answer >= count($opts)) throw new InvalidArgumentException("Question {$row}: the correct answer must reference an existing option.");
            $result[] = ['q' => trim($question['q']), 'opts' => $opts, 'a' => $answer];
        }
        return $result;
    }

    private static function csv(string $content): array
    {
        // Check quote boundaries before PHP's tolerant CSV reader processes the file.
        $state = 'start';
        for ($i = 0, $length = strlen($content); $i < $length; $i++) {
            $char = $content[$i];
            if ($state === 'quoted') {
                if ($char === '"') {
                    if (($content[$i + 1] ?? '') === '"') $i++;
                    else $state = 'closed';
                }
            } elseif ($char === ',' || $char === "\n" || $char === "\r") $state = 'start';
            elseif ($char === '"' && $state === 'start') $state = 'quoted';
            elseif ($char === '"' || $state === 'closed') throw new InvalidArgumentException('Malformed CSV quoting. Use doubled quotes inside quoted fields.');
            else $state = 'plain';
        }
        if ($state === 'quoted') throw new InvalidArgumentException('CSV contains an unclosed quoted field.');
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);
        try {
            $header = fgetcsv($stream, 0, ',', '"', '');
            if (!$header) throw new InvalidArgumentException('CSV is empty.');
            $header = array_map(fn($value) => strtolower(trim((string)$value)), $header);
            $optionCount = count($header) - 2;
            $expected = ['question'];
            for ($i = 1; $i <= $optionCount; $i++) $expected[] = 'option_' . $i;
            $expected[] = 'correct_answer';
            if ($optionCount < 2 || $optionCount > 10 || $header !== $expected) throw new InvalidArgumentException('CSV headers must be question, option_1, option_2, …, correct_answer, with 2–10 option columns.');
            $questions = [];
            $record = 1;
            while (($fields = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                $record++;
                if ($fields === [null]) continue;
                if (count($fields) !== count($header)) throw new InvalidArgumentException("CSV record {$record}: column count does not match the header.");
                $answer = trim((string)array_pop($fields));
                $text = array_shift($fields);
                $opts = array_map('trim', $fields);
                while ($opts && end($opts) === '') array_pop($opts);
                if (!preg_match('/^[1-9][0-9]*$/', $answer)) throw new InvalidArgumentException("CSV record {$record}: correct_answer must be an option number starting at 1.");
                $questions[] = ['q' => $text, 'opts' => $opts, 'a' => (int)$answer - 1];
                if (count($questions) > self::MAX_QUESTIONS) throw new InvalidArgumentException('Import at most 500 questions.');
            }
            return $questions;
        } finally { fclose($stream); }
    }
}
