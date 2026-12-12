<?php
/**
 * Module : Information
 * File   : app/Modules/Information/view.php
 * Purpose: Detail page (profile, documents)
 * URL    : information_view.php
 * Roles  : any logged-in user
 *
 * Status : page script - request handling and HTML still live in one file.
 *          Bootstrapping (session, CSRF, role check, $pdo, e(), redirect())
 *          is done for it by app/bootstrap.php and routes/web.php, so the
 *          script contains no security plumbing of its own.
 *          Planned: split into Controller + Repository + View (docs/ROADMAP.md).
 */
require_login();

$id = (int)($_GET['id'] ?? 0);


/* =========================================================
   CURRENT USER ROLE
========================================================= */

$userRole = $_SESSION['role'] ?? '';

$isAdmin = strcasecmp(
    $userRole,
    'Administrator'
) === 0;


/* =========================================================
   GET INFORMATION RECORD
========================================================= */

$stmt = $pdo->prepare("
    SELECT *
    FROM information
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

$record = $stmt->fetch();

if (!$record) {
    redirect('information.php');
}

// Draft / Archived items are visible to administrators only
if (!$isAdmin && ($record['status'] ?? '') !== 'Published') {
    redirect('information.php');
}


/* =========================================================
   PAGE
========================================================= */

$pageTitle = 'Information Details';

include BASE_PATH . '/views/layouts/header.php';

?>

<link
    rel="stylesheet"
    href="assets/information_view.css"
>


<div class="information-view-page">


    <!-- =====================================================
         PAGE HEADER
    ====================================================== -->

    <div class="information-view-header">

        <div class="information-header-left">

            <div class="information-page-icon">

                <i class="bi bi-info-circle"></i>

            </div>


            <div>

                <div class="information-page-label">

                    INFORMATION BOARD

                </div>


                <h2 class="fw-bold mb-1">

                    Information Details

                </h2>


                <p class="text-muted mb-0">

                    View information information and documents.

                </p>

            </div>

        </div>


        <div class="information-header-actions">

            <a
                href="information.php"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-arrow-left me-1"></i>

                Back

            </a>


            <?php if ($isAdmin): ?>

                <a
                    href="information_form.php?id=<?= (int)$id ?>"
                    class="btn btn-primary"
                >

                    <i class="bi bi-pencil me-1"></i>

                    Edit

                </a>

            <?php endif; ?>

        </div>

    </div>


    <!-- =====================================================
         TITLE / SUMMARY CARD
    ====================================================== -->

    <div class="information-summary-card">


        <div class="information-summary-icon">

            <i class="bi bi-file-earmark-text"></i>

        </div>


        <div class="information-summary-content">

            <div class="information-summary-label">

                INFORMATION ITEM

            </div>


            <h3 class="fw-bold mb-2">

                <?= e(
                    $record['title']
                    ?? 'Untitled Information Item'
                ) ?>

            </h3>


            <div class="information-summary-meta">


                <?php if (!empty($record['category'])): ?>

                    <span class="information-category-badge">

                        <i class="bi bi-folder2 me-1"></i>

                        <?= e($record['category']) ?>

                    </span>

                <?php endif; ?>


                <?php

                $status = $record['status'] ?? 'Published';

                ?>


                <?php if ($status === 'Published'): ?>

                    <span class="badge bg-success">

                        Published

                    </span>

                <?php elseif ($status === 'Draft'): ?>

                    <span class="badge bg-warning text-dark">

                        Draft

                    </span>

                <?php else: ?>

                    <span class="badge bg-secondary">

                        Archived

                    </span>

                <?php endif; ?>


            </div>

        </div>

    </div>


    <!-- =====================================================
         BASIC INFORMATION
    ====================================================== -->

    <div class="information-info-card mt-4">


        <div class="information-card-header">

            <div>

                <h5 class="fw-bold mb-1">

                    Information Information

                </h5>


                <p class="text-muted small mb-0">

                    Basic information about this information item.

                </p>

            </div>


            <div class="information-card-icon">

                <i class="bi bi-info-circle"></i>

            </div>

        </div>


        <div class="information-info-grid">


            <!-- Title -->

            <div class="information-info-item">

                <div class="information-info-label">

                    <i class="bi bi-file-text"></i>

                    Title

                </div>


                <div class="information-info-value">

                    <?= !empty($record['title'])
                        ? e($record['title'])
                        : '—'
                    ?>

                </div>

            </div>


            <!-- Category -->

            <div class="information-info-item">

                <div class="information-info-label">

                    <i class="bi bi-folder2"></i>

                    Category

                </div>


                <div class="information-info-value">

                    <?= !empty($record['category'])
                        ? e($record['category'])
                        : '—'
                    ?>

                </div>

            </div>


            <!-- School Year -->

            <div class="information-info-item">

                <div class="information-info-label">

                    <i class="bi bi-calendar3"></i>

                    School Year

                </div>


                <div class="information-info-value">

                    <?= !empty($record['school_year'])
                        ? e($record['school_year'])
                        : '—'
                    ?>

                </div>

            </div>


            <!-- Date Posted -->

            <div class="information-info-item">

                <div class="information-info-label">

                    <i class="bi bi-calendar-event"></i>

                    Date Posted

                </div>


                <div class="information-info-value">

                    <?= !empty($record['date_posted'])
                        ? e($record['date_posted'])
                        : '—'
                    ?>

                </div>

            </div>


            <!-- Status -->

            <div class="information-info-item">

                <div class="information-info-label">

                    <i class="bi bi-check-circle"></i>

                    Status

                </div>


                <div class="information-info-value">

                    <?php if ($status === 'Published'): ?>

                        <span class="badge bg-success">

                            Published

                        </span>

                    <?php elseif ($status === 'Draft'): ?>

                        <span class="badge bg-warning text-dark">

                            Draft

                        </span>

                    <?php else: ?>

                        <span class="badge bg-secondary">

                            Archived

                        </span>

                    <?php endif; ?>

                </div>

            </div>


            <!-- Record ID -->

            <div class="information-info-item">

                <div class="information-info-label">

                    <i class="bi bi-hash"></i>

                    Record ID

                </div>


                <div class="information-info-value">

                    <?= (int)$record['id'] ?>

                </div>

            </div>


        </div>

    </div>


    <!-- =====================================================
         DESCRIPTION
    ====================================================== -->

    <div class="information-info-card mt-4">


        <div class="information-card-header">

            <div>

                <h5 class="fw-bold mb-1">

                    Description

                </h5>


                <p class="text-muted small mb-0">

                    Details and information about this item.

                </p>

            </div>


            <div class="information-card-icon">

                <i class="bi bi-card-text"></i>

            </div>

        </div>


        <div class="information-description-content">


            <?php if (!empty($record['description'])): ?>

                <?= nl2br(
                    e($record['description'])
                ) ?>

            <?php else: ?>

                <span class="text-muted">

                    No description provided.

                </span>

            <?php endif; ?>


        </div>

    </div>


    <!-- =====================================================
         DOCUMENT ATTACHMENT
    ====================================================== -->

    <div class="information-info-card mt-4">


        <div class="information-card-header">

            <div>

                <h5 class="fw-bold mb-1">

                    Document Attachment

                </h5>


                <p class="text-muted small mb-0">

                    Supporting document uploaded for this
                    information item.

                </p>

            </div>


            <div class="information-card-icon">

                <i class="bi bi-paperclip"></i>

            </div>

        </div>


        <div class="information-document-content">


            <?php if (!empty($record['file_path'])): ?>


                <div class="information-document-card">


                    <div class="information-document-icon">

                        <i class="bi bi-file-earmark-text"></i>

                    </div>


                    <div class="information-document-info">

                        <div class="fw-semibold">

                            <?= e(
                                $record['file_name']
                                ?? 'Attached Document'
                            ) ?>

                        </div>


                        <small class="text-muted">

                            <?php if (
                                !empty($record['file_type'])
                            ): ?>

                                <?= e(
                                    $record['file_type']
                                ) ?>

                            <?php else: ?>

                                Attached document

                            <?php endif; ?>

                        </small>

                    </div>


                    <div class="information-document-actions">

                        <a
                            href="<?= e(
                                $record['file_path']
                            ) ?>"
                            target="_blank"
                            class="btn btn-sm btn-outline-primary"
                        >

                            <i class="bi bi-eye me-1"></i>

                            View

                        </a>


                        <a
                            href="<?= e(
                                $record['file_path']
                            ) ?>"
                            download
                            class="btn btn-sm btn-primary"
                        >

                            <i class="bi bi-download me-1"></i>

                            Download

                        </a>

                    </div>


                </div>


            <?php else: ?>


                <div class="information-no-document">


                    <div class="information-no-document-icon">

                        <i class="bi bi-folder2-open"></i>

                    </div>


                    <h6 class="fw-bold mb-1">

                        No document attached

                    </h6>


                    <p class="text-muted small mb-3">

                        There is currently no supporting document
                        uploaded for this information item.

                    </p>


                    <?php if ($isAdmin): ?>

                        <a
                            href="information_form.php?id=<?= (int)$id ?>"
                            class="btn btn-sm btn-outline-primary"
                        >

                            <i class="bi bi-upload me-1"></i>

                            Upload Document

                        </a>

                    <?php endif; ?>


                </div>


            <?php endif; ?>


        </div>

    </div>


    <!-- =====================================================
         RECORD INFORMATION
    ====================================================== -->

    <div class="information-info-card mt-4">


        <div class="information-card-header">

            <div>

                <h5 class="fw-bold mb-1">

                    Record Information

                </h5>


                <p class="text-muted small mb-0">

                    System information about this record.

                </p>

            </div>


            <div class="information-card-icon">

                <i class="bi bi-clock-history"></i>

            </div>

        </div>


        <div class="information-info-grid">


            <!-- Created -->

            <div class="information-info-item">

                <div class="information-info-label">

                    <i class="bi bi-calendar-plus"></i>

                    Created

                </div>


                <div class="information-info-value">

                    <?= !empty(
                        $record['created_at']
                    )
                        ? e($record['created_at'])
                        : '—'
                    ?>

                </div>

            </div>


            <!-- Updated -->

            <div class="information-info-item">

                <div class="information-info-label">

                    <i class="bi bi-calendar-check"></i>

                    Last Updated

                </div>


                <div class="information-info-value">

                    <?= !empty(
                        $record['updated_at']
                    )
                        ? e($record['updated_at'])
                        : '—'
                    ?>

                </div>

            </div>


        </div>

    </div>


</div>


<?php include BASE_PATH . '/views/layouts/footer.php'; ?>