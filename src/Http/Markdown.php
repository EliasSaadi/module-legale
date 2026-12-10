<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Input;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

final class Markdown
{
    private readonly MarkdownConverter $converter;

    public function __construct(Origins $origins)
    {
        $environment = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 30,
            'max_delimiters_per_line' => 1000,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());
        $environment->addEventListener(DocumentParsedEvent::class, static function (DocumentParsedEvent $event) use ($origins): void {
            $walker = $event->getDocument()->walker();
            while ($step = $walker->next()) {
                $node = $step->getNode();
                if ($step->isEntering() && $node instanceof Link) {
                    $node->setUrl(Input::webUrl($node->getUrl(), $origins->site()) ?? '#');
                }
            }
        });
        $this->converter = new MarkdownConverter($environment);
    }

    public function render(string $text): string
    {
        return $this->converter->convert($text)->getContent();
    }
}
