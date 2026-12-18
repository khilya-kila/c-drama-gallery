const detailSources = [
    'home',
    'library',
    'actors',
    'reviews',
    'scrapbook',
    'quotes-ost',
    'statistics',
] as const;

export type DetailSource = (typeof detailSources)[number];

type RouteTarget = {
    url: string;
};

export const withDetailSource = (
    route: RouteTarget,
    source: DetailSource,
): string =>
    `${route.url}${route.url.includes('?') ? '&' : '?'}from=${encodeURIComponent(source)}`;

export const getDetailSource = (pageUrl: string): DetailSource | null => {
    const query = pageUrl.split('?')[1]?.split('#')[0] ?? '';
    const source = new URLSearchParams(query).get('from');

    return detailSources.find((candidate) => candidate === source) ?? null;
};

export const inferDetailSource = (pageUrl: string): DetailSource => {
    const explicitSource = getDetailSource(pageUrl);
    if (explicitSource) {
        return explicitSource;
    }

    const path = pageUrl.split('?')[0] ?? '';
    if (path.startsWith('/library')) return 'library';
    if (path.startsWith('/actors')) return 'actors';
    if (path.startsWith('/reviews')) return 'reviews';
    if (path.startsWith('/scrapbook')) return 'scrapbook';
    if (path.startsWith('/quotes-ost')) return 'quotes-ost';
    if (path.startsWith('/statistics')) return 'statistics';

    return 'home';
};
