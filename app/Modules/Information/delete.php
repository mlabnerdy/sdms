<?php
/**
 * Module : Information
 * File   : app/Modules/Information/delete.php
 * Purpose: Delete confirmation (asks for the account password)
 * URL    : delete_information.php?id=..
 * Roles  : Administrator
 *
 * Same confirmation screen as deleting a student / teacher / staff member:
 * the account password must be entered again, and attempts are rate limited
 * (see routes/web.php).
 */

use App\Core\Auth;
use App\Core\Logger;

require_login();

$pageTitle = 'Delete Information';

// Only administrators may delete board items
if (!Auth::is('Administrator')) {
    redirect('information.php');
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    redirect('information.php');
}

$stmt = $pdo->prepare('SELECT * FROM information WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$information = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$information) {
    redirect('information.php');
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
        Logger::audit('Delete refused: wrong password', ['page' => 'information', 'record_id' => $id]);
        $error = 'Incorrect password. The record was not deleted.';
    } else {
        try {
            $stmt = $pdo->prepare('DELETE FROM information WHERE id = ?');
            $stmt->execute([$id]);

            // Remove the attached file only after the row is gone
            if (!empty($information['file_path'])) {
                delete_upload($information['file_path']);
            }

            Logger::audit('Information item deleted', ['record_id' => $id, 'title' => $information['title']]);
            redirect('information.php');
        } catch (PDOException $e) {
            Logger::error('Information delete failed', ['reason' => $e->getMessage()]);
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
                        <h4 class="fw-bold mt-3">Confirm Information Deletion</h4>
                        <p class="text-muted mb-0">
                            You are about to permanently delete
                            <strong><?= e($information['title'] ?? 'this item') ?></strong>.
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
                            <a href="information.php" class="btn btn-outline-secondary w-50">
                                <i class="bi bi-x-lg me-1"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-danger w-50">
                                <i class="bi bi-trash me-1"></i> Delete Information
                            </button>
                        </div>
                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

<?php include BASE_PATH . '/views/layouts/footer.php'; ?>
