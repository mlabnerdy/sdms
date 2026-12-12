<?php
/**
 * Module : Students
 * File   : app/Modules/Students/view.php
 * Purpose: Student detail page (profile + documents) - same layout as Teacher / Staff details
 * URL    : student_view.php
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

// Get student
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);

$r = $stmt->fetch();

if (!$r) {
    redirect('students.php');
}

// Upload document
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_document'])) {

    if (!empty($_FILES['document']['name'])) {

        $path = upload_file(
            'document',
            'documents',
            ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp'],
            10485760
        );

        if ($path) {

            $name = $_FILES['document']['name'];
            $type = $_FILES['document']['type'] ?? '';

            $stmt = $pdo->prepare("
                INSERT INTO documents
                (owner_type, owner_id, document_name, file_path, file_type)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                'student',
                $id,
                $name,
                $path,
                $type
            ]);
        }
    }

    redirect("student_view.php?id=$id");
}

// Get documents
$stmt = $pdo->prepare("
    SELECT *
    FROM documents
    WHERE owner_type = ?
    AND owner_id = ?
    ORDER BY uploaded_at DESC
");

$stmt->execute(['student', $id]);

$docs = $stmt->fetchAll();

$pageTitle = 'Student Details';
$pageStylesheets = ['assets/css/record_view.css'];   // shared record-view look (same as Teacher / Staff)

include BASE_PATH . '/views/layouts/header.php';

/** Show a value, or a dash when empty. */
$show = static fn ($v): string => ($v !== null && trim((string) $v) !== '') ? e($v) : '—';

/*
 * Page sections. Each field is [label, icon, value, full-width?].
 * Adding a field here is all that is needed to show it on the page.
 */
$sections = [
    [
        'Basic Information', 'Personal information and school details.', 'bi-person-vcard',
        [
            ['First Name',     'bi-person',          $r['first_name'] ?? '',    false],
            ['Middle Name',    'bi-person',          $r['middle_name'] ?? '',   false],
            ['Last Name',      'bi-person',          $r['last_name'] ?? '',     false],
            ['LRN',            'bi-hash',            $r['lrn'] ?? '',           false],
            ['School ID No.',  'bi-building',        $r['school_id'] ?? '',     false],
            ['Birthdate',      'bi-calendar-event',  $r['date_of_birth'] ?? '', false],
            ['Gender',         'bi-gender-ambiguous', $r['gender'] ?? '',       false],
            ['School Year',    'bi-calendar3',       $r['school_year'] ?? '',   false],
            ['Grade & Section', 'bi-journal-bookmark', $r['grade_section'] ?? '', false],
        ],
    ],
    [
        'Contact Information', 'How to reach the student and the family.', 'bi-telephone',
        [
            ['Contact Number',   'bi-telephone', $r['contact_number'] ?? '',   false],
            ['Parent / Guardian', 'bi-people',   $r['parent_guardian'] ?? '', false],
            ['Address',          'bi-geo-alt',   $r['address'] ?? '',          true],
        ],
    ],
    [
        'In Case of Emergency', 'Person to contact in an emergency.', 'bi-shield-exclamation',
        [
            ['Name',           'bi-person',    $r['emergency_name'] ?? '',    false],
            ['Contact Number', 'bi-telephone', $r['emergency_contact'] ?? '', false],
            ['Address',        'bi-geo-alt',   $r['emergency_address'] ?? '', true],
        ],
    ],
    [
        'Additional Information', 'Other relevant information about the student.', 'bi-info-circle',
        [
            ['Other Relevant Information', 'bi-card-text', $r['other_info'] ?? '', true],
        ],
    ],
];
?>

<!-- =========================================================
     PAGE HEADER
========================================================= -->
<div class="record-view-header">
    <div class="record-header-left">
        <div class="record-page-icon"><i class="bi bi-mortarboard"></i></div>
        <div>
            <h2 class="fw-bold mb-1">Student Details</h2>
            <p class="text-muted mb-0">View and manage student information.</p>
        </div>
    </div>

    <div class="record-header-actions">
        <a href="students.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
        <a href="student_form.php?id=<?= (int) $id ?>" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Edit</a>
    </div>
</div>

<!-- =========================================================
     STUDENT PROFILE
========================================================= -->
<div class="record-profile-card">
    <div class="record-profile-photo">
        <?php if (!empty($r['photo'])): ?>
            <img src="<?= e($r['photo']) ?>" alt="<?= e($r['full_name']) ?>">
        <?php else: ?>
            <div class="record-photo-placeholder"><i class="bi bi-person"></i></div>
        <?php endif; ?>
    </div>

    <div class="record-profile-info">
        <div class="record-profile-label">STUDENT PROFILE</div>
        <h3 class="fw-bold mb-1"><?= $show($r['full_name']) ?></h3>
        <p class="text-muted mb-2"><?= $show($r['grade_section'] ?? '') ?></p>
        <span class="record-id-badge">
            <i class="bi bi-mortarboard me-1"></i>
            LRN <?= $show($r['lrn'] ?? '') ?>
        </span>
    </div>
</div>

<!-- =========================================================
     INFORMATION SECTIONS
========================================================= -->
<?php foreach ($sections as [$title, $subtitle, $icon, $fields]): ?>
    <div class="record-info-card mt-4">
        <div class="record-card-header">
            <div>
                <h5 class="fw-bold mb-1"><?= e($title) ?></h5>
                <p class="text-muted small mb-0"><?= e($subtitle) ?></p>
            </div>
            <div class="record-card-icon"><i class="bi <?= e($icon) ?>"></i></div>
        </div>

        <div class="record-info-grid">
            <?php foreach ($fields as [$label, $fieldIcon, $value, $full]): ?>
                <div class="record-info-item"<?= $full ? ' style="grid-column: 1 / -1;"' : '' ?>>
                    <div class="record-info-label"><i class="bi <?= e($fieldIcon) ?>"></i> <?= e($label) ?></div>
                    <div class="record-info-value"><?= $show($value) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endforeach; ?>

<!-- =========================================================
     DOCUMENTS
========================================================= -->
<div class="record-info-card mt-4">
    <div class="record-card-header">
        <div>
            <h5 class="fw-bold mb-1">Documents</h5>
            <p class="text-muted small mb-0">Upload and manage student documents.</p>
        </div>
        <div class="record-card-icon"><i class="bi bi-folder"></i></div>
    </div>

    <form method="POST" enctype="multipart/form-data" class="record-upload-form">
        <div class="record-file-input">
            <input type="file" name="document" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp" required>
            <div class="form-text">PDF, DOC, DOCX, JPG, PNG, or WEBP. Maximum 10 MB.</div>
        </div>
        <button type="submit" name="upload_document" value="1" class="btn btn-primary record-upload-btn">
            <i class="bi bi-upload me-1"></i> Upload Document
        </button>
    </form>

    <div class="record-documents-table table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Document</th><th>Uploaded</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                <?php if (!empty($docs)): ?>
                    <?php foreach ($docs as $d): ?>
                        <tr>
                            <td>
                                <div class="record-document-name">
                                    <div class="record-document-icon"><i class="bi bi-file-earmark-text"></i></div>
                                    <span><?= e($d['document_name'] ?? 'Document') ?></span>
                                </div>
                            </td>
                            <td><?= $show($d['uploaded_at'] ?? '') ?></td>
                            <td class="text-end">
                                <div class="record-document-actions">
                                    <a href="<?= e($d['file_path'] ?? '#') ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="View Document">
                                        <i class="bi bi-eye"></i> <span>View</span>
                                    </a>
                                    <a href="delete_document.php?id=<?= (int) $d['id'] ?>&csrf_token=<?= urlencode(\App\Core\Csrf::token()) ?>&return=<?= urlencode('student_view.php?id=' . $id) ?>"
                                       class="btn btn-sm btn-outline-danger" data-confirm="Delete this document?" title="Delete Document">
                                        <i class="bi bi-trash"></i> <span>Delete</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3">
                            <div class="record-empty-documents text-center">
                                <div class="record-empty-icon"><i class="bi bi-folder2-open"></i></div>
                                <h6 class="fw-bold mb-1">No documents uploaded</h6>
                                <p class="text-muted small mb-0">Student documents will appear here.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include BASE_PATH . '/views/layouts/footer.php'; ?>
