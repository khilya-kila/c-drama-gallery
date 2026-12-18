<script setup lang="ts">
defineProps<{
    stickerId: string;
    emoji?: string | null;
    imageUrl?: string | null;
}>();
</script>

<template>
    <img
        v-if="imageUrl"
        :src="imageUrl"
        alt="Custom scrapbook sticker"
        class="size-full object-contain drop-shadow-sm select-none"
        draggable="false"
    />

    <div
        v-else-if="emoji"
        class="flex size-full items-center justify-center text-[4.5rem] leading-none drop-shadow-xs select-none"
    >
        {{ emoji }}
    </div>

    <!-- Sakura Blossom -->
    <svg
        v-else-if="stickerId === 'sakura'"
        viewBox="0 0 100 100"
        class="size-full drop-shadow-sm"
    >
        <g transform="translate(50 50)">
            <path
                v-for="angle in [0, 72, 144, 216, 288]"
                :key="angle"
                :transform="`rotate(${angle})`"
                d="M0,-6 C12,-14 20,-34 8,-44 C3,-38 0,-36 0,-36 C0,-36 -3,-38 -8,-44 C-20,-34 -12,-14 0,-6 Z"
                fill="#F7C9D7"
                stroke="#C87489"
                stroke-width="1.8"
            />
            <circle
                cx="0"
                cy="0"
                r="8"
                fill="#FDE6A8"
                stroke="#C87489"
                stroke-width="1.5"
            />
            <circle cx="-3" cy="-2" r="1.4" fill="#C87489" />
            <circle cx="3" cy="-2" r="1.4" fill="#C87489" />
            <circle cx="0" cy="3" r="1.4" fill="#C87489" />
        </g>
    </svg>

    <!-- Red Lantern -->
    <svg
        v-else-if="stickerId === 'lantern'"
        viewBox="0 0 100 120"
        class="size-full drop-shadow-sm"
    >
        <line
            x1="50"
            y1="4"
            x2="50"
            y2="18"
            stroke="#7A4236"
            stroke-width="2.5"
        />
        <rect
            x="36"
            y="16"
            width="28"
            height="7"
            rx="3"
            fill="#D49B4B"
            stroke="#7A4236"
            stroke-width="1.5"
        />
        <ellipse
            cx="50"
            cy="52"
            rx="28"
            ry="30"
            fill="#C94A5A"
            stroke="#7A2532"
            stroke-width="2"
        />
        <ellipse
            cx="50"
            cy="52"
            rx="16"
            ry="30"
            fill="none"
            stroke="#F4B284"
            stroke-width="1.4"
            opacity="0.8"
        />
        <line
            x1="50"
            y1="22"
            x2="50"
            y2="82"
            stroke="#F4B284"
            stroke-width="1.4"
            opacity="0.8"
        />
        <circle cx="50" cy="52" r="10" fill="#FDE6A8" opacity="0.32" />
        <rect
            x="38"
            y="81"
            width="24"
            height="7"
            rx="3"
            fill="#D49B4B"
            stroke="#7A4236"
            stroke-width="1.5"
        />
        <line
            x1="44"
            y1="88"
            x2="42"
            y2="112"
            stroke="#C94A5A"
            stroke-width="2.2"
            stroke-linecap="round"
        />
        <line
            x1="50"
            y1="88"
            x2="50"
            y2="115"
            stroke="#D49B4B"
            stroke-width="2.4"
            stroke-linecap="round"
        />
        <line
            x1="56"
            y1="88"
            x2="58"
            y2="112"
            stroke="#C94A5A"
            stroke-width="2.2"
            stroke-linecap="round"
        />
    </svg>

    <!-- Heart Wax Seal -->
    <svg
        v-else-if="stickerId === 'wax-seal'"
        viewBox="0 0 100 100"
        class="size-full drop-shadow-sm"
    >
        <path
            d="M50 8 C61 6 70 13 78 18 C86 24 92 34 91 45 C90 56 93 67 84 76 C75 85 64 91 52 91 C40 91 27 89 19 80 C11 71 8 58 10 47 C12 36 12 24 21 17 C30 10 39 10 50 8 Z"
            fill="#C06179"
            stroke="#8B3A50"
            stroke-width="2"
        />
        <circle
            cx="50"
            cy="50"
            r="28"
            fill="none"
            stroke="#E9A8B8"
            stroke-width="2"
            opacity="0.7"
        />
        <path
            d="M50 64 C50 64 34 53 34 42 C34 36 39 32 44 32 C47 32 49 34 50 36 C51 34 53 32 56 32 C61 32 66 36 66 42 C66 53 50 64 50 64 Z"
            fill="#F9DCE4"
        />
    </svg>

    <!-- Moon & Clouds -->
    <svg
        v-else-if="stickerId === 'crescent-moon'"
        viewBox="0 0 110 100"
        class="size-full drop-shadow-sm"
    >
        <path
            d="M62 14 C42 18 30 37 35 58 C40 76 58 86 77 82 C61 78 51 64 51 48 C51 32 57 22 62 14 Z"
            fill="#F7D98C"
            stroke="#B68938"
            stroke-width="2"
        />
        <path
            d="M20 74 C13 74 9 68 12 62 C15 56 22 56 25 58 C27 52 35 50 41 54 C46 50 56 52 58 60 C64 60 68 65 66 71 C64 75 58 76 52 76 L24 76 Z"
            fill="#FFF7F2"
            stroke="#C87489"
            stroke-width="1.8"
        />
        <path
            d="M84 26 L86 32 L92 34 L86 36 L84 42 L82 36 L76 34 L82 32 Z"
            fill="#E9A8B8"
        />
    </svg>

    <!-- Jade Pendant -->
    <svg
        v-else-if="stickerId === 'jade-pendant'"
        viewBox="0 0 100 130"
        class="size-full drop-shadow-sm"
    >
        <line
            x1="50"
            y1="6"
            x2="50"
            y2="24"
            stroke="#C06179"
            stroke-width="2.5"
        />
        <circle
            cx="50"
            cy="52"
            r="26"
            fill="#9FD0BD"
            stroke="#4D8271"
            stroke-width="2.5"
        />
        <circle
            cx="50"
            cy="52"
            r="9"
            fill="#FFFDF8"
            stroke="#4D8271"
            stroke-width="2"
        />
        <path
            d="M36 42 Q50 32 64 42"
            fill="none"
            stroke="#E4F5EE"
            stroke-width="2"
            stroke-linecap="round"
        />
        <circle cx="50" cy="83" r="5" fill="#C06179" />
        <line
            x1="45"
            y1="88"
            x2="41"
            y2="122"
            stroke="#C06179"
            stroke-width="2.2"
            stroke-linecap="round"
        />
        <line
            x1="50"
            y1="88"
            x2="50"
            y2="125"
            stroke="#D98B9E"
            stroke-width="2.2"
            stroke-linecap="round"
        />
        <line
            x1="55"
            y1="88"
            x2="59"
            y2="122"
            stroke="#C06179"
            stroke-width="2.2"
            stroke-linecap="round"
        />
    </svg>

    <!-- Oolong Tea Cup -->
    <svg
        v-else-if="stickerId === 'tea-cup'"
        viewBox="0 0 110 100"
        class="size-full drop-shadow-sm"
    >
        <path
            d="M40 24 Q36 16 42 10"
            fill="none"
            stroke="#C87489"
            stroke-width="2"
            stroke-linecap="round"
        />
        <path
            d="M56 22 Q52 14 58 8"
            fill="none"
            stroke="#C87489"
            stroke-width="2"
            stroke-linecap="round"
        />
        <path
            d="M24 40 L84 40 C84 68 70 80 54 80 C38 80 24 68 24 40 Z"
            fill="#FFF8F3"
            stroke="#7A4C58"
            stroke-width="2.2"
        />
        <ellipse
            cx="54"
            cy="40"
            rx="30"
            ry="7"
            fill="#D59A6A"
            stroke="#7A4C58"
            stroke-width="2"
        />
        <path
            d="M84 46 C94 46 96 60 82 64"
            fill="none"
            stroke="#7A4C58"
            stroke-width="2.2"
        />
        <ellipse
            cx="54"
            cy="84"
            rx="34"
            ry="6"
            fill="#F2D7DF"
            stroke="#7A4C58"
            stroke-width="1.8"
        />
    </svg>

    <!-- Silk Butterfly -->
    <svg
        v-else-if="stickerId === 'butterfly'"
        viewBox="0 0 110 95"
        class="size-full drop-shadow-sm"
    >
        <path
            d="M54 45 C36 16 10 14 14 38 C16 52 34 55 52 50 C34 56 22 72 34 80 C45 86 52 70 54 55 Z"
            fill="#EBB2C4"
            stroke="#8B485C"
            stroke-width="2"
        />
        <path
            d="M56 45 C74 16 100 14 96 38 C94 52 76 55 58 50 C76 56 88 72 76 80 C65 86 58 70 56 55 Z"
            fill="#F4C7D5"
            stroke="#8B485C"
            stroke-width="2"
        />
        <ellipse cx="55" cy="52" rx="3.2" ry="18" fill="#5D3341" />
        <path
            d="M54 34 Q46 20 40 20"
            fill="none"
            stroke="#5D3341"
            stroke-width="1.8"
            stroke-linecap="round"
        />
        <path
            d="M56 34 Q64 20 70 20"
            fill="none"
            stroke="#5D3341"
            stroke-width="1.8"
            stroke-linecap="round"
        />
    </svg>

    <!-- Drama Clapperboard -->
    <svg
        v-else-if="stickerId === 'clapper'"
        viewBox="0 0 110 105"
        class="size-full drop-shadow-sm"
    >
        <g transform="rotate(-10 22 36)">
            <rect x="18" y="20" width="74" height="16" rx="4" fill="#3B262B" />
            <path
                d="M26 20 L34 36 M46 20 L54 36 M66 20 L74 36"
                stroke="#F8E4EA"
                stroke-width="4"
            />
        </g>
        <rect
            x="18"
            y="38"
            width="74"
            height="50"
            rx="6"
            fill="#4B3139"
            stroke="#2D1A20"
            stroke-width="2"
        />
        <line
            x1="18"
            y1="53"
            x2="92"
            y2="53"
            stroke="#DFA0B2"
            stroke-width="1.5"
        />
        <path
            d="M55 78 C55 78 44 70 44 63 C44 59 47 57 50 57 C52 57 54 58 55 60 C56 58 58 57 60 57 C63 57 66 59 66 63 C66 70 55 78 55 78 Z"
            fill="#F4B8C9"
        />
    </svg>

    <!-- Starlight Sparkles -->
    <svg
        v-else-if="stickerId === 'sparkles'"
        viewBox="0 0 100 100"
        class="size-full drop-shadow-sm"
    >
        <path
            d="M46 14 L52 38 L76 44 L52 50 L46 74 L40 50 L16 44 L40 38 Z"
            fill="#F9DE96"
            stroke="#C79642"
            stroke-width="2"
            stroke-linejoin="round"
        />
        <path
            d="M76 60 L79 70 L89 73 L79 76 L76 86 L73 76 L63 73 L73 70 Z"
            fill="#F2B8C6"
            stroke="#B46278"
            stroke-width="1.6"
            stroke-linejoin="round"
        />
        <circle cx="24" cy="24" r="4" fill="#F2B8C6" />
    </svg>

    <!-- Rubber Stamp: Watched (Vector SVG so it never overflows at any size) -->
    <svg
        v-else-if="stickerId === 'stamp-watched'"
        viewBox="0 0 180 86"
        class="size-full drop-shadow-xs"
    >
        <rect
            x="4"
            y="4"
            width="172"
            height="78"
            rx="14"
            fill="#DCECE1"
            fill-opacity="0.92"
            stroke="#2E6446"
            stroke-width="3"
            stroke-dasharray="7 5"
        />
        <text
            x="90"
            y="30"
            text-anchor="middle"
            font-size="12"
            font-weight="700"
            letter-spacing="3"
            fill="#2E6446"
        >
            COMPLETED
        </text>
        <text
            x="90"
            y="60"
            text-anchor="middle"
            font-family="Cormorant Garamond, Georgia, serif"
            font-size="25"
            font-weight="700"
            fill="#214E35"
        >
            WATCHED ✓
        </text>
    </svg>

    <!-- Rubber Stamp: Comfort Drama -->
    <svg
        v-else-if="stickerId === 'stamp-comfort'"
        viewBox="0 0 190 86"
        class="size-full drop-shadow-xs"
    >
        <rect
            x="4"
            y="4"
            width="182"
            height="78"
            rx="16"
            fill="#FFF5F7"
            fill-opacity="0.94"
            stroke="#C87489"
            stroke-width="3"
        />
        <text
            x="95"
            y="29"
            text-anchor="middle"
            font-size="11"
            font-weight="700"
            letter-spacing="2.5"
            fill="#A34F66"
        >
            HEALING PICK
        </text>
        <text
            x="95"
            y="59"
            text-anchor="middle"
            font-family="Cormorant Garamond, Georgia, serif"
            font-size="23"
            font-weight="700"
            font-style="italic"
            fill="#7D3549"
        >
            Comfort Drama ♡
        </text>
    </svg>

    <!-- Rubber Stamp: Forever Favorite -->
    <svg v-else viewBox="0 0 190 86" class="size-full drop-shadow-xs">
        <rect
            x="4"
            y="4"
            width="182"
            height="78"
            rx="39"
            fill="#F5E7EE"
            fill-opacity="0.94"
            stroke="#7E4A6B"
            stroke-width="3"
        />
        <text
            x="95"
            y="29"
            text-anchor="middle"
            font-size="11"
            font-weight="700"
            letter-spacing="2.5"
            fill="#6E3D5D"
        >
            ARCHIVE PICK
        </text>
        <text
            x="95"
            y="59"
            text-anchor="middle"
            font-family="Cormorant Garamond, Georgia, serif"
            font-size="24"
            font-weight="700"
            fill="#4F2640"
        >
            FAVORITE ★
        </text>
    </svg>
</template>
