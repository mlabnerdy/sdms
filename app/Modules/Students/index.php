<?php
/**
 * Module : Students
 * File   : app/Modules/Students/index.php
 * Purpose: Student list - same search bar and table layout as Teachers / Staff
 * URL    : students.php
 * Roles  : any logged-in user
 *
 * Status : page script - request handling and HTML still live in one file.
 *          Bootstrapping (session, CSRF, role check, $pdo, e(), redirect())
 *          is done for it by app/bootstrap.php and routes/web.php, so the
 *          script contains no security plumbing of its own.
 *          Planned: split into Controller + Repository + View (docs/ROADMAP.md).
 */
require_login();

$pageTitle = 'Students';

$role     = $_SESSION['role'] ?? '';
$isAdmin  = strcasecmp($role, 'Administrator') === 0;
$canDelete = $isAdmin || strcasecmp($role, 'Staff') === 0;   // delete_student.php is Administrator + Staff

// ---------------------------------------------------------------------------
// Search: keyword + "search by" + school year
// ---------------------------------------------------------------------------
$q          = trim($_GET['q'] ?? '');
$schoolYear = trim($_GET['school_year'] ?? '');
$searchType = $_GET['search_type'] ?? 'all';

$searchTypes = [
    'all'   => 'Search All',
    'lrn'   => 'LRN',
    'name'  => 'Name',
    'grade' => 'Grade / Section',
];

if (!array_key_exists($searchType, $searchTypes)) {
    $searchType = 'all';
}

// Active school years for the filter
$schoolYears = $pdo
    ->query('SELECT school_year FROM school_years WHERE is_active = 1 ORDER BY school_year DESC')
    ->fetchAll(PDO::FETCH_COLUMN);

// ---------------------------------------------------------------------------
// Build the query (every value is a bound parameter)
// ---------------------------------------------------------------------------
$where  = [];
$params = [];

if ($q !== '') {
    switch ($searchType) {
        case 'lrn':
            $where[] = 'lrn LIKE ?';
            $params[] = "%{$q}%";
            break;
        case 'name':
            $where[] = 'full_name LIKE ?';
            $params[] = "%{$q}%";
            break;
        case 'grade':
            $where[] = 'grade_section LIKE ?';
            $params[] = "%{$q}%";
            break;
        default:
            $where[] = '(lrn LIKE ? OR full_name LIKE ? OR grade_section LIKE ?)';
            array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
    }
}

if ($schoolYear !== '') {
    $where[] = 'school_year = ?';
    $params[] = $schoolYear;
}

$sql = 'SELECT * FROM students';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY full_name ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$filtering = ($q !== '' || $schoolYear !== '');

include BASE_PATH . '/views/layouts/header.php';
?>

<link rel="stylesheet" href="assets/students.css">

<!-- =========================================================
     PAGE HEADER
========================================================= -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Student List</h2>
        <p class="text-muted mb-0">Search, view, and manage student information.</p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <?php if ($isAdmin): ?>
            <a href="school_years.php" class="btn btn-outline-secondary">
                <i class="bi bi-calendar3 me-1"></i> School Years
            </a>
        <?php endif; ?>
        <a href="student_form.php" class="btn btn-primary students-add-btn">
            <i class="bi bi-plus-lg me-1"></i> Add Student
        </a>
    </div>
</div>

<!-- =========================================================
     SEARCH
========================================================= -->
<form method="GET" class="students-search-form mb-4">
    <div class="row g-2 align-items-center">

        <!-- Search by -->
        <div class="col-12 col-md-3 col-lg-2">
            <select name="search_type" class="form-select" aria-label="Search by">
                <?php foreach ($searchTypes as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $searchType === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Keyword -->
        <div class="col-12 col-md-5 col-lg-5">
            <div class="students-search-input">
                <i class="bi bi-search"></i>
                <input type="text" name="q" class="form-control" value="<?= e($q) ?>"
                       placeholder="Enter search keyword..." aria-label="Search students">
            </div>
        </div>

        <!-- School year -->
        <div class="col-12 col-md-4 col-lg-2">
            <select name="school_year" class="form-select" aria-label="School year">
                <option value="">All School Years</option>
                <?php foreach ($schoolYears as $year): ?>
                    <option value="<?= e($year) ?>" <?= $schoolYear === $year ? 'selected' : '' ?>><?= e($year) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Search -->
        <div class="col-6 col-md-6 col-lg-1">
            <button type="submit" class="btn btn-primary w-100 students-search-btn" title="Search">
                <i class="bi bi-search"></i>
                <span class="d-none d-lg-inline ms-1">Search</span>
            </button>
        </div>

        <!-- Reset -->
        <div class="col-6 col-md-6 col-lg-2">
            <a href="students.php" class="btn btn-outline-secondary w-100 students-clear-btn">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
            </a>
        </div>

    </div>
</form>

<!-- =========================================================
     SEARCH STATUS
========================================================= -->
<?php if ($filtering): ?>
    <div class="alert alert-light border mb-4">
        <i class="bi bi-funnel me-1"></i>
        Showing
        <?php if ($q !== ''): ?>
            results for <strong><?= e($q) ?></strong> in <strong><?= e($searchTypes[$searchType]) ?></strong>
        <?php endif; ?>
        <?php if ($schoolYear !== ''): ?>
            <?= $q !== '' ? ' —' : '' ?> school year <strong><?= e($schoolYear) ?></strong>
        <?php endif; ?>
        — <?= count($rows) ?> result<?= count($rows) !== 1 ? 's' : '' ?>
    </div>
<?php endif; ?>

<!-- =========================================================
     STUDENT RECORDS HEADER
========================================================= -->
<div class="students-table-header">
    <div>
        <h5 class="fw-bold mb-1">Student Records</h5>
        <p class="text-muted small mb-0">
            <?= count($rows) ?> student<?= count($rows) !== 1 ? 's' : '' ?> found
        </p>
    </div>

    <div class="students-table-icon"><i class="bi bi-mortarboard"></i></div>
</div>

<!-- =========================================================
     STUDENT TABLE
========================================================= -->
<div class="table-responsive">
    <table class="table students-table align-middle mb-0">
        <thead>
            <tr>
                <th>Student</th>
                <th>LRN</th>
                <th>Contact</th>
                <th>Grade / Section</th>
                <th>School Year</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <!-- Student -->
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <?php if (!empty($r['photo'])): ?>
                                <img src="<?= e($r['photo']) ?>" alt="<?= e($r['full_name']) ?>" class="students-avatar">
                            <?php else: ?>
                                <div class="students-avatar students-avatar-placeholder"><i class="bi bi-person"></i></div>
                            <?php endif; ?>

                            <div>
                                <div class="fw-semibold"><?= e($r['full_name']) ?></div>
                                <small class="text-muted">Student</small>
                            </div>
                        </div>
                    </td>

                    <!-- LRN -->
                    <td>
                        <?php if (!empty($r['lrn'])): ?>
                            <span class="student-id-badge"><?= e($r['lrn']) ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Contact -->
                    <td>
                        <?php if (!empty($r['contact_number'])): ?>
                            <div class="student-contact"><i class="bi bi-telephone me-1"></i><?= e($r['contact_number']) ?></div>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Grade / Section -->
                    <td>
                        <?php if (!empty($r['grade_section'])): ?>
                            <span class="student-grade-badge"><?= e($r['grade_section']) ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- School Year -->
                    <td>
                        <?php if (!empty($r['school_year'])): ?>
                            <span class="student-year-badge"><?= e($r['school_year']) ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Actions -->
                    <td class="text-end">
                        <div class="student-actions">
                            <a href="student_view.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="View Student">
                                <i class="bi bi-eye"></i> <span>View</span>
                            </a>

                            <a href="student_form.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-primary" title="Edit Student">
                                <i class="bi bi-pencil"></i> <span>Edit</span>
                            </a>

                            <?php if ($canDelete): ?>
                                <a href="delete_student.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-danger" data-confirm="Delete this student record?">
                                    <i class="bi bi-trash me-1"></i> Delete
                                </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <!-- ===== Empty state ===== -->
            <tr>
                <td colspan="6">
                    <div class="students-empty-state">
                        <div class="students-empty-icon"><i class="bi bi-mortarboard"></i></div>
                        <h5 class="fw-bold mb-1">No student records found</h5>

                        <?php if ($filtering): ?>
                            <p class="text-muted mb-3">No students matched your search or filter.</p>
                            <a href="students.php" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Search
                            </a>
                        <?php else: ?>
                            <p class="text-muted mb-3">Start by adding your first student record.</p>
                            <a href="student_form.php" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus-lg me-1"></i> Add Student
                            </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include BASE_PATH . '/views/layouts/footer.php'; ?>
