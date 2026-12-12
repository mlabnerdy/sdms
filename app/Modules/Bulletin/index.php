<?php
/**
 * Module : Bulletin
 * File   : app/Modules/Bulletin/index.php
 * Purpose: List page (search, filters, table)
 * URL    : bulletin_board.php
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

$pageTitle = 'Bulletin Board';
$search = trim((string)($_GET['q'] ?? ''));

$sql = "SELECT a.id, a.title, a.description, a.image_path, a.image_alt, a.category, a.is_featured, a.publish_date,
               a.calendar_event_id, e.event_date, e.start_time, e.end_time, e.location
        FROM bulletin_announcements a
        LEFT JOIN calendar_events e ON e.id = a.calendar_event_id
        WHERE a.status = 'Published'
          AND (a.publish_date IS NULL OR a.publish_date <= NOW())";
$params = [];

if ($search !== '') {
    $sql .= " AND (a.title LIKE :title_search OR a.description LIKE :description_search OR a.category LIKE :category_search)";
    $like = '%' . $search . '%';
    $params = [':title_search' => $like, ':description_search' => $like, ':category_search' => $like];
}

// Optional category filter (chips above the list)
$category = trim((string) ($_GET['category'] ?? ''));
if ($category !== '') {
    $sql .= " AND a.category = :category";
    $params[':category'] = $category;
}
$sql .= " ORDER BY a.is_featured DESC, COALESCE(a.publish_date, a.created_at) DESC, a.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$announcements = $stmt->fetchAll();

// Categories that currently have published announcements (for the filter chips)
$categories = $pdo->query(
    "SELECT DISTINCT category FROM bulletin_announcements
      WHERE status = 'Published' AND category <> ''
        AND (publish_date IS NULL OR publish_date <= NOW())
      ORDER BY category"
)->fetchAll(PDO::FETCH_COLUMN);
$featured = null;
foreach ($announcements as $item) {
    if ((int)$item['is_featured'] === 1) {
        $featured = $item;
        break;
    }
}
$pageStylesheets = ['assets/css/bulletin.css'];
require_once BASE_PATH . '/views/layouts/header.php';
?>
<div class="ui-page bb-page">

    <header class="ui-page-head">
        <div>
            <p class="ui-eyebrow">School Data Management System</p>
            <h1 class="ui-title">Bulletin Board</h1>
            <p class="ui-subtitle">Announcements, notices, and important school updates.</p>
        </div>
        <?php if (bulletin_is_admin()): ?>
            <a class="btn btn-primary" href="bulletin_manage.php"><i class="bi bi-gear"></i> Manage announcements</a>
        <?php endif; ?>
    </header>

    <!-- ===== Search + category filters ===== -->
    <div class="bb-toolbar">
        <form class="bb-search" method="get" action="bulletin_board.php" role="search">
            <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
            <label class="visually-hidden" for="q">Search announcements</label>
            <input id="q" class="form-control" type="search" name="q" placeholder="Search announcements" value="<?= e($search) ?>">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Search</button>
        </form>

        <?php if ($categories): ?>
            <nav class="bb-chips" aria-label="Filter by category">
                <a class="bb-chip<?= $category === '' ? ' is-active' : '' ?>" href="bulletin_board.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>">All</a>
                <?php foreach ($categories as $cat): ?>
                    <a class="bb-chip<?= $category === $cat ? ' is-active' : '' ?>"
                       href="bulletin_board.php?category=<?= urlencode($cat) ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"><?= e($cat) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>

    <!-- ===== Pinned announcement ===== -->
    <?php if ($featured): ?>
        <article class="bb-spotlight">
            <div class="bb-spotlight-copy">
                <span class="bb-spotlight-label">Pinned<?= $featured['category'] ? ' · ' . e($featured['category']) : '' ?></span>
                <h2><?= e($featured['title']) ?></h2>
                <p><?= e(mb_strimwidth((string) $featured['description'], 0, 260, '…', 'UTF-8')) ?></p>
                <a class="bb-spotlight-link" href="bulletin_view.php?id=<?= (int) $featured['id'] ?>">Read announcement <span aria-hidden="true">→</span></a>
            </div>
            <div class="bb-spotlight-media">
                <?php if (!empty($featured['image_path'])): ?>
                    <img src="<?= e($featured['image_path']) ?>" alt="<?= e($featured['image_alt'] ?: $featured['title']) ?>">
                <?php endif; ?>
            </div>
        </article>
    <?php endif; ?>

    <!-- ===== All announcements ===== -->
    <section>
        <div class="bb-section-head">
            <div>
                <h2>Latest announcements</h2>
                <p class="bb-count"><?= count($announcements) ?> published announcement<?= count($announcements) === 1 ? '' : 's' ?></p>
            </div>
        </div>

        <?php if (!$announcements): ?>
            <div class="bb-empty mt-3">
                <i class="bi bi-megaphone"></i>
                <h3>No announcements found</h3>
                <p><?= ($search !== '' || $category !== '') ? 'Try another search or category.' : 'Published announcements will appear here.' ?></p>
            </div>
        <?php else: ?>
            <div class="bb-grid mt-3">
                <?php foreach ($announcements as $item): ?>
                    <article class="bb-card">
                        <a class="bb-card-media" href="bulletin_view.php?id=<?= (int) $item['id'] ?>" tabindex="-1" aria-hidden="true">
                            <?php if (!empty($item['image_path'])): ?>
                                <img src="<?= e($item['image_path']) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <span class="bb-noimg"><i class="bi <?= !empty($item['calendar_event_id']) ? 'bi-calendar-event' : 'bi-image' ?>"></i></span>
                            <?php endif; ?>
                            <?php if ((int) $item['is_featured'] === 1): ?><span class="bb-pin"><i class="bi bi-pin-angle-fill"></i> Pinned</span><?php endif; ?>
                        </a>
                        <div class="bb-card-body">
                            <div class="bb-meta">
                                <span class="ui-pill"><?= e($item['category']) ?></span>
                                <span><?= $item['publish_date'] ? e(date('M d, Y', strtotime($item['publish_date']))) : 'Published' ?></span>
                            </div>
                            <h3><a href="bulletin_view.php?id=<?= (int) $item['id'] ?>"><?= e($item['title']) ?></a></h3>
                            <?php if ($eventMeta = bulletin_event_meta($item)): ?>
                                <div class="bb-eventline"><i class="bi bi-calendar-event"></i> <?= e($eventMeta) ?></div>
                            <?php endif; ?>
                            <p><?= e(mb_strimwidth((string) $item['description'], 0, 130, '…', 'UTF-8')) ?></p>
                            <a class="bb-more" href="bulletin_view.php?id=<?= (int) $item['id'] ?>">Read more →</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</div>
<?php require_once BASE_PATH . '/views/layouts/footer.php'; ?>
