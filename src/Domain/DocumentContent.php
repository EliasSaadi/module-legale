<?php

declare(strict_types=1);

namespace App\Domain;

final class DocumentContent
{
    public const LABELS = [
        'notice' => 'Mentions légales',
        'privacy' => 'Politique de confidentialité',
        'terms' => 'Conditions générales d’utilisation',
        'sales' => 'Conditions générales de vente',
        'accessibility' => 'Accessibilité',
        'moderation' => 'Règles de modération',
    ];

    private const TOKENS = [
        'legalName', 'legalForm', 'address', 'email', 'phone', 'rcs', 'vat',
        'dpoEmail', 'mediatorName', 'mediatorUrl', 'cancelUrl',
    ];

    private const CONDITIONS = ['commerce', 'consumerFacing', 'nonEssentialCookies', 'essentialCookiesOnly'];

    public function normalize(array $value): array
    {
        $sections = [];
        $seen = [];
        foreach (Input::list($value['sections'] ?? null, 'Sections invalides.', 100) as $rawSection) {
            $section = Input::object($rawSection, 'Section');
            $id = Input::match($section['id'] ?? null, '/^[a-z0-9][a-z0-9_-]{0,79}$/D', 'Identifiant de section');
            if (isset($seen[$id])) {
                throw new Problem('Les identifiants de section doivent être distincts.');
            }
            $seen[$id] = true;
            $requires = $section['requires'] ?? null;
            if ($requires !== null && !in_array($requires, self::CONDITIONS, true)) {
                throw new Problem('Condition de section inconnue.');
            }
            $position = $section['position'] ?? null;
            if ($position !== null && (!is_int($position) || $position < 0 || $position > 999)) {
                throw new Problem('Position de section invalide.');
            }

            $blocks = [];
            foreach (Input::list($section['blocks'] ?? null, 'Blocs invalides.', 50) as $rawBlock) {
                $block = Input::object($rawBlock, 'Bloc');
                if (!in_array($block['kind'] ?? null, ['markdown', 'draft'], true)) {
                    throw new Problem('Type de bloc inconnu.');
                }
                $blocks[] = ['kind' => $block['kind'], 'text' => $this->localized($block['text'] ?? null, 'Texte')];
            }
            $sections[] = [
                'id' => $id,
                ...($requires !== null ? ['requires' => $requires] : []),
                ...($position !== null ? ['position' => $position] : []),
                'title' => $this->localized($section['title'] ?? null, 'Titre de section'),
                'blocks' => $blocks,
            ];
        }

        return [
            'version' => Input::match(Input::text($value['version'] ?? null, 'Numéro de version', 32), '/^\d+(?:\.\d+){0,2}$/D', 'Numéro de version'),
            'title' => $this->localized($value['title'] ?? null, 'Titre'),
            'intro' => $this->localized($value['intro'] ?? null, 'Introduction'),
            'sections' => $sections,
        ];
    }

    public function publishable(string $key, array $version, array $config, string $origin, string $date): array
    {
        $document = $this->project($key, $version, $config, $origin, $date);

        return [...$document, 'digest' => Input::digest($document)];
    }

    public function preview(string $key, array $version, array $config, string $origin, string $locale): array
    {
        return $this->project($key, $version, $config, $origin, null, $locale);
    }

    private function project(string $key, array $version, array $config, string $origin, ?string $date, ?string $previewLocale = null): array
    {
        $settings = $config['settings'];
        $conditions = [
            'commerce' => $settings['commerce']['enabled'],
            'consumerFacing' => $settings['commerce']['enabled'] && $settings['commerce']['consumer_facing'],
            'nonEssentialCookies' => $settings['privacy']['uses_non_essential_cookies'],
            'essentialCookiesOnly' => !$settings['privacy']['uses_non_essential_cookies'],
        ];
        $sections = [];
        $texts = [$version['title'], $version['intro']];
        foreach ($version['sections'] as $section) {
            if (isset($section['requires']) && !$conditions[$section['requires']]) {
                continue;
            }
            $blocks = array_values(array_filter($section['blocks'], static fn (array $block): bool => $block['kind'] === 'markdown'));
            if ($blocks) {
                $sections[] = ['id' => $section['id'], 'title' => $section['title'], 'blocks' => $blocks];
                $texts[] = $section['title'];
                array_push($texts, ...array_column($blocks, 'text'));
            }
        }
        $locales = $previewLocale !== null
            ? [$previewLocale]
            : array_filter(array_keys($version['title']), static function (string $locale) use ($texts): bool {
                foreach ($texts as $text) {
                    if ('' === trim($text[$locale] ?? '')) {
                        return false;
                    }
                }

                return true;
            });
        sort($locales, SORT_STRING);
        $default = $config['defaultLocale'];
        if (in_array($default, $locales, true)) {
            $locales = array_values(array_diff($locales, [$default]));
            array_unshift($locales, $default);
        }
        $variables = $this->tokens($settings);
        $translate = static function (array $text) use ($locales, $variables): array {
            $result = [];
            foreach ($locales as $locale) {
                $result[$locale] = preg_replace_callback('/\{\{(\w+)\}\}/', static fn (array $match): string => $variables[$match[1]] ?? '', $text[$locale] ?? '');
            }

            return $result;
        };
        return [
            'key' => $key,
            'version' => $version['version'],
            'updated_at' => $date,
            'title' => $translate($version['title']),
            'intro' => $translate($version['intro']),
            'sections' => array_map(static fn (array $section): array => [
                'id' => $section['id'],
                'title' => $translate($section['title']),
                'blocks' => array_map(static fn (array $block): array => [
                    'kind' => $block['kind'],
                    'text' => $translate($block['text']),
                ], $section['blocks']),
            ], $sections),
            'available_locales' => $locales,
            'facts' => $key === 'notice' ? ['publisher' => $settings['publisher'], 'host' => $settings['host']] : null,
            'site_origin' => $origin,
        ];
    }

    private function localized(mixed $value, string $label): array
    {
        $entries = Input::object($value, $label);
        if (count($entries) > 60) {
            throw new Problem('Trop de langues dans le même texte.');
        }
        foreach ($entries as $locale => $text) {
            Input::match($locale, Input::LOCALE_PATTERN, 'Langue');
            $content = Input::text($text, $label, 20000, true);
            preg_match_all('/\{\{(\w+)\}\}/', $content, $matches);
            foreach ($matches[1] as $token) {
                if (!in_array($token, self::TOKENS, true)) {
                    throw new Problem('Variable inconnue '.$token.'.');
                }
            }
            $entries[$locale] = $content;
        }

        return $entries;
    }

    private function tokens(array $settings): array
    {
        $publisher = $settings['publisher'];

        return [
            'legalName' => $publisher['legal_name'], 'legalForm' => $publisher['legal_form'],
            'address' => $publisher['address'], 'email' => $publisher['email'], 'phone' => $publisher['phone'],
            'rcs' => $publisher['rcs'], 'vat' => $publisher['vat'],
            'dpoEmail' => $settings['privacy']['dpo_email'],
            'mediatorName' => $settings['commerce']['mediator']['name'],
            'mediatorUrl' => $settings['commerce']['mediator']['url'],
            'cancelUrl' => $settings['commerce']['cancel_url'],
        ];
    }
}
