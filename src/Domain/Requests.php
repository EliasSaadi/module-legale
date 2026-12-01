<?php

declare(strict_types=1);

namespace App\Domain;

final class Requests
{
    private const RIGHTS = [
        'access' => ['Accès aux données', 'Access my data'],
        'rectify' => ['Rectification', 'Correct my data'],
        'erase' => ['Effacement', 'Erase my data'],
        'restrict' => ['Limitation du traitement', 'Restrict processing'],
        'portability' => ['Portabilité', 'Data portability'],
        'object' => ['Opposition au traitement', 'Object to processing'],
        'revoke_consent' => ['Retrait d’un consentement au traitement', 'Withdraw consent to processing'],
        'automated_decision' => ['Contestation d’une décision automatisée', 'Challenge an automated decision'],
    ];

    public function __construct(
        private readonly Store $store,
        private readonly Tasks $tasks,
        private readonly Lifecycles $lifecycles,
    ) {
    }

    public function available(array $profile, string $locale = 'fr'): array
    {
        $types = self::RIGHTS;
        if (($profile['withdrawal'] ?? null) === true && ($profile['consumerSales'] ?? null) !== false) {
            $types['withdraw'] = ['Rétractation d’un contrat', 'Withdraw from a contract'];
        }
        if (($profile['hosting'] ?? null) === true) {
            $types['report'] = ['Signalement de contenu illicite', 'Report illegal content'];
        }
        if (($profile['platform'] ?? null) === true && ($profile['dsaExempt'] ?? null) !== true) {
            $types['appeal'] = ['Contestation d’une décision de modération', 'Challenge a moderation decision'];
        }

        return array_map(static fn (array $labels): string => $labels[$locale === 'en' ? 1 : 0], $types);
    }

    public function submissions(array $data): array
    {
        $type = Input::text($data['type'] ?? null, 'Type', 40);
        $protected = $type === 'report' && ($data['protectedNotice'] ?? null) === true;
        $email = $protected ? '' : strtolower(Input::text($data['email'] ?? null, 'E-mail', 254));
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Problem('Adresse e-mail invalide.');
        }
        $name = $protected ? '' : Input::text($data['name'] ?? '', 'Nom', 160, isset(self::RIGHTS[$type]));
        $details = Input::text($data['details'] ?? '', 'Description', 4000, $type === 'withdraw');
        $reference = in_array($type, ['withdraw', 'appeal'], true) ? Input::text($data['reference'] ?? null, 'Référence', 160) : '';
        $resource = '';
        if ($type === 'report') {
            $resource = Input::webUrl(Input::text($data['resource'] ?? null, 'Emplacement du contenu', 2000));
            if (!$resource || !preg_match('/^https?:/i', $resource) || ($data['goodFaith'] ?? null) !== true) {
                throw new Problem('Indique l’adresse du contenu et confirme le signalement de bonne foi.');
            }
        }

        return ['type' => $type, 'body' => [
            'email' => $email, 'name' => $name, 'details' => $details, 'reference' => $reference,
            'resource' => $resource, 'protectedNotice' => $protected, 'goodFaith' => $type === 'report',
        ]];
    }

    public function receive(array $data): array
    {
        $id = Input::id($data['id'] ?? Input::newId());
        ['type' => $type, 'body' => $body] = $this->submissions($data);

        return $this->store->transact(function () use ($id, $type, $body): array {
            $previous = $this->store->one('SELECT type, body, received_at FROM requests WHERE id = ?', [$id]);
            if ($previous) {
                $recorded = Input::fromJson($previous['body']);
                unset($recorded['review'], $recorded['decision'], $recorded['extension']);
                if ($previous['type'] !== $type || $recorded != $body) {
                    throw new Problem('Identifiant de demande déjà utilisé.', 409);
                }

                return ['id' => $id, 'type' => $type, 'receivedAt' => $previous['received_at']];
            }
            if (!isset($this->available($this->store->config()['profile'])[$type])) {
                throw new Problem('Le site n’a pas activé ce type de demande.', 404);
            }
            $received = Time::now();
            $due = isset(self::RIGHTS[$type]) ? Time::addMonths($received, 1) : null;
            $this->store->execute(<<<'SQL'
                INSERT INTO requests (id, type, body, status, received_at, due_at, updated_at)
                VALUES (?, ?, ?, 'received', ?, ?, ?)
                SQL, [$id, $type, Input::json($body), $received, $due, $received]);
            $this->store->audit('request.received', $id, 'public');
            if ($type === 'withdraw' || ($type === 'report' && $body['email'])) {
                $this->tasks->queue($id, 'acknowledge');
            }

            return ['id' => $id, 'type' => $type, 'receivedAt' => $received];
        });
    }

    public function index(): array
    {
        return $this->store->all(<<<'SQL'
            SELECT id, type, status, received_at, due_at, updated_at FROM requests
            ORDER BY CASE WHEN status IN ('received', 'reviewed') THEN 0 ELSE 1 END, received_at DESC LIMIT 100
            SQL);
    }

    /** @return array{name: string, email: string, reference: string, details: string}|null */
    public function originalWithdrawal(string $id): ?array
    {
        $row = $this->store->one("SELECT body FROM requests WHERE id = ? AND type = 'withdraw'", [$id]);
        if (!$row) {
            return null;
        }
        $body = Input::fromJson($row['body']);

        return [
            'name' => $body['name'],
            'email' => $body['email'],
            'reference' => $body['reference'],
            'details' => $body['details'],
        ];
    }

    public function get(string $id): array
    {
        $row = $this->store->one('SELECT * FROM requests WHERE id = ?', [$id]);
        if (!$row) {
            throw new Problem('Demande introuvable.', 404);
        }
        $row['body'] = Input::fromJson($row['body']);
        $row['tasks'] = $this->store->all('SELECT id, action, status, result FROM tasks WHERE request_id = ? ORDER BY created_at', [$id]);

        return $row;
    }

    public function update(string $id, array $data, bool $connectorEnabled): void
    {
        $action = Input::text($data['action'] ?? null, 'Action', 40);
        $this->store->transact(function () use ($id, $data, $action, $connectorEnabled): void {
            $request = $this->get($id);
            $closed = in_array($request['status'], ['resolved', 'refused'], true);
            $timestamp = Time::now();
            $body = $request['body'];
            $pending = array_filter($request['tasks'], static fn (array $task): bool => in_array($task['status'], ['queued', 'leased'], true));
            $acknowledgements = array_values(array_filter($request['tasks'], static fn (array $task): bool => $task['action'] === 'acknowledge'));
            $ack = $acknowledgements[0] ?? null;

            switch ($action) {
                case 'review':
                    $status = $this->lifecycles->request($request['status'], $action);
                    if (array_filter($request['tasks'], static fn (array $task): bool => $task['action'] !== 'acknowledge')) {
                        throw new Problem('La référence est figée après le premier transfert au connecteur.', 409);
                    }
                    $body['review'] = [
                        'when' => $timestamp,
                        'target' => Input::text($data['target'] ?? '', 'Référence interne vérifiée', 160, true),
                        'note' => Input::text($data['note'] ?? null, 'Note de vérification', 2000),
                    ];
                    $this->save($id, $body, $status, $request['due_at'], $timestamp);
                    break;
                case 'queue':
                    if (!$connectorEnabled) {
                        throw new Problem('Configure un jeton de connecteur avant le transfert.', 409);
                    }
                    if ($request['status'] !== 'reviewed' || empty($body['review']['target'])) {
                        throw new Problem('Vérifie la demande et renseigne une référence interne avant de la transférer.', 409);
                    }
                    $this->tasks->queue($id, $request['type']);
                    break;
                case 'extend':
                    if ($closed || !$request['due_at'] || isset($body['extension']) || $timestamp > $request['due_at']
                        || ($data['notified'] ?? null) !== true) {
                        throw new Problem('L’extension exige une demande RGPD ouverte et une information donnée dans le premier délai.', 409);
                    }
                    $body['extension'] = ['when' => $timestamp, 'reason' => Input::text($data['note'] ?? null, 'Motif de la prolongation communiquée', 2000)];
                    $this->save($id, $body, $request['status'], Time::addMonths($request['received_at'], 3), $timestamp);
                    break;
                case 'resolve':
                case 'refuse':
                    $status = $this->lifecycles->request($request['status'], $action);
                    if (array_filter($pending, static fn (array $task): bool => $task['action'] !== 'acknowledge')) {
                        throw new Problem('Le connecteur traite encore cette demande.', 409);
                    }
                    $body['decision'] = ['when' => $timestamp, 'note' => Input::text($data['note'] ?? null, 'Décision et preuve de communication', 2000)];
                    $this->save($id, $body, $status, $request['due_at'], $timestamp);
                    break;
                case 'retry_ack':
                    if (!$connectorEnabled || ($ack['status'] ?? null) !== 'failed') {
                        throw new Problem('Aucun accusé en échec à relancer.', 409);
                    }
                    $this->tasks->queue($id, 'acknowledge');
                    break;
                case 'manual_ack':
                    if (!$ack || !in_array($ack['status'], ['queued', 'failed'], true)) {
                        throw new Problem('Aucun accusé à marquer comme communiqué manuellement.', 409);
                    }
                    $this->store->execute("UPDATE tasks SET status = 'done', lease_id = NULL, lease_until = NULL, result = ? WHERE id = ?", [
                        Input::text($data['note'] ?? null, 'Preuve de communication', 2000), $ack['id'],
                    ]);
                    break;
                case 'purge':
                    if (!$closed || $pending) {
                        throw new Problem('Clôture la demande et termine les transferts avant la purge.', 409);
                    }
                    $this->store->execute('DELETE FROM requests WHERE id = ?', [$id]);
                    break;
                default:
                    throw new Problem('Action inconnue.');
            }

            $this->store->audit('request.'.$action, $id);
        });
    }

    private function save(string $id, array $body, string $status, ?string $due, string $time): void
    {
        $this->store->execute('UPDATE requests SET body = ?, status = ?, due_at = ?, updated_at = ? WHERE id = ?', [
            Input::json($body), $status, $due, $time, $id,
        ]);
    }
}
