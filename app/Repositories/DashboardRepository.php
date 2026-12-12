<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * DashboardRepository - every query the dashboard needs, in one place.
 *
 * Table names can never come from user input: they are chosen from the
 * fixed lists below and everything else is bound as a parameter.
 */
final class DashboardRepository
{
    /** Counts shown on the four statistic cards. */
    public function totals(): array
    {
        return [
            'students'  => (int) Database::value('SELECT COUNT(*) FROM students'),
            'teachers'  => (int) Database::value('SELECT COUNT(*) FROM teachers'),
            'staff'     => (int) Database::value('SELECT COUNT(*) FROM staff'),
            'documents' => (int) Database::value('SELECT COUNT(*) FROM documents'),
        ];
    }

    /**
     * Published / with-document counts for a board.
     *
     * @param 'information'|'transparency' $board
     */
    public function boardCounts(string $board): array
    {
        $table = $this->boardTable($board);

        $row = Database::one(
            "SELECT COUNT(*) AS published,
                    SUM((file_name IS NOT NULL AND file_name <> '')
                        OR (file_path IS NOT NULL AND file_path <> '')) AS with_documents
               FROM {$table}
              WHERE status = 'Published'"
        );

        return [
            'published'      => (int) ($row['published'] ?? 0),
            'with_documents' => (int) ($row['with_documents'] ?? 0),
        ];
    }

    /**
     * Latest people records (most recently created or edited first).
     *
     * @param 'students'|'teachers'|'staff' $type
     * @return array<int,array{record_id:string,full_name:string,activity_date:string,action_by:string}>
     */
    public function recentPeople(string $type, int $limit = 5): array
    {
        // [table, column holding the record number]
        $map = [
            'students' => ['students', 'lrn'],
            'teachers' => ['teachers', 'employee_id'],
            'staff'    => ['staff', 'employee_id'],
        ];

        [$table, $idColumn] = $map[$type] ?? throw new \InvalidArgumentException("Unknown record type: $type");

        return Database::all(
            "SELECT r.{$idColumn} AS record_id,
                    r.full_name,
                    CASE WHEN r.updated_at IS NOT NULL AND r.updated_at <> r.created_at
                         THEN r.updated_at ELSE r.created_at END AS activity_date,
                    " . $this->actionBy() . " AS action_by
               FROM {$table} r
          LEFT JOIN users u_created ON u_created.id = r.created_by
          LEFT JOIN users u_updated ON u_updated.id = r.updated_by
           ORDER BY COALESCE(r.updated_at, r.created_at) DESC
              LIMIT ?",
            [$limit]
        );
    }

    /**
     * Latest published posts of a board.
     *
     * @param 'information'|'transparency' $board
     */
    public function recentPosts(string $board, int $limit = 5): array
    {
        $table = $this->boardTable($board);

        return Database::all(
            "SELECT r.id, r.title, r.category,
                    COALESCE(r.date_posted, DATE(r.updated_at), DATE(r.created_at)) AS activity_date,
                    " . $this->actionBy() . " AS action_by
               FROM {$table} r
          LEFT JOIN users u_created ON u_created.id = r.created_by
          LEFT JOIN users u_updated ON u_updated.id = r.updated_by
              WHERE r.status = 'Published'
           ORDER BY COALESCE(r.date_posted, DATE(r.updated_at), DATE(r.created_at)) DESC
              LIMIT ?",
            [$limit]
        );
    }

    /** "Who touched this last": editor first, then creator, then a fallback. */
    private function actionBy(): string
    {
        return "COALESCE(NULLIF(u_updated.full_name, ''), NULLIF(u_updated.role, ''), NULLIF(u_updated.username, ''),
                         NULLIF(u_created.full_name, ''), NULLIF(u_created.role, ''), NULLIF(u_created.username, ''),
                         'Unknown User')";
    }

    private function boardTable(string $board): string
    {
        return match ($board) {
            'information', 'transparency' => $board,
            default => throw new \InvalidArgumentException("Unknown board: $board"),
        };
    }
}
