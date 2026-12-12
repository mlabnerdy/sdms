<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * ProfileNameSync - keeps a person's name identical in every place it is stored.
 *
 * A teacher or staff member can have BOTH
 *   - a profile row  (teachers / staff)   edited by administrators in the People pages, and
 *   - a login account (users)             shown in the menu and on "My Account",
 * linked by teachers.user_id / staff.user_id. The name was stored in both rows and could
 * drift apart: the profile was updated, the login kept showing the old name.
 *
 * Rule: whichever row is edited, the other rows are updated in the SAME database
 * transaction (call these inside the caller's transaction; they never start one).
 */
final class ProfileNameSync
{
    /** Profile tables that can be linked to a login account. */
    private const PROFILE_TABLES = ['teachers', 'staff'];

    /** A teacher/staff profile was saved -> copy its name to the linked login account. */
    public static function profileToUser(PDO $pdo, string $table, int $profileId): void
    {
        self::assertTable($table);

        $stmt = $pdo->prepare("SELECT user_id, first_name, middle_name, last_name FROM {$table} WHERE id = ?");
        $stmt->execute([$profileId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || empty($row['user_id'])) {
            return; // no login account linked to this profile
        }

        $pdo->prepare('UPDATE users SET first_name = ?, middle_name = ?, last_name = ? WHERE id = ?')
            ->execute([$row['first_name'], $row['middle_name'], $row['last_name'], (int) $row['user_id']]);
    }

    /** A login account was saved -> copy its name to the teacher and staff profiles linked to it. */
    public static function userToProfiles(PDO $pdo, int $userId): void
    {
        $stmt = $pdo->prepare('SELECT first_name, middle_name, last_name FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $name = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$name) {
            return;
        }

        foreach (self::PROFILE_TABLES as $table) {
            $pdo->prepare("UPDATE {$table} SET first_name = ?, middle_name = ?, last_name = ? WHERE user_id = ?")
                ->execute([$name['first_name'], $name['middle_name'], $name['last_name'], $userId]);
        }
    }

    private static function assertTable(string $table): void
    {
        if (!in_array($table, self::PROFILE_TABLES, true)) {
            throw new \InvalidArgumentException("Unknown profile table: $table");
        }
    }
}
