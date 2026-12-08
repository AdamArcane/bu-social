<?php

declare(strict_types=1);

namespace bu\Social\Embeds;

use Illuminate\Database\Eloquent\Model;

/**
 * A video on another site, as a platform and an id. Nothing else about it is kept: the player's
 * address is built here from those two, so no pasted address or markup can reach a page. The id
 * is checked when the value is made, so an Embed always holds one that is safe to put in a URL.
 *
 * @phpstan-type Columns array{embed_platform: ?string, embed_id: ?string, embed_hash: ?string, embed_thumbnail_path: ?string}
 */
final readonly class Embed
{
    private const ID = ['youtube' => '/^[A-Za-z0-9_-]{11}$/', 'vimeo' => '/^[0-9]{1,12}$/'];

    private const VIMEO_HASH = '/^[0-9a-f]{8,16}$/';

    /** @throws InvalidEmbed when the platform is not allowed or the id (or hash) is not shaped like one */
    public function __construct(public string $platform, public string $id, public ?string $hash = null)
    {
        $valid = isset(self::ID[$platform], config('bu.embeds')[$platform])
            && preg_match(self::ID[$platform], $id) === 1
            && ($hash === null || ($platform === 'vimeo' && preg_match(self::VIMEO_HASH, $hash) === 1));

        $valid || throw InvalidEmbed::link();
    }

    /** The video a post or comment carries, or null when it carries none. */
    public static function fromModel(Model $model): ?self
    {
        $platform = $model->getAttribute('embed_platform');

        return $platform === null ? null : new self((string) $platform, (string) $model->getAttribute('embed_id'), $model->getAttribute('embed_hash'));
    }

    /**
     * What to store for a video, or for none.
     *
     * @return Columns
     */
    public static function columns(?self $embed, ?string $thumbnailPath = null): array
    {
        return [
            'embed_platform' => $embed?->platform,
            'embed_id' => $embed?->id,
            'embed_hash' => $embed?->hash,
            'embed_thumbnail_path' => $embed === null ? null : $thumbnailPath,
        ];
    }

    public function equals(?self $other): bool
    {
        return $other !== null && $other->platform === $this->platform && $other->id === $this->id && $other->hash === $this->hash;
    }

    /** Shown to members: "YouTube". */
    public function name(): string
    {
        return (string) config("bu.embeds.{$this->platform}.name");
    }

    /** The player, which only ever loads after the member presses play (so it may start by itself). */
    public function playerUrl(): string
    {
        $host = (string) config("bu.embeds.{$this->platform}.embed_host");

        return match ($this->platform) {
            'youtube' => "https://{$host}/embed/{$this->id}?".http_build_query(['autoplay' => 1, 'rel' => 0, 'playsinline' => 1]),
            'vimeo' => "https://{$host}/video/{$this->id}?".http_build_query(array_filter(['autoplay' => 1, 'dnt' => 1, 'h' => $this->hash])),
        };
    }

    /** The address the parser reads back to this same video. */
    public function canonicalUrl(): string
    {
        return match ($this->platform) {
            'youtube' => "https://www.youtube.com/watch?v={$this->id}",
            'vimeo' => "https://vimeo.com/{$this->id}".($this->hash === null ? '' : "/{$this->hash}"),
        };
    }
}
