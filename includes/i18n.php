<?php
declare(strict_types=1);

/** UI-only translations: offer titles, descriptions and names are never translated. */
function fs_locale(): string {
    $value = $_SESSION['language'] ?? $_COOKIE['foodshare_language'] ?? 'fr';
    return is_string($value) && in_array($value, ['fr','en','ar'], true) ? $value : 'fr';
}
function fs_dictionary(): array {
    static $dictionary;
    return $dictionary ??= json_decode(file_get_contents(__DIR__ . '/translations.json'), true, 512, JSON_THROW_ON_ERROR);
}
function fs_t(string $text): string {
    return fs_dictionary()[$text][fs_locale()] ?? $text;
}
function fs_text(string $text): string { return fs_e(fs_t($text)); }
function fs_json_html(mixed $value): string {
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}
