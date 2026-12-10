<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Consents;
use App\Domain\Documents;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Requests;
use App\Domain\Store;
use App\Http\JsonInput;
use App\Http\Markdown;
use App\Http\Origins;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

final class PublicController extends AbstractController
{
    private const WITHDRAWAL_DECLARATIONS = [
        'fr' => 'Je me rétracte du contrat identifié par la référence indiquée.',
        'en' => 'I hereby withdraw from the contract identified by the reference shown.',
    ];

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

    public function __construct(
        private readonly Store $store,
        private readonly Documents $documents,
        private readonly Requests $requests,
        private readonly Consents $consents,
        private readonly Markdown $markdown,
        private readonly Origins $origins,
        private readonly RateLimiterFactory $consentLimiter,
        private readonly RateLimiterFactory $requestLimiter,
    ) {
    }

    #[Route('/health', name: 'legal_health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        $ready = $this->store->one('SELECT singleton FROM configuration WHERE singleton = 1') !== null;

        return $this->json(['status' => $ready ? 'ok' : 'unavailable'], $ready ? 200 : 503);
    }

    #[Route('/', name: 'legal_public', methods: ['GET'])]
    public function home(Request $request): Response
    {
        $lang = $this->language($request);

        return $this->render('public/index.html.twig', ['lang' => $lang, 'site' => $this->siteInfo($lang)]);
    }

    #[Route('/pages/{key}', name: 'legal_document', methods: ['GET'])]
    public function document(Request $request, string $key): Response
    {
        $document = $this->documents->publicVersion($key);
        $selected = $request->query->getString('lang', '');
        $lang = in_array($selected, $document['available_locales'], true) ? $selected : $document['available_locales'][0];
        if ($lang !== $selected && $selected !== '') {
            foreach ($document['available_locales'] as $candidate) {
                if (explode('-', $candidate)[0] === $selected) {
                    $lang = $candidate;
                    break;
                }
            }
        }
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

        return $this->render('public/document.html.twig', [
            'lang' => $lang, 'english' => $english, 'document' => $document,
            'intro' => $this->markdown->render($document['intro'][$lang]),
            'sections' => $sections, 'facts' => $facts,
        ]);
    }

    #[Route('/rights', name: 'legal_rights', methods: ['GET', 'POST'])]
    public function rights(Request $request): Response
    {
        $lang = $this->language($request);
        $types = $this->requests->available($this->store->config()['profile'], $lang);
        $type = $request->query->getString('type', $request->query->getString('choice', 'access'));
        $form = ['type' => isset($types[$type]) ? $type : 'access'];
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('public-request', $request->request->getString('_csrf_token'))) {
                throw new Problem('Jeton de formulaire invalide.', 403);
            }
            $step = $request->request->getString('step', 'review');
            if (in_array($step, ['edit', 'confirm'], true)) {
                return $this->handleReviewedRequest($request, $lang, $types, $step);
            }
            $form = $this->readForm($request);
            try {
                ['type' => $type, 'body' => $body] = $this->requests->submissions($form);
                if (!isset($types[$type])) {
                    throw new Problem('Le site n’a pas activé ce type de demande.', 404);
                }
            } catch (Problem $problem) {
                return $this->renderRights($lang, $types, $form, $problem->getMessage(), $problem->getStatusCode());
            }
            $id = Input::newId();
            $session = $request->getSession();
            $pending = $session->get('legal_pending', []);
            $declaration = $type === 'withdraw' ? self::WITHDRAWAL_DECLARATIONS[$lang] : null;
            $pending[$id] = [
                'id' => $id, 'type' => $type, ...$body, 'expires' => time() + 1800,
                ...($declaration !== null ? ['declaration' => $declaration] : []),
            ];
            $session->set('legal_pending', array_slice($pending, -5, null, true));

            return $this->render('public/review.html.twig', [
                'lang' => $lang, 'type' => $type, 'title' => $types[$type], 'body' => $body, 'id' => $id,
                'declaration' => $declaration,
            ]);
        }

        return $this->renderRights($lang, $types, $form);
    }

    #[Route('/rights/received/{id}', name: 'legal_request_received', methods: ['GET'])]
    public function received(Request $request, string $id): Response
    {
        $receipt = $this->sessionReceipt($request, $id);

        return $this->render('public/received.html.twig', ['lang' => $this->language($request), 'receipt' => $receipt]);
    }

    #[Route('/rights/receipt/{id}', name: 'legal_request_receipt', methods: ['GET'])]
    public function receipt(Request $request, string $id): Response
    {
        $receipt = $this->sessionReceipt($request, $id);
        $lang = $this->language($request);
        $english = $lang === 'en';
        $withdrawal = ($receipt['type'] ?? null) === 'withdraw';
        $dateLabel = $withdrawal
            ? ($english ? 'Submitted at (UTC): ' : 'Date et heure de dépôt (UTC) : ')
            : ($english ? 'Received: ' : 'Date de réception : ');
        $lines = [
            $english ? 'Acknowledgement of receipt' : 'Accusé de réception',
            ($english ? 'Submission ID: ' : 'Identifiant de dépôt : ').$receipt['id'],
            $dateLabel.$receipt['receivedAt'],
            ($english ? 'Request: ' : 'Objet : ').$receipt['label'],
        ];
        if ($withdrawal) {
            $original = $this->requests->originalWithdrawal($receipt['id']);
            if ($original === null) {
                throw new Problem('Accusé introuvable.', 404);
            }
            $lines[] = '';
            $lines[] = ($english ? 'Name: ' : 'Nom et prénom : ').$original['name'];
            $lines[] = ($english ? 'Delivery email address: ' : 'Adresse e-mail de réception : ').$original['email'];
            $lines[] = ($english ? 'Contract reference: ' : 'Référence du contrat : ').$original['reference'];
            $lines[] = ($english ? 'Declaration: ' : 'Déclaration : ').($receipt['declaration'] ?? self::WITHDRAWAL_DECLARATIONS[$lang]);
            if ($original['details'] !== '') {
                $lines[] = $english ? 'Additional details:' : 'Précisions :';
                $lines[] = $original['details'];
            }
        } elseif ($receipt['reference'] !== '') {
            $lines[] = ($english ? 'Reference: ' : 'Référence : ').$receipt['reference'];
        }

        return new Response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="accuse-'.$id.'.txt"',
        ]);
    }

    #[Route('/v1/site', methods: ['GET'])]
    public function site(Request $request): JsonResponse
    {
        return $this->json($this->siteInfo($this->language($request)));
    }

    #[Route('/v1/legal/settings', methods: ['GET'])]
    public function settings(): JsonResponse
    {
        return $this->json($this->store->config()['settings']);
    }

    #[Route('/v1/legal/documents', methods: ['GET'])]
    public function documentIndex(): JsonResponse
    {
        $documents = $this->documents->publicIndex();

        return $this->json(['documents' => $documents, 'active_keys' => array_column($documents, 'key')]);
    }

    #[Route('/v1/legal/documents/{key}', methods: ['GET'])]
    public function documentData(string $key): JsonResponse
    {
        return $this->json($this->documents->publicVersion($key));
    }

    #[Route('/v1/consents', methods: ['POST'])]
    public function saveConsent(Request $request): JsonResponse
    {
        $site = $this->origins->requireAllowed($request);
        $this->limit($request, $this->consentLimiter);

        return $this->json($this->consents->save(JsonInput::read($request, 8_000), $site), 201);
    }

    #[Route('/v1/consents/restore', methods: ['POST'])]
    public function restoreConsent(Request $request): JsonResponse
    {
        $site = $this->origins->requireAllowed($request);
        $this->limit($request, $this->consentLimiter);
        $id = Input::id(JsonInput::read($request, 1_024)['id'] ?? null);

        return $this->json(['receipt' => $this->consents->restore($id, $site)]);
    }

    #[Route('/v1/requests', methods: ['POST'])]
    public function receiveRequest(Request $request): JsonResponse
    {
        $this->origins->requireAllowed($request);
        $this->limit($request, $this->requestLimiter);

        return $this->json($this->requests->receive(JsonInput::read($request, 16_000)), 201);
    }

    private function siteInfo(string $lang): array
    {
        $config = $this->store->config();
        $documents = array_map(fn (array $doc): array => [
            'key' => $doc['key'], 'label' => $doc['title'][$lang] ?? $doc['title'][$doc['available_locales'][0]],
            'url' => '/pages/'.$doc['key'],
        ], $this->documents->publicIndex($config));

        return [
            'name' => $config['settings']['publisher']['legal_name'],
            'documents' => $documents,
            'requestTypes' => $this->requests->available($config['profile'], $lang),
            'consent' => $this->consents->policy($config),
            'trackerConfigurationMissing' => $config['settings']['privacy']['uses_non_essential_cookies'] && !$config['categories'],
        ];
    }

    private function renderRights(string $lang, array $types, array $form, ?string $error = null, int $status = 200): Response
    {
        return $this->render('public/rights.html.twig', [
            'lang' => $lang, 'types' => $types, 'form' => $form, 'error' => $error,
            'privacyAvailable' => in_array('privacy', array_column($this->documents->publicIndex(), 'key'), true),
        ], new Response(status: $status));
    }

    private function readForm(Request $request): array
    {
        $form = [];
        foreach (['type', 'name', 'email', 'details', 'reference', 'resource'] as $key) {
            $form[$key] = $request->request->getString($key);
        }
        $form['goodFaith'] = $request->request->getString('goodFaith') === '1';
        $form['protectedNotice'] = $request->request->getString('protectedNotice') === '1';

        return $form;
    }

    private function handleReviewedRequest(Request $request, string $lang, array $types, string $step): Response
    {
        $id = Input::id($request->request->getString('pending'));
        $session = $request->getSession();
        $pending = $session->get('legal_pending', []);
        $receipts = $session->get('legal_receipts', []);
        $data = $pending[$id] ?? null;
        if (!$data || $data['expires'] < time()) {
            if (isset($receipts[$id])) {
                return $this->redirectToRoute('legal_request_received', ['id' => $id, 'lang' => $lang], 303);
            }

            return $this->renderRights($lang, $types, ['type' => 'access'], 'La vérification a expiré. Dépose la demande de nouveau.', 409);
        }
        if ($step === 'edit') {
            unset($pending[$id]);
            $session->set('legal_pending', $pending);

            return $this->renderRights($lang, $types, $data);
        }
        try {
            $this->limit($request, $this->requestLimiter);
            $result = $this->requests->receive($data);
        } catch (Problem $problem) {
            return $this->renderRights($lang, $types, $data, $problem->getMessage(), $problem->getStatusCode());
        }
        unset($pending[$id]);
        $session->set('legal_pending', $pending);
        $receipts[$id] = [
            ...$result, 'label' => $types[$data['type']] ?? $data['type'], 'reference' => $data['reference'],
            ...($data['type'] === 'withdraw' ? ['declaration' => $data['declaration'] ?? self::WITHDRAWAL_DECLARATIONS[$lang]] : []),
        ];
        $session->set('legal_receipts', array_slice($receipts, -10, null, true));

        return $this->redirectToRoute('legal_request_received', ['id' => $id, 'lang' => $lang], 303);
    }

    private function sessionReceipt(Request $request, string $id): array
    {
        $receipt = $request->getSession()->get('legal_receipts', [])[Input::id($id)] ?? null;
        if (!$receipt) {
            throw new Problem('Accusé introuvable.', 404);
        }

        return $receipt;
    }

    private function limit(Request $request, RateLimiterFactory $factory): void
    {
        if (!$factory->create($request->getClientIp() ?? 'unknown')->consume(1)->isAccepted()) {
            throw new Problem('Trop de demandes. Réessaie plus tard.', 429);
        }
    }

    private function language(Request $request): string
    {
        return $request->query->getString('lang') === 'en' ? 'en' : 'fr';
    }
}
