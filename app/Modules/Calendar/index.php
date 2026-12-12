<?php
/**
 * Module : Calendar
 * File   : app/Modules/Calendar/index.php
 * Purpose: Calendar page (events; admins can add/delete)
 * URL    : calendar.php
 * Roles  : any logged-in user
 *
 * Status : page script - request handling and HTML still live in one file.
 *          Bootstrapping (session, CSRF, role check, $pdo, e(), redirect())
 *          is done for it by app/bootstrap.php and routes/web.php, so the
 *          script contains no security plumbing of its own.
 *          Planned: split into Controller + Repository + View (docs/ROADMAP.md).
 */
require_once BASE_PATH . '/app/Modules/Bulletin/helpers.php';
require_login();

$pageTitle = 'Calendar of Events';
$pageStylesheets = ['assets/css/calendar.css'];
$isAdmin = bulletin_is_admin();
$errors = [];
$flash = bulletin_get_flash();

use App\Repositories\CalendarRepository;

// Event being edited (admin only): calendar.php?edit=ID
$editing = null;
if ($isAdmin && isset($_GET['edit'])) {
    $editing = CalendarRepository::find((int) $_GET['edit']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bulletin_require_admin();
    bulletin_verify_csrf();

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $title       = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $date        = trim((string) ($_POST['event_date'] ?? ''));
        $start       = trim((string) ($_POST['start_time'] ?? ''));
        $end         = trim((string) ($_POST['end_time'] ?? ''));
        $location    = trim((string) ($_POST['location'] ?? ''));
        $category    = (string) ($_POST['category'] ?? 'Event');
        $eventId     = (int) ($_POST['event_id'] ?? 0);
        $validDate   = DateTime::createFromFormat('Y-m-d', $date);

        if ($title === '' || mb_strlen($title) > 200) $errors[] = 'Enter an event title (up to 200 characters).';
        if (!$validDate || $validDate->format('Y-m-d') !== $date) $errors[] = 'Choose a valid event date.';
        if (!in_array($category, CalendarRepository::CATEGORIES, true)) $errors[] = 'Choose a valid category.';
        if ($start !== '' && $end !== '' && $end < $start) $errors[] = 'End time must be after start time.';
        if ($action === 'update' && !CalendarRepository::find($eventId)) $errors[] = 'That event no longer exists.';

        if (!$errors) {
            $event = [
                'title' => $title, 'description' => $description ?: null, 'event_date' => $date,
                'start_time' => $start ?: null, 'end_time' => $end ?: null, 'location' => $location ?: null,
                'category' => $category,
            ];

            try {
                if ($action === 'create') {
                    CalendarRepository::create($event, (int) ($_SESSION['user_id'] ?? 0));
                    bulletin_flash('success', 'Calendar event added and posted to the Bulletin Board.');
                } else {
                    CalendarRepository::update($eventId, $event);
                    bulletin_flash('success', 'Calendar event and its Bulletin post updated.');
                }
                redirect('calendar.php?month=' . substr($date, 0, 7));
            } catch (Throwable $e) {
                $errors[] = 'The event could not be saved. Please try again.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['event_id'] ?? 0);

        if ($id > 0) {
            CalendarRepository::delete($id);
            bulletin_flash('success', 'Calendar event and its Bulletin post deleted.');
            redirect('calendar.php');
        }
    }
}

// Values shown in the form: what was just submitted, else the event being edited, else defaults
$formEvent = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : ($editing ?: []);
$field = static fn (string $key, string $default = ''): string => (string) ($formEvent[$key] ?? $default);

$monthInput = (string)($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $monthInput) || !checkdate((int)substr($monthInput,5,2), 1, (int)substr($monthInput,0,4))) $monthInput = date('Y-m');
$monthStart = new DateTimeImmutable($monthInput . '-01');
$monthEnd = $monthStart->modify('last day of this month');
$prev = $monthStart->modify('-1 month')->format('Y-m');
$next = $monthStart->modify('+1 month')->format('Y-m');
$stmt = $pdo->prepare("SELECT e.*, b.id AS post_id FROM calendar_events e LEFT JOIN bulletin_announcements b ON b.calendar_event_id = e.id WHERE e.event_date BETWEEN :start AND :end ORDER BY e.event_date, e.start_time, e.title");
$stmt->execute([':start'=>$monthStart->format('Y-m-d'), ':end'=>$monthEnd->format('Y-m-d')]);
$events = $stmt->fetchAll();
$byDate = [];
foreach ($events as $event) $byDate[$event['event_date']][] = $event;
$calendarStart = $monthStart->modify('Sunday this week');
if ((int)$monthStart->format('w') === 0) $calendarStart = $monthStart;
$calendarEnd = $monthEnd->modify('Saturday this week');
if ((int)$monthEnd->format('w') === 6) $calendarEnd = $monthEnd;
require_once BASE_PATH . '/views/layouts/header.php';
?>
<section class="calendar-shell">
  <div class="calendar-heading">
    <div><p class="calendar-eyebrow">School Data Management System</p><h1>Calendar of Events</h1><p class="calendar-subtitle">School activities, notices, and important dates in one place.</p></div>
    <div class="calendar-actions">
      <a class="calendar-btn calendar-btn-light" href="bulletin_board.php"><i class="bi bi-megaphone"></i> Bulletin Board</a>
      <?php if ($isAdmin): ?><button class="calendar-btn calendar-btn-primary" type="button" onclick="document.getElementById('event-form').scrollIntoView({behavior:'smooth'})"><i class="bi bi-plus-lg"></i> Add event</button><?php endif; ?>
    </div>
  </div>
  <?php if ($flash): ?><div class="calendar-alert success"><?= e($flash['message']) ?></div><?php endif; ?>
  <?php foreach ($errors as $error): ?><div class="calendar-alert error"><?= e($error) ?></div><?php endforeach; ?>
  <div class="calendar-layout">
    <section class="calendar-panel">
      <div class="month-toolbar">
        <div class="month-navigation"><a class="round-arrow" href="calendar.php?month=<?= e($prev) ?>" aria-label="Previous month"><i class="bi bi-chevron-left"></i></a><h2><?= e($monthStart->format('F Y')) ?></h2><a class="round-arrow" href="calendar.php?month=<?= e($next) ?>" aria-label="Next month"><i class="bi bi-chevron-right"></i></a></div>
        <div class="calendar-legend"><span><i class="legend-dot notice"></i>Notice</span><span><i class="legend-dot event"></i>Event</span><span><i class="legend-dot academics"></i>Academics</span><span><i class="legend-dot community"></i>Community</span></div>
      </div>
      <div class="calendar-grid">
        <?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $day): ?><div class="weekday"><?= $day ?></div><?php endforeach; ?>
        <?php
        $gridStart = $monthStart->modify('-' . $monthStart->format('w') . ' days');
        $gridEnd = $monthEnd->modify('+' . (6 - (int)$monthEnd->format('w')) . ' days');
        for ($d=$gridStart; $d <= $gridEnd; $d=$d->modify('+1 day')):
          $key=$d->format('Y-m-d'); $inMonth=$d->format('m')===$monthStart->format('m'); $today=$key===date('Y-m-d');
        ?>
          <div class="calendar-day <?= $inMonth?'':'outside-month' ?> <?= $today?'today':'' ?>">
            <span class="day-number"><?= $d->format('j') ?></span>
            <?php foreach (array_slice($byDate[$key] ?? [],0,2) as $ev): ?><a class="event-chip <?= strtolower(e($ev['category'])) ?>" href="#event-<?= (int)$ev['id'] ?>" title="<?= e($ev['title']) ?>"><?= e($ev['title']) ?></a><?php endforeach; ?>
            <?php if (count($byDate[$key] ?? [])>2): ?><span class="more-events">+<?= count($byDate[$key])-2 ?> more</span><?php endif; ?>
          </div>
        <?php endfor; ?>
      </div>
    </section>
    <aside class="events-panel">
      <div class="selected-event"><span class="selected-label"><?= e($monthStart->format('F Y')) ?></span><h2>School events</h2><p>All scheduled events for this month.</p></div>
      <h3 class="upcoming-title">Events this month</h3>
      <?php if (!$events): ?><div class="calendar-empty"><i class="bi bi-calendar2-week"></i><strong>No events scheduled</strong><span>New school events will appear here.</span></div><?php endif; ?>
      <?php foreach ($events as $ev): ?>
      <article class="event-row" id="event-<?= (int)$ev['id'] ?>">
        <div class="event-date <?= strtolower(e($ev['category'])) ?>"><span><?= e(date('M',strtotime($ev['event_date']))) ?></span><strong><?= e(date('d',strtotime($ev['event_date']))) ?></strong></div>
        <div class="event-details"><h4><?= e($ev['title']) ?></h4><p><?= e($ev['start_time'] ? date('g:i A',strtotime($ev['start_time'])) : 'All day') ?><?= $ev['end_time'] ? ' – '.e(date('g:i A',strtotime($ev['end_time']))) : '' ?><?= $ev['location'] ? ' · '.e($ev['location']) : '' ?></p><?php if ($ev['description']): ?><p class="event-description"><?= e($ev['description']) ?></p><?php endif; ?>
        <?php if (!empty($ev['post_id'])): ?><a class="event-link" href="bulletin_view.php?id=<?= (int)$ev['post_id'] ?>"><i class="bi bi-megaphone"></i> On the Bulletin Board</a><?php endif; ?>
        <?php if ($isAdmin): ?><a class="calendar-btn calendar-btn-light edit-event" href="calendar.php?month=<?= e($monthStart->format('Y-m')) ?>&amp;edit=<?= (int)$ev['id'] ?>#event-form"><i class="bi bi-pencil"></i> Edit</a><form method="post" class="delete-event-form" onsubmit="return confirm('Delete this calendar event?')"><input type="hidden" name="csrf_token" value="<?= e(bulletin_csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>"><button type="submit" class="delete-event">Delete</button></form><?php endif; ?></div>
      </article>
      <?php endforeach; ?>
    </aside>
  </div>
  <?php if ($isAdmin): ?>
  <section class="event-form-panel" id="event-form"><div><p class="calendar-eyebrow">Administrator tools</p><h2><?= $editing ? 'Edit calendar event' : 'Add a calendar event' ?></h2><p class="calendar-subtitle">Every event is also posted on the Bulletin Board and stays in sync when you edit or delete it.</p></div>
  <form method="post" class="event-form"><input type="hidden" name="csrf_token" value="<?= e(bulletin_csrf_token()) ?>"><input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>"><?php if ($editing): ?><input type="hidden" name="event_id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>
    <label>Event title<input name="title" maxlength="200" required value="<?= e($field('title')) ?>"></label>
    <label>Date<input type="date" name="event_date" required value="<?= e($field('event_date', date('Y-m-d'))) ?>"></label>
    <label>Category<select name="category"><?php foreach (CalendarRepository::CATEGORIES as $cat): ?><option <?= $field('category', 'Event') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?></select></label>
    <label>Start time<input type="time" name="start_time" value="<?= e(substr($field('start_time'), 0, 5)) ?>"></label><label>End time<input type="time" name="end_time" value="<?= e(substr($field('end_time'), 0, 5)) ?>"></label>
    <label>Location<input name="location" maxlength="200" placeholder="e.g. School hall" value="<?= e($field('location')) ?>"></label>
    <label class="wide-field">Description<textarea name="description" rows="3" placeholder="Optional event details"><?= e($field('description')) ?></textarea></label>
    <div class="wide-field"><button class="calendar-btn calendar-btn-primary" type="submit"><i class="bi bi-<?= $editing ? 'check2' : 'plus-lg' ?>"></i> <?= $editing ? 'Update event' : 'Save event' ?></button><?php if ($editing): ?> <a class="calendar-btn calendar-btn-light" href="calendar.php">Cancel</a><?php endif; ?></div>
  </form></section>
  <?php endif; ?>
</section>
<?php require_once BASE_PATH . '/views/layouts/footer.php'; ?>
