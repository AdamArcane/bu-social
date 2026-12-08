<?php

declare(strict_types=1);

namespace bu\Social\Embeds;

use CurlHandle;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use InvalidArgumentException;

class PublicLinkFetcher
{
    private const MAX_URL_LENGTH = 2048;

    /** @return array{url: string, type: string, body: string}|null */
    public function fetch(string $url, int $mediaLimit, int $pageLimit = 524288): ?array
    {
        $deadline = microtime(true) + 4;
        for ($hop = 0; $hop < 4; $hop++) {
            $uri = self::webUri($url);
            if ($uri === null) {
                return null;
            }

            $addresses = array_filter(gethostbynamel($uri->getHost().'.') ?: [],
                static fn (string $address): bool => filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false);
            $remaining = (int) (($deadline - microtime(true)) * 1000);
            if ($addresses === [] || $remaining <= 0) {
                return null;
            }

            $result = $this->request($uri, $addresses, $remaining, $mediaLimit, $pageLimit);
            if ($result === null) {
                return null;
            }
            if ($result['redirect'] === null) {
                return ['url' => (string) $uri, 'type' => $result['type'], 'body' => $result['body']];
            }

            $url = self::resolve($uri, $result['redirect']);
            if ($url === null) {
                return null;
            }
        }

        return null;
    }

    public static function resolve(Uri $base, string $reference): ?string
    {
        try {
            $uri = self::webUri((string) UriResolver::resolve($base, new Uri($reference)));
        } catch (InvalidArgumentException) {
            return null;
        }

        return $uri === null ? null : (string) $uri;
    }

    public static function webUri(string $url): ?Uri
    {
        if (strlen($url) > self::MAX_URL_LENGTH || ! str_starts_with(strtolower($url), 'http')
            || preg_match('/[\x00-\x20\x7F<>"\\\\]/', $url)) {
            return null;
        }

        $parts = parse_url($url);
        $scheme = $parts['scheme'] ?? '';
        $host = strtolower($parts['host'] ?? '');
        if (! in_array(strtolower($scheme), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['port']) && $parts['port'] !== (strtolower($scheme) === 'https' ? 443 : 80))
            || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || preg_match('/\.[a-z][a-z0-9-]*$/D', $host) !== 1) {
            return null;
        }

        try {
            return (new Uri($url))->withFragment('');
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * @param  array<string>  $addresses
     * @return array{type: string, body: string, redirect: ?string}|null
     */
    private function request(Uri $uri, array $addresses, int $timeout, int $mediaLimit, int $pageLimit): ?array
    {
        $body = $type = '';
        $redirect = null;
        $oversized = false;
        $port = $uri->getScheme() === 'https' ? 443 : 80;
        $curl = curl_init((string) $uri);
        if ($curl === false) {
            return null;
        }

        // Pin every request to the public DNS answers already checked, including redirect targets.
        $configured = curl_setopt_array($curl, [
            CURLOPT_RESOLVE => [$uri->getHost().':'.$port.':'.implode(',', $addresses)],
            CURLOPT_PROXY => '',
            CURLOPT_PROTOCOLS_STR => 'http,https',
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT_MS => min($timeout, 1500),
            CURLOPT_TIMEOUT_MS => $timeout,
            CURLOPT_USERAGENT => 'BeU Social Link Previews',
            CURLOPT_ACCEPT_ENCODING => '',
            CURLOPT_HEADERFUNCTION => static function (CurlHandle $handle, string $line) use (&$type, &$redirect): int {
                if (str_starts_with($line, 'HTTP/')) {
                    $type = '';
                    $redirect = null;
                } elseif (stripos($line, 'Content-Type:') === 0) {
                    $type = strtolower(trim(explode(';', substr($line, 13), 2)[0]));
                } elseif (stripos($line, 'Location:') === 0) {
                    $redirect = trim(substr($line, 9));
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function (CurlHandle $handle, string $chunk) use (&$body, &$type, &$oversized, &$redirect, $mediaLimit, $pageLimit): int {
                if ($redirect !== null) {
                    return 0;
                }

                $limit = str_starts_with($type, 'video/') || str_starts_with($type, 'image/') || $type === 'application/octet-stream'
                    ? $mediaLimit : $pageLimit;
                $remaining = $limit - strlen($body);
                if (strlen($chunk) > $remaining) {
                    $body .= substr($chunk, 0, $remaining);
                    $oversized = true;

                    return 0;
                }

                $body .= $chunk;

                return strlen($chunk);
            },
        ]);

        if (! $configured) {
            return null;
        }

        $complete = curl_exec($curl) !== false;
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if (in_array($status, [301, 302, 303, 307, 308], true) && filled($redirect)) {
            return ['type' => '', 'body' => '', 'redirect' => $redirect];
        }

        $partialPage = $oversized && in_array($type, ['text/html', 'application/xhtml+xml'], true);
        if ($status !== 200 || (! $complete && ! $partialPage)) {
            return null;
        }

        return ['type' => $type, 'body' => $body, 'redirect' => null];
    }
}
