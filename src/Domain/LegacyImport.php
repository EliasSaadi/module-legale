<?php

declare(strict_types=1);

namespace App\Domain;

final class LegacyImport
{
    public function __construct(
        private readonly Store $store,
        private readonly Configuration $configuration,
        private readonly DocumentContent $contents,
    ) {
    }

    public function import(array $snapshot): array
    {
        if (($snapshot['format'] ?? null) !== 'proskage-legal-v1' || empty($snapshot['documents'])) {
            throw new Problem('Export Proskage inconnu ou vide.');
        }
        $docs = Input::list($snapshot['documents'], 'Liste de documents exportés invalide.', count(DocumentContent::LABELS));
        $settings = Input::object($snapshot['settings'] ?? [], 'Mentions');
        $privacy = Input::object($settings['privacy'] ?? [], 'Confidentialité');
        $config = $this->configuration->normalize([
            'defaultLocale' => $snapshot['default_locale'] ?? 'fr',
            'settings' => $settings,
            'profile' => [
                'france' => true,
                'personalData' => true,
                'trackers' => $privacy['uses_non_essential_cookies'] ?? null,
            ],
        ]);

        return $this->store->transact(function () use ($docs, $config): array {
            if ($this->store->configured() || $this->store->one('SELECT id FROM versions LIMIT 1')) {
                throw new Problem('L’import initial exige une instance vierge.', 409);
            }
            $versions = 0;
            $keys = [];
            $ids = [];
            foreach ($docs as $raw) {
                $doc = Input::object($raw, 'Document');
                $key = Input::text($doc['key'] ?? null, 'Clé de document', 40);
                $position = $doc['position'] ?? null;
                $active = $doc['active'] ?? null;
                if (!isset(DocumentContent::LABELS[$key]) || isset($keys[$key]) || !is_int($position) || !is_bool($active)) {
                    throw new Problem('Document exporté invalide ou dupliqué.');
                }
                $keys[$key] = true;
                $sourceId = Input::id($doc['id'] ?? null);
                $published = null;
                $numbers = [];
                foreach (Input::list($doc['versions'] ?? null, 'Versions exportées invalides.', 10000) as $rawVersion) {
                    $source = Input::object($rawVersion, 'Version');
                    $version = $this->contents->normalize($source);
                    $id = Input::id($source['id'] ?? null);
                    $status = $source['status'] ?? null;
                    if (isset($ids[$id]) || isset($numbers[$version['version']]) || !in_array($status, ['draft', 'published', 'archived'], true)) {
                        throw new Problem('Version exportée invalide ou dupliquée.');
                    }
                    $ids[$id] = true;
                    $numbers[$version['version']] = true;
                    $publishedAt = isset($source['published_at']) ? Time::iso($source['published_at']) : null;
                    if ($status === 'published') {
                        if ($published !== null || $publishedAt === null) {
                            throw new Problem('Version publiée incohérente dans l’export.');
                        }
                        $published = $id;
                    }
                    $this->store->execute(<<<'SQL'
                        INSERT INTO versions (id, document_key, version, status, body, created_at, created_by, published_at, published_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                        SQL, [
                        $id, $key, $version['version'], $status, Input::json($version),
                        Time::iso($source['created_at'] ?? null), $this->actor($source['created_by'] ?? null),
                        $publishedAt, $this->actor($source['published_by'] ?? null),
                    ]);
                    ++$versions;
                }
                if ($published !== ($doc['published_id'] ?? null)) {
                    throw new Problem('Version publiée incohérente dans l’export.');
                }
                $this->store->execute('UPDATE documents SET source_id = ?, position = ?, active = ?, published_id = ? WHERE key = ?', [
                    $sourceId, $position, (int) $active, $published, $key,
                ]);
            }
            $this->store->writeConfig($config);
            $this->store->audit('documents.legacy_imported', (string) $versions);

            return ['documents' => count($keys), 'versions' => $versions];
        });
    }

    private function actor(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!is_int($value) && !is_string($value)) {
            throw new Problem('Auteur invalide.');
        }

        return 'proskage:'.Input::match((string) $value, '/^\d{1,24}$/D', 'Auteur');
    }
}
