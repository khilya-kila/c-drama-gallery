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
    sortBy: LibrarySortOption;
};

export const defaultLibraryFilters: LibraryFilterState = {
    searchQuery: '',
    status: 'all',
    genre: 'all',
    setting: 'all',
    platform: 'all',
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
                drama.chineseTitle?.toLowerCase().includes(normalizedQuery) ??
                false;

            if (!matchesEnglish && !matchesOriginal) {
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

        return true;
    });

    return [...filtered].sort((a, b) => {
        switch (filters.sortBy) {
            case 'title_asc':
                return a.title.localeCompare(b.title);
            case 'title_desc':
                return b.title.localeCompare(a.title);
            case 'year_desc':
                return b.year - a.year || a.title.localeCompare(b.title);
            case 'year_asc':
                return a.year - b.year || a.title.localeCompare(b.title);
            case 'episodes_desc':
                return (
                    b.episodes - a.episodes || a.title.localeCompare(b.title)
                );
            case 'episodes_asc':
                return (
                    a.episodes - b.episodes || a.title.localeCompare(b.title)
                );
            case 'recently_added':
            default:
                return (a.addedOrder ?? a.id) - (b.addedOrder ?? b.id);
        }
    });
}
