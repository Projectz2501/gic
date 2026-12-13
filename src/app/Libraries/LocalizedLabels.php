<?php

namespace App\Libraries;

use DateTimeImmutable;
use IntlDateFormatter;

final class LocalizedLabels
{
    public static function label(string $group, string $code, string $fallback): string
    {
        $key = 'Labels.' . $group . '.' . $code;
        $label = lang($key);

        return $label === $key ? $fallback : $label;
    }

    public static function namedType(string $group, string $code, string $name): string
    {
        $key = 'Labels.' . $group . '.' . $code;

        return lang($key, [], 'en') === $name ? lang($key) : $name;
    }

    public static function searchMatches(string $group, string $term): array
    {
        $matches = [];
        foreach (lang('Labels.' . $group) as $code => $label) {
            $english = lang('Labels.' . $group . '.' . $code, [], 'en');
            if ($english !== $label && mb_stripos($label, $term) !== false) {
                $matches[$code] = $english;
            }
        }

        return $matches;
    }

    public static function statusOptions(array $rows): array
    {
        $options = [];
        foreach ($rows as $row) {
            $options[$row['status_id']] = self::label('status', $row['code'], $row['name']);
        }

        return $options;
    }

    public static function date(?string $value, bool $includeTime = true): ?string
    {
        if ($value === null) {
            return null;
        }

        $locale = service('language')->getLocale() === 'en' ? 'en-GB' : service('language')->getLocale();
        $date = new DateTimeImmutable($value);
        $formatter = new IntlDateFormatter(
            $locale,
            IntlDateFormatter::MEDIUM,
            $includeTime ? IntlDateFormatter::SHORT : IntlDateFormatter::NONE,
            $date->getTimezone(),
        );

        return $formatter->format($date) ?: $value;
    }
}
