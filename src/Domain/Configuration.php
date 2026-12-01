<?php

declare(strict_types=1);

namespace App\Domain;

final class Configuration
{
    private const SETTINGS = [
        'publisher' => [
            'kind' => '', 'legal_name' => '', 'legal_form' => '', 'capital' => '',
            'address' => '', 'rcs' => '', 'siret' => '', 'vat' => '', 'phone' => '', 'email' => '',
            'publication_director' => '',
        ],
        'host' => ['name' => '', 'address' => '', 'phone' => ''],
        'privacy' => ['dpo_email' => '', 'uses_non_essential_cookies' => false],
        'accessibility' => ['level' => '', 'audited_at' => ''],
        'commerce' => [
            'enabled' => false, 'consumer_facing' => false,
            'mediator' => ['name' => '', 'address' => '', 'url' => ''], 'cancel_url' => '',
        ],
    ];

    public function __construct(private readonly Catalog $catalog)
    {
    }

    public function normalize(array $data): array
    {
        $settings = $this->fillSettings(self::SETTINGS, Input::object($data['settings'] ?? [], 'Mentions'));
        foreach ([
            'URL du médiateur' => $settings['commerce']['mediator']['url'],
            'URL de résiliation' => $settings['commerce']['cancel_url'],
        ] as $label => $url) {
            if ($url && !preg_match('/^https?:/i', Input::webUrl($url, 'https://example.invalid') ?? '')) {
                throw new Problem($label.' invalide.');
            }
        }

        $profile = $this->profile(Input::object($data['profile'] ?? [], 'Profil'));
        $categories = $this->categories($data['categories'] ?? []);
        if ($categories) {
            $profile['trackers'] = true;
        }
        $settings['privacy']['uses_non_essential_cookies'] =
            $profile['trackers'] ?? $settings['privacy']['uses_non_essential_cookies'];
        $rememberDays = $data['rememberDays'] ?? 180;
        if (!is_int($rememberDays) || $rememberDays < 1 || $rememberDays > 365) {
            throw new Problem('La durée de mémorisation doit être comprise entre 1 et 365 jours.');
        }

        return [
            'settings' => $settings, 'categories' => $categories, 'profile' => $profile,
            'rememberDays' => $rememberDays,
            'defaultLocale' => Input::match($data['defaultLocale'] ?? 'fr', Input::LOCALE_PATTERN, 'Langue de référence'),
        ];
    }

    private function fillSettings(array $shape, array $data): array
    {
        $result = [];
        foreach ($shape as $key => $fallback) {
            $value = $data[$key] ?? $fallback;
            if (is_array($fallback)) {
                $result[$key] = $this->fillSettings($fallback, Input::object($value, $key));
            } elseif (is_bool($fallback)) {
                if (!is_bool($value)) {
                    throw new Problem($key.' doit être un booléen.');
                }
                $result[$key] = $value;
            } else {
                $result[$key] = Input::text($value, $key, 1000, true);
            }
        }

        return $result;
    }

    private function profile(array $value): array
    {
        $profile = [];
        foreach ($this->catalog->profileFields() as $key => $label) {
            $answer = $value[$key] ?? null;
            if ($answer !== null && !is_bool($answer)) {
                throw new Problem('Réponse invalide pour '.$label.'.');
            }
            $profile[$key] = $answer;
        }
        if ($profile['marketplace'] ?? false) {
            $profile['platform'] = true;
        }
        if ($profile['platform'] ?? false) {
            $profile['hosting'] = true;
        }

        return $profile;
    }

    private function categories(mixed $value): array
    {
        $categories = [];
        $seen = ['necessary' => true];
        foreach (Input::list($value, 'Douze finalités facultatives au maximum.', 12) as $raw) {
            $category = Input::object($raw, 'Finalité');
            $id = Input::match($category['id'] ?? null, '/^[a-z][a-z0-9-]{0,31}$/D', 'Identifiant de finalité');
            if (isset($seen[$id])) {
                throw new Problem('Les identifiants de finalité doivent être distincts.');
            }
            $seen[$id] = true;
            $vendors = [];
            foreach (Input::list($category['vendors'] ?? [], 'Liste de prestataires invalide.', 50) as $rawVendor) {
                $vendor = Input::object($rawVendor, 'Prestataire');
                $url = Input::webUrl($vendor['url'] ?? null);
                if (!str_starts_with($url ?? '', 'https://')) {
                    throw new Problem('L’URL de confidentialité du prestataire doit être en HTTPS.');
                }
                $vendors[] = ['name' => Input::text($vendor['name'] ?? null, 'Nom du prestataire', 100), 'url' => $url];
            }
            $categories[] = [
                'id' => $id,
                'label' => Input::text($category['label'] ?? null, 'Libellé', 100),
                'purpose' => Input::text($category['purpose'] ?? null, 'Finalité', 500),
                'vendors' => $vendors,
            ];
        }

        return $categories;
    }
}
