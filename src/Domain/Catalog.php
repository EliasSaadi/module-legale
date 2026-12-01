<?php

declare(strict_types=1);

namespace App\Domain;

use Symfony\Component\HttpKernel\KernelInterface;

final class Catalog
{
    private ?array $data = null;

    public function __construct(private readonly KernelInterface $kernel)
    {
    }

    public function profileFields(): array
    {
        return $this->data()['profileFields'];
    }

    public function hasRule(string $id): bool
    {
        return in_array($id, array_column($this->data()['rules'], 'id'), true);
    }

    public function evaluate(array $profile): array
    {
        $today = substr(Time::now(), 0, 10);
        $result = [];
        foreach ($this->data()['rules'] as $entry) {
            $unknown = false;
            $excluded = false;
            foreach ($entry['when'] as $key => $expected) {
                $actual = $profile[$key] ?? null;
                if ($actual === null) {
                    $unknown = true;
                } elseif ($actual !== $expected) {
                    $excluded = true;
                    break;
                }
            }
            unset($entry['when']);
            $entry['applicability'] = $excluded ? 'excluded' : ($unknown ? 'review' : 'applies');
            $entry['upcoming'] = isset($entry['effective']) && $entry['effective'] > $today;
            $result[] = $entry;
        }

        return $result;
    }

    private function data(): array
    {
        if ($this->data === null) {
            $json = file_get_contents($this->kernel->getProjectDir().'/config/legal-rules.json');
            if ($json === false) {
                throw new \RuntimeException('Le catalogue légal est indisponible.');
            }
            $this->data = Input::fromJson($json);
        }

        return $this->data;
    }
}
