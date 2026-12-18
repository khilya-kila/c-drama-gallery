export type DramaStatus = 'watching' | 'completed' | 'plan_to_watch';

export type DramaSetting = 'Historical' | 'Modern' | (string & {});

export type DramaSettingItem = {
    id: number;
    name: string;
    slug: string;
    dramasCount?: number | null;
};

export type PlatformItem = {
    id: number;
    name: string;
    slug: string;
    dramasCount?: number | null;
};

export type DramaGenre =
    | 'Romance'
    | 'Historical'
    | 'Fantasy'
    | 'Modern'
    | 'Drama'
    | 'Xianxia'
    | 'Wuxia'
    | 'Suspense'
    | 'Comedy'
    | (string & {});

export type GenreItem = {
    id: number;
    name: string;
    slug: string;
    dramasCount?: number | null;
};

export type AvatarPosition = {
    x: number;
    y: number;
    zoom: number;
};

export type CastMemberItem = {
    id: number;
    name: string;
    chineseName?: string | null;
    avatarUrl?: string | null;
    avatarPosition?: AvatarPosition | null;
    characterName?: string | null;
    roleType?: string | null;
};

export type ActorPhotoMediaType = 'image' | 'video';

export type ActorPhotoLayoutSize =
    | 'portrait'
    | 'square'
    | 'landscape'
    | 'featured'
    | 'banner';

export type ActorPhotoItem = {
    id: number;
    url: string;
    mediaType: ActorPhotoMediaType;
    caption?: string | null;
    layoutSize: ActorPhotoLayoutSize;
};

export type ActorItem = {
    id: number;
    name: string;
    chineseName?: string | null;
    avatarUrl?: string | null;
    avatarPosition?: AvatarPosition | null;
    nationality?: string | null;
    birthDate?: string | null;
    bio?: string | null;
    isFavorite: boolean;
    dramasCount: number;
    photosCount?: number;
    photos?: ActorPhotoItem[];
    dramas?: {
        id: number;
        title: string;
        chineseTitle?: string | null;
        year?: number | null;
        posterUrl?: string | null;
        characterName?: string | null;
        roleType?: string | null;
    }[];
};

export type DramaPreviewItem = {
    id: number;
    libraryEntryId?: number;
    title: string;
    englishTitle?: string;
    originalTitle?: string | null;
    chineseTitle?: string | null;
    rawChineseTitle?: string | null;
    year?: number | null;
    releaseYear?: number | null;
    episodes?: number | null;
    totalEpisodes?: number | null;
    watchedEpisodes?: number;
    status: DramaStatus;
    setting?: DramaSetting | null;
    genres: DramaGenre[];
    genreItems?: GenreItem[];
    cast?: CastMemberItem[];
    synopsis?: string | null;
    director?: string | null;
    note?: string | null;
    personalNotes?: string | null;
    posterUrl?: string | null;
    posterAlt?: string;
    bannerUrl?: string | null;
    platform?: string | null;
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
    dramaId?: number;
    eyebrow: string;
    title: string;
    chineseTitle?: string | null;
    subtitle: string;
    quote: string;
    quoteCaption: string;
    imageUrl?: string | null;
    imageAlt: string;
    status: DramaStatus;
    genres: DramaGenre[];
};

export type DramaReviewPreview = {
    id: number;
    dramaId?: number;
    dramaTitle: string;
    chineseTitle?: string | null;
    status: DramaStatus;
    posterUrl?: string | null;
    headline: string;
    excerpt?: string;
    content?: string;
    entryDate?: string | null;
    entryDateLabel?: string | null;
    moodTag?: string | null;
    genres: DramaGenre[];
    stills: string[];
    rawStills?: string[];
    extraStillCount?: number;
};

export type ScrapbookLayoutSize = 'standard' | 'wide' | 'tall' | 'square';

export type ScrapbookCoverTheme =
    | 'rose-linen'
    | 'deep-plum'
    | 'jade-mist'
    | 'warm-parchment'
    | 'midnight-ink';

export type ScrapbookPaperTheme =
    | 'cream-paper'
    | 'dot-grid'
    | 'lined-diary'
    | 'kraft-linen'
    | 'blush-petal'
    | 'midnight-plum';

export type ScrapbookCanvasItemType =
    | 'photo'
    | 'note'
    | 'quote'
    | 'ost'
    | 'sticker'
    | 'heading';

export type ScrapbookWashiTapeStyle =
    | 'none'
    | 'rose'
    | 'cream'
    | 'gold'
    | 'plum'
    | 'sage';

export type ScrapbookPhotoFrameStyle = 'polaroid' | 'film' | 'stamp' | 'clean';

export type ScrapbookCanvasItem = {
    id: string;
    type: ScrapbookCanvasItemType;
    x: number;
    y: number;
    width: number;
    height: number;
    rotation: number;
    zIndex: number;
    data: Record<string, any>;
};

export type ScrapbookPageItem = {
    id: number;
    scrapbookBookId: number;
    pageNumber: number;
    title?: string | null;
    paperTheme: ScrapbookPaperTheme;
    items: ScrapbookCanvasItem[];
};

export type ScrapbookBookItem = {
    id: number;
    dramaId?: number | null;
    dramaTitle?: string | null;
    dramaChineseTitle?: string | null;
    title: string;
    subtitle?: string | null;
    coverTheme: ScrapbookCoverTheme;
    pages: ScrapbookPageItem[];
};

export type ScrapbookItem = {
    id: number;
    dramaId?: number | null;
    dramaTitle?: string | null;
    chineseTitle?: string | null;
    title: string;
    caption?: string | null;
    imageUrl?: string | null;
    rawImagePath?: string | null;
    layoutSize?: ScrapbookLayoutSize;
    moodTag?: string | null;
    pinnedDate?: string | null;
    pinnedDateLabel?: string | null;
};

export type QuoteItem = {
    id: number;
    dramaId?: number | null;
    dramaTitle?: string | null;
    dramaChineseTitle?: string | null;
    englishLine: string;
    chineseLine?: string | null;
    speaker?: string | null;
    episodeNumber?: number | null;
    isFavorite: boolean;
};

export type OstItem = {
    id: number;
    dramaId?: number | null;
    dramaTitle?: string | null;
    dramaChineseTitle?: string | null;
    entryType?: 'track' | 'playlist';
    title: string;
    chineseTitle?: string | null;
    artist?: string | null;
    mood?: string | null;
    lyricsSnippet?: string | null;
    externalUrl?: string | null;
    spotifyEmbedUrl?: string | null;
    spotifyType?: string | null;
    spotifyId?: string | null;
    isFavorite: boolean;
};

export type FavoriteActorPreview = {
    id: number;
    name: string;
    chineseName?: string | null;
    initials: string;
    role?: string | null;
    notableDrama?: string | null;
    avatarUrl?: string | null;
    avatarPosition?: AvatarPosition | null;
};

export type DailyQuote = {
    id: number;
    chineseLine?: string | null;
    englishLine: string;
    dramaTitle?: string | null;
    speaker?: string | null;
};

export type GenreStat = {
    genre: DramaGenre;
    count: number;
};
