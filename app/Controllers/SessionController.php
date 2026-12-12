<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Session;

/**
 * SessionController - small JSON endpoints used by the browser to keep
 * the session in sync (idle countdown, "website closed" marker).
 */
final class SessionController
{
    /** GET session_status.php -> is the session still alive, and for how long? */
    public function status(): void
    {
        header('Content-Type: application/json');

        if (!Auth::check()) {
            echo json_encode(['logged_in' => false, 'expired' => true]);
            return;
        }

        $now = time();
        $idle = (int) Config::get('app.session_idle_timeout');
        $closed = (int) Config::get('app.session_closed_timeout');

        $closedTooLong = isset($_SESSION['closed_at']) && ($now - (int) $_SESSION['closed_at']) >= $closed;
        $inactiveFor   = $now - (int) ($_SESSION['last_activity'] ?? $now);

        if ($closedTooLong || $inactiveFor >= $idle) {
            Session::destroy();
            echo json_encode(['logged_in' => false, 'expired' => true]);
            return;
        }

        echo json_encode(['logged_in' => true, 'expired' => false, 'remaining' => $idle - $inactiveFor]);
    }

    /** POST session_close.php -> remember when the website was closed. */
    public function close(): void
    {
        header('Content-Type: application/json');

        if (!Auth::check()) {
            echo json_encode(['success' => false]);
            return;
        }

        $_SESSION['closed_at'] = time();
        echo json_encode(['success' => true]);
    }
}
