<?php
/**
 * Partial: one board card (Information / Transparency).
 *
 * @var string $title     card heading
 * @var string $subtitle  e.g. "3 published · 1 with documents"
 * @var string $href      "View all" target
 * @var array  $items     rows from DashboardRepository::recentPosts()
 * @var string $emptyText message when there are no posts
 */
?>
<section class="sdms-card">
    <div class="sdms-card-head">
        <div>
            <h2 class="sdms-card-title"><?= e($title) ?></h2>
            <p class="sdms-muted sdms-small"><?= e($subtitle) ?></p>
        </div>
        <a class="sdms-link" href="<?= e($href) ?>">View all</a>
    </div>

    <?php if (!$items): ?>
        <p class="sdms-empty"><?= e($emptyText) ?></p>
    <?php else: ?>
        <ul class="sdms-feed">
            <?php foreach ($items as $r): ?>
                <li>
                    <div class="sdms-feed-main">
                        <div class="sdms-feed-title"><?= e($r['title']) ?></div>
                        <div class="sdms-muted sdms-small">
                            <?= e(!empty($r['category']) ? $r['category'] : 'General') ?>
                            &middot; <?= e($r['activity_date']) ?>
                        </div>
                    </div>
                    <span class="sdms-muted sdms-small"><?= e($r['action_by']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
