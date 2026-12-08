<?php

declare(strict_types=1);

namespace bu\Social\Livewire\Forms;

use bu\Social\Embeds\Embed;
use bu\Social\Embeds\EmbedParser;
use bu\Social\Embeds\InvalidEmbed;
use Livewire\Form;

/**
 * The "add a video" part of a form. `link` is what the member pastes; once it is accepted, the
 * video is kept as the one canonical address the parser reads back, never as what was pasted.
 */
final class VideoField extends Form
{
    public string $link = '';

    public ?string $video = null;

    public function add(): void
    {
        try {
            $embed = app(EmbedParser::class)->parse($this->link);
        } catch (InvalidEmbed $invalid) {
            $this->addError('link', $invalid->getMessage());

            return;
        }

        $this->load($embed);
    }

    public function load(?Embed $embed): void
    {
        $this->video = $embed?->canonicalUrl();
        $this->link = '';
        $this->resetErrorBag();
    }

    public function embed(): ?Embed
    {
        return $this->video === null ? null : app(EmbedParser::class)->parse($this->video);
    }
}
