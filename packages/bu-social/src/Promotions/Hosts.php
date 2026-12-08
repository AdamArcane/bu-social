<?php

declare(strict_types=1);

namespace bu\Social\Promotions;

/**
 * The approved destination hosts, as a super admin enters them: bare ASCII host names. An
 * internationalised name is entered in its punycode form (xn--…), the form a browser sends, so what
 * is approved is exactly what is compared.
 */
final class Hosts
{
    private const LABEL = '[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?';

    /**
     * Lower case, trimmed, no trailing dot, no blanks, no repeats.
     *
     * @param  array<array-key, mixed>  $hosts
     * @return list<string>
     */
    public static function normalize(array $hosts): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn (mixed $host): string => rtrim(strtolower(trim((string) $host)), '.'), $hosts),
            fn (string $host): bool => $host !== '',
        )));
    }

    /** The reason a host is refused, or null when it is a plain host name. */
    public static function problem(string $host): ?string
    {
        $host = rtrim(strtolower(trim($host)), '.');

        if (preg_match('/[^\x00-\x7f]/', $host) === 1) {
            return __('Use the punycode form of an international name, such as xn--….');
        }

        if (preg_match('/^'.self::LABEL.'(?:\.'.self::LABEL.')+$/', $host) !== 1 || strlen($host) > 253 || preg_match('/\.[0-9]+$/', $host) === 1) {
            return __('Enter only a host name, such as example.com: no https://, path, port, username or wildcard.');
        }

        return null;
    }
}
