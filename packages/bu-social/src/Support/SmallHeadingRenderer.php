<?php

declare(strict_types=1);

namespace bu\Social\Support;

use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;

/**
 * A post sits under the page's own headings, so a member's `#` and `##` are drawn as h3 and
 * anything smaller as h4. The page outline stays intact however a post is written.
 */
final class SmallHeadingRenderer implements NodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): HtmlElement
    {
        Heading::assertInstanceOf($node);

        return new HtmlElement($node->getLevel() <= 2 ? 'h3' : 'h4', [], $childRenderer->renderNodes($node->children()));
    }
}
