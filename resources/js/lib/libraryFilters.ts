import type {
    DramaGenre,
    DramaPreviewItem,
    DramaSetting,
    DramaStatus,
} from '@/types';

export type StatusFilter = 'all' | DramaStatus;
export type SettingFilter = 'all' | DramaSetting;
export type GenreFilter = 'all' | DramaGenre;
export type PlatformFilter = string;
export type YearFilter = string;
export type LibraryViewMode = 'grid' | 'compact';

export type LibrarySortOption =
    | 'recently_added'
    | 'title_asc'
    | 'title_desc'
    | 'year_desc'
    | 'year_asc'
    | 'episodes_desc'
    | 'episodes_asc';

export type LibraryFilterState = {
    searchQuery: string;
    status: StatusFilter;
    genre: GenreFilter;
    setting: SettingFilter;
    platform: PlatformFilter;
    year: YearFilter;
    sortBy: LibrarySortOption;
};

export const defaultLibraryFilters: LibraryFilterState = {
    searchQuery: '',
    status: 'all',
    genre: 'all',
    setting: 'all',
    platform: 'all',
    year: 'all',
    sortBy: 'recently_added',
};

export function filterAndSortDramas(
    dramas: DramaPreviewItem[],
    filters: LibraryFilterState,
): DramaPreviewItem[] {
    const normalizedQuery = filters.searchQuery.trim().toLowerCase();

    const filtered = dramas.filter((drama) => {
        if (normalizedQuery) {
            const matchesEnglish = drama.title
                .toLowerCase()
                .includes(normalizedQuery);
            const matchesOriginal =
                drama.originalTitle?.toLowerCase().includes(normalizedQuery) ??
                false;
            const matchesChinese =
                drama.chineseTitle?.toLowerCase().includes(normalizedQuery) ??
                false;

            if (!matchesEnglish && !matchesOriginal && !matchesChinese) {
                return false;
            }
        }

        if (filters.status !== 'all' && drama.status !== filters.status) {
            return false;
        }

        if (filters.genre !== 'all' && !drama.genres.includes(filters.genre)) {
            return false;
        }

        if (filters.setting !== 'all' && drama.setting !== filters.setting) {
            return false;
        }

        if (filters.platform !== 'all' && drama.platform !== filters.platform) {
            return false;
        }

        if (
            filters.year !== 'all' &&
            String(drama.year ?? '') !== filters.year
        ) {
            return false;
        }

        return true;
    });

    return [...filtered].sort((a, b) => {
        switch (filters.sortBy) {
            case 'title_asc':
                return a.title.localeCompare(b.title);
            case 'title_desc':
                return b.title.localeCompare(a.title);
            case 'year_desc':
                return (
                    (b.year ?? 0) - (a.year ?? 0) ||
                    a.title.localeCompare(b.title)
                );
            case 'year_asc':
                return (
                    (a.year ?? 9999) - (b.year ?? 9999) ||
                    a.title.localeCompare(b.title)
                );
            case 'episodes_desc':
                return (
                    (b.episodes ?? 0) - (a.episodes ?? 0) ||
                    a.title.localeCompare(b.title)
                );
            case 'episodes_asc':
                return (
                    (a.episodes ?? 9999) - (b.episodes ?? 9999) ||
                    a.title.localeCompare(b.title)
                );
            case 'recently_added':
            default:
                return (b.addedOrder ?? b.id) - (a.addedOrder ?? a.id);
        }
    });
}
