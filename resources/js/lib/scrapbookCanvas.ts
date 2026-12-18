import type {
    ScrapbookCanvasItem,
    ScrapbookCoverTheme,
    ScrapbookPaperTheme,
    ScrapbookWashiTapeStyle,
} from '@/types';

export const SPREAD_WIDTH = 1200;
export const SPREAD_HEIGHT = 720;

export const COVER_THEMES: {
    id: ScrapbookCoverTheme;
    label: string;
    bgClass: string;
    accentClass: string;
    textClass: string;
}[] = [
    {
        id: 'rose-linen',
        label: 'Dusty Rose Linen',
        bgClass: 'from-[#D995A7] via-[#C87489] to-[#984F64]',
        accentClass: 'bg-[#FFF5F2]/85 text-[#522B37]',
        textClass: 'text-[#FFF9F7]',
    },
    {
        id: 'deep-plum',
        label: 'Deep Plum Velvet',
        bgClass: 'from-[#442537] via-[#2F1927] to-[#1D0F18]',
        accentClass: 'bg-[#E8B2C2]/20 text-[#F9E3EA]',
        textClass: 'text-[#FBF2EE]',
    },
    {
        id: 'jade-mist',
        label: 'Gusu Jade Mist',
        bgClass: 'from-[#6C948A] via-[#4C736B] to-[#2C4742]',
        accentClass: 'bg-[#EFF8F5]/85 text-[#223A35]',
        textClass: 'text-[#F6FCFA]',
    },
    {
        id: 'warm-parchment',
        label: 'Vintage Parchment',
        bgClass: 'from-[#DEC6AF] via-[#C9A98D] to-[#99785C]',
        accentClass: 'bg-[#FFFDF9]/85 text-[#473322]',
        textClass: 'text-[#2D1E12]',
    },
    {
        id: 'midnight-ink',
        label: 'Lantern Midnight',
        bgClass: 'from-[#28334B] via-[#1B2336] to-[#101522]',
        accentClass: 'bg-[#FFE4A6]/20 text-[#FFEAB8]',
        textClass: 'text-[#F7F4ED]',
    },
];

export const PAPER_THEMES: {
    id: ScrapbookPaperTheme;
    label: string;
    swatch: string;
    isDark: boolean;
}[] = [
    {
        id: 'cream-paper',
        label: 'Warm Cream',
        swatch: '#FFFDF8',
        isDark: false,
    },
    {
        id: 'dot-grid',
        label: 'Dot Grid',
        swatch: '#FAF4EC',
        isDark: false,
    },
    {
        id: 'lined-diary',
        label: 'Lined Diary',
        swatch: '#FFF9F3',
        isDark: false,
    },
    {
        id: 'kraft-linen',
        label: 'Vintage Kraft',
        swatch: '#EFE1CE',
        isDark: false,
    },
    {
        id: 'blush-petal',
        label: 'Blush Sakura',
        swatch: '#FDF0F4',
        isDark: false,
    },
    {
        id: 'midnight-plum',
        label: 'Night Plum',
        swatch: '#251722',
        isDark: true,
    },
];

export const WASHI_TAPE_OPTIONS: {
    id: ScrapbookWashiTapeStyle;
    label: string;
    bgStyle: string;
}[] = [
    {
        id: 'rose',
        label: 'Rose Pink',
        bgStyle:
            'repeating-linear-gradient(45deg, rgba(224,151,170,0.82), rgba(224,151,170,0.82) 8px, rgba(244,196,210,0.88) 8px, rgba(244,196,210,0.88) 16px)',
    },
    {
        id: 'cream',
        label: 'Warm Cream',
        bgStyle:
            'linear-gradient(135deg, rgba(246,232,208,0.88), rgba(235,214,183,0.88))',
    },
    {
        id: 'gold',
        label: 'Gilded Gold',
        bgStyle:
            'repeating-linear-gradient(-45deg, rgba(229,194,122,0.82), rgba(229,194,122,0.82) 6px, rgba(244,221,166,0.88) 6px, rgba(244,221,166,0.88) 12px)',
    },
    {
        id: 'sage',
        label: 'Yunnan Sage',
        bgStyle:
            'linear-gradient(135deg, rgba(169,201,182,0.85), rgba(141,179,158,0.88))',
    },
    {
        id: 'plum',
        label: 'Deep Plum',
        bgStyle:
            'repeating-linear-gradient(45deg, rgba(96,52,74,0.82), rgba(96,52,74,0.82) 8px, rgba(128,74,101,0.85) 8px, rgba(128,74,101,0.85) 16px)',
    },
    {
        id: 'none',
        label: 'No Tape',
        bgStyle: 'transparent',
    },
];

export const STICKER_CATALOG: {
    id: string;
    label: string;
    category: 'motif' | 'stamp';
    defaultWidth: number;
    defaultHeight: number;
}[] = [
    {
        id: 'sakura',
        label: 'Sakura Blossom',
        category: 'motif',
        defaultWidth: 112,
        defaultHeight: 112,
    },
    {
        id: 'lantern',
        label: 'Red Lantern',
        category: 'motif',
        defaultWidth: 104,
        defaultHeight: 132,
    },
    {
        id: 'wax-seal',
        label: 'Heart Wax Seal',
        category: 'motif',
        defaultWidth: 108,
        defaultHeight: 108,
    },
    {
        id: 'crescent-moon',
        label: 'Moon & Clouds',
        category: 'motif',
        defaultWidth: 120,
        defaultHeight: 112,
    },
    {
        id: 'jade-pendant',
        label: 'Jade Tassel',
        category: 'motif',
        defaultWidth: 96,
        defaultHeight: 136,
    },
    {
        id: 'tea-cup',
        label: 'Oolong Tea',
        category: 'motif',
        defaultWidth: 112,
        defaultHeight: 104,
    },
    {
        id: 'butterfly',
        label: 'Silk Butterfly',
        category: 'motif',
        defaultWidth: 114,
        defaultHeight: 96,
    },
    {
        id: 'clapper',
        label: 'Drama Clapper',
        category: 'motif',
        defaultWidth: 116,
        defaultHeight: 112,
    },
    {
        id: 'sparkles',
        label: 'Starlight',
        category: 'motif',
        defaultWidth: 104,
        defaultHeight: 104,
    },
    {
        id: 'stamp-watched',
        label: 'Watched Stamp',
        category: 'stamp',
        defaultWidth: 156,
        defaultHeight: 74,
    },
    {
        id: 'stamp-comfort',
        label: 'Comfort Drama',
        category: 'stamp',
        defaultWidth: 170,
        defaultHeight: 74,
    },
    {
        id: 'stamp-favorite',
        label: 'Favorite Stamp',
        category: 'stamp',
        defaultWidth: 164,
        defaultHeight: 78,
    },
];

export const EMOJI_CATALOG: string[] = [
    '🌸',
    '🏮',
    '🦋',
    '🍵',
    '🌙',
    '✨',
    '💌',
    '🎀',
    '📸',
    '🎬',
    '🎧',
    '🎵',
    '💕',
    '💖',
    '🫶',
    '🥹',
    '😭',
    '🥰',
    '😍',
    '🤩',
    '🍓',
    '🍡',
    '🕯️',
    '☔',
    '❄️',
    '🍂',
    '🪷',
    '🧸',
    '📖',
    '⭐',
    '🔥',
    '💫',
];

export function createCanvasItemId(): string {
    return `item-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 7)}`;
}

export function getPaperBackgroundStyle(
    theme: ScrapbookPaperTheme,
): Record<string, string> {
    switch (theme) {
        case 'dot-grid':
            return {
                backgroundColor: '#FAF4EC',
                backgroundImage:
                    'radial-gradient(rgba(130, 96, 106, 0.24) 1.25px, transparent 1.25px)',
                backgroundSize: '22px 22px',
            };
        case 'lined-diary':
            return {
                backgroundColor: '#FFF9F3',
                backgroundImage:
                    'repeating-linear-gradient(to bottom, transparent 0px, transparent 31px, rgba(200, 116, 137, 0.16) 32px)',
            };
        case 'kraft-linen':
            return {
                backgroundColor: '#EFE1CE',
                backgroundImage:
                    'radial-gradient(rgba(125, 92, 62, 0.08) 1px, transparent 0), linear-gradient(180deg, rgba(255,255,255,0.22), rgba(196,162,126,0.12))',
                backgroundSize: '18px 18px, 100% 100%',
            };
        case 'blush-petal':
            return {
                backgroundColor: '#FDF0F4',
                backgroundImage:
                    'radial-gradient(circle at 18% 20%, rgba(236, 180, 198, 0.25), transparent 45%), radial-gradient(circle at 82% 80%, rgba(242, 200, 212, 0.24), transparent 42%)',
            };
        case 'midnight-plum':
            return {
                backgroundColor: '#251722',
                backgroundImage:
                    'radial-gradient(rgba(235, 194, 209, 0.16) 1px, transparent 1px), radial-gradient(circle at 75% 25%, rgba(223, 160, 178, 0.12), transparent 50%)',
                backgroundSize: '28px 28px, 100% 100%',
            };
        default:
            return {
                backgroundColor: '#FFFDF8',
                backgroundImage:
                    'radial-gradient(rgba(180, 140, 150, 0.08) 1px, transparent 0)',
                backgroundSize: '16px 16px',
            };
    }
}

export function getWashiStyle(style?: string): string {
    return (
        WASHI_TAPE_OPTIONS.find((opt) => opt.id === style)?.bgStyle ??
        WASHI_TAPE_OPTIONS[0].bgStyle
    );
}

export function nextMaxZIndex(items: ScrapbookCanvasItem[]): number {
    if (items.length === 0) {
        return 1;
    }
    return Math.max(...items.map((item) => item.zIndex ?? 1)) + 1;
}
