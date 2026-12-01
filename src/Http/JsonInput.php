<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Input;
use App\Domain\Problem;
use Symfony\Component\HttpFoundation\Request;

final class JsonInput
{
    public static function read(Request $request, int $maxBytes = 1_000_000): array
    {
        if (!preg_match('/^application\/json(?:\s*;|$)/i', $request->headers->get('Content-Type', ''))) {
            throw new Problem('Une requête JSON est requise.', 415);
        }
        $contents = $request->getContent();
        if (strlen($contents) > $maxBytes) {
            throw new Problem('La requête est trop volumineuse.', 413);
        }
        if (!str_starts_with(ltrim($contents), '{')) {
            throw new Problem('La requête doit contenir un objet JSON.');
        }
        try {
            return Input::fromJson($contents);
        } catch (\JsonException) {
            throw new Problem('JSON invalide.');
        }
    }
}
