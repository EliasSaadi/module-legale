<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Catalog;
use App\Domain\Configuration;
use App\Domain\Documents;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Proofs;
use App\Domain\Requests;
use App\Domain\Sellers;
use App\Domain\Store;
use App\Domain\Time;
use App\Http\DocumentView;
use App\Http\JsonInput;
use App\Http\Origins;
use App\Security\Connector;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class AdminController extends AbstractController
{
    public function __construct(
        private readonly Store $store,
        private readonly Documents $documents,
        private readonly Configuration $configuration,
        private readonly Catalog $catalog,
        private readonly Requests $requests,
        private readonly Proofs $proofs,
        private readonly Sellers $sellers,
        private readonly Connector $connector,
        private readonly Origins $origins,
        private readonly CsrfTokenManagerInterface $tokens,
    ) {
    }

    #[Route('/admin/login', name: 'legal_admin_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authentication): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('legal_admin');
        }

        return $this->render('admin/login.html.twig', ['failed' => $authentication->getLastAuthenticationError() !== null]);
    }

    #[Route('/admin/logout', name: 'legal_admin_logout', methods: ['POST'])]
    public function logout(): never
    {
        throw new \LogicException('La déconnexion doit être traitée par Symfony Security.');
    }

    #[Route('/admin', name: 'legal_admin', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/index.html.twig');
    }

    #[Route('/v1/admin/session', methods: ['GET'])]
    public function session(): JsonResponse
    {
        return $this->json(['csrf' => $this->tokens->getToken('admin-api')->getValue()]);
    }

    #[Route('/v1/admin/logout', methods: ['POST'])]
    public function logoutApi(Request $request, Security $security): JsonResponse
    {
        $this->protect($request);
        $security->logout(false);

        return $this->ok();
    }

    #[Route('/v1/admin/state', methods: ['GET'])]
    public function state(): JsonResponse
    {
        $config = $this->store->config();
        $byId = array_column($this->store->all('SELECT * FROM rule_evidence'), null, 'rule_id');
        $rules = array_map(static fn (array $rule): array => [...$rule, 'evidence' => $byId[$rule['id']] ?? null], $this->catalog->evaluate($config['profile']));

        return $this->json([
            'config' => $config,
            'connectorEnabled' => $this->connector->enabled(),
            'profileFields' => $this->catalog->profileFields(),
            'sellerChecks' => Sellers::CHECKS,
            'rules' => $rules,
            'documents' => $this->documents->adminIndex(),
            'requests' => $this->requests->index(),
        ]);
    }

    #[Route('/v1/admin/audit', methods: ['GET'])]
    public function audit(): JsonResponse
    {
        return $this->json($this->store->all('SELECT * FROM audit ORDER BY seq DESC LIMIT 200'));
    }

    #[Route('/v1/admin/config', methods: ['PUT'])]
    public function configure(Request $request): JsonResponse
    {
        $this->protect($request);
        $config = $this->configuration->normalize(JsonInput::read($request));
        $this->store->transact(function () use ($config): void {
            $this->store->writeConfig($config);
            $this->store->audit('configuration.updated', 'site');
        });

        return $this->ok();
    }

    #[Route('/v1/admin/rules/{id}', methods: ['PUT'])]
    public function rule(Request $request, string $id): JsonResponse
    {
        $this->protect($request);
        if (!$this->catalog->hasRule($id)) {
            throw new Problem('Obligation inconnue.', 404);
        }
        $value = JsonInput::read($request, 8_000);
        $status = $value['status'] ?? null;
        if (!in_array($status, ['planned', 'in_progress', 'documented'], true)) {
            throw new Problem('État de suivi invalide.');
        }
        $reference = Input::text($value['reference'] ?? '', 'Référence de la preuve', 2000, $status !== 'documented');
        $this->store->transact(function () use ($id, $status, $reference): void {
            $this->store->execute(<<<'SQL'
                INSERT INTO rule_evidence (rule_id, status, reference, updated_at) VALUES (?, ?, ?, ?)
                ON CONFLICT(rule_id) DO UPDATE SET status = excluded.status, reference = excluded.reference, updated_at = excluded.updated_at
                SQL, [$id, $status, $reference, Time::now()]);
            $this->store->audit('obligation.updated', $id);
        });

        return $this->ok();
    }

    #[Route('/v1/admin/documents/{key}/preview', methods: ['POST'])]
    public function documentPreview(Request $request, string $key, DocumentView $view): JsonResponse
    {
        $this->protect($request);
        $lang = Input::match($request->query->getString('lang'), Input::LOCALE_PATTERN, 'Langue');
        $document = $this->documents->preview($key, JsonInput::read($request), $lang);

        return $this->json(['html' => $this->renderView('public/_document.html.twig', $view->context($document, $lang))]);
    }

    #[Route('/v1/admin/documents/{key}/versions', methods: ['POST'])]
    public function createVersion(Request $request, string $key): JsonResponse
    {
        $this->protect($request);

        return $this->json($this->documents->saveDraft($key, JsonInput::read($request)), 201);
    }

    #[Route('/v1/admin/documents/{key}/versions/{id}', methods: ['GET', 'PUT', 'DELETE'])]
    public function version(Request $request, string $key, string $id): JsonResponse
    {
        $id = Input::id($id);
        if ($request->isMethod('GET')) {
            return $this->json($this->documents->version($key, $id));
        }
        $this->protect($request);
        if ($request->isMethod('PUT')) {
            return $this->json($this->documents->saveDraft($key, JsonInput::read($request), $id));
        }
        $this->documents->deleteDraft($key, $id);

        return $this->ok();
    }

    #[Route('/v1/admin/documents/{key}/versions/{id}/publish', methods: ['POST'])]
    public function publish(Request $request, string $key, string $id): JsonResponse
    {
        $this->protect($request);
        $this->documents->publish($key, Input::id($id));

        return $this->ok();
    }

    #[Route('/v1/admin/documents/{key}', methods: ['PATCH'])]
    public function visibility(Request $request, string $key): JsonResponse
    {
        $this->protect($request);
        $this->documents->setVisibility($key, JsonInput::read($request, 4096)['active'] ?? null);

        return $this->ok();
    }

    #[Route('/v1/admin/requests/{id}', methods: ['GET', 'POST'])]
    public function requestCase(Request $request, string $id): JsonResponse
    {
        $id = Input::id($id);
        if ($request->isMethod('GET')) {
            return $this->json($this->requests->get($id));
        }
        $this->protect($request);
        $this->requests->update($id, JsonInput::read($request, 16_000), $this->connector->enabled());

        return $this->ok();
    }

    #[Route('/v1/admin/sellers/{ref}', methods: ['GET', 'PUT', 'DELETE'])]
    public function seller(Request $request, string $ref): JsonResponse
    {
        $ref = Input::id($ref);
        if ($request->isMethod('GET')) {
            $seller = $this->sellers->get($ref);

            return $seller ? $this->json($seller) : new JsonResponse('null', json: true);
        }
        $this->protect($request);
        if ($request->isMethod('PUT')) {
            $this->sellers->save($ref, JsonInput::read($request, 8_000));
        } else {
            $this->sellers->purge($ref);
        }

        return $this->ok();
    }

    #[Route('/v1/admin/proofs', methods: ['GET'])]
    public function proof(Request $request): JsonResponse
    {
        return $this->json($this->proofs->get($request->query->getString('kind'), Input::id($request->query->get('id'))));
    }

    #[Route('/v1/admin/proofs/purge', methods: ['POST'])]
    public function purgeProof(Request $request): JsonResponse
    {
        $this->protect($request);
        $value = JsonInput::read($request, 4096);
        $this->proofs->purge(Input::text($value['kind'] ?? null, 'Type de preuve', 40), Input::id($value['id'] ?? null));

        return $this->ok();
    }

    private function protect(Request $request): void
    {
        $this->origins->protectAdmin($request);
        if (!$this->isCsrfTokenValid('admin-api', $request->headers->get('X-Legal-CSRF', ''))) {
            throw new Problem('Jeton de formulaire invalide.', 403);
        }
    }

    private function ok(): JsonResponse
    {
        return $this->json(new \stdClass());
    }
}
