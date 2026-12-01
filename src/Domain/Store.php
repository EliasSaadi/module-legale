<?php

declare(strict_types=1);

namespace App\Domain;

use Doctrine\DBAL\Connection;

final class Store
{
    public function __construct(
        private readonly Connection $database,
        private readonly Configuration $configuration,
    ) {
    }

    public function one(string $sql, array $params = []): ?array
    {
        return $this->database->fetchAssociative($sql, $params) ?: null;
    }

    public function all(string $sql, array $params = []): array
    {
        return $this->database->fetchAllAssociative($sql, $params);
    }

    public function execute(string $sql, array $params = []): int
    {
        return (int) $this->database->executeStatement($sql, $params);
    }

    public function transact(callable $work): mixed
    {
        return $this->database->transactional(function () use ($work): mixed {
            // Les écritures partagent la même vue de la configuration et de la publication.
            $this->database->fetchOne('SELECT singleton FROM configuration WHERE singleton = 1 FOR UPDATE');

            return $work();
        });
    }

    public function config(): array
    {
        $row = $this->one('SELECT body FROM configuration WHERE singleton = 1');

        return $this->configuration->normalize($row ? Input::fromJson($row['body']) : []);
    }

    public function configured(): bool
    {
        return $this->one('SELECT singleton FROM configuration WHERE initialized = TRUE') !== null;
    }

    public function writeConfig(array $config): void
    {
        $this->execute('UPDATE configuration SET body = ?, initialized = TRUE WHERE singleton = 1', [Input::json($config)]);
    }

    public function audit(string $action, string $ref, string $actor = 'operator'): void
    {
        $this->execute('INSERT INTO audit (action, ref, actor, recorded_at) VALUES (?, ?, ?, ?)', [$action, $ref, $actor, Time::now()]);
    }
}
