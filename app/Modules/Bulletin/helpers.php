<?php
/**
 * Module : Bulletin
 * File   : app/Modules/Bulletin/helpers.php
 * Purpose: Shared helper functions for this module
 * URL    : (included by other pages)
 * Roles  : -
 *
 * Status : page script - request handling and HTML still live in one file.
 *          Bootstrapping (session, CSRF, role check, $pdo, e(), redirect())
 *          is done for it by app/bootstrap.php and routes/web.php, so the
 *          script contains no security plumbing of its own.
 *          Planned: split into Controller + Repository + View (docs/ROADMAP.md).
 */
function bulletin_is_admin(): bool
{
    return strcasecmp(trim((string)($_SESSION['role'] ?? '')), 'Administrator') === 0;
}

function bulletin_require_admin(): void
{
    require_login();

    if (!bulletin_is_admin()) {
        http_response_code(403);
        exit('Access denied. Only the Administrator can manage bulletin announcements.');
    }
}

/** CSRF token shared with the rest of the system (see App\Core\Csrf). */
function bulletin_csrf_token(): string
{
    return \App\Core\Csrf::token();
}

/** Stops with HTTP 419 when the form token is missing or wrong. */
function bulletin_verify_csrf(): void
{
    \App\Core\Csrf::enforce();
}

function bulletin_flash(string $type, string $message): void
{
    $_SESSION['bulletin_flash'] = ['type' => $type, 'message' => $message];
}

function bulletin_get_flash(): ?array
{
    if (empty($_SESSION['bulletin_flash'])) {
        return null;
    }
    $flash = $_SESSION['bulletin_flash'];
    unset($_SESSION['bulletin_flash']);
    return $flash;
}

/**
 * Validate and save a real image. Returns relative path or null when no file
 * was selected. Throws RuntimeException on an invalid upload.
 */
function bulletin_upload_image(string $field = 'image'): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$field];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image upload did not complete successfully.');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The uploaded file could not be verified.');
    }

    if ((int)$file['size'] < 1 || (int)$file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Images must be 5 MB or smaller.');
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        throw new RuntimeException('Upload a valid JPG, PNG, GIF, or WebP image.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only JPG, PNG, GIF, and WebP images are allowed.');
    }

    $uploadDir = \App\Core\Uploader::root() . '/bulletins';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('The bulletin upload directory could not be created.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('The image could not be saved. Check folder permissions.');
    }

    return 'uploads/bulletins/' . $filename;
}

function bulletin_delete_local_image(?string $path): void
{
    if (!$path || !preg_match('~^uploads/bulletins/[a-f0-9]{32}\.(jpg|png|gif|webp)$~', $path)) {
        return;
    }

    $fullPath = \App\Core\Uploader::resolve($path);
    if ($fullPath !== null && is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * "Nov 20, 2026 · 9:00 AM – 11:00 AM · School hall" for a post that comes from a
 * Calendar event (empty string for ordinary announcements).
 * Expects the row to contain event_date, start_time, end_time, location (LEFT JOIN calendar_events).
 */
function bulletin_event_meta(array $row): string
{
    if (empty($row['event_date'])) {
        return '';
    }

    $parts = [date('M d, Y', strtotime($row['event_date']))];

    if (!empty($row['start_time'])) {
        $time = date('g:i A', strtotime($row['start_time']));
        if (!empty($row['end_time'])) {
            $time .= ' – ' . date('g:i A', strtotime($row['end_time']));
        }
        $parts[] = $time;
    } else {
        $parts[] = 'All day';
    }

    if (!empty($row['location'])) {
        $parts[] = $row['location'];
    }

    return implode(' · ', $parts);
}
