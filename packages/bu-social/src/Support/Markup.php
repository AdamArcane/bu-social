<?php

declare(strict_types=1);

namespace bu\Social\Support;

use Illuminate\Support\HtmlString;
use League\CommonMark\Environment\Environment;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\MarkdownParser;

/**
 * The one place a member's writing becomes something to show.
 *
 * Posts, discussions and replies are stored as the restricted Markdown the editor writes (see
 * MarkupExtension). html() is the only way it reaches a page, and plain() the only way it reaches
 * a preview, a notification or a list. Single newlines stay line breaks, so posts written before
 * the editor existed read as they always did.
 */
final class Markup
{
    private readonly Environment $environment;

    public function __construct()
    {
        $this->environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 8,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
        $this->environment->addExtension(new MarkupExtension());
    }

    public function html(string $text): HtmlString
    {
        return new HtmlString(trim((new MarkdownConverter($this->environment))->convert($text)->getContent()));
    }

    /** The words only, on one line: for previews, where syntax and block structure would be noise. */
    public function plain(string $text): string
    {
        $words = '';
        foreach ((new MarkdownParser($this->environment))->parse($text)->iterator() as $node) {
            $words .= match (true) {
                $node instanceof Text => $node->getLiteral(),
                $node instanceof Newline => ' ',
                $node instanceof AbstractBlock && ! $node instanceof Document => ' ',
                default => '',
            };
        }

        return trim((string) preg_replace('/\s+/u', ' ', $words));
    }
}
