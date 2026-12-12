<?php
/**
 * Module : Bulletin
 * File   : app/Modules/Bulletin/view.php
 * Purpose: Detail page (profile, documents)
 * URL    : bulletin_view.php
 * Roles  : any logged-in user
 *
 * Status : page script - request handling and HTML still live in one file.
 *          Bootstrapping (session, CSRF, role check, $pdo, e(), redirect())
 *          is done for it by app/bootstrap.php and routes/web.php, so the
 *          script contains no security plumbing of its own.
 *          Planned: split into Controller + Repository + View (docs/ROADMAP.md).
 */
require_once __DIR__ . '/helpers.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Announcement not found.');
}

$sql = "SELECT a.id, a.title, a.description, a.image_path, a.image_alt, a.category, a.status, a.publish_date,
               a.calendar_event_id, e.event_date, e.start_time, e.end_time, e.location
        FROM bulletin_announcements a
        LEFT JOIN calendar_events e ON e.id = a.calendar_event_id
        WHERE a.id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);
$announcement = $stmt->fetch();

$canViewDraft = bulletin_is_admin();
if (!$announcement ||
    ($announcement['status'] !== 'Published' && !$canViewDraft) ||
    ($announcement['status'] === 'Published' && $announcement['publish_date'] !== null
        && strtotime($announcement['publish_date']) > time() && !$canViewDraft)) {
    http_response_code(404);
    exit('Announcement not found.');
}
$pageStylesheets = ['assets/css/bulletin.css'];

// A few other announcements to keep readers on the board
$more = $pdo->prepare(
    "SELECT id, title, category, image_path, publish_date
       FROM bulletin_announcements
      WHERE status = 'Published' AND id <> :id
        AND (publish_date IS NULL OR publish_date <= NOW())
      ORDER BY COALESCE(publish_date, created_at) DESC, id DESC
      LIMIT 3"
);
$more->execute([':id' => $id]);
$moreItems = $more->fetchAll();
require_once BASE_PATH . '/views/layouts/header.php';
?>
<div class="ui-page bb-page">

    <div class="bb-toprow">
        <a class="btn btn-outline-secondary" href="bulletin_board.php"><i class="bi bi-arrow-left"></i> Back to Bulletin Board</a>
        <?php if (bulletin_is_admin()): ?>
            <?php if (!empty($announcement['calendar_event_id'])): ?>
                <a class="btn btn-primary" href="calendar.php?month=<?= e(substr((string) $announcement['event_date'], 0, 7)) ?>&amp;edit=<?= (int) $announcement['calendar_event_id'] ?>#event-form"><i class="bi bi-pencil"></i> Edit in Calendar</a>
            <?php else: ?>
                <a class="btn btn-primary" href="bulletin_form.php?id=<?= (int) $announcement['id'] ?>"><i class="bi bi-pencil"></i> Edit</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if ($announcement['status'] !== 'Published'): ?>
        <div class="bb-draft"><i class="bi bi-eye-slash me-1"></i> Draft preview — only the Administrator can see this announcement.</div>
    <?php endif; ?>

    <article class="ui-card bb-article">
        <?php if (!empty($announcement['image_path'])): ?>
            <div class="bb-article-media">
                <img src="<?= e($announcement['image_path']) ?>" alt="<?= e($announcement['image_alt'] ?: $announcement['title']) ?>">
            </div>
        <?php endif; ?>

        <div class="bb-article-body">
            <div class="bb-meta">
                <span class="ui-pill"><?= e($announcement['category']) ?></span>
                <span><?= $announcement['publish_date'] ? e(date('F d, Y', strtotime($announcement['publish_date']))) : 'Announcement' ?></span>
            </div>
            <h1><?= e($announcement['title']) ?></h1>
            <?php if ($eventMeta = bulletin_event_meta($announcement)): ?>
                <div class="bb-eventbox"><i class="bi bi-calendar-event"></i>
                    <div><strong>Scheduled event</strong><span><?= e($eventMeta) ?></span></div>
                    <a class="btn btn-sm btn-outline-primary" href="calendar.php?month=<?= e(substr((string) $announcement['event_date'], 0, 7)) ?>#event-<?= (int) $announcement['calendar_event_id'] ?>">View in Calendar</a>
                </div>
            <?php endif; ?>
            <div class="bb-text"><?= nl2br(e($announcement['description'])) ?></div>
        </div>
    </article>

    <?php if ($moreItems): ?>
        <section>
            <div class="bb-section-head"><h2>More announcements</h2></div>
            <div class="bb-grid mt-3">
                <?php foreach ($moreItems as $item): ?>
                    <article class="bb-card">
                        <a class="bb-card-media" href="bulletin_view.php?id=<?= (int) $item['id'] ?>" tabindex="-1" aria-hidden="true">
                            <?php if (!empty($item['image_path'])): ?>
                                <img src="<?= e($item['image_path']) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <span class="bb-noimg"><i class="bi bi-image"></i></span>
                            <?php endif; ?>
                        </a>
                        <div class="bb-card-body">
                            <div class="bb-meta">
                                <span class="ui-pill"><?= e($item['category']) ?></span>
                                <span><?= $item['publish_date'] ? e(date('M d, Y', strtotime($item['publish_date']))) : 'Published' ?></span>
                            </div>
                            <h3><a href="bulletin_view.php?id=<?= (int) $item['id'] ?>"><?= e($item['title']) ?></a></h3>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

</div>
<?php require_once BASE_PATH . '/views/layouts/footer.php'; ?>
