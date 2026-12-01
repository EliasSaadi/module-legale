<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Input;
use App\Domain\Proofs;
use App\Domain\Sellers;
use App\Domain\Tasks;
use App\Http\JsonInput;
use App\Security\Connector;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/v1/connector')]
final class ConnectorController extends AbstractController
{
    public function __construct(
        private readonly Connector $connector,
        private readonly Tasks $tasks,
        private readonly Proofs $proofs,
        private readonly Sellers $sellers,
    ) {
    }

    #[Route('/claim', methods: ['POST'])]
    public function claim(Request $request): JsonResponse
    {
        $this->connector->authenticate($request);

        return $this->json(['task' => $this->tasks->claim()]);
    }

    #[Route('/tasks/{id}/result', methods: ['POST'])]
    public function result(Request $request, string $id): JsonResponse
    {
        $this->connector->authenticate($request);
        $this->tasks->complete(Input::id($id), JsonInput::read($request, 4096));

        return $this->json(new \stdClass());
    }

    #[Route('/acceptances', methods: ['POST'])]
    public function accept(Request $request): JsonResponse
    {
        $this->connector->authenticate($request);

        return $this->json($this->proofs->recordAcceptance(JsonInput::read($request, 4096)), 201);
    }

    #[Route('/sellers/{ref}', methods: ['GET'])]
    public function seller(Request $request, string $ref): JsonResponse
    {
        $this->connector->authenticate($request);

        return $this->json($this->sellers->check(Input::id($ref)));
    }
}
