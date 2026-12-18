export type SpotifyResourceType =
    | 'track'
    | 'album'
    | 'playlist'
    | 'episode'
    | 'show'
    | 'artist';

export type SpotifyEmbedInfo = {
    type: SpotifyResourceType;
    id: string;
    openUrl: string;
    embedUrl: string;
    playlistContextUrl: string | null;
};

const SPOTIFY_URI_REGEX =
    /^spotify:(track|album|playlist|episode|show|artist):([A-Za-z0-9]+)$/i;

const SPOTIFY_CONTEXT_PLAYLIST_REGEX =
    /^spotify:(playlist|album):([A-Za-z0-9]+)$/i;

const SPOTIFY_PATH_REGEX =
    /^\/(?:embed(?:-podcast)?\/)?(?:intl-[a-zA-Z0-9-]+\/)?(track|album|playlist|episode|show|artist)\/([A-Za-z0-9]+)(?:\/.*)?$/i;

const IFRAME_SRC_REGEX = /<iframe\b[^>]*\bsrc=["']([^"']+)["']/i;

export function normalizeSpotifyInput(raw: string): string {
    let trimmed = raw.trim();
    if (!trimmed) {
        return '';
    }

    const iframeMatch = trimmed.match(IFRAME_SRC_REGEX);
    if (iframeMatch?.[1]) {
        trimmed = iframeMatch[1].trim();
    }

    const uriMatch = trimmed.match(SPOTIFY_URI_REGEX);
    if (uriMatch) {
        return `https://open.spotify.com/${uriMatch[1].toLowerCase()}/${uriMatch[2]}`;
    }

    if (/^open\.spotify\.com\//i.test(trimmed)) {
        trimmed = `https://${trimmed}`;
    }

    return trimmed;
}

export function parseSpotifyUrl(
    raw: string | null | undefined,
    options?: { dark?: boolean },
): SpotifyEmbedInfo | null {
    if (!raw) {
        return null;
    }

    const normalized = normalizeSpotifyInput(raw);
    if (!normalized) {
        return null;
    }

    try {
        const parsed = new URL(normalized);
        if (
            (parsed.protocol !== 'https:' && parsed.protocol !== 'http:') ||
            parsed.hostname.toLowerCase() !== 'open.spotify.com'
        ) {
            return null;
        }

        const pathMatch = parsed.pathname.match(SPOTIFY_PATH_REGEX);
        if (!pathMatch) {
            return null;
        }

        const type = pathMatch[1].toLowerCase() as SpotifyResourceType;
        const id = pathMatch[2];
        const themeQuery = options?.dark ? '&theme=0' : '';
        const contextMatch = parsed.searchParams
            .get('context')
            ?.match(SPOTIFY_CONTEXT_PLAYLIST_REGEX);
        const playlistContextUrl = contextMatch
            ? `https://open.spotify.com/${contextMatch[1].toLowerCase()}/${contextMatch[2]}`
            : null;

        return {
            type,
            id,
            openUrl: `https://open.spotify.com/${type}/${id}`,
            embedUrl: `https://open.spotify.com/embed/${type}/${id}?utm_source=generator${themeQuery}`,
            playlistContextUrl,
        };
    } catch {
        return null;
    }
}

export function isValidExternalUrl(raw: string): boolean {
    const trimmed = raw.trim();
    if (!trimmed) {
        return true;
    }

    try {
        const url = new URL(normalizeSpotifyInput(trimmed));
        return url.protocol === 'https:' || url.protocol === 'http:';
    } catch {
        return false;
    }
}
