<?php

declare(strict_types=1);

namespace App\Domain;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Workflow\WorkflowInterface;

final class Lifecycles
{
    public function __construct(
        #[Autowire(service: 'state_machine.document_lifecycle')]
        private readonly WorkflowInterface $documents,
        #[Autowire(service: 'state_machine.request_lifecycle')]
        private readonly WorkflowInterface $requests,
    ) {
    }

    public function document(string $current, string $action): string
    {
        return $this->apply($this->documents, $current, $action, 'Cette version ne peut plus changer de statut.');
    }

    public function request(string $current, string $action): string
    {
        return $this->apply($this->requests, $current, $action, 'Demande déjà clôturée.');
    }

    private function apply(WorkflowInterface $workflow, string $current, string $transition, string $error): string
    {
        $state = new LifecycleState($current);
        if (!$workflow->can($state, $transition)) {
            throw new Problem($error, 409);
        }
        $workflow->apply($state, $transition);

        return $state->status;
    }
}
