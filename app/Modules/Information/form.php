<?php
/**
 * Module : Information
 * File   : app/Modules/Information/form.php
 * Purpose: Create / edit form (validation + save)
 * URL    : information_form.php
 * Roles  : any logged-in user
 *
 * Status : page script - request handling and HTML still live in one file.
 *          Bootstrapping (session, CSRF, role check, $pdo, e(), redirect())
 *          is done for it by app/bootstrap.php and routes/web.php, so the
 *          script contains no security plumbing of its own.
 *          Planned: split into Controller + Repository + View (docs/ROADMAP.md).
 */
require_login();


// ==========================================================
// Administrator-Only Access
// ==========================================================

$userRole = $_SESSION['role'] ?? '';

if (strcasecmp($userRole, 'Administrator') !== 0) {

    redirect('information.php');

}


$pageTitle = 'Information Form';

$id = (int)($_GET['id'] ?? 0);

$isEdit = $id > 0;

$record = [];

$error = '';


// ==========================================================
// Current Logged-in User
// ==========================================================

$currentUserId = (int)($_SESSION['user_id'] ?? 0);


// ==========================================================
// Information Categories
// ==========================================================

$categories = [
    'Administrative',
    'Property',
    'Procurement',
    'Inventory',
    'Memorandum',
    'Other'
];


// ==========================================================
// Status Options
// ==========================================================

$statuses = [
    'Published',
    'Draft',
    'Archived'
];


// ==========================================================
// School Years (school_year is a foreign key to school_years)
// ==========================================================
$schoolYears = $pdo
    ->query('SELECT school_year FROM school_years ORDER BY school_year DESC')
    ->fetchAll(PDO::FETCH_COLUMN);

// ==========================================================
// Load Existing Record
// ==========================================================

if ($isEdit) {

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
}


// ==========================================================
// Process Form
// ==========================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    // ======================================================
    // Collect Form Data
    // ======================================================

    $data = [

        'title' => trim(
            $_POST['title'] ?? ''
        ),

        'category' => trim(
            $_POST['category'] ?? ''
        ),

        'description' => trim(
            $_POST['description'] ?? ''
        ),

        'school_year' => trim(
            $_POST['school_year'] ?? ''
        ),

        'date_posted' => !empty(
            $_POST['date_posted'] ?? ''
        )
            ? $_POST['date_posted']
            : null,

        'status' => trim(
            $_POST['status'] ?? 'Published'
        )

    ];


    // ======================================================
    // Validate
    // ======================================================

    if ($currentUserId <= 0) {

        $error =
            'Unable to identify the current user. Please log in again.';

    } elseif ($data['title'] === '') {

        $error =
            'Information item title is required.';

    } elseif (
        mb_strlen($data['title']) > 255
    ) {

        $error =
            'Information item title must not exceed 255 characters.';

    } elseif (
        $data['category'] !== '' &&
        !in_array(
            $data['category'],
            $categories,
            true
        )
    ) {

        $error =
            'Please select a valid information category.';

    } elseif (
        $data['status'] !== '' &&
        !in_array(
            $data['status'],
            $statuses,
            true
        )
    ) {

        $error =
            'Please select a valid status.';

    } elseif (
        $data['school_year'] !== '' &&
        !in_array($data['school_year'], $schoolYears, true)
    ) {
        $error = 'Please select a valid school year.';

    }


    // ======================================================
    // Save Record
    // ======================================================

    // Rules kept from the original Information form
    if ($error === '') {
        if ($data['category'] === '') {
            $error = 'Please select a category.';
        } elseif ($data['description'] === '') {
            $error = 'Description is required.';
        } elseif (empty($data['date_posted'])) {
            $error = 'Date posted is required.';
        } elseif (!$isEdit && empty($_FILES['document']['name'])) {
            $error = 'Please upload a document.';
        }
    }

    if ($error === '') {
        try {


            // ==================================================
            // UPDATE
            // ==================================================

            if ($isEdit) {

                /*
                 * created_by remains unchanged.
                 *
                 * updated_by becomes the currently logged-in
                 * Administrator who performed the update.
                 */

                $sql = "
                    UPDATE information SET

                        updated_by = ?,

                        title = ?,
                        category = ?,
                        description = ?,
                        school_year = ?,
                        date_posted = ?,
                        status = ?

                    WHERE id = ?
                ";

                $params = [

                    $currentUserId,

                    $data['title'],

                    $data['category'] !== ''
                        ? $data['category']
                        : null,

                    $data['description'] !== ''
                        ? $data['description']
                        : null,

                    $data['school_year'] !== ''
                        ? $data['school_year']
                        : null,

                    $data['date_posted'],

                    $data['status'],

                    $id

                ];

                $stmt = $pdo->prepare($sql);

                $stmt->execute($params);

            }


            // ==================================================
            // INSERT
            // ==================================================

            else {

                $sql = "
                    INSERT INTO information (

                        title,
                        category,
                        description,
                        school_year,
                        date_posted,
                        status,

                        created_by,
                        updated_by

                    )
                    VALUES (

                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,

                        ?,
                        ?

                    )
                ";

                $params = [

                    $data['title'],

                    $data['category'] !== ''
                        ? $data['category']
                        : null,

                    $data['description'] !== ''
                        ? $data['description']
                        : null,

                    $data['school_year'] !== ''
                        ? $data['school_year']
                        : null,

                    $data['date_posted'],

                    $data['status'],

                    $currentUserId,

                    $currentUserId

                ];

                $stmt = $pdo->prepare($sql);

                $stmt->execute($params);

                $id = (int)$pdo->lastInsertId();

                $isEdit = true;

            }


            // ==================================================
            // Upload Attachment
            // ==================================================

            if (
                isset($_FILES['document']) &&
                $_FILES['document']['error'] !==
                    UPLOAD_ERR_NO_FILE
            ) {

                $newFile = upload_file(
                    'document',
                    'information',
                    ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
                    10485760
                );


                if ($newFile) {


                    // ------------------------------------------
                    // Delete Existing File
                    // ------------------------------------------

                    if (
                        !empty(
                            $record['file_path']
                        )
                    ) {

                        delete_upload(
                            $record['file_path']
                        );

                    }


                    $originalFileName =
                        $_FILES['document']['name']
                        ?? '';

                    $fileType = (new finfo(FILEINFO_MIME_TYPE))->file(\App\Core\Uploader::resolve($newFile)) ?: '';


                    // ------------------------------------------
                    // Save File Information
                    // ------------------------------------------

                    $stmt = $pdo->prepare("
                        UPDATE information

                        SET
                            file_name = ?,
                            file_path = ?,
                            file_type = ?

                        WHERE id = ?
                    ");

                    $stmt->execute([

                        $originalFileName,

                        $newFile,

                        $fileType,

                        $id

                    ]);

                }

            }


            // ==================================================
            // Open Saved Record
            // ==================================================

            redirect(
                'information_view.php?id=' . $id
            );

        }


        // ======================================================
        // Database Error
        // ======================================================

        catch (PDOException $e) {
            \App\Core\Logger::error('Information save failed', ['reason' => $e->getMessage()]);
            $error = 'Unable to save the information record. Please try again.';

        }

    }


    // ======================================================
    // Keep Entered Values
    // ======================================================

    $record = array_merge(
        $record,
        $data
    );

}


include BASE_PATH . '/views/layouts/header.php';

?>

<link
    rel="stylesheet"
    href="assets/information_form.css"
>


<div class="information-form-page">


    <!-- ======================================================
         PAGE HEADER
    ======================================================= -->

    <div class="information-form-header">

        <div>

            <div class="information-form-label">

                INFORMATION BOARD

            </div>


            <h2 class="information-title">

                <?= $isEdit
                    ? 'Edit Information Item'
                    : 'Add Information Item'
                ?>

            </h2>


            <p class="information-subtitle">

                <?= $isEdit
                    ? 'Update the information information below.'
                    : 'Add a new information document or report.'
                ?>

            </p>

        </div>


        <a
            href="information.php"
            class="btn btn-outline-secondary"
        >

            <i class="bi bi-arrow-left me-1"></i>

            Back to Board

        </a>

    </div>


    <!-- ======================================================
         ERROR
    ======================================================= -->

    <?php if ($error): ?>

        <div class="alert alert-danger information-form-alert">

            <i class="bi bi-exclamation-circle-fill me-2"></i>

            <?= e($error) ?>

        </div>

    <?php endif; ?>


    <!-- ======================================================
         FORM
    ======================================================= -->

    <form
        method="POST"
        enctype="multipart/form-data"
    >

        <div class="row g-4">


            <!-- ==================================================
                 MAIN CONTENT
            =================================================== -->

            <div class="col-12 col-lg-8">


                <!-- ==================================================
                     BASIC INFORMATION
                =================================================== -->

                <div class="information-form-card">

                    <div class="information-form-card-header">

                        <div class="information-section-icon">

                            <i class="bi bi-file-earmark-text"></i>

                        </div>


                        <div>

                            <h5>
                                Information Information
                            </h5>

                            <p>
                                Enter the details of the information item.
                            </p>

                        </div>

                    </div>


                    <div class="information-form-card-body">

                        <div class="row g-3">


                            <!-- Title -->

                            <div class="col-12">

                                <label class="form-label">

                                    Title

                                    <span class="text-danger">
                                        *
                                    </span>

                                </label>


                                <input
                                    type="text"
                                    name="title"
                                    class="form-control"
                                    value="<?= e(
                                        $record['title'] ?? ''
                                    ) ?>"
                                    maxlength="255"
                                    required
                                    placeholder="e.g. School Financial Report 2026"
                                >


                                <div class="form-text">

                                    Enter the official title of the
                                    information document or report.

                                </div>

                            </div>


                            <!-- Category -->

                            <div class="col-12 col-md-6">

                                <label class="form-label">

                                    Category <span class="text-danger">*</span>

                                </label>


                                <select
                                    name="category"
                                    class="form-select"
                                >

                                    <option value="">

                                        Select Category

                                    </option>


                                    <?php foreach (
                                        $categories
                                        as $category
                                    ): ?>

                                        <option
                                            value="<?= e(
                                                $category
                                            ) ?>"
                                            <?= (
                                                ($record[
                                                    'category'
                                                ] ?? '') ===
                                                $category
                                            )
                                                ? 'selected'
                                                : ''
                                            ?>
                                        >

                                            <?= e(
                                                $category
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <!-- School Year -->

                            <div class="col-12 col-md-6">

                                <label class="form-label">

                                    School Year

                                </label>


                                <select name="school_year" class="form-select">
                                    <option value="">No school year</option>
                                    <?php foreach ($schoolYears as $year): ?>
                                        <option value="<?= e($year) ?>"
                                            <?= (($record['school_year'] ?? '') === $year) ? 'selected' : '' ?>>
                                            <?= e($year) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">
                                    School years are managed in School Year Management.
                                </div>

                            </div>


                            <!-- Date Posted -->

                            <div class="col-12 col-md-6">

                                <label class="form-label">

                                    Date Posted <span class="text-danger">*</span>

                                </label>


                                <input
                                    type="date"
                                    name="date_posted"
                                    class="form-control"
                                    value="<?= e(
                                        $record[
                                            'date_posted'
                                        ] ?? ''
                                    ) ?>"
                                >

                            </div>


                            <!-- Status -->

                            <div class="col-12 col-md-6">

                                <label class="form-label">

                                    Status

                                </label>


                                <select
                                    name="status"
                                    class="form-select"
                                >

                                    <?php foreach (
                                        $statuses
                                        as $status
                                    ): ?>

                                        <option
                                            value="<?= e(
                                                $status
                                            ) ?>"
                                            <?= (
                                                ($record[
                                                    'status'
                                                ] ?? 'Published') ===
                                                $status
                                            )
                                                ? 'selected'
                                                : ''
                                            ?>
                                        >

                                            <?= e(
                                                $status
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <!-- Description -->

                            <div class="col-12">

                                <label class="form-label">

                                    Description <span class="text-danger">*</span>

                                </label>


                                <textarea
                                    name="description"
                                    class="form-control"
                                    rows="7"
                                    maxlength="5000"
                                    placeholder="Enter details about this information item..."
                                ><?= e(
                                    $record[
                                        'description'
                                    ] ?? ''
                                ) ?></textarea>


                                <div class="form-text">

                                    Provide a short explanation or
                                    relevant details about this item.

                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- ==================================================
                     ATTACHMENT
                =================================================== -->

                <div class="information-form-card mt-4">

                    <div class="information-form-card-header">

                        <div class="information-section-icon">

                            <i class="bi bi-paperclip"></i>

                        </div>


                        <div>

                            <h5>
                                Document Attachment
                            </h5>

                            <p>
                                Upload the supporting information document.
                            </p>

                        </div>

                    </div>


                    <div class="information-form-card-body">


                        <?php if (
                            !empty(
                                $record['file_path']
                            )
                        ): ?>


                            <!-- Existing File -->

                            <div class="information-current-file">

                                <div class="information-file-icon">

                                    <i class="bi bi-file-earmark-text"></i>

                                </div>


                                <div class="information-file-info">

                                    <div class="fw-semibold">

                                        <?= e(
                                            $record[
                                                'file_name'
                                            ]
                                            ?? 'Current Document'
                                        ) ?>

                                    </div>


                                    <small class="text-muted">

                                        Current attachment

                                    </small>

                                </div>


                                <a
                                    href="<?= e(
                                        $record[
                                            'file_path'
                                        ]
                                    ) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-sm btn-outline-primary"
                                >

                                    <i class="bi bi-eye me-1"></i>

                                    View

                                </a>

                            </div>


                            <hr class="my-4">

                        <?php endif; ?>


                        <!-- New File -->

                        <label class="form-label">

                            <?= $isEdit
                                ? 'Replace Document'
                                : 'Upload Document'
                            ?>

                        </label>


                        <input
                            type="file"
                            name="document"
                            class="form-control"
                            accept=".pdf,.doc,.docx,.xls,.xlsx"
                        >


                        <div class="form-text">

                            Allowed formats:

                            PDF, DOC, DOCX, XLS, XLSX.

                            Maximum file size: 10 MB.

                        </div>

                    </div>

                </div>

            </div>


            <!-- ==================================================
                 SIDE PANEL
            =================================================== -->

            <div class="col-12 col-lg-4">


                <!-- ==================================================
                     SAVE CARD
                =================================================== -->

                <div class="information-form-card information-save-card">

                    <div class="information-form-card-header">

                        <div class="information-section-icon">

                            <i class="bi bi-check2-circle"></i>

                        </div>


                        <div>

                            <h5>
                                Save Record
                            </h5>

                            <p>
                                Review your information before saving.
                            </p>

                        </div>

                    </div>


                    <div class="information-save-body">


                        <div class="information-save-info">

                            <i class="bi bi-info-circle"></i>

                            <span>

                                Make sure the title, category,
                                school year, and attachment are
                                correct before saving.

                            </span>

                        </div>


                        <button
                            type="submit"
                            class="btn btn-primary w-100 information-save-btn"
                        >

                            <i class="bi bi-check-lg me-1"></i>

                            <?= $isEdit
                                ? 'Update Information Item'
                                : 'Save Information Item'
                            ?>

                        </button>


                        <a
                            href="information.php"
                            class="btn btn-outline-secondary w-100 mt-2"
                        >

                            Cancel

                        </a>

                    </div>

                </div>


                <!-- ==================================================
                     STATUS INFORMATION
                =================================================== -->

                <div class="information-form-card mt-4">

                    <div class="information-form-card-header">

                        <div class="information-section-icon">

                            <i class="bi bi-lightbulb"></i>

                        </div>


                        <div>

                            <h5>
                                Status Guide
                            </h5>

                            <p>
                                What each status means.
                            </p>

                        </div>

                    </div>


                    <div class="information-status-guide">


                        <div class="information-status-item">

                            <span class="badge bg-success">

                                Published

                            </span>

                            <p>

                                The information item is currently
                                available on the board.

                            </p>

                        </div>


                        <div class="information-status-item">

                            <span class="badge bg-warning text-dark">

                                Draft

                            </span>

                            <p>

                                The item is being prepared and is
                                not yet ready for publication.

                            </p>

                        </div>


                        <div class="information-status-item">

                            <span class="badge bg-secondary">

                                Archived

                            </span>

                            <p>

                                The item has been kept for record
                                purposes but is no longer active.

                            </p>

                        </div>


                    </div>

                </div>


            </div>

        </div>

    </form>

</div>


<?php include BASE_PATH . '/views/layouts/footer.php'; ?>