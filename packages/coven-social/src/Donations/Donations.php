<?php

declare(strict_types=1);

namespace Coven\Social\Donations;

use Throwable;

/**
 * Where "Support BU Social" points, if anywhere. An administrator's setting wins over config.
 * Every mention of donating (the More menu item, the footer link, the page itself) asks
 * enabled() first, so with no URL set the feature is simply not there.
 */
final class Donations
{
    public static function enabled(): bool
    {
        return self::url() !== null;
    }

    /** The one-off donation page, or null when none is set or the value is not a web address. */
    public static function url(): ?string
    {
        return self::link(self::stored('url') ?? config('coven.donations.url'));
    }

    /** An optional monthly gift page. Only offered alongside the one-off link. */
    public static function monthlyUrl(): ?string
    {
        if (! self::enabled()) {
            return null;
        }

        return self::link(self::stored('monthly_url') ?? config('coven.donations.monthly_url'));
    }

    /** One honest line about running costs, such as "about $40 a month", or null to leave it out. */
    public static function monthlyCost(): ?string
    {
        $cost = self::stored('monthly_cost') ?? config('coven.donations.monthly_cost');

        return is_string($cost) && trim($cost) !== '' ? trim($cost) : null;
    }

    /**
     * What donations pay for, from config. Entries without a label are dropped.
     *
     * @return list<array{label: string, amount: ?string}>
     */
    public static function costs(): array
    {
        $costs = [];

        foreach ((array) config('coven.donations.costs', []) as $cost) {
            $label = is_array($cost) ? ($cost['label'] ?? null) : $cost;

            if (! is_string($label) || trim($label) === '') {
                continue;
            }

            $amount = is_array($cost) ? ($cost['amount'] ?? null) : null;
            $costs[] = ['label' => trim($label), 'amount' => is_string($amount) && trim($amount) !== '' ? trim($amount) : null];
        }

        return $costs;
    }

    /** The site a link opens, for "Opens donate.stripe.com in a new tab". */
    public static function host(?string $url): ?string
    {
        $host = $url === null ? null : parse_url($url, PHP_URL_HOST);

        return is_string($host) ? preg_replace('/^www\./', '', $host) : null;
    }

    /** Only http(s) links are ever rendered, so a mistyped setting can never become a script URL. */
    private static function link(mixed $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $url = trim($url);
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return filter_var($url, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['https', 'http'], true) ? $url : null;
    }

    /** An administrator's value, or null when unset, blank, or the settings table is not migrated yet. */
    private static function stored(string $key): ?string
    {
        try {
            $value = app(DonationSettings::class)->{$key};
        } catch (Throwable) {
            return null;
        }

        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
