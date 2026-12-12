<?php
declare(strict_types=1);

namespace App\Core;

use finfo;

/**
 * Uploader - safe file uploads.
 *
 * Files are stored OUTSIDE the web root (storage/uploads/<folder>/) under a
 * random name. The database keeps the same relative path as before
 * ("uploads/<folder>/<name>"); FileController serves it to logged-in users.
 *
 * Checks performed: upload status, size, extension allow-list, and the REAL
 * MIME type (read from the file content, not from the browser) must match
 * the extension.
 */
final class Uploader
{
    /** extension => acceptable real MIME types */
    private const TYPES = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/octet-stream'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream',
        ],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/octet-stream'],
        'pptx' => [
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/zip',
            'application/octet-stream',
        ],
        'xls'  => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/octet-stream'],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/octet-stream',
        ],
    ];

    /** Folders that may hold uploads (also the whitelist for downloads). */
    public const FOLDERS = ['student', 'teacher', 'staff', 'documents', 'information', 'transparency', 'bulletins'];

    /**
     * Save an uploaded file.
     *
     * @param string   $field      name in $_FILES
     * @param string   $folder     one of self::FOLDERS
     * @param string[] $extensions allowed extensions (lower case)
     * @return string|null relative path ("uploads/..."), or null when no/invalid file
     */
    public static function store(string $field, string $folder, array $extensions, int $maxBytes = 5242880): ?string
    {
        $file = $_FILES[$field] ?? null;

        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            Logger::warning('Upload error', ['field' => $field, 'code' => $file['error']]);
            return null;
        }

        if (!in_array($folder, self::FOLDERS, true) || !is_uploaded_file($file['tmp_name'])) {
            return null;
        }

        if ($file['size'] < 1 || $file['size'] > $maxBytes) {
            return null;
        }

        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $extensions, true) || !isset(self::TYPES[$ext])) {
            return null;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

        if (!in_array($mime, self::TYPES[$ext], true)) {
            Logger::warning('Upload rejected: MIME does not match extension', ['ext' => $ext, 'mime' => $mime]);
            return null;
        }

        $dir = self::root() . '/' . $folder;

        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            Logger::error('Cannot create upload folder', ['dir' => $dir]);
            return null;
        }

        $name = bin2hex(random_bytes(12)) . '.' . $ext;

        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            return null;
        }

        return 'uploads/' . $folder . '/' . $name;
    }

    /** Delete a stored file. Only paths inside storage/uploads are ever touched. */
    public static function delete(?string $relativePath): void
    {
        $full = self::resolve($relativePath);

        if ($full !== null && is_file($full)) {
            @unlink($full);
        }
    }

    /** Turn "uploads/staff/x.png" into an absolute path, or null if it is unsafe. */
    public static function resolve(?string $relativePath): ?string
    {
        if (!$relativePath || !preg_match('~^uploads/(' . implode('|', self::FOLDERS) . ')/[A-Za-z0-9._\-]+$~', $relativePath)) {
            return null;
        }

        $full = self::root() . '/' . substr($relativePath, strlen('uploads/'));

        return $full;
    }

    public static function root(): string
    {
        return BASE_PATH . '/storage/uploads';
    }
}
