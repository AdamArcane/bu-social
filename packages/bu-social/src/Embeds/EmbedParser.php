<?php

declare(strict_types=1);

namespace bu\Social\Embeds;

/**
 * The one way a pasted address becomes a video: only a plain http(s) address on an allowed host
 * (config('bu.embeds')) in one of the platform's own link shapes. Embed code, scripts, data
 * addresses, lookalike hosts and addresses with credentials or a port are all refused.
 */
final class EmbedParser
{
    /** @throws InvalidEmbed */
    public function parse(string $input): Embed
    {
        $link = trim($input);

        // One address and nothing else: whitespace, markup and quotes mean it is not a plain link.
        if (preg_match('#^https?://[^\s<>"\'`\\\\]+$#i', $link) !== 1) {
            throw InvalidEmbed::link();
        }

        $parts = parse_url($link);

        if ($parts === false || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw InvalidEmbed::link();
        }

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        foreach ((array) config('bu.embeds') as $platform => $settings) {
            if (in_array($host, $settings['hosts'], true)) {
                return match ($platform) {
                    'youtube' => $this->youtube($host, $path, $query),
                    'vimeo' => $this->vimeo($host, $path, $query),
                };
            }
        }

        throw InvalidEmbed::link();
    }

    /** @param array<mixed> $query */
    private function youtube(string $host, string $path, array $query): Embed
    {
        $id = match (true) {
            $host === 'youtu.be' => $this->segment('#^/([^/]+)/?$#', $path),
            $path === '/watch' => is_string($query['v'] ?? null) ? $query['v'] : null,
            default => $this->segment('#^/(?:shorts|embed)/([^/]+)/?$#', $path),
        };

        return new Embed('youtube', (string) $id);
    }

    /** @param array<mixed> $query */
    private function vimeo(string $host, string $path, array $query): Embed
    {
        $pattern = $host === 'player.vimeo.com' ? '#^/video/([0-9]+)/?$#' : '#^/([0-9]+)(?:/[0-9a-f]+)?/?$#';
        $hash = $host === 'player.vimeo.com' ? null : $this->segment('#^/[0-9]+/([0-9a-f]+)/?$#', $path);
        $hash ??= is_string($query['h'] ?? null) ? $query['h'] : null;

        return new Embed('vimeo', (string) $this->segment($pattern, $path), $hash);
    }

    private function segment(string $pattern, string $path): ?string
    {
        return preg_match($pattern, $path, $matches) === 1 ? $matches[1] : null;
    }
}
