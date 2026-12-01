<?php

declare(strict_types=1);

namespace App\Domain;

final class Consents
{
    public function __construct(private readonly Store $store)
    {
    }

    public function policy(?array $config = null): array
    {
        $config ??= $this->store->config();
        $privacy = $this->store->one("SELECT published_id FROM documents WHERE key = 'privacy' AND active = 1");
        $content = [
            'categories' => $config['categories'],
            'rememberDays' => $config['rememberDays'],
            'controller' => $config['settings']['publisher']['legal_name'],
            'privacyVersion' => !empty($privacy['published_id']) ? Input::digest($privacy['published_id']) : null,
        ];

        return [...$content, 'revision' => Input::digest($content)];
    }

    public function save(array $data, string $site): array
    {
        $id = Input::id($data['id'] ?? null);
        $choices = Input::object($data['choices'] ?? null, 'Préférences');
        $predecessor = isset($data['previousId']) ? Input::id($data['previousId']) : null;
        if ($predecessor === $id) {
            throw new Problem('Un choix doit avoir un nouvel identifiant.');
        }

        return $this->store->transact(function () use ($id, $data, $site, $choices, $predecessor): array {
            $policy = $this->policy();
            if (($data['revision'] ?? null) !== $policy['revision']) {
                throw new Problem('La politique de traceurs a changé. Recharge la page.', 409);
            }
            $ids = array_column($policy['categories'], 'id');
            if (!$ids || count($ids) !== count($choices)) {
                throw new Problem('Les choix doivent correspondre aux finalités configurées.');
            }
            $ordered = [];
            foreach ($ids as $key) {
                if (!is_bool($choices[$key] ?? null)) {
                    throw new Problem('Les choix doivent correspondre aux finalités configurées.');
                }
                $ordered[$key] = $choices[$key];
            }
            $body = [
                'site' => $site,
                'locale' => ($data['locale'] ?? null) === 'en' ? 'en' : 'fr',
                'choices' => $ordered,
                'previousId' => $predecessor,
            ];
            $previous = $this->store->one('SELECT * FROM consents WHERE id = ?', [$id]);
            if ($previous && (Input::fromJson($previous['body']) != $body || $previous['revision'] !== $policy['revision'])) {
                throw new Problem('Identifiant de consentement déjà utilisé.', 409);
            }
            if (!empty($previous['superseded_by'])) {
                throw new Problem('Ce choix a été remplacé par une autre préférence.', 409);
            }
            $timestamp = $previous['recorded_at'] ?? Time::now();
            if (!$previous) {
                if ($predecessor) {
                    $old = $this->store->one('SELECT body, superseded_by FROM consents WHERE id = ?', [$predecessor]);
                    if ($old && Input::fromJson($old['body'])['site'] === $site) {
                        if ($old['superseded_by']) {
                            throw new Problem('Une autre préférence a été enregistrée. Recharge la page.', 409);
                        }
                        $this->store->execute('UPDATE consents SET superseded_by = ? WHERE id = ?', [$id, $predecessor]);
                    }
                }
                $this->store->execute('INSERT INTO consent_policies (revision, body) VALUES (?, ?) ON CONFLICT DO NOTHING', [
                    $policy['revision'], Input::json($policy),
                ]);
                $this->store->execute('INSERT INTO consents (id, revision, body, recorded_at) VALUES (?, ?, ?, ?)', [
                    $id, $policy['revision'], Input::json($body), $timestamp,
                ]);
            }

            return [
                'id' => $id,
                'revision' => $policy['revision'],
                'choices' => $ordered,
                'expiresAt' => Time::addDays($timestamp, $policy['rememberDays']),
            ];
        });
    }

    public function restore(string $id, string $site): ?array
    {
        $policy = $this->policy();
        $row = $this->store->one('SELECT body, recorded_at FROM consents WHERE id = ? AND revision = ? AND superseded_by IS NULL', [$id, $policy['revision']]);
        if (!$row) {
            return null;
        }
        $old = Input::fromJson($row['body']);
        $expiresAt = Time::addDays($row['recorded_at'], $policy['rememberDays']);
        if ($old['site'] !== $site || $expiresAt <= Time::now()) {
            return null;
        }

        return ['id' => $id, 'revision' => $policy['revision'], 'choices' => $old['choices'], 'expiresAt' => $expiresAt];
    }
}
