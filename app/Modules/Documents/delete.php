<?php
/**
 * Delete one uploaded document (student / teacher / staff attachment).
 *
 * Route : GET delete_document.php?id=..&csrf_token=..&return=page.php?id=..
 * Roles : Administrator, Staff (see routes/web.php)
 *
 * The link is a GET so the existing "Delete" buttons keep working, but it is
 * only honoured when it carries the session's CSRF token - a link placed on
 * another website cannot delete anything.
 */

use App\Core\Csrf;
use App\Core\Logger;

$id = (int) ($_GET['id'] ?? 0);

// ---- 1. CSRF check (token travels in the link) -------------------------------
$sent = (string) ($_GET[Csrf::FIELD] ?? '');
if ($sent === '' || !hash_equals(Csrf::token(), $sent)) {
    Logger::warning('delete_document: bad CSRF token', ['id' => $id]);
    http_response_code(419);
    exit('Your session expired. Go back, refresh the page, and try again.');
}

// ---- 2. Safe return target: a page of this system only (no external URLs) -------
$return = (string) ($_GET['return'] ?? 'index.php');
if (!preg_match('~^[a-z_]+\.php(\?[A-Za-z0-9_=&.%\-]*)?$~', $return)) {
    $return = 'index.php';
}

// ---- 3. Find the document ---------------------------------------------------------
$stmt = $pdo->prepare('SELECT file_path, owner_type, owner_id FROM documents WHERE id = ?');
$stmt->execute([$id]);
$document = $stmt->fetch();

// ---- 4. Delete the file and the database row -----------------------------------------
if ($document) {
    if (!empty($document['file_path'])) {
        delete_upload($document['file_path']);      // only touches storage/uploads
    }

    $stmt = $pdo->prepare('DELETE FROM documents WHERE id = ?');
    $stmt->execute([$id]);

    Logger::audit('Document deleted', [
        'document_id' => $id,
        'owner_type'  => $document['owner_type'],
        'owner_id'    => (int) $document['owner_id'],
    ]);
}

redirect($return);
