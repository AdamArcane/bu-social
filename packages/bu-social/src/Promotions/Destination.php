<?php

declare(strict_types=1);

namespace bu\Social\Promotions;

use Illuminate\Support\Str;

/**
 * Where a campaign may send a member: an absolute https address on an approved host, and nothing
 * else. No username or password, no port other than the default, no whitespace. The host is
 * compared in lower case against config('bu.promotions.hosts') exactly, so a lookalike, a
 * subdomain nobody listed, or a punycode twin is refused, and an empty list refuses everything.
 *
 * Checked when a campaign is saved and again every time one is about to be shown.
 */
final class Destination
{
    /** The reason an address is refused, or null when it is approved. */
    public static function problem(string $url): ?string
    {
        if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url) === 1) {
            return __('Enter an address with no spaces.');
        }

        $parts = parse_url($url);

        if ($parts === false || strtolower($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host'])) {
            return __('Use a full address that starts with https://.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return __('Remove the username or password from the address.');
        }

        if (isset($parts['port']) && $parts['port'] !== 443) {
            return __('Remove the port number from the address.');
        }

        if (! in_array(self::host($parts['host']), self::approvedHosts(), true)) {
            return __('That site is not approved yet. Approved sites: :hosts.', ['hosts' => implode(', ', self::approvedHosts()) ?: __('none')]);
        }

        return null;
    }

    /**
     * The address in its plain form: https, a lower case host and no default port.
     *
     * @throws InvalidDestination when the address is not approved
     */
    public static function check(string $url): string
    {
        $problem = self::problem($url);

        if ($problem !== null) {
            throw new InvalidDestination($problem);
        }

        $parts = parse_url($url);

        return 'https://'.self::host($parts['host']).($parts['path'] ?? '')
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    /**
     * The link a member follows: the approved address with Umami's campaign tags added, so clicks
     * are counted where the destination measures its visitors. Nothing about the member is added.
     *
     * @throws InvalidDestination when the address is not approved
     */
    public static function tagged(Campaign $campaign): string
    {
        $url = self::check((string) $campaign->destination_url);
        $fragment = (string) parse_url($url, PHP_URL_FRAGMENT);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $query = [...$query, 'utm_source' => 'beu-social', 'utm_medium' => 'discover-more', 'utm_campaign' => Str::slug($campaign->name)];

        return preg_replace('/[?#].*$/', '', $url).'?'.http_build_query($query).($fragment === '' ? '' : '#'.$fragment);
    }

    private static function host(string $host): string
    {
        return rtrim(strtolower($host), '.');
    }

    /** @return list<string> */
    private static function approvedHosts(): array
    {
        return array_values(array_map(self::host(...), (array) config('bu.promotions.hosts')));
    }
}
