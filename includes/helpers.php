<?php
declare(strict_types=1);

if (!defined('LOW_STOCK_THRESHOLD')) {
    define('LOW_STOCK_THRESHOLD', 5);
}

if (!defined('ALLOWED_UNITS')) {
    define('ALLOWED_UNITS', ['pcs', 'kg', 'liter', 'pack', 'botol', 'dus', 'karung', 'ikat']);
}

/**
 * Escapes a string safely for HTML output.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Formats an amount as whole Indonesian Rupiah, e.g. "Rp 12.500".
 *
 * @param int|float|string $amount
 */
function format_rupiah($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Formats a number with Indonesian thousand separators, e.g. "1.250".
 *
 * @param int|float|string $num
 */
function format_number($num): string
{
    return number_format((float) $num, 0, ',', '.');
}

/**
 * Returns a deterministic pastel chip CSS class for a category ID.
 */
function category_chip_class(int $categoryId): string
{
    $classes = ['chip-mint', 'chip-peach', 'chip-lavender', 'chip-sky', 'chip-butter'];
    return $classes[abs($categoryId) % 5];
}

/**
 * Returns a deterministic pastel icon-tile tone CSS class for a category ID.
 */
function category_tone_class(int $categoryId): string
{
    $classes = ['tone-mint', 'tone-peach', 'tone-lavender', 'tone-sky', 'tone-butter'];
    return $classes[abs($categoryId) % 5];
}

/**
 * Returns a deterministic Bootstrap Icon class for a category ID.
 */
function category_icon_class(int $categoryId): string
{
    $icons = ['bi-basket', 'bi-fire', 'bi-cup-straw', 'bi-box', 'bi-tools'];
    return $icons[abs($categoryId) % 5];
}

/**
 * Returns an accessible HTML status badge for out-of-stock or low-stock items.
 */
function stock_status_badge(int $stock): string
{
    if ($stock <= 0) {
        return '<span class="badge-status badge-danger"><i class="bi bi-x-circle-fill" aria-hidden="true"></i>Habis</span>';
    }

    if ($stock <= LOW_STOCK_THRESHOLD) {
        return '<span class="badge-status badge-warning"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>Menipis</span>';
    }

    return '';
}

/**
 * Builds an app-root-relative URL that works both at the web root (e.g. php -S)
 * and inside a subdirectory (e.g. http://localhost/FP-Pweb/).
 */
function app_url(string $path = ''): string
{
    static $base = null;

    if ($base === null) {
        $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: dirname(__DIR__));
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) && is_string($_SERVER['DOCUMENT_ROOT'])
            ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT'])
            : '';

        if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
            $base = rtrim(substr($appRoot, strlen($docRoot)), '/');
        } else {
            $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
            if (preg_match('#^(.*)/(?:auth|pages)/[^/]+$#', $scriptName, $matches) === 1) {
                $base = rtrim($matches[1], '/');
            } else {
                $dir = rtrim(dirname($scriptName), '/');
                $base = ($dir === '.' || $dir === '\\') ? '' : $dir;
            }
        }
    }

    $trimmed = ltrim($path, '/');
    return $trimmed === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $trimmed;
}

/**
 * Sends a redirect header and immediately terminates script execution.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Computes 2 uppercase initials from an admin display name.
 */
function admin_initials(string $name): string
{
    $trimmed = trim($name);
    if ($trimmed === '') {
        return 'AD';
    }

    $parts = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY);
    if (is_array($parts) && count($parts) >= 2) {
        $first = function_exists('mb_substr') ? mb_substr($parts[0], 0, 1, 'UTF-8') : substr($parts[0], 0, 1);
        $second = function_exists('mb_substr') ? mb_substr($parts[1], 0, 1, 'UTF-8') : substr($parts[1], 0, 1);
        $initials = $first . $second;
    } else {
        $initials = function_exists('mb_substr') ? mb_substr($trimmed, 0, 2, 'UTF-8') : substr($trimmed, 0, 2);
    }

    return function_exists('mb_strtoupper') ? mb_strtoupper($initials, 'UTF-8') : strtoupper($initials);
}
