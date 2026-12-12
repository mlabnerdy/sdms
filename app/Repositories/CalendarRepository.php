<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Logger;

/**
 * CalendarRepository - calendar events AND their Bulletin Board posts.
 *
 * Every Calendar event is posted to the Bulletin Board automatically:
 *   create  -> event row + Bulletin post       (one transaction)
 *   update  -> event row + the same post       (one transaction)
 *   delete  -> the post and the event          (one transaction)
 *
 * The post carries bulletin_announcements.calendar_event_id (UNIQUE, with a
 * foreign key ON DELETE CASCADE), so even a direct delete of an event in the
 * database can never leave an orphan post behind.
 *
 * Only title, details and category are copied to the post. The date, time and
 * place are read from the event whenever the post is shown, so they cannot
 * become outdated.
 */
final class CalendarRepository
{
    public const CATEGORIES = ['Notice', 'Event', 'Academics', 'Community'];

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM calendar_events WHERE id = ?', [$id]);
    }

    /**
     * Create an event and post it to the Bulletin Board.
     *
     * @param array{title:string,description:?string,event_date:string,start_time:?string,end_time:?string,location:?string,category:string} $event
     * @return int the new event id
     */
    public static function create(array $event, int $userId): int
    {
        return self::inTransaction(static function () use ($event, $userId): int {
            Database::execute(
                'INSERT INTO calendar_events (title, description, event_date, start_time, end_time, location, category, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $event['title'], $event['description'], $event['event_date'], $event['start_time'],
                    $event['end_time'], $event['location'], $event['category'], $userId,
                ]
            );

            $id = (int) Database::pdo()->lastInsertId();
            self::postToBulletin($id, $event, $userId);

            return $id;
        });
    }

    /** Update an event and the Bulletin post that belongs to it. */
    public static function update(int $id, array $event): void
    {
        self::inTransaction(static function () use ($id, $event): void {
            Database::execute(
                'UPDATE calendar_events
                    SET title = ?, description = ?, event_date = ?, start_time = ?, end_time = ?, location = ?, category = ?
                  WHERE id = ?',
                [
                    $event['title'], $event['description'], $event['event_date'], $event['start_time'],
                    $event['end_time'], $event['location'], $event['category'], $id,
                ]
            );

            $row = self::find($id);
            // Upsert: also repairs an event that (for any reason) has no post yet
            self::postToBulletin($id, $event, (int) ($row['created_by'] ?? 0));
        });
    }

    /** Delete an event together with its Bulletin post. */
    public static function delete(int $id): void
    {
        self::inTransaction(static function () use ($id): void {
            Database::execute('DELETE FROM bulletin_announcements WHERE calendar_event_id = ?', [$id]);
            Database::execute('DELETE FROM calendar_events WHERE id = ?', [$id]);
        });
    }

    // ------------------------------------------------------------------

    /**
     * Insert the Bulletin post for an event, or refresh it when it already exists
     * (calendar_event_id is UNIQUE, so there is never more than one).
     */
    private static function postToBulletin(int $eventId, array $event, int $userId): void
    {
        Database::execute(
            "INSERT INTO bulletin_announcements
                    (title, description, image_path, image_alt, category, status, is_featured, publish_date, created_by, calendar_event_id)
             VALUES (?, ?, '', NULL, ?, 'Published', 0, NOW(), ?, ?)
             ON DUPLICATE KEY UPDATE
                    title = VALUES(title), description = VALUES(description), category = VALUES(category)",
            [$event['title'], (string) ($event['description'] ?? ''), $event['category'], $userId, $eventId]
        );
    }

    /** Run $work in a transaction; roll back and re-throw on any error. */
    private static function inTransaction(callable $work): mixed
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            $result = $work();
            $pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Calendar / Bulletin sync failed', ['reason' => $e->getMessage()]);
            throw $e;
        }
    }
}
