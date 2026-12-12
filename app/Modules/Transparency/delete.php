<?php
/**
 * Module : Transparency
 * File   : app/Modules/Transparency/delete.php
 * Purpose: Delete confirmation (asks for the account password)
 * URL    : delete_transparency.php?id=..
 * Roles  : Administrator
 *
 * Same confirmation screen as deleting a student / teacher / staff member:
 * the account password must be entered again, and attempts are rate limited
 * (see routes/web.php).
 */

use App\Core\Auth;
use App\Core\Logger;

require_login();

$pageTitle = 'Delete Transparency';

// Only administrators may delete board items
if (!Auth::is('Administrator')) {
    redirect('transparency.php');
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    redirect('transparency.php');
}

$stmt = $pdo->prepare('SELECT * FROM transparency WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$transparency = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transparency) {
    redirect('transparency.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $password = (string) ($_POST['password'] ?? '');

    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([Auth::id()]);
    $hash = (string) $stmt->fetchColumn();

    if ($password === '') {
        $error = 'Enter your account password to continue.';
    } elseif ($hash === '' || !password_verify($password, $hash)) {
        Logger::audit('Delete refused: wrong password', ['page' => 'transparency', 'record_id' => $id]);
        $error = 'Incorrect password. The record was not deleted.';
    } else {
        try {
            $stmt = $pdo->prepare('DELETE FROM transparency WHERE id = ?');
            $stmt->execute([$id]);

            // Remove the attached file only after the row is gone
            if (!empty($transparency['file_path'])) {
                delete_upload($transparency['file_path']);
            }

            Logger::audit('Transparency item deleted', ['record_id' => $id, 'title' => $transparency['title']]);
            redirect('transparency.php');
        } catch (PDOException $e) {
            Logger::error('Transparency delete failed', ['reason' => $e->getMessage()]);
            $error = 'Unable to delete this record. Please try again.';
        }
    }
}

include BASE_PATH . '/views/layouts/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <div class="text-center mb-4">
                        <i class="bi bi-shield-lock text-danger" style="font-size: 2.6rem;"></i>
                        <h4 class="fw-bold mt-3">Confirm Transparency Deletion</h4>
                        <p class="text-muted mb-0">
                            You are about to permanently delete
                            <strong><?= e($transparency['title'] ?? 'this item') ?></strong>.
                            This also removes its attached document and cannot be undone.
                        </p>
                    </div>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-circle me-2"></i><?= e($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" autocomplete="off">
                        <div class="mb-3">
                            <label class="form-label" for="password">Account Password</label>
                            <input type="password" class="form-control" id="password" name="password"
                                   placeholder="Enter your account password" required autofocus>
                        </div>

                        <div class="d-flex gap-2">
                            <a href="transparency.php" class="btn btn-outline-secondary w-50">
                                <i class="bi bi-x-lg me-1"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-danger w-50">
                                <i class="bi bi-trash me-1"></i> Delete Transparency
                            </button>
                        </div>
                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

<?php include BASE_PATH . '/views/layouts/footer.php'; ?>
