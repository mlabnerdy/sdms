<?php
/**
 * Module : Bulletin
 * File   : app/Modules/Bulletin/manage.php
 * Purpose: Management list (admin tools)
 * URL    : bulletin_manage.php
 * Roles  : Administrator
 *
 * Status : page script - request handling and HTML still live in one file.
 *          Bootstrapping (session, CSRF, role check, $pdo, e(), redirect())
 *          is done for it by app/bootstrap.php and routes/web.php, so the
 *          script contains no security plumbing of its own.
 *          Planned: split into Controller + Repository + View (docs/ROADMAP.md).
 */
require_once __DIR__ . '/helpers.php';
bulletin_require_admin();

$stmt = $pdo->query("SELECT a.id, a.title, a.category, a.status, a.is_featured, a.publish_date, a.created_at, a.image_path,
                            a.calendar_event_id, e.event_date
                     FROM bulletin_announcements a
                     LEFT JOIN calendar_events e ON e.id = a.calendar_event_id
                     ORDER BY a.created_at DESC, a.id DESC");
$items = $stmt->fetchAll();
$flash = bulletin_get_flash();
$pageTitle = 'Manage Bulletin Board';
$pageStylesheets = ['assets/css/bulletin.css'];
require_once BASE_PATH . '/views/layouts/header.php';
?>
<?php
// Numbers for the summary cards
$countPublished = count(array_filter($items, static fn ($i) => $i['status'] === 'Published'));
$countDrafts    = count($items) - $countPublished;
$countPinned    = count(array_filter($items, static fn ($i) => (int) $i['is_featured'] === 1));
?>
<div class="ui-page bb-page">

    <header class="ui-page-head">
        <div>
            <p class="ui-eyebrow">Administrator workspace</p>
            <h1 class="ui-title">Manage Bulletin Board</h1>
            <p class="ui-subtitle">Create announcements and control what appears on the public board.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-secondary" href="bulletin_board.php"><i class="bi bi-eye"></i> View board</a>
            <a class="btn btn-primary" href="bulletin_form.php"><i class="bi bi-plus-lg"></i> New announcement</a>
        </div>
    </header>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <div class="bb-stats">
        <div class="ui-card bb-stat"><span>Total</span><strong><?= count($items) ?></strong></div>
        <div class="ui-card bb-stat"><span>Published</span><strong><?= $countPublished ?></strong></div>
        <div class="ui-card bb-stat"><span>Drafts</span><strong><?= $countDrafts ?></strong></div>
        <div class="ui-card bb-stat"><span>Pinned</span><strong><?= $countPinned ?></strong></div>
    </div>

    <section class="ui-card">
        <div class="bb-table-head">
            <h2>Announcements</h2>
            <input id="tableSearch" class="form-control" type="search" placeholder="Filter by title or category" aria-label="Filter announcements">
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0" id="announcementTable">
                <thead>
                    <tr><th>Title</th><th>Category</th><th>Status</th><th>Publication date</th><th>Pinned</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <div class="bb-title-cell">
                                <?php if (!empty($item['image_path'])): ?><img class="bb-thumb" src="<?= e($item['image_path']) ?>" alt="" loading="lazy"><?php endif; ?>
                                <span><?= e($item['title']) ?><?php if (!empty($item['calendar_event_id'])): ?> <span class="ui-pill" title="Created from the Calendar"><i class="bi bi-calendar-event"></i> Calendar event</span><?php endif; ?></span>
                            </div>
                        </td>
                        <td><?= e($item['category']) ?></td>
                        <td><span class="badge <?= $item['status'] === 'Published' ? 'bg-success' : 'bg-warning' ?>"><?= e($item['status']) ?></span></td>
                        <td><?= $item['publish_date'] ? e(date('M d, Y g:i A', strtotime($item['publish_date']))) : '—' ?></td>
                        <td><?= (int) $item['is_featured'] === 1 ? '<i class="bi bi-pin-angle-fill bb-star" title="Pinned"></i>' : '<span class="text-muted">—</span>' ?></td>
                        <td>
                            <div class="bb-actions">
                                <?php if (!empty($item['calendar_event_id'])): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="calendar.php?month=<?= e(substr((string) $item['event_date'], 0, 7)) ?>&amp;edit=<?= (int) $item['calendar_event_id'] ?>#event-form"><i class="bi bi-calendar-event"></i> Edit in Calendar</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="bulletin_view.php?id=<?= (int) $item['id'] ?>"><i class="bi bi-eye"></i> Preview</a>
                                <?php else: ?>
                                    <a class="btn btn-sm btn-outline-primary" href="bulletin_form.php?id=<?= (int) $item['id'] ?>"><i class="bi bi-pencil"></i> Edit</a>
                                    <?php if ($item['status'] === 'Published'): ?>
                                        <a class="btn btn-sm btn-outline-secondary" href="bulletin_view.php?id=<?= (int) $item['id'] ?>"><i class="bi bi-eye"></i> Preview</a>
                                    <?php endif; ?>
                                    <form method="post" action="bulletin_delete.php" onsubmit="return confirm('Delete this announcement permanently? This also removes its uploaded image.');">
                                        <input type="hidden" name="csrf_token" value="<?= e(bulletin_csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i> Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$items): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">No announcements yet. Create your first announcement.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
/* Live filter for the table above */
document.getElementById('tableSearch').addEventListener('input', function () {
    var query = this.value.toLowerCase();
    document.querySelectorAll('#announcementTable tbody tr').forEach(function (row) {
        row.hidden = !row.innerText.toLowerCase().includes(query);
    });
});
</script>
<?php require_once BASE_PATH . '/views/layouts/footer.php'; ?>
