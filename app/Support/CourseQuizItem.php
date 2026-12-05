<?php

namespace App\Support;

final class CourseQuizItem
{
    public const TYPES = ['choice', 'text', 'email', 'date', 'textarea'];

    /**
     * @param  array<string, mixed>  $item
     */
    public static function type(array $item): string
    {
        $type = strtolower((string) ($item['type'] ?? 'choice'));

        return in_array($type, self::TYPES, true) ? $type : 'choice';
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public static function isScored(array $item): bool
    {
        if (self::type($item) !== 'choice') {
            return false;
        }

        if (array_key_exists('scored', $item)) {
            return (bool) $item['scored'];
        }

        return filled($item['correct'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public static function isRequired(array $item): bool
    {
        if (array_key_exists('required', $item)) {
            return (bool) $item['required'];
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $answers
     */
    public static function answerMatches(array $item, array $answers): bool
    {
        $id = (string) ($item['id'] ?? '');
        if ($id === '' || ! self::isScored($item)) {
            return false;
        }

        $given = strtoupper(trim((string) ($answers[$id] ?? '')));
        $correct = strtoupper(trim((string) ($item['correct'] ?? '')));

        return $given !== '' && $given === $correct;
    }
}
