<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Stores a one-time flash message in the session.
 *
 * @param string $message Flash text shown to the admin.
 * @param string $type    One of 'success', 'info', or 'danger'.
 */
function set_flash(string $message, string $type = 'success'): void
{
    start_app_session();

    $allowedTypes = ['success', 'info', 'danger'];
    $normalizedType = in_array($type, $allowedTypes, true) ? $type : 'success';

    $_SESSION['flash'] = [
        'message' => $message,
        'type'    => $normalizedType,
    ];
}

/**
 * Retrieves and removes the current flash message from the session.
 *
 * @return array{message:string,type:string}|null
 */
function get_flash(): ?array
{
    start_app_session();

    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    if (!isset($flash['message']) || !is_string($flash['message']) || $flash['message'] === '') {
        return null;
    }

    $type = isset($flash['type']) && is_string($flash['type']) ? $flash['type'] : 'success';
    if (!in_array($type, ['success', 'info', 'danger'], true)) {
        $type = 'success';
    }

    return [
        'message' => $flash['message'],
        'type'    => $type,
    ];
}
