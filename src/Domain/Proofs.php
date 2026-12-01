<?php

declare(strict_types=1);

namespace App\Domain;

final class Proofs
{
    public function __construct(
        private readonly Store $store,
        private readonly Documents $documents,
    ) {
    }

    public function recordAcceptance(array $data): array
    {
        $id = Input::id($data['id'] ?? null);
        $subject = Input::id($data['subject'] ?? null);
        $locale = Input::match($data['locale'] ?? null, Input::LOCALE_PATTERN, 'Langue');
        $digest = Input::match($data['digest'] ?? null, '/^[a-f0-9]{64}$/D', 'Empreinte');

        return $this->store->transact(function () use ($id, $subject, $locale, $digest): array {
            $existing = $this->store->one('SELECT * FROM acceptances WHERE id = ?', [$id]);
            if ($existing) {
                if ($existing['digest'] !== $digest || $existing['subject'] !== $subject || $existing['locale'] !== $locale) {
                    throw new Problem('Identifiant de preuve déjà utilisé.', 409);
                }

                return ['id' => $id, 'recordedAt' => $existing['recorded_at']];
            }
            foreach ($this->documents->publicIndex() as $document) {
                if (in_array($document['key'], ['terms', 'sales'], true) && $document['digest'] === $digest
                    && in_array($locale, $document['available_locales'], true)) {
                    $recordedAt = Time::now();
                    $this->store->execute('INSERT INTO document_snapshots (digest, body) VALUES (?, ?) ON CONFLICT DO NOTHING', [
                        $digest, Input::json($document),
                    ]);
                    $this->store->execute('INSERT INTO acceptances (id, digest, subject, locale, recorded_at) VALUES (?, ?, ?, ?, ?)', [
                        $id, $digest, $subject, $locale, $recordedAt,
                    ]);

                    return ['id' => $id, 'recordedAt' => $recordedAt];
                }
            }

            throw new Problem('La version affichée a changé. Présente de nouveau le document.', 409);
        });
    }

    public function get(string $kind, string $id): array
    {
        $row = match ($kind) {
            'consent' => $this->store->one(<<<'SQL'
                SELECT c.*, p.body AS policy FROM consents c JOIN consent_policies p ON c.revision = p.revision
                WHERE c.id = ?
                SQL, [$id]),
            'acceptance' => $this->store->one(<<<'SQL'
                SELECT a.*, d.body AS document FROM acceptances a JOIN document_snapshots d ON a.digest = d.digest
                WHERE a.id = ?
                SQL, [$id]),
            default => throw new Problem('Type de preuve inconnu.'),
        };
        if (!$row) {
            throw new Problem('Preuve introuvable.', 404);
        }
        foreach (['body', 'policy', 'document'] as $name) {
            if (isset($row[$name])) {
                $row[$name] = Input::fromJson($row[$name]);
            }
        }

        return $row;
    }

    public function purge(string $kind, string $id): void
    {
        if (!in_array($kind, ['consent', 'acceptance'], true)) {
            throw new Problem('Type de preuve inconnu.');
        }

        $this->store->transact(function () use ($kind, $id): void {
            if ($kind === 'consent') {
                $this->store->execute('DELETE FROM consents WHERE id = ?', [$id]);
                $this->store->execute('DELETE FROM consent_policies p WHERE NOT EXISTS (SELECT 1 FROM consents c WHERE c.revision = p.revision)');
            } else {
                $this->store->execute('DELETE FROM acceptances WHERE id = ?', [$id]);
                $this->store->execute('DELETE FROM document_snapshots d WHERE NOT EXISTS (SELECT 1 FROM acceptances a WHERE a.digest = d.digest)');
            }
            $this->store->audit('proof.purged', $id);
        });
    }
}
