<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Local username/password is enabled by default. `password_hash` is nullable
 * and `google_id` is unique-but-nullable so a future Google-only user can be
 * created without a local password. No Google flow is implemented yet.
 */
final class CreateUsersTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('users', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('name', 'string', ['limit' => 120])
            ->addColumn('email', 'string', ['limit' => 190])
            ->addColumn('password_hash', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'active'])
            ->addColumn('provider', 'string', ['limit' => 20, 'default' => 'local', 'null' => false])
            ->addColumn('google_id', 'string', ['limit' => 255, 'null' => true])
            ->addIndex(['email'], ['unique' => true])
            ->addIndex(['google_id'], ['unique' => true])
            ->create();
    }
}
