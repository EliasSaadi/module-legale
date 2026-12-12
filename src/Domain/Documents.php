<?php

declare(strict_types=1);

namespace App\Domain;

use App\Http\Origins;

final class Documents
{
    public function __construct(
        private readonly Store $store,
        private readonly DocumentContent $content,
        private readonly Lifecycles $lifecycles,
        private readonly Origins $origins,
    ) {
    }

    public function publicIndex(?array $config = null): array
    {
        $config ??= $this->store->config();
        $rows = $this->store->all(<<<'SQL'
            SELECT d.key, v.body, v.published_at FROM documents d
            JOIN versions v ON v.id = d.published_id AND v.document_key = d.key
            WHERE d.active = 1 AND v.status = 'published' ORDER BY d.position, d.key
            SQL);
        $documents = [];
        foreach ($rows as $row) {
            $document = $this->content->publishable($row['key'], Input::fromJson($row['body']), $config, $this->origins->site(), $row['published_at']);
            if ($document['available_locales']) {
                $documents[] = $document;
            }
        }

        return $documents;
    }

    public function publicVersion(string $key): array
    {
        foreach ($this->publicIndex() as $document) {
            if ($document['key'] === $key) {
                return $document;
            }
        }

        throw new Problem('Document introuvable.', 404);
    }

    public function adminIndex(): array
    {
        $docs = $this->store->all('SELECT * FROM documents ORDER BY position, key');
        $versions = $this->store->all(<<<'SQL'
            SELECT document_key, id, version, status, created_at, created_by, published_at, published_by
            FROM versions ORDER BY created_at DESC, id
            SQL);
        $byDocument = [];
        foreach ($versions as $version) {
            $key = $version['document_key'];
            unset($version['document_key']);
            $byDocument[$key][] = $version;
        }
        foreach ($docs as &$doc) {
            $doc['label'] = DocumentContent::LABELS[$doc['key']];
            $doc['versions'] = $byDocument[$doc['key']] ?? [];
        }

        return $docs;
    }

    public function version(string $key, string $id): array
    {
        $this->validateKey($key);
        $version = $this->store->one('SELECT * FROM versions WHERE document_key = ? AND id = ?', [$key, $id]);
        if (!$version) {
            throw new Problem('Version introuvable.', 404);
        }
        $version['body'] = Input::fromJson($version['body']);

        return $version;
    }

    public function preview(string $key, array $data, string $locale): array
    {
        $this->validateKey($key);

        return $this->content->preview($key, $this->content->normalize($data), $this->store->config(), $this->origins->site(), $locale);
    }

    public function saveDraft(string $key, array $data, ?string $id = null): array
    {
        $this->validateKey($key);
        $version = $this->content->normalize($data);

        return $this->store->transact(function () use ($key, $version, $id): array {
            if ($id && !$this->store->one("SELECT id FROM versions WHERE id = ? AND document_key = ? AND status = 'draft'", [$id, $key])) {
                throw new Problem('Ce brouillon n’est plus modifiable.', 409);
            }
            $duplicate = $this->store->one('SELECT id FROM versions WHERE document_key = ? AND version = ?', [$key, $version['version']]);
            if ($duplicate && $duplicate['id'] !== $id) {
                throw new Problem('Ce numéro de version existe déjà.', 409);
            }
            $body = Input::json($version);
            if ($id) {
                $this->store->execute('UPDATE versions SET version = ?, body = ? WHERE id = ?', [$version['version'], $body, $id]);
            } else {
                $id = Input::newId();
                $this->store->execute(<<<'SQL'
                    INSERT INTO versions (id, document_key, version, status, body, created_at, created_by)
                    VALUES (?, ?, ?, 'draft', ?, ?, 'operator')
                    SQL, [$id, $key, $version['version'], $body, Time::now()]);
            }
            $this->store->audit('document.draft_saved', $id);

            return ['id' => $id];
        });
    }

    public function publish(string $key, string $id): void
    {
        $this->validateKey($key);
        $this->store->transact(function () use ($key, $id): void {
            $row = $this->store->one('SELECT body, status FROM versions WHERE document_key = ? AND id = ?', [$key, $id]);
            if (!$row) {
                throw new Problem('Ce brouillon n’est plus publiable.', 409);
            }
            $newStatus = $this->lifecycles->document($row['status'], 'publish');
            $date = Time::now();
            $config = $this->store->config();
            $document = $this->content->publishable($key, Input::fromJson($row['body']), $config, $this->origins->site(), $date);
            if (!in_array($config['defaultLocale'], $document['available_locales'], true) || !$document['sections']) {
                throw new Problem('Complète les textes visibles dans la langue de référence avant de publier.');
            }
            $older = $this->store->one("SELECT id, status FROM versions WHERE document_key = ? AND status = 'published'", [$key]);
            if ($older) {
                $status = $this->lifecycles->document($older['status'], 'archive');
                $this->store->execute('UPDATE versions SET status = ? WHERE id = ?', [$status, $older['id']]);
            }
            $this->store->execute("UPDATE versions SET status = ?, published_at = ?, published_by = 'operator' WHERE id = ?", [$newStatus, $date, $id]);
            $this->store->execute('UPDATE documents SET published_id = ?, active = 1 WHERE key = ?', [$id, $key]);
            $this->store->audit('document.published', $id);
        });
    }

    public function deleteDraft(string $key, string $id): void
    {
        $this->validateKey($key);
        $this->store->transact(function () use ($key, $id): void {
            if (!$this->store->execute("DELETE FROM versions WHERE document_key = ? AND id = ? AND status = 'draft'", [$key, $id])) {
                throw new Problem('Seul un brouillon peut être supprimé.', 409);
            }
            $this->store->audit('document.draft_deleted', $id);
        });
    }

    public function setVisibility(string $key, mixed $active): void
    {
        $this->validateKey($key);
        if (!is_bool($active)) {
            throw new Problem('Visibilité invalide.');
        }
        $this->store->transact(function () use ($key, $active): void {
            $profile = $this->store->config()['profile'];
            $required = match ($key) {
                'notice' => $profile['france'] === true,
                'privacy' => $profile['personalData'] === true,
                'sales' => $profile['consumerSales'] === true && $profile['france'] === true,
                default => false,
            };
            if (!$active && $required) {
                throw new Problem('Le profil exige la publication de ce document.', 409);
            }
            if ($active && !$this->store->one('SELECT published_id FROM documents WHERE key = ?', [$key])['published_id']) {
                throw new Problem('Publie une version avant de rendre ce document visible.', 409);
            }
            $this->store->execute('UPDATE documents SET active = ? WHERE key = ?', [(int) $active, $key]);
            $this->store->audit($active ? 'document.shown' : 'document.hidden', $key);
        });
    }

    private function validateKey(string $key): void
    {
        if (!isset(DocumentContent::LABELS[$key])) {
            throw new Problem('Document inconnu.', 404);
        }
    }
}
