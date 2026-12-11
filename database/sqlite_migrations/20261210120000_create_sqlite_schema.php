<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use Ramsey\Uuid\Uuid;

/**
 * Full schema for the SQLite development database (`DB_DRIVER=sqlite`).
 *
 * The MySQL migrations under `database/migrations` use raw MySQL DDL
 * (AUTO_INCREMENT, MODIFY COLUMN, information_schema), so SQLite gets its own
 * folder with one migration that mirrors the same tables. `phinx.php` picks the
 * folder from `DB_DRIVER`, so a database only ever sees one of the two sets.
 *
 * MySQL relies on `seq INT AUTO_INCREMENT` to keep insertion order because it
 * has no rowid. SQLite does have one: `seq` is a plain INTEGER filled by an
 * AFTER INSERT trigger, so the repositories can keep using `ORDER BY seq`.
 */
final class CreateSqliteSchema extends AbstractMigration
{
    /**
     * Child tables first, so `down()` can drop them with foreign keys on.
     *
     * @var string[]
     */
    private const TABLES = [
        'study_cards',
        'subject_grade_files',
        'subject_grades',
        'subject_reminders',
        'subject_section_files',
        'subject_section_notes',
        'subject_sections',
        'ai_tasks',
        'subject_files',
        'subject_schedules',
        'subjects',
        'subject_year_groups',
        'careers',
        'inquiries',
        'pages',
        'users',
    ];

    /**
     * @var string[]
     */
    private const TABLES_WITH_SEQUENCE = [
        'pages',
        'inquiries',
        'careers',
        'subject_year_groups',
        'subjects',
        'subject_schedules',
        'subject_files',
        'ai_tasks',
        'subject_sections',
        'subject_section_notes',
        'subject_section_files',
        'subject_reminders',
        'subject_grades',
        'subject_grade_files',
        'study_cards',
    ];

    public function up(): void
    {
        foreach ($this->schema() as $statement) {
            $this->execute($statement);
        }

        foreach (self::TABLES_WITH_SEQUENCE as $table) {
            $this->execute(
                sprintf(
                    'CREATE TRIGGER IF NOT EXISTS %1$s_seq AFTER INSERT ON %1$s
                     WHEN NEW.seq IS NULL
                     BEGIN
                         UPDATE %1$s SET seq = NEW.rowid WHERE rowid = NEW.rowid;
                     END',
                    $table
                )
            );
        }

        $this->seed();
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            $this->execute('DROP TABLE IF EXISTS ' . $table);
        }
    }

    /**
     * @return string[]
     */
    private function schema(): array
    {
        return [
            "CREATE TABLE users (
                id TEXT NOT NULL PRIMARY KEY,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                password_hash TEXT,
                status TEXT NOT NULL DEFAULT 'active',
                provider TEXT NOT NULL DEFAULT 'local',
                google_id TEXT,
                default_year_group_id TEXT,
                FOREIGN KEY (default_year_group_id) REFERENCES subject_year_groups (id)
                    ON DELETE SET NULL ON UPDATE CASCADE
            )",
            'CREATE UNIQUE INDEX unq_users_email ON users (email)',
            'CREATE UNIQUE INDEX unq_users_google_id ON users (google_id)',

            "CREATE TABLE pages (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                slug TEXT NOT NULL,
                title TEXT NOT NULL,
                body TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'active'
            )",
            'CREATE UNIQUE INDEX unq_pages_slug ON pages (slug)',

            "CREATE TABLE inquiries (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                message TEXT NOT NULL,
                created_at TEXT NOT NULL
            )",

            "CREATE TABLE careers (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                user_id TEXT NOT NULL,
                slug TEXT NOT NULL,
                name TEXT NOT NULL,
                description TEXT,
                duration_semesters INTEGER,
                status TEXT NOT NULL DEFAULT 'active',
                FOREIGN KEY (user_id) REFERENCES users (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",
            'CREATE UNIQUE INDEX unq_careers_user_slug ON careers (user_id, slug)',
            'CREATE INDEX idx_careers_user_seq ON careers (user_id, seq)',

            "CREATE TABLE subject_year_groups (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                career_id TEXT NOT NULL,
                slug TEXT NOT NULL,
                name TEXT NOT NULL,
                FOREIGN KEY (career_id) REFERENCES careers (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",
            'CREATE UNIQUE INDEX unq_subject_year_groups_career_slug ON subject_year_groups (career_id, slug)',

            "CREATE TABLE subjects (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                slug TEXT NOT NULL,
                career_id TEXT NOT NULL,
                year_group_id TEXT,
                name TEXT NOT NULL,
                description TEXT,
                semester INTEGER,
                credits INTEGER,
                workload_hours INTEGER,
                status TEXT NOT NULL DEFAULT 'active',
                kind TEXT NOT NULL DEFAULT 'regular',
                color TEXT NOT NULL DEFAULT '#409EFF',
                icon TEXT,
                image_path TEXT,
                teacher_name TEXT,
                teacher_phone TEXT,
                teacher_email TEXT,
                FOREIGN KEY (career_id) REFERENCES careers (id)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (year_group_id) REFERENCES subject_year_groups (id)
                    ON DELETE SET NULL ON UPDATE CASCADE
            )",
            'CREATE UNIQUE INDEX unq_subjects_career_slug ON subjects (career_id, slug)',

            "CREATE TABLE subject_schedules (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                subject_id TEXT NOT NULL,
                weekday TEXT NOT NULL,
                start_time TEXT NOT NULL,
                end_time TEXT NOT NULL,
                FOREIGN KEY (subject_id) REFERENCES subjects (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",

            "CREATE TABLE subject_files (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                subject_id TEXT NOT NULL,
                original_name TEXT NOT NULL,
                stored_path TEXT NOT NULL,
                pdf_path TEXT,
                mime_type TEXT NOT NULL,
                size_bytes INTEGER NOT NULL,
                ocr_text TEXT,
                ai_markdown TEXT,
                ai_markdown_status TEXT,
                ai_markdown_error TEXT,
                FOREIGN KEY (subject_id) REFERENCES subjects (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",

            "CREATE TABLE ai_tasks (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                type TEXT NOT NULL,
                subject_file_id TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'pending',
                attempts INTEGER NOT NULL DEFAULT 0,
                last_error TEXT,
                created_at TEXT NOT NULL,
                updated_at TEXT,
                FOREIGN KEY (subject_file_id) REFERENCES subject_files (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",
            'CREATE INDEX idx_ai_tasks_status ON ai_tasks (status)',

            "CREATE TABLE subject_sections (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                slug TEXT NOT NULL,
                subject_id TEXT NOT NULL,
                title TEXT NOT NULL,
                FOREIGN KEY (subject_id) REFERENCES subjects (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",
            'CREATE UNIQUE INDEX unq_subject_sections_subject_slug ON subject_sections (subject_id, slug)',

            "CREATE TABLE subject_section_notes (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                section_id TEXT NOT NULL,
                title TEXT,
                content TEXT NOT NULL,
                source TEXT NOT NULL DEFAULT 'manual',
                FOREIGN KEY (section_id) REFERENCES subject_sections (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",

            "CREATE TABLE subject_section_files (
                section_id TEXT NOT NULL,
                file_id TEXT NOT NULL,
                seq INTEGER,
                PRIMARY KEY (section_id, file_id),
                FOREIGN KEY (section_id) REFERENCES subject_sections (id)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (file_id) REFERENCES subject_files (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",

            "CREATE TABLE subject_reminders (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                subject_id TEXT NOT NULL,
                type TEXT NOT NULL,
                title TEXT NOT NULL,
                description TEXT,
                due_date TEXT NOT NULL,
                due_time TEXT,
                grade TEXT,
                FOREIGN KEY (subject_id) REFERENCES subjects (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",

            "CREATE TABLE subject_grades (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                subject_id TEXT NOT NULL,
                grade TEXT NOT NULL,
                graded_at TEXT NOT NULL,
                description TEXT,
                FOREIGN KEY (subject_id) REFERENCES subjects (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",

            "CREATE TABLE subject_grade_files (
                grade_id TEXT NOT NULL,
                file_id TEXT NOT NULL,
                seq INTEGER,
                PRIMARY KEY (grade_id, file_id),
                FOREIGN KEY (grade_id) REFERENCES subject_grades (id)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (file_id) REFERENCES subject_files (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",

            "CREATE TABLE study_cards (
                id TEXT NOT NULL PRIMARY KEY,
                seq INTEGER,
                subject_id TEXT NOT NULL,
                section_id TEXT,
                note_id TEXT,
                front TEXT NOT NULL,
                back TEXT NOT NULL,
                repetitions INTEGER NOT NULL DEFAULT 0,
                interval_days INTEGER NOT NULL DEFAULT 0,
                next_review_at TEXT NOT NULL,
                last_reviewed_at TEXT,
                created_at TEXT NOT NULL,
                FOREIGN KEY (subject_id) REFERENCES subjects (id)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (section_id) REFERENCES subject_sections (id)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (note_id) REFERENCES subject_section_notes (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )",
        ];
    }

    private function seed(): void
    {
        $this->table('users')->insert([
            'id' => Uuid::uuid4()->toString(),
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password_hash' => (string) password_hash('admin1234', PASSWORD_BCRYPT),
            'status' => 'active',
            'provider' => 'local',
            'google_id' => null,
            'default_year_group_id' => null,
        ])->save();

        $rows = [];

        foreach ($this->seedPages() as $page) {
            $rows[] = [
                'id' => Uuid::uuid4()->toString(),
                'slug' => $page['slug'],
                'title' => $page['title'],
                'body' => $page['body'],
                'status' => 'active',
            ];
        }

        $this->table('pages')->insert($rows)->save();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function seedPages(): array
    {
        return [
            [
                'slug' => 'home',
                'title' => 'Bienvenido a Base DDD',
                'body' => "Esta home la sirve Slim y el contenido lo administra el panel.\n\n"
                    . 'Ingresá a / para editarla. El resto de las páginas (about, contact) '
                    . 'son vistas estáticas del sitio en /site.',
            ],
            [
                'slug' => 'about',
                'title' => 'Sobre nosotros',
                'body' => 'Página de ejemplo administrada desde el panel.',
            ],
            [
                'slug' => 'contact',
                'title' => 'Contacto',
                'body' => 'Escribinos y te respondemos a la brevedad.',
            ],
        ];
    }
}
