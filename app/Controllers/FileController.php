<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ErrorHandler;
use App\Core\Logger;
use App\Core\Role;
use App\Core\Uploader;
use finfo;

/**
 * FileController - serves uploaded files to logged-in users.
 *
 * Uploads live in storage/uploads (NOT directly reachable from the web).
 * URLs keep the old shape, e.g. uploads/student/abc123.jpg, so the paths
 * stored in the database did not have to change.
 */
final class FileController
{
    /** @param string $folder one of Uploader::FOLDERS   @param string $name stored file name */
    public function show(string $folder, string $name): void
    {
        $full = Uploader::resolve("uploads/$folder/$name");

        if ($full === null || !is_file($full)) {
            Logger::warning('Upload not found', ['folder' => $folder, 'name' => $name]);
            http_response_code(404);
            exit('File not found.');
        }

        // Personal files follow the same rules as the pages that show them.
        if (!$this->mayOpen($folder, "uploads/$folder/$name")) {
            Logger::warning('Upload access denied', ['folder' => $folder, 'role' => Auth::role()]);
            ErrorHandler::render(403, 'Access denied', 'You do not have permission to open this file.');
            exit;
        }

        if (in_array($folder, ['staff', 'teacher', 'documents'], true)) {
            Logger::audit('Personal file opened', ['folder' => $folder, 'file' => $name]);
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($full) ?: 'application/octet-stream';

        // Images and PDFs may open in the browser; everything else downloads.
        $inline = str_starts_with($mime, 'image/') || $mime === 'application/pdf';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($full));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . rawurlencode($name) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($full);
    }

    /**
     * Who may open files of a folder?
     *   staff      -> Administrator                (Staff pages are administrator-only)
     *   teacher    -> Administrator, Staff         (Teacher pages)
     *   documents  -> depends on whose document it is (student / teacher / staff)
     *   everything else -> any signed-in user
     */
    private function mayOpen(string $folder, string $relativePath): bool
    {
        switch ($folder) {
            case 'staff':
                return Auth::is(Role::ADMINISTRATOR);

            case 'teacher':
                return Auth::is(Role::ADMINISTRATOR, Role::STAFF);

            case 'documents':
                $owner = Database::value('SELECT owner_type FROM documents WHERE file_path = ? LIMIT 1', [$relativePath]);

                return match ($owner) {
                    'student' => true,
                    'teacher' => Auth::is(Role::ADMINISTRATOR, Role::STAFF),
                    default   => Auth::is(Role::ADMINISTRATOR),   // staff documents and unknown owners
                };

            default:
                return true;
        }
    }
}
