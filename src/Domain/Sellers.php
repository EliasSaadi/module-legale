<?php

declare(strict_types=1);

namespace App\Domain;

final class Sellers
{
    public const CHECKS = [
        'contact' => 'Identité déclarée et coordonnées',
        'identity' => 'Vérification d’identité ou identification électronique',
        'payment' => 'Informations sur le compte de paiement, selon le cas',
        'register' => 'Immatriculation, si le vendeur est inscrit dans un registre',
        'commitment' => 'Autocertification de conformité du vendeur',
    ];

    public function __construct(private readonly Store $store)
    {
    }

    public function get(string $ref): ?array
    {
        $row = $this->store->one('SELECT * FROM sellers WHERE ref = ?', [$ref]);
        if ($row) {
            $row['body'] = Input::fromJson($row['body']);
        }

        return $row;
    }

    public function check(string $ref): array
    {
        $seller = $this->store->one('SELECT verified, updated_at FROM sellers WHERE ref = ?', [$ref]);
        $marketplace = $this->store->config()['profile']['marketplace'] ?? false;

        return ['verified' => $marketplace && (int) ($seller['verified'] ?? 0) === 1, 'updatedAt' => $seller['updated_at'] ?? null];
    }

    public function save(string $ref, array $data): void
    {
        $checks = Input::object($data['checks'] ?? null, 'Vérifications');
        $normalized = [];
        foreach (self::CHECKS as $key => $label) {
            $allowed = ['pending', 'confirmed'];
            if (in_array($key, ['payment', 'register'], true)) {
                $allowed[] = 'not_applicable';
            }
            $state = $checks[$key] ?? 'pending';
            if (!in_array($state, $allowed, true)) {
                throw new Problem('État de vérification invalide pour '.$label.'.');
            }
            $normalized[$key] = $state;
        }
        $suspended = ($data['suspended'] ?? null) === true;
        $verified = !$suspended && !in_array('pending', $normalized, true);
        $body = [
            'checks' => $normalized, 'suspended' => $suspended,
            'evidence' => Input::text($data['evidence'] ?? '', 'Référence du dossier conservé dans la marketplace', 2000, !$verified),
        ];
        $this->store->transact(function () use ($ref, $verified, $body): void {
            if (($this->store->config()['profile']['marketplace'] ?? null) !== true) {
                throw new Problem('Active le profil marketplace.', 409);
            }
            $this->store->execute(<<<'SQL'
                INSERT INTO sellers (ref, body, verified, updated_at) VALUES (?, ?, ?, ?)
                ON CONFLICT(ref) DO UPDATE SET body = excluded.body, verified = excluded.verified, updated_at = excluded.updated_at
                SQL, [$ref, Input::json($body), (int) $verified, Time::now()]);
            $this->store->audit('seller.reviewed', $ref);
        });
    }

    public function purge(string $ref): void
    {
        $this->store->transact(function () use ($ref): void {
            $this->store->execute('DELETE FROM sellers WHERE ref = ?', [$ref]);
            $this->store->audit('seller.purged', $ref);
        });
    }
}
