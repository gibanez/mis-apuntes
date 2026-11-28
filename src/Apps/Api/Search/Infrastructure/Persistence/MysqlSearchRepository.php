<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Search\Infrastructure\Persistence;

use Gaby\Apps\Api\Search\Domain\SearchRepositoryInterface;
use Gaby\Apps\Api\Search\Domain\SearchResult;
use Gaby\Apps\Api\Search\Domain\SearchSnippet;
use PDO;

final class MysqlSearchRepository implements SearchRepositoryInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return SearchResult[]
     */
    public function search(string $term, int $limit, ?string $sectionId = null, ?string $userId = null): array
    {
        if ($userId === null) {
            return [];
        }

        $like = '%' . $term . '%';
        $results = [];
        $parameters = [':term' => $like, ':userId' => $userId];

        if ($sectionId !== null) {
            $parameters[':sectionId'] = $sectionId;
        }

        foreach ($this->queries($sectionId) as $type => $sql) {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($parameters);

            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $title = (string) ($row['title'] ?? '');
                $body = (string) ($row['body'] ?? '');
                $score = mb_stripos($title, $term, 0, 'UTF-8') === false ? 1 : 0;

                $results[] = new SearchResult(
                    (string) $type,
                    (string) ($row['id'] ?? ''),
                    $title !== '' ? $title : mb_substr($body, 0, 60),
                    SearchSnippet::make($body, $term),
                    $score,
                    (string) ($row['career_slug'] ?? ''),
                    (string) ($row['subject_slug'] ?? ''),
                    (string) ($row['section_slug'] ?? '')
                );
            }
        }

        usort($results, function (SearchResult $a, SearchResult $b): int {
            if ($a->score() !== $b->score()) {
                return $a->score() <=> $b->score();
            }

            return strcmp($a->title(), $b->title());
        });

        return array_slice($results, 0, $limit);
    }

    /**
     * Every query uses each named placeholder once (native prepares do not
     * allow reusing a named parameter). Columns are aliased the same way so
     * results share one mapping.
     *
     * @return array<string, string>
     */
    private function queries(?string $sectionId): array
    {
        if ($sectionId !== null) {
            return $this->sectionQueries();
        }

        return [
            'subject' => "SELECT s.id, s.name AS title, COALESCE(s.description, '') AS body,
                    COALESCE(c.slug, '') AS career_slug, s.slug AS subject_slug, '' AS section_slug
                FROM subjects s
                JOIN careers c ON c.id = s.career_id
                WHERE c.user_id = :userId
                    AND CONCAT_WS(' ', COALESCE(s.name, ''), COALESCE(s.description, '')) LIKE :term
                ORDER BY s.seq ASC LIMIT 8",
            'section' => "SELECT sec.id, sec.title AS title, '' AS body,
                    COALESCE(c.slug, '') AS career_slug, s.slug AS subject_slug, sec.slug AS section_slug
                FROM subject_sections sec
                JOIN subjects s ON s.id = sec.subject_id
                JOIN careers c ON c.id = s.career_id
                WHERE c.user_id = :userId AND sec.title LIKE :term
                ORDER BY sec.seq ASC LIMIT 8",
            'note' => "SELECT n.id, COALESCE(n.title, '') AS title, COALESCE(n.content, '') AS body,
                    COALESCE(c.slug, '') AS career_slug, s.slug AS subject_slug, sec.slug AS section_slug
                FROM subject_section_notes n
                JOIN subject_sections sec ON sec.id = n.section_id
                JOIN subjects s ON s.id = sec.subject_id
                JOIN careers c ON c.id = s.career_id
                WHERE c.user_id = :userId
                    AND CONCAT_WS(' ', COALESCE(n.title, ''), COALESCE(n.content, '')) LIKE :term
                ORDER BY n.seq ASC LIMIT 8",
            'file' => "SELECT f.id, f.original_name AS title,
                    CONCAT_WS(' ', COALESCE(f.ocr_text, ''), COALESCE(f.ai_markdown, '')) AS body,
                    COALESCE(c.slug, '') AS career_slug, s.slug AS subject_slug, '' AS section_slug
                FROM subject_files f
                JOIN subjects s ON s.id = f.subject_id
                JOIN careers c ON c.id = s.career_id
                WHERE c.user_id = :userId
                    AND CONCAT_WS(' ', COALESCE(f.original_name, ''), COALESCE(f.ocr_text, ''),
                    COALESCE(f.ai_markdown, '')) LIKE :term
                ORDER BY f.seq ASC LIMIT 8",
            'reminder' => "SELECT r.id, r.title AS title, COALESCE(r.description, '') AS body,
                    COALESCE(c.slug, '') AS career_slug, s.slug AS subject_slug, '' AS section_slug
                FROM subject_reminders r
                JOIN subjects s ON s.id = r.subject_id
                JOIN careers c ON c.id = s.career_id
                WHERE c.user_id = :userId
                    AND CONCAT_WS(' ', COALESCE(r.title, ''), COALESCE(r.description, '')) LIKE :term
                ORDER BY r.seq ASC LIMIT 8",
            'grade' => "SELECT g.id, g.grade AS title, COALESCE(g.description, '') AS body,
                    COALESCE(c.slug, '') AS career_slug, s.slug AS subject_slug, '' AS section_slug
                FROM subject_grades g
                JOIN subjects s ON s.id = g.subject_id
                JOIN careers c ON c.id = s.career_id
                WHERE c.user_id = :userId
                    AND CONCAT_WS(' ', COALESCE(g.grade, ''), COALESCE(g.description, '')) LIKE :term
                ORDER BY g.seq ASC LIMIT 8",
            'career' => "SELECT id, name AS title, COALESCE(description, '') AS body,
                    slug AS career_slug, '' AS subject_slug, '' AS section_slug
                FROM careers
                WHERE user_id = :userId
                    AND CONCAT_WS(' ', COALESCE(name, ''), COALESCE(description, '')) LIKE :term
                ORDER BY seq ASC LIMIT 8",
        ];
    }

    /**
     * Section-scoped search: only the notes of the section and the files
     * linked to it. Both queries use :sectionId, :userId and :term exactly once.
     *
     * @return array<string, string>
     */
    private function sectionQueries(): array
    {
        return [
            'note' => "SELECT n.id, COALESCE(n.title, '') AS title, COALESCE(n.content, '') AS body,
                    COALESCE(c.slug, '') AS career_slug, s.slug AS subject_slug, sec.slug AS section_slug
                FROM subject_section_notes n
                JOIN subject_sections sec ON sec.id = n.section_id
                JOIN subjects s ON s.id = sec.subject_id
                JOIN careers c ON c.id = s.career_id
                WHERE n.section_id = :sectionId
                    AND c.user_id = :userId
                    AND CONCAT_WS(' ', COALESCE(n.title, ''), COALESCE(n.content, '')) LIKE :term
                ORDER BY n.seq ASC LIMIT 8",
            'file' => "SELECT f.id, f.original_name AS title,
                    CONCAT_WS(' ', COALESCE(f.ocr_text, ''), COALESCE(f.ai_markdown, '')) AS body,
                    COALESCE(c.slug, '') AS career_slug, s.slug AS subject_slug, sec.slug AS section_slug
                FROM subject_files f
                JOIN subject_section_files ssf ON ssf.file_id = f.id
                JOIN subject_sections sec ON sec.id = ssf.section_id
                JOIN subjects s ON s.id = f.subject_id
                JOIN careers c ON c.id = s.career_id
                WHERE ssf.section_id = :sectionId
                    AND c.user_id = :userId
                    AND CONCAT_WS(' ', COALESCE(f.original_name, ''), COALESCE(f.ocr_text, ''),
                        COALESCE(f.ai_markdown, '')) LIKE :term
                ORDER BY f.seq ASC LIMIT 8",
        ];
    }
}
