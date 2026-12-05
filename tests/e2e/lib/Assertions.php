<?php
declare(strict_types=1);

final class AssertionFailedException extends \RuntimeException
{
}

final class Assertions
{
    public static function fail(string $message): never
    {
        throw new AssertionFailedException($message);
    }

    public static function assertTrue(bool $condition, string $message = 'Expected condition to be true'): void
    {
        if (!$condition) {
            self::fail($message);
        }
    }

    public static function assertFalse(bool $condition, string $message = 'Expected condition to be false'): void
    {
        if ($condition) {
            self::fail($message);
        }
    }

    public static function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $prefix = $message !== '' ? $message . ': ' : '';
            self::fail($prefix . 'Expected ' . self::formatValue($expected) . ', got ' . self::formatValue($actual));
        }
    }

    public static function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected != $actual) {
            $prefix = $message !== '' ? $message . ': ' : '';
            self::fail($prefix . 'Expected ' . self::formatValue($expected) . ' (loose), got ' . self::formatValue($actual));
        }
    }

    public static function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        if ($needle === '' || !str_contains($haystack, $needle)) {
            $prefix = $message !== '' ? $message . ': ' : '';
            self::fail($prefix . 'Expected to find ' . self::formatValue($needle) . ' in: ' . self::excerpt($haystack));
        }
    }

    public static function assertNotContains(string $needle, string $haystack, string $message = ''): void
    {
        if ($needle !== '' && str_contains($haystack, $needle)) {
            $prefix = $message !== '' ? $message . ': ' : '';
            self::fail($prefix . 'Did not expect to find ' . self::formatValue($needle) . ' in: ' . self::excerpt($haystack));
        }
    }

    public static function assertMatchesRegex(string $pattern, string $subject, string $message = ''): void
    {
        $matched = @preg_match($pattern, $subject);
        if ($matched !== 1) {
            $prefix = $message !== '' ? $message . ': ' : '';
            self::fail($prefix . 'Expected string to match regex ' . $pattern . '; got: ' . self::excerpt($subject));
        }
    }

    public static function assertHttpStatus(int $expected, array $response, string $message = ''): void
    {
        $actual = (int)($response['status'] ?? 0);
        if ($actual !== $expected) {
            $prefix = $message !== '' ? $message . ': ' : '';
            $loc = $response['location'] ?? null;
            $locInfo = is_string($loc) && $loc !== '' ? ' Location=' . $loc : '';
            self::fail(
                $prefix . "Expected HTTP {$expected}, got {$actual}{$locInfo}. Body: " . self::excerpt((string)($response['body'] ?? ''))
            );
        }
    }

    public static function assertRedirectTo(string $expectedSubstring, array $response, string $message = ''): void
    {
        $status = (int)($response['status'] ?? 0);
        $loc = $response['location'] ?? null;
        $prefix = $message !== '' ? $message . ': ' : '';
        if (!in_array($status, [301, 302, 303, 307, 308], true)) {
            self::fail($prefix . "Expected redirect status (301-308), got HTTP {$status}. Body: " . self::excerpt((string)($response['body'] ?? '')));
        }
        if (!is_string($loc) || $loc === '' || !str_contains($loc, $expectedSubstring)) {
            self::fail($prefix . 'Expected Location containing ' . self::formatValue($expectedSubstring) . ', got ' . self::formatValue($loc));
        }
    }

    public static function assertFlashSuccess(array $response, ?string $expectedSubstring = null, string $message = ''): void
    {
        $texts = self::queryBannerTexts(
            (string)($response['body'] ?? ''),
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' admin-message ') and not(contains(concat(' ', normalize-space(@class), ' '), ' admin-message-error '))] | //*[contains(concat(' ', normalize-space(@class), ' '), ' toast ') and not(contains(concat(' ', normalize-space(@class), ' '), ' toast-error '))]"
        );
        $prefix = $message !== '' ? $message . ': ' : '';
        if ($texts === []) {
            self::fail($prefix . 'Expected success flash banner (.admin-message or .toast), none found. Body: ' . self::excerpt((string)($response['body'] ?? '')));
        }
        $joined = implode(' | ', $texts);
        if ($expectedSubstring !== null && $expectedSubstring !== '' && !str_contains($joined, $expectedSubstring)) {
            self::fail($prefix . 'Expected success flash containing ' . self::formatValue($expectedSubstring) . ', got ' . self::formatValue($joined));
        }
    }

    public static function assertErrorBanner(array $response, ?string $expectedSubstring = null, string $message = ''): void
    {
        $texts = self::queryBannerTexts(
            (string)($response['body'] ?? ''),
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' admin-message-error ')] | //*[contains(concat(' ', normalize-space(@class), ' '), ' notice-error ')] | //*[contains(concat(' ', normalize-space(@class), ' '), ' toast-error ')] | //*[contains(concat(' ', normalize-space(@class), ' '), ' report-date-error ')]"
        );
        $prefix = $message !== '' ? $message . ': ' : '';
        if ($texts === []) {
            self::fail($prefix . 'Expected error banner (.admin-message-error/.notice-error/.toast-error/.report-date-error), none found. Body: ' . self::excerpt((string)($response['body'] ?? '')));
        }
        $joined = implode(' | ', $texts);
        if ($expectedSubstring !== null && $expectedSubstring !== '' && !str_contains($joined, $expectedSubstring)) {
            self::fail($prefix . 'Expected error banner containing ' . self::formatValue($expectedSubstring) . ', got ' . self::formatValue($joined));
        }
    }

    public static function assertJsonHasKeys(array $json, array $keys, string $message = ''): void
    {
        foreach ($keys as $key) {
            self::assertJsonKey($json, (string)$key, $message);
        }
    }

    public static function assertJsonKey(array $json, string $key, string $message = ''): mixed
    {
        if (!array_key_exists($key, $json)) {
            $prefix = $message !== '' ? $message . ': ' : '';
            self::fail($prefix . 'Expected JSON key ' . self::formatValue($key) . ', available keys: ' . implode(', ', array_keys($json)));
        }
        return $json[$key];
    }

    public static function assertDbRow(\PDO $pdo, string $sql, array $params = [], string $message = ''): array
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) {
            $prefix = $message !== '' ? $message . ': ' : '';
            self::fail($prefix . 'Expected DB row for query [' . $sql . '] with params ' . self::formatValue($params) . ', got none');
        }
        return $row;
    }

    public static function assertDbMissing(\PDO $pdo, string $sql, array $params = [], string $message = ''): void
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row !== false) {
            $prefix = $message !== '' ? $message . ': ' : '';
            self::fail($prefix . 'Expected no DB row for query [' . $sql . '], but found: ' . self::formatValue($row));
        }
    }

    /**
     * @return string[]
     */
    private static function queryBannerTexts(string $html, string $xpathQuery): array
    {
        if (trim($html) === '') {
            return [];
        }
        $prev = libxml_use_internal_errors(true);
        try {
            $dom = new \DOMDocument('1.0', 'UTF-8');
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($dom);
            $nodes = $xpath->query($xpathQuery);
            if ($nodes === false) {
                return [];
            }
            $out = [];
            foreach ($nodes as $node) {
                $hidden = $node instanceof \DOMElement && $node->hasAttribute('hidden');
                $text = trim(preg_replace('/\s+/u', ' ', (string)$node->textContent) ?? '');
                if (!$hidden && $text !== '') {
                    $out[] = $text;
                }
            }
            return $out;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
    }

    private static function excerpt(string $htmlOrText, int $max = 300): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', strip_tags($htmlOrText)) ?? '');
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            return mb_strlen($clean, 'UTF-8') > $max ? mb_substr($clean, 0, $max, 'UTF-8') . '...' : $clean;
        }
        return strlen($clean) > $max ? substr($clean, 0, $max) . '...' : $clean;
    }

    private static function formatValue(mixed $value): string
    {
        if (is_string($value)) {
            $s = self::excerpt($value, 200);
            return "'" . $s . "'";
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if ($value === null) {
            return 'null';
        }
        if (is_scalar($value)) {
            return (string)$value;
        }
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: gettype($value);
    }
}
