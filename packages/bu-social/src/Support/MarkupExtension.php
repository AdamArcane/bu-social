<?php

declare(strict_types=1);

namespace bu\Social\Support;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\Autolink\UrlAutolinkParser;
use League\CommonMark\Extension\CommonMark\Delimiter\Processor\EmphasisDelimiterProcessor;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\ListBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ListItem;
use League\CommonMark\Extension\CommonMark\Node\Inline\Emphasis;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\CommonMark\Node\Inline\Strong;
use League\CommonMark\Extension\CommonMark\Parser\Block\BlockQuoteStartParser;
use League\CommonMark\Extension\CommonMark\Parser\Block\HeadingStartParser;
use League\CommonMark\Extension\CommonMark\Parser\Block\ListBlockStartParser;
use League\CommonMark\Extension\CommonMark\Parser\Inline\CloseBracketParser;
use League\CommonMark\Extension\CommonMark\Parser\Inline\EscapableParser;
use League\CommonMark\Extension\CommonMark\Parser\Inline\OpenBracketParser;
use League\CommonMark\Extension\CommonMark\Renderer\Block\BlockQuoteRenderer;
use League\CommonMark\Extension\CommonMark\Renderer\Block\ListBlockRenderer;
use League\CommonMark\Extension\CommonMark\Renderer\Block\ListItemRenderer;
use League\CommonMark\Extension\CommonMark\Renderer\Inline\EmphasisRenderer;
use League\CommonMark\Extension\CommonMark\Renderer\Inline\LinkRenderer;
use League\CommonMark\Extension\CommonMark\Renderer\Inline\StrongRenderer;
use League\CommonMark\Extension\ConfigurableExtensionInterface;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\Inline\NewlineParser;
use League\CommonMark\Renderer\Block\DocumentRenderer;
use League\CommonMark\Renderer\Block\ParagraphRenderer;
use League\CommonMark\Renderer\Inline\NewlineRenderer;
use League\CommonMark\Renderer\Inline\TextRenderer;
use League\Config\ConfigurationBuilderInterface;
use Nette\Schema\Expect;

/**
 * The only Markdown a post can use: paragraphs, bold, italic, headings, bullet and numbered lists,
 * block quotes and links. Everything else (raw HTML, images, code, tables, rules) has no parser at
 * all, so it never becomes a node and is shown as the plain text it was typed as.
 */
final class MarkupExtension implements ConfigurableExtensionInterface
{
    public function configureSchema(ConfigurationBuilderInterface $builder): void
    {
        $builder->addSchema('commonmark', Expect::structure([
            'use_asterisk' => Expect::bool(true),
            'use_underscore' => Expect::bool(true),
            'enable_strong' => Expect::bool(true),
            'enable_em' => Expect::bool(true),
            'unordered_list_markers' => Expect::listOf('string')->min(1)->default(['*', '+', '-'])->mergeDefaults(false),
        ]));
    }

    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment
            ->addBlockStartParser(new BlockQuoteStartParser(), 70)
            ->addBlockStartParser(new HeadingStartParser(), 60)
            ->addBlockStartParser(new ListBlockStartParser(), 10)
            ->addInlineParser(new NewlineParser(), 200)
            ->addInlineParser(new EscapableParser(), 80)
            ->addInlineParser(new UrlAutolinkParser(['https', 'http'], 'https'))
            ->addInlineParser(new CloseBracketParser(), 30)
            ->addInlineParser(new OpenBracketParser(), 20)
            ->addDelimiterProcessor(new EmphasisDelimiterProcessor('*'))
            ->addDelimiterProcessor(new EmphasisDelimiterProcessor('_'))
            ->addRenderer(Document::class, new DocumentRenderer())
            ->addRenderer(Paragraph::class, new ParagraphRenderer())
            ->addRenderer(Heading::class, new SmallHeadingRenderer())
            ->addRenderer(BlockQuote::class, new BlockQuoteRenderer())
            ->addRenderer(ListBlock::class, new ListBlockRenderer())
            ->addRenderer(ListItem::class, new ListItemRenderer())
            ->addRenderer(Text::class, new TextRenderer())
            ->addRenderer(Newline::class, new NewlineRenderer())
            ->addRenderer(Emphasis::class, new EmphasisRenderer())
            ->addRenderer(Strong::class, new StrongRenderer())
            ->addRenderer(Link::class, new LinkRenderer())
            ->addEventListener(DocumentParsedEvent::class, self::markLinksAsUserContent(...));
    }

    /** Every link opens in a new tab and tells search engines and the destination it is member-written. */
    private static function markLinksAsUserContent(DocumentParsedEvent $event): void
    {
        foreach ($event->getDocument()->iterator() as $node) {
            if ($node instanceof Link) {
                $node->data->set('attributes/rel', 'nofollow noopener noreferrer ugc');
                $node->data->set('attributes/target', '_blank');
            }
        }
    }
}
