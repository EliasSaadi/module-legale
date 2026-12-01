<?php

declare(strict_types=1);

namespace App\Domain;

final class Time
{
    private const FORMAT = 'Y-m-d\TH:i:s.v\Z';

    public static function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(self::FORMAT);
    }

    public static function iso(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
            throw new Problem('Date exportée invalide.');
        }

        try {
            $date = new \DateTimeImmutable($value);
        } catch (\DateMalformedStringException) {
            throw new Problem('Date exportée invalide.');
        }

        return $date->setTimezone(new \DateTimeZone('UTC'))->format(self::FORMAT);
    }

    public static function addDays(string $date, int $days): string
    {
        return (new \DateTimeImmutable($date))->modify(sprintf('+%d days', $days))->format(self::FORMAT);
    }

    public static function addMinutes(string $date, int $minutes): string
    {
        return (new \DateTimeImmutable($date))->modify(sprintf('+%d minutes', $minutes))->format(self::FORMAT);
    }

    public static function addMonths(string $date, int $months): string
    {
        $source = new \DateTimeImmutable($date);
        $first = $source->modify('first day of this month')->modify(sprintf('+%d months', $months));
        $day = min((int) $source->format('j'), (int) $first->format('t'));

        return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), $day)->format(self::FORMAT);
    }
}
