export type DramaStatus = 'watching' | 'completed' | 'plan_to_watch';

export type DramaGenre =
    | 'Romance'
    | 'Historical'
    | 'Fantasy'
    | 'Modern'
    | 'Drama'
    | 'Xianxia'
    | 'Wuxia'
    | 'Suspense'
    | 'Comedy';

export type DramaPreviewItem = {
    id: number;
    title: string;
    chineseTitle?: string;
    year: number;
    episodes: number;
    watchedEpisodes?: number;
    status: DramaStatus;
    genres: DramaGenre[];
    note?: string;
    posterPalette: {
        from: string;
        via: string;
        to: string;
        accent: string;
    };
    isFavorite?: boolean;
};
