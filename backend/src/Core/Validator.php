<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function slugify(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        return trim($slug, '-');
    }

    public static function requireFields(array $data, array $fields): array
    {
        $errors = [];
        foreach ($fields as $field) {
            $val = $data[$field] ?? null;
            if ($val === null || (is_string($val) && trim($val) === '')) {
                $errors[$field] = "{$field} is required.";
            }
        }
        return $errors;
    }

    public static function validEmail(string $email): bool
    {
        return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function validEnum(string $value, array $allowed): bool
    {
        return in_array($value, $allowed, true);
    }

    public static function sanitizeString(?string $value, int $maxLength = 5000): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }
        return mb_substr($trimmed, 0, $maxLength);
    }
}

