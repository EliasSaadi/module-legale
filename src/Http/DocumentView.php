<?php

declare(strict_types=1);

namespace App\Http;

final class DocumentView
{
    private const IDENTITY = [
        'legal_name' => ['Nom ou raison sociale', 'Legal name'],
        'legal_form' => ['Forme juridique', 'Legal form'],
        'capital' => ['Capital social', 'Share capital'],
        'address' => ['Adresse', 'Address'],
        'rcs' => ['Immatriculation', 'Registration'],
        'siret' => ['SIRET', 'SIRET'],
        'vat' => ['TVA', 'VAT'],
        'phone' => ['Téléphone', 'Phone'],
        'email' => ['E-mail', 'Email'],
        'publication_director' => ['Direction de la publication', 'Publication director'],
        'name' => ['Nom', 'Name'],
    ];

    public function __construct(private readonly Markdown $markdown)
    {
    }

    public function context(array $document, string $lang): array
    {
        $sections = [];
        foreach ($document['sections'] as $section) {
            $sections[] = [
                'id' => $section['id'], 'title' => $section['title'][$lang],
                'blocks' => array_map(fn (array $block): string => $this->markdown->render($block['text'][$lang]), $section['blocks']),
            ];
        }
        $english = explode('-', $lang)[0] === 'en';
        $facts = [];
        foreach ($document['facts'] ?? [] as $group => $entries) {
            foreach ($entries as $key => $value) {
                if ($value !== '' && isset(self::IDENTITY[$key])) {
                    $facts[$group][self::IDENTITY[$key][$english ? 1 : 0]] = $value;
                }
            }
        }

        return [
            'lang' => $lang, 'english' => $english, 'document' => $document,
            'intro' => $this->markdown->render($document['intro'][$lang]),
            'sections' => $sections, 'facts' => $facts,
        ];
    }
}
