<?php
/**
 * Partial: table rows for one "Recently added records" tab.
 *
 * @var array  $rows      rows from DashboardRepository::recentPeople()
 * @var string $emptyText message when there are no rows
 */
?>
<?php if (!$rows): ?>
    <tr><td colspan="4" class="sdms-empty"><?= e($emptyText) ?></td></tr>
<?php else: ?>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td>
                <div class="sdms-person">
                    <span class="sdms-avatar"><?= e(mb_strtoupper(mb_substr($r['full_name'] !== '' ? $r['full_name'] : 'U', 0, 1))) ?></span>
                    <?= e($r['full_name']) ?>
                </div>
            </td>
            <td><span class="sdms-pill"><?= e($r['record_id']) ?></span></td>
            <td class="sdms-muted"><?= e($r['activity_date']) ?></td>
            <td class="sdms-muted"><?= e($r['action_by']) ?></td>
        </tr>
    <?php endforeach; ?>
<?php endif; ?>
