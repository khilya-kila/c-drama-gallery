export type DramaStatus = 'watching' | 'completed' | 'plan_to_watch';

export type DramaSetting = 'Historical' | 'Modern';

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
    setting: DramaSetting;
    genres: DramaGenre[];
    note?: string;
    posterUrl?: string;
    posterAlt?: string;
    platform?: string;
    addedAtLabel?: string;
    addedOrder?: number;
    posterPalette: {
        from: string;
        via: string;
        to: string;
        accent: string;
    };
    isFavorite?: boolean;
};

export type HeroSpotlight = {
    id: number;
    eyebrow: string;
    title: string;
    chineseTitle: string;
    subtitle: string;
    quote: string;
    quoteCaption: string;
    imageUrl: string;
    imageAlt: string;
    status: DramaStatus;
    genres: DramaGenre[];
};

export type DramaReviewPreview = {
    id: number;
    dramaTitle: string;
    chineseTitle: string;
    status: DramaStatus;
    posterUrl: string;
    headline: string;
    excerpt: string;
    entryDate: string;
    moodTag: string;
    genres: DramaGenre[];
    stills: string[];
    extraStillCount?: number;
};

export type FavoriteActorPreview = {
    id: number;
    name: string;
    chineseName: string;
    initials: string;
    role: string;
    notableDrama: string;
    avatarUrl: string;
};

export type DailyQuote = {
    id: number;
    chineseLine: string;
    englishLine: string;
    dramaTitle: string;
    speaker: string;
};

export type GenreStat = {
    genre: DramaGenre;
    count: number;
};
