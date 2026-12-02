<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Server-side form validation.
 *
 * Usage:
 *   $validator = new Validator($_POST);
 *   $validator->required('title', 'Le titre')->maxLength('title', 150, 'Le titre');
 *   if ($validator->fails()) { ... $validator->errors() ... }
 *
 * Only the first error of each field is kept, which is what the forms display.
 */
class Validator
{
    private array $errors = [];

    public function __construct(private array $input)
    {
    }

    public function value(string $field): string
    {
        return trim((string) ($this->input[$field] ?? ''));
    }

    public function required(string $field, string $label): self
    {
        if ($this->value($field) === '') {
            $this->addError($field, "$label est obligatoire.");
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label): self
    {
        if (mb_strlen($this->value($field)) > $max) {
            $this->addError($field, "$label ne doit pas dépasser $max caractères.");
        }
        return $this;
    }

    /** The value must be one of the allowed keys (empty values are left to required()). */
    public function in(string $field, array $allowed, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && !in_array($value, $allowed, true)) {
            $this->addError($field, "$label n'est pas une valeur autorisée.");
        }
        return $this;
    }

    public function integer(string $field, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $this->addError($field, "$label doit être un nombre entier positif.");
        }
        return $this;
    }

    public function email(string $field, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, "$label n'est pas une adresse e-mail valide.");
        }
        return $this;
    }

    /** Accepts the format sent by <input type="datetime-local">: 2026-12-03T22:15 */
    public function dateTime(string $field, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && self::parseDateTime($value) === null) {
            $this->addError($field, "$label n'est pas une date valide.");
        }
        return $this;
    }

    /** Lets callers add errors that need a database check (e.g. "component exists"). */
    public function addError(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    /** Converts a datetime-local value to MySQL format, or null if invalid. */
    public static function parseDateTime(string $value): ?string
    {
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date !== false && $date->format($format) === $value) {
                return $date->format('Y-m-d H:i:s');
            }
        }
        return null;
    }
}
