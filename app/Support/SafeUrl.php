<?php

namespace App\Support;

/**
 * Guards requests to a URL typed by a user (SSRF): HTTPS only, and every address
 * the host resolves to must be public.
 */
class SafeUrl
{
    /** @return array<int, mixed>|null curl options that pin the checked address, or null when unsafe */
    public static function options(string $url): ?array
    {
        if (config('security.allow_private_webhooks')) {
            return []; // local development only
        }

        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user'])) {
            return null;
        }

        $host = $parts['host'];
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if ($ips === []) {
            return null;
        }

        foreach ($ips as $ip) {
            if (! self::isPublic($ip)) {
                return null;
            }
        }

        // Connect to the address that was checked, so a second DNS answer cannot swap it.
        return [CURLOPT_RESOLVE => [$host.':'.($parts['port'] ?? 443).':'.$ips[0]]];
    }

    private static function isPublic(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }

        // Carrier-grade NAT (100.64.0.0/10), used inside some cloud networks.
        return (ip2long($ip) & 0xFFC00000) !== ip2long('100.64.0.0');
    }
}
