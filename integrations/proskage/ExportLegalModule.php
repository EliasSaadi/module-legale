<?php

namespace App\Console\Commands;

use App\Http\Resources\LegalSettingsResource;
use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Models\LegalSetting;
use App\Support\LocaleCompleteness;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

class ExportLegalModule extends Command
{
    protected $signature = 'legal:export {--output= : Nouveau fichier JSON local}';

    protected $description = 'Exporte la configuration et l’historique des documents légaux sur la sortie standard';

    public function handle(): int
    {
        $snapshot = (new LegalSetting)->getConnection()->transaction(function (): array {
            $settings = LegalSetting::query()->first() ?? new LegalSetting;
            $documents = LegalDocument::query()->with('versions')->orderBy('position')->get();

            return [
                'format' => 'proskage-legal-v1',
                'default_locale' => LocaleCompleteness::defaultLocale(),
                'settings' => (new LegalSettingsResource($settings))->resolve(),
                'documents' => $documents->map(fn (LegalDocument $document): array => [
                    'id' => $document->public_id,
                    'key' => $document->key,
                    'position' => $document->position,
                    'active' => (bool) $document->is_active,
                    'published_id' => $document->versions->firstWhere('id', $document->published_version_id)?->public_id,
                    'versions' => $document->versions->map(fn (LegalDocumentVersion $version): array => [
                        'id' => $version->public_id,
                        'version' => $version->version,
                        'status' => $version->status->value,
                        'title' => (object) $version->title,
                        'intro' => (object) $version->intro,
                        'sections' => $version->sections,
                        'created_at' => $version->created_at?->toIso8601String(),
                        'created_by' => $version->created_by,
                        'published_at' => $version->published_at?->toIso8601String(),
                        'published_by' => $version->published_by,
                    ])->values()->all(),
                ])->values()->all(),
            ];
        });

        $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $path = $this->option('output');
        if (is_string($path) && $path !== '') {
            return $this->writeSnapshot($path, $json.PHP_EOL);
        }

        $this->output->writeln($json, OutputInterface::OUTPUT_RAW);

        return self::SUCCESS;
    }

    private function writeSnapshot(string $path, string $contents): int
    {
        if (str_contains($path, '://')) {
            $this->error('Indique un chemin de fichier local.');

            return self::FAILURE;
        }

        $file = @fopen($path, 'xb');
        if ($file === false) {
            $this->error('Impossible de créer le fichier. Vérifie le dossier et choisis un nom disponible.');

            return self::FAILURE;
        }

        try {
            if (fwrite($file, $contents) !== strlen($contents)) {
                $this->error('L’écriture de l’export a été interrompue.');

                return self::FAILURE;
            }
        } finally {
            fclose($file);
        }

        return self::SUCCESS;
    }
}
