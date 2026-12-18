<?php

namespace App\Support;

class SpotifyUrl
{
    private const RESOURCE_PATH_PATTERN = '#^/(?:embed(?:-podcast)?/)?(?:intl-[a-zA-Z0-9-]+/)?(track|album|playlist|episode|show|artist)/([A-Za-z0-9]+)(?:/.*)?$#i';

    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/<iframe\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $trimmed, $iframeMatches) === 1) {
            $trimmed = trim($iframeMatches[1]);
        }

        if (preg_match('/^spotify:(track|album|playlist|episode|show|artist):([A-Za-z0-9]+)$/i', $trimmed, $uriMatches) === 1) {
            return sprintf('https://open.spotify.com/%s/%s', strtolower($uriMatches[1]), $uriMatches[2]);
        }

        if (str_starts_with(strtolower($trimmed), 'open.spotify.com/')) {
            $trimmed = 'https://'.$trimmed;
        }

        $parsed = self::parse($trimmed);
        if ($parsed !== null && str_contains(strtolower((string) parse_url($trimmed, PHP_URL_PATH)), '/embed')) {
            return $parsed['openUrl'];
        }

        return $trimmed;
    }

    /**
     * @return array{type: string, id: string, embedUrl: string, openUrl: string, playlistContextUrl: string|null}|null
     */
    public static function parse(?string $url): ?array
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $parts = parse_url(trim($url));
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if (! in_array($scheme, ['http', 'https'], true) || $host !== 'open.spotify.com') {
            return null;
        }

        if (preg_match(self::RESOURCE_PATH_PATTERN, $path, $matches) !== 1) {
            return null;
        }

        $type = strtolower($matches[1]);
        $id = $matches[2];

        $playlistContextUrl = null;
        if (! empty($parts['query'])) {
            parse_str($parts['query'], $query);
            $context = $query['context'] ?? null;
            if (is_string($context) && preg_match('/^spotify:(playlist|album):([A-Za-z0-9]+)$/i', $context, $ctxMatches) === 1) {
                $playlistContextUrl = sprintf('https://open.spotify.com/%s/%s', strtolower($ctxMatches[1]), $ctxMatches[2]);
            }
        }

        return [
            'type' => $type,
            'id' => $id,
            'embedUrl' => "https://open.spotify.com/embed/{$type}/{$id}?utm_source=generator",
            'openUrl' => "https://open.spotify.com/{$type}/{$id}",
            'playlistContextUrl' => $playlistContextUrl,
        ];
    }

    public static function embedUrl(?string $url): ?string
    {
        return self::parse($url)['embedUrl'] ?? null;
    }
}
