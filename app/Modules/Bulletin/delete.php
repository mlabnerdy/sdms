<?php
/**
 * Module : Bulletin
 * File   : app/Modules/Bulletin/delete.php
 * Purpose: Delete confirmation (asks for the account password)
 * URL    : bulletin_delete.php
 * Roles  : Administrator
 *
 * Status : page script - request handling and HTML still live in one file.
 *          Bootstrapping (session, CSRF, role check, $pdo, e(), redirect())
 *          is done for it by app/bootstrap.php and routes/web.php, so the
 *          script contains no security plumbing of its own.
 *          Planned: split into Controller + Repository + View (docs/ROADMAP.md).
 */
require_once __DIR__ . '/helpers.php';
bulletin_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

bulletin_verify_csrf();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    bulletin_flash('error', 'Invalid announcement ID.');
    redirect('bulletin_manage.php');
}

$stmt = $pdo->prepare("SELECT image_path, calendar_event_id FROM bulletin_announcements WHERE id = :id");
$stmt->execute([':id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    bulletin_flash('error', 'Announcement not found.');
    redirect('bulletin_manage.php');
}

// Posts that come from the Calendar are removed by deleting the event, so both always match
if (!empty($item['calendar_event_id'])) {
    bulletin_flash('error', 'This announcement comes from a Calendar event. Delete the event in the Calendar instead.');
    redirect('bulletin_manage.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM bulletin_announcements WHERE id = :id");
    $stmt->execute([':id' => $id]);
    bulletin_delete_local_image($item['image_path']);
    bulletin_flash('success', 'Announcement deleted.');
} catch (Throwable $ex) {
    error_log('Bulletin delete error: ' . $ex->getMessage());
    bulletin_flash('error', 'The announcement could not be deleted.');
}
redirect('bulletin_manage.php');
