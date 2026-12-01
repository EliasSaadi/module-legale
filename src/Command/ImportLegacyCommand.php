<?php

declare(strict_types=1);

namespace App\Command;

use App\Domain\Input;
use App\Domain\LegacyImport;
use App\Domain\Problem;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:legal:import', description: 'Reprend les publications et l’historique d’un export Proskage.')]
final class ImportLegacyCommand extends Command
{
    public function __construct(private readonly LegacyImport $import)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('source', InputArgument::REQUIRED, 'Chemin de l’export JSON ou - pour l’entrée standard.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $source = (string) $input->getArgument('source');
        $io = new SymfonyStyle($input, $output);
        $contents = $source === '-' ? stream_get_contents(STDIN, 21000001) : (
            is_file($source) && is_readable($source) ? file_get_contents($source, false, null, 0, 21000001) : false
        );
        if ($contents === false || strlen($contents) > 21000000) {
            $io->error('L’export doit être un fichier JSON lisible de moins de 21 Mo.');

            return self::INVALID;
        }

        try {
            $result = $this->import->import(Input::fromJson(preg_replace('/^\xEF\xBB\xBF/', '', $contents)));
        } catch (Problem|\JsonException $error) {
            $io->error($error->getMessage());

            return self::FAILURE;
        }
        $io->success(sprintf('%d documents et %d versions importés.', $result['documents'], $result['versions']));

        return self::SUCCESS;
    }
}
