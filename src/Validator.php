<?php

namespace App;

class Validator
{
    private array $errors = [];

    public static function make(array $data): self
    {
        return new self($data);
    }

    public function __construct(private array $data) {}

    public function validate(array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $this->data[$field] ?? null;
            $ruleList = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;

            foreach ($ruleList as $rule) {
                $ruleName = $rule;
                $parameter = null;

                if (str_contains($rule, ':')) {
                    [$ruleName, $parameter] = explode(':', $rule, 2);
                }

                switch ($ruleName) {
                    case 'required':
                        if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && empty($value))) {
                            $this->errors[$field][] = "The {$field} field is required.";
                        }
                        break;

                    case 'email':
                        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $this->errors[$field][] = "The {$field} must be a valid email address.";
                        }
                        break;

                    case 'numeric':
                        if ($value !== null && $value !== '' && !is_numeric($value)) {
                            $this->errors[$field][] = "The {$field} must be a number.";
                        }
                        break;

                    case 'max':
                        if (is_string($value) && strlen($value) > (int)$parameter) {
                            $this->errors[$field][] = "The {$field} must not exceed {$parameter} characters.";
                        } elseif (is_numeric($value) && (float)$value > (float)$parameter) {
                            $this->errors[$field][] = "The {$field} must not be greater than {$parameter}.";
                        }
                        break;

                    case 'min':
                        if (is_numeric($value) && (float)$value < (float)$parameter) {
                            $this->errors[$field][] = "The {$field} must be at least {$parameter}.";
                        }
                        break;

                    case 'json':
                        if ($value !== null && $value !== '') {
                            json_decode($value);
                            if (json_last_error() !== JSON_ERROR_NONE) {
                                $this->errors[$field][] = "The {$field} must be a valid JSON string.";
                            }
                        }
                        break;
                }
            }
        }

        return empty($this->errors);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getFirstError(): string
    {
        foreach ($this->errors as $fieldErrors) {
            if (!empty($fieldErrors)) {
                return $fieldErrors[0];
            }
        }
        return 'Validation failed.';
    }
}
