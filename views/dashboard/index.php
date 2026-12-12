<?php
/**
 * Dashboard page (rendered by App\Controllers\DashboardController::index).
 *
 * Layout: header (views/layouts) -> page heading -> statistic cards ->
 *         tabbed "Recently added records" -> two board cards -> footer.
 * Styles: public/assets/dashboard.css (classes prefixed "sdms-").
 *
 * @var array $totals          counts for the stat cards
 * @var bool  $canSeeTeachers, $canSeeStaff, $canSeeBoards
 * @var array $recentStudents, $recentTeachers, $recentStaff
 * @var array $information, $transparency   board counts
 * @var array $recentInformation, $recentTransparency
 */

include BASE_PATH . '/views/layouts/header.php';

/*
 * Header button colours. The text colour is chosen from the button colour
 * (white on dark, dark on light) and written inline so no other stylesheet
 * can make the label the same colour as the button.
 */
$btnBg  = (string) ($sdmsGlobalTheme['button_color'] ?? '#0d6efd');
$hex    = ltrim($btnBg, '#');
$btnFg  = '#ffffff';
if (preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
    $luma  = (0.299 * hexdec(substr($hex, 0, 2)) + 0.587 * hexdec(substr($hex, 2, 2)) + 0.114 * hexdec(substr($hex, 4, 2))) / 255;
    $btnFg = $luma > 0.6 ? '#111827' : '#ffffff';
}

$plural = static fn (int $n): string => $n . ' with document' . ($n === 1 ? '' : 's');
?>

<div class="sdms-dashboard">

    <!-- ===== Page heading + shortcut that follows the active tab ===== -->
    <header class="sdms-page-head">
        <div>
            <h1 class="sdms-page-title">Dashboard</h1>
            <p class="sdms-muted">Welcome back, <?= e($_SESSION['full_name'] ?? 'User') ?>.</p>
        </div>

        <a class="sdms-dash-btn" id="recordsAction" href="students.php"
           style="background: <?= e($btnBg) ?> !important; color: <?= e($btnFg) ?> !important; border: 0 !important;">
            <i class="bi bi-mortarboard" id="recordsActionIcon" style="color: inherit !important;"></i>
            <span id="recordsActionLabel" style="color: inherit !important;">Manage students</span>
        </a>
    </header>

    <!-- ===== Statistic cards (role-aware) ===== -->
    <div class="sdms-stats">
        <a class="sdms-card sdms-stat" href="students.php">
            <div>
                <div class="sdms-stat-label">Students</div>
                <div class="sdms-stat-number"><?= e($totals['students']) ?></div>
                <div class="sdms-stat-sub">Registered students</div>
            </div>
            <span class="sdms-stat-icon"><i class="bi bi-mortarboard"></i></span>
        </a>

        <?php if ($canSeeTeachers): ?>
            <a class="sdms-card sdms-stat" href="teachers.php">
                <div>
                    <div class="sdms-stat-label">Teachers</div>
                    <div class="sdms-stat-number"><?= e($totals['teachers']) ?></div>
                    <div class="sdms-stat-sub">Registered teachers</div>
                </div>
                <span class="sdms-stat-icon"><i class="bi bi-person-workspace"></i></span>
            </a>
        <?php endif; ?>

        <?php if ($canSeeStaff): ?>
            <a class="sdms-card sdms-stat" href="staff.php">
                <div>
                    <div class="sdms-stat-label">Staff</div>
                    <div class="sdms-stat-number"><?= e($totals['staff']) ?></div>
                    <div class="sdms-stat-sub">Registered staff</div>
                </div>
                <span class="sdms-stat-icon"><i class="bi bi-person-badge"></i></span>
            </a>

            <div class="sdms-card sdms-stat">
                <div>
                    <div class="sdms-stat-label">Documents</div>
                    <div class="sdms-stat-number"><?= e($totals['documents']) ?></div>
                    <div class="sdms-stat-sub">Stored documents</div>
                </div>
                <span class="sdms-stat-icon"><i class="bi bi-file-earmark-text"></i></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- ===== Recently added records (tabs: Students / Teachers / Staff) ===== -->
    <section class="sdms-card">
        <div class="sdms-card-head">
            <div>
                <h2 class="sdms-card-title">Recently added records</h2>
                <p class="sdms-muted sdms-small">Latest activity across people records</p>
            </div>

            <ul class="nav sdms-tabs" id="recordTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tab-students" data-bs-toggle="pill" data-bs-target="#pane-students"
                            data-href="students.php" data-label="Manage students" data-icon="bi-mortarboard"
                            type="button" role="tab" aria-controls="pane-students" aria-selected="true">Students</button>
                </li>
                <?php if ($canSeeTeachers): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-teachers" data-bs-toggle="pill" data-bs-target="#pane-teachers"
                                data-href="teachers.php" data-label="Manage teachers" data-icon="bi-person-workspace"
                                type="button" role="tab" aria-controls="pane-teachers" aria-selected="false">Teachers</button>
                    </li>
                <?php endif; ?>
                <?php if ($canSeeStaff): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-staff" data-bs-toggle="pill" data-bs-target="#pane-staff"
                                data-href="staff.php" data-label="Manage staff" data-icon="bi-person-badge"
                                type="button" role="tab" aria-controls="pane-staff" aria-selected="false">Staff</button>
                    </li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="tab-content">
            <?php
            // One tab pane per visible record type: [id, heading of the ID column, rows, empty message]
            $panes = [['students', 'LRN', $recentStudents, 'No student records yet.']];
            if ($canSeeTeachers) { $panes[] = ['teachers', 'Employee No.', $recentTeachers, 'No teacher records yet.']; }
            if ($canSeeStaff)    { $panes[] = ['staff', 'Employee ID', $recentStaff, 'No staff records yet.']; }
            ?>
            <?php foreach ($panes as $i => [$id, $idLabel, $rows, $emptyText]): ?>
                <div class="tab-pane fade<?= $i === 0 ? ' show active' : '' ?>" id="pane-<?= e($id) ?>"
                     role="tabpanel" aria-labelledby="tab-<?= e($id) ?>" tabindex="0">
                    <div class="table-responsive">
                        <table class="table sdms-table">
                            <thead>
                                <tr><th>Name</th><th><?= e($idLabel) ?></th><th>Date</th><th>Created / Updated by</th></tr>
                            </thead>
                            <tbody><?php include BASE_PATH . '/views/dashboard/_records_rows.php'; ?></tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ===== Boards ===== -->
    <?php if ($canSeeBoards): ?>
        <div class="sdms-two">
            <?php
            $title = 'Information Board';
            $subtitle = $information['published'] . ' published · ' . $plural($information['with_documents']);
            $href = 'information.php';
            $items = $recentInformation;
            $emptyText = 'No published information yet.';
            include BASE_PATH . '/views/dashboard/_board_card.php';

            $title = 'Transparency Board';
            $subtitle = $transparency['published'] . ' published · ' . $plural($transparency['with_documents']);
            $href = 'transparency.php';
            $items = $recentTransparency;
            $emptyText = 'No published transparency records yet.';
            include BASE_PATH . '/views/dashboard/_board_card.php';
            ?>
        </div>
    <?php endif; ?>

</div>

<script>
/* The shortcut button in the page heading follows whichever tab is active. */
document.addEventListener('DOMContentLoaded', function () {
    var action = document.getElementById('recordsAction');
    var label  = document.getElementById('recordsActionLabel');
    var icon   = document.getElementById('recordsActionIcon');
    if (!action || !label || !icon) { return; }

    document.querySelectorAll('#recordTabs [data-bs-toggle="pill"]').forEach(function (tab) {
        tab.addEventListener('shown.bs.tab', function () {
            action.setAttribute('href', tab.dataset.href);
            label.textContent = tab.dataset.label;
            icon.className = 'bi ' + tab.dataset.icon;
        });
    });
});
</script>

<?php include BASE_PATH . '/views/layouts/footer.php'; ?>
