<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\User\Infrastructure\Persistence;

use Gaby\Apps\Api\User\Domain\User;
use Gaby\Apps\Api\User\Domain\UserRepositoryInterface;
use PDO;

final class MysqlUserRepository implements UserRepositoryInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(string $id): ?User
    {
        $statement = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->pdo->prepare('SELECT * FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function findByGoogleId(string $googleId): ?User
    {
        $statement = $this->pdo->prepare('SELECT * FROM users WHERE google_id = :google_id');
        $statement->execute(['google_id' => $googleId]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function existsByEmail(string $email): bool
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function save(User $user): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (id, name, email, password_hash, status, provider, google_id, default_year_group_id)
             VALUES (:id, :name, :email, :password_hash, :status, :provider, :google_id, :default_year_group_id)
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                email = VALUES(email),
                password_hash = VALUES(password_hash),
                status = VALUES(status),
                provider = VALUES(provider),
                google_id = VALUES(google_id),
                default_year_group_id = VALUES(default_year_group_id)'
        );

        $statement->execute([
            'id' => $user->id(),
            'name' => $user->name(),
            'email' => $user->email(),
            'password_hash' => $user->passwordHash(),
            'status' => $user->status(),
            'provider' => $user->provider(),
            'google_id' => $user->googleId(),
            'default_year_group_id' => $user->defaultYearGroupId(),
        ]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): User
    {
        return User::fromPersistence(
            (string) $row['id'],
            (string) $row['name'],
            (string) $row['email'],
            $row['password_hash'] === null ? null : (string) $row['password_hash'],
            (string) $row['status'],
            (string) $row['provider'],
            $row['google_id'] === null ? null : (string) $row['google_id'],
            isset($row['default_year_group_id']) && $row['default_year_group_id'] !== null
                ? (string) $row['default_year_group_id']
                : null
        );
    }
}
