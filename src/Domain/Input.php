<?php

declare(strict_types=1);

namespace App\Domain;

final class Input
{
    public const LOCALE_PATTERN = '/^[a-z]{2,3}(?:-[a-zA-Z0-9]{2,8}){0,6}$/D';

    public static function object(mixed $value, string $label): array
    {
        if (!is_array($value) || ([] !== $value && array_is_list($value))) {
            throw new Problem($label.' doit être un objet.');
        }

        return $value;
    }

    public static function list(mixed $value, string $error, int $max): array
    {
        if (!is_array($value) || !array_is_list($value) || count($value) > $max) {
            throw new Problem($error);
        }

        return $value;
    }

    public static function text(mixed $value, string $label, int $max, bool $optional = false): string
    {
        if (!is_string($value) || mb_strlen($value) > $max || str_contains($value, "\0") || (!$optional && '' === trim($value))) {
            throw new Problem(sprintf('%s est manquant ou dépasse %d caractères.', $label, $max));
        }

        return trim($value);
    }

    public static function match(mixed $value, string $pattern, string $label): string
    {
        if (!is_string($value) || 1 !== preg_match($pattern, $value)) {
            throw new Problem($label.' invalide.');
        }

        return $value;
    }

    public static function id(mixed $value): string
    {
        return self::match($value, '/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}$/D', 'Identifiant');
    }

    public static function newId(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function json(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function fromJson(string $value): array
    {
        return self::object(json_decode($value, true, 64, JSON_THROW_ON_ERROR), 'Enregistrement');
    }

    public static function digest(mixed $value): string
    {
        return hash('sha256', self::json($value));
    }

    public static function webUrl(mixed $value, ?string $siteOrigin = null): ?string
    {
        if (!is_string($value) || '' === $value || preg_match('/[\x00-\x20\\\\]/', $value) || str_starts_with($value, '//')) {
            return null;
        }
        if (str_starts_with($value, '#') || preg_match('/^mailto:[^?]+$/iD', $value)) {
            return $value;
        }
        if ($siteOrigin && str_starts_with($value, '/')) {
            $value = $siteOrigin.$value;
        }
        $parts = parse_url($value);
        if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return $value;
    }
}
