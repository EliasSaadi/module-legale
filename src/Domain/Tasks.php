<?php

declare(strict_types=1);

namespace App\Domain;

final class Tasks
{
    public function __construct(private readonly Store $store)
    {
    }

    public function queue(string $requestId, string $action): void
    {
        $this->store->execute(<<<'SQL'
            INSERT INTO tasks (id, request_id, action, status, created_at) VALUES (?, ?, ?, 'queued', ?)
            ON CONFLICT(request_id, action) DO UPDATE SET status = 'queued', lease_id = NULL, lease_until = NULL, result = NULL
            WHERE tasks.status = 'failed'
            SQL, [Input::newId(), $requestId, $action, Time::now()]);
    }

    public function claim(): ?array
    {
        return $this->store->transact(function (): ?array {
            $now = Time::now();
            $task = $this->store->one(<<<'SQL'
                SELECT t.*, r.type, r.body, r.received_at FROM tasks t JOIN requests r ON r.id = t.request_id
                WHERE t.status = 'queued' OR (t.status = 'leased' AND t.lease_until <= ?)
                ORDER BY CASE WHEN t.action = 'acknowledge' THEN 0 ELSE 1 END, t.created_at, t.id LIMIT 1
                SQL, [$now]);
            if (!$task) {
                return null;
            }
            $leaseId = Input::newId();
            $leaseUntil = Time::addMinutes($now, 5);
            $this->store->execute("UPDATE tasks SET status = 'leased', lease_id = ?, lease_until = ? WHERE id = ?", [$leaseId, $leaseUntil, $task['id']]);
            $body = Input::fromJson($task['body']);
            $payload = $task['action'] === 'acknowledge'
                ? array_intersect_key($body, array_flip(['email', 'name', 'reference', 'resource', 'details']))
                : ['target' => $body['review']['target']];

            return [
                'id' => $task['id'], 'requestId' => $task['request_id'], 'action' => $task['action'],
                'requestType' => $task['type'], 'receivedAt' => $task['received_at'],
                'leaseId' => $leaseId, 'leaseUntil' => $leaseUntil, 'payload' => $payload,
            ];
        });
    }

    public function complete(string $id, array $data): void
    {
        $leaseId = Input::id($data['leaseId'] ?? null);
        $status = $data['status'] ?? null;
        if (!in_array($status, ['done', 'failed'], true)) {
            throw new Problem('Résultat invalide.');
        }
        $result = Input::text($data['result'] ?? null, 'Référence ou résultat', 2000);
        $this->store->transact(function () use ($id, $leaseId, $status, $result): void {
            $task = $this->store->one('SELECT * FROM tasks WHERE id = ?', [$id]);
            if (!$task || $task['lease_id'] !== $leaseId) {
                throw new Problem('Attribution de tâche périmée.', 409);
            }
            if ($task['status'] === $status && $task['result'] === $result) {
                return;
            }
            if ($task['status'] !== 'leased' || $task['lease_until'] <= Time::now()) {
                throw new Problem('Attribution de tâche périmée.', 409);
            }
            $this->store->execute('UPDATE tasks SET status = ?, result = ? WHERE id = ?', [$status, $result, $id]);
            $this->store->audit('task.'.$status, $id, 'connector');
        });
    }
}
