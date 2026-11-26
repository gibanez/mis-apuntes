<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use Ramsey\Uuid\Uuid;

final class SeedUser extends AbstractMigration
{
    public function up(): void
    {
        $this->table('users')->insert([
            'id' => Uuid::uuid4()->toString(),
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password_hash' => (string) password_hash('admin1234', PASSWORD_BCRYPT),
            'status' => 'active',
            'provider' => 'local',
            'google_id' => null,
        ])->save();
    }

    public function down(): void
    {
        $this->execute("DELETE FROM users WHERE email = 'admin@example.com'");
    }
}
