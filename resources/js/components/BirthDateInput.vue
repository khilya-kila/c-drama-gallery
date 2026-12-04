<script setup lang="ts">
import { Calendar, ChevronLeft, ChevronRight, X } from '@lucide/vue';
import { onClickOutside } from '@vueuse/core';
import { computed, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: string;
        placeholder?: string;
    }>(),
    {
        placeholder: 'Select birth date',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const rootRef = ref<HTMLElement | null>(null);
const open = ref(false);
const view = ref<'days' | 'months' | 'years'>('days');

const currentYear = new Date().getFullYear();
const minYear = 1920;

const MONTHS = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
];

const SHORT_MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'May',
    'Jun',
    'Jul',
    'Aug',
    'Sep',
    'Oct',
    'Nov',
    'Dec',
];

const WEEKDAYS = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];

const parseDateParts = (
    value: string,
): { year: number; month: number; day: number } | null => {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value.trim());
    if (!match) {
        return null;
    }

    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);

    if (year < minYear || year > currentYear || month < 1 || month > 12) {
        return null;
    }

    const maxDay = new Date(year, month, 0).getDate();
    if (day < 1 || day > maxDay) {
        return null;
    }

    return { year, month, day };
};

const pad = (n: number): string => String(n).padStart(2, '0');

const formatIso = (year: number, month: number, day: number): string =>
    `${year}-${pad(month)}-${pad(day)}`;

const selectedParts = computed(() => parseDateParts(props.modelValue));

const viewYear = ref(selectedParts.value?.year ?? 1995);
const viewMonth = ref(selectedParts.value ? selectedParts.value.month - 1 : 0);
const yearPageStart = ref(Math.floor(viewYear.value / 16) * 16);
const manualInput = ref(props.modelValue);
const manualError = ref('');

watch(
    () => props.modelValue,
    (val) => {
        manualInput.value = val;
        manualError.value = '';
        const parsed = parseDateParts(val);
        if (parsed) {
            viewYear.value = parsed.year;
            viewMonth.value = parsed.month - 1;
            yearPageStart.value = Math.floor(parsed.year / 16) * 16;
        }
    },
);

onClickOutside(rootRef, () => {
    open.value = false;
});

const toggleOpen = () => {
    if (!open.value) {
        view.value = 'days';
        manualError.value = '';
        manualInput.value = props.modelValue;
        const parsed = selectedParts.value;
        if (parsed) {
            viewYear.value = parsed.year;
            viewMonth.value = parsed.month - 1;
            yearPageStart.value = Math.floor(parsed.year / 16) * 16;
        } else {
            viewYear.value = 1995;
            viewMonth.value = 0;
            yearPageStart.value = 1984;
        }
    }
    open.value = !open.value;
};

const displayLabel = computed(() => {
    const parsed = selectedParts.value;
    if (!parsed) {
        return '';
    }
    return `${pad(parsed.day)} ${SHORT_MONTHS[parsed.month - 1]} ${parsed.year}`;
});

const calendarCells = computed(() => {
    const year = viewYear.value;
    const monthIndex = viewMonth.value;
    const firstDayOfWeek = (new Date(year, monthIndex, 1).getDay() + 6) % 7;
    const daysInMonth = new Date(year, monthIndex + 1, 0).getDate();

    const cells: Array<{ day: number | null; iso: string | null }> = [];
    for (let i = 0; i < firstDayOfWeek; i++) {
        cells.push({ day: null, iso: null });
    }
    for (let day = 1; day <= daysInMonth; day++) {
        cells.push({
            day,
            iso: formatIso(year, monthIndex + 1, day),
        });
    }
    return cells;
});

const yearGrid = computed(() => {
    const years: number[] = [];
    for (let i = 0; i < 16; i++) {
        const y = yearPageStart.value + i;
        if (y >= minYear && y <= currentYear) {
            years.push(y);
        }
    }
    return years;
});

const prevMonth = () => {
    if (viewMonth.value === 0) {
        if (viewYear.value > minYear) {
            viewYear.value -= 1;
            viewMonth.value = 11;
        }
        return;
    }
    viewMonth.value -= 1;
};

const nextMonth = () => {
    if (viewMonth.value === 11) {
        if (viewYear.value < currentYear) {
            viewYear.value += 1;
            viewMonth.value = 0;
        }
        return;
    }
    viewMonth.value += 1;
};

const prevYearPage = () => {
    yearPageStart.value = Math.max(minYear, yearPageStart.value - 16);
};

const nextYearPage = () => {
    const maxStart = Math.max(minYear, currentYear - 15);
    yearPageStart.value = Math.min(maxStart, yearPageStart.value + 16);
};

const selectDay = (iso: string | null) => {
    if (!iso) {
        return;
    }
    emit('update:modelValue', iso);
    open.value = false;
};

const selectMonth = (monthIndex: number) => {
    viewMonth.value = monthIndex;
    view.value = 'days';
};

const selectYear = (year: number) => {
    viewYear.value = year;
    view.value = 'days';
};

const clearDate = () => {
    emit('update:modelValue', '');
    manualInput.value = '';
    manualError.value = '';
    open.value = false;
};

const applyManualInput = () => {
    const trimmed = manualInput.value.trim();
    if (!trimmed) {
        clearDate();
        return;
    }
    const parsed = parseDateParts(trimmed);
    if (!parsed) {
        manualError.value = 'Use YYYY-MM-DD (e.g. 1991-10-05)';
        return;
    }
    manualError.value = '';
    emit('update:modelValue', formatIso(parsed.year, parsed.month, parsed.day));
    open.value = false;
};
</script>

<template>
    <div ref="rootRef" class="relative">
        <div
            class="flex h-9.5 w-full items-center rounded-xl border border-border/80 bg-background/80 text-sm transition-colors focus-within:border-primary/50"
        >
            <button
                type="button"
                @click="toggleOpen"
                :aria-expanded="open"
                class="flex h-full flex-1 cursor-pointer items-center gap-2 px-3 text-left focus:outline-none"
            >
                <Calendar class="size-3.5 shrink-0 text-muted-foreground" />
                <span
                    :class="
                        displayLabel
                            ? 'text-foreground'
                            : 'text-muted-foreground'
                    "
                    class="truncate"
                >
                    {{ displayLabel || placeholder }}
                </span>
            </button>

            <button
                v-if="modelValue"
                type="button"
                @click.stop="clearDate"
                aria-label="Clear birth date"
                class="mr-1.5 flex size-6 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
            >
                <X class="size-3.5" />
            </button>
        </div>

        <div
            v-if="open"
            class="absolute right-0 left-0 z-30 mt-1.5 w-full min-w-68 rounded-2xl border border-border bg-popover p-3 text-popover-foreground shadow-card-hover sm:left-auto sm:w-72"
        >
            <template v-if="view === 'days'">
                <div class="mb-2.5 flex items-center justify-between gap-1">
                    <button
                        type="button"
                        @click="prevMonth"
                        aria-label="Previous month"
                        class="flex size-7 cursor-pointer items-center justify-center rounded-lg text-muted-foreground hover:bg-accent hover:text-foreground"
                    >
                        <ChevronLeft class="size-4" />
                    </button>

                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            @click="view = 'months'"
                            class="cursor-pointer rounded-lg px-2 py-1 text-xs font-semibold text-foreground hover:bg-accent"
                        >
                            {{ MONTHS[viewMonth] }}
                        </button>
                        <button
                            type="button"
                            @click="
                                yearPageStart = Math.floor(viewYear / 16) * 16;
                                view = 'years';
                            "
                            class="cursor-pointer rounded-lg px-2 py-1 text-xs font-semibold text-foreground hover:bg-accent"
                        >
                            {{ viewYear }}
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="nextMonth"
                        aria-label="Next month"
                        class="flex size-7 cursor-pointer items-center justify-center rounded-lg text-muted-foreground hover:bg-accent hover:text-foreground"
                    >
                        <ChevronRight class="size-4" />
                    </button>
                </div>

                <div
                    class="mb-1 grid grid-cols-7 text-center text-[11px] font-medium text-muted-foreground"
                >
                    <span v-for="wd in WEEKDAYS" :key="wd" class="py-1">
                        {{ wd }}
                    </span>
                </div>

                <div class="grid grid-cols-7 gap-0.5 text-center text-xs">
                    <template
                        v-for="(cell, idx) in calendarCells"
                        :key="cell.iso ?? `empty-${idx}`"
                    >
                        <button
                            v-if="cell.day !== null"
                            type="button"
                            @click="selectDay(cell.iso)"
                            :class="[
                                'flex h-7.5 w-full cursor-pointer items-center justify-center rounded-lg transition-colors',
                                cell.iso === modelValue
                                    ? 'bg-primary font-semibold text-primary-foreground'
                                    : 'text-foreground hover:bg-accent',
                            ]"
                        >
                            {{ cell.day }}
                        </button>
                        <span v-else class="h-7.5" />
                    </template>
                </div>
            </template>

            <template v-else-if="view === 'months'">
                <div class="mb-2.5 flex items-center justify-between">
                    <button
                        type="button"
                        @click="view = 'days'"
                        class="cursor-pointer rounded-lg px-2 py-1 text-xs text-muted-foreground hover:bg-accent hover:text-foreground"
                    >
                        ← Back
                    </button>
                    <span class="text-xs font-semibold text-foreground">
                        Select Month ({{ viewYear }})
                    </span>
                    <span class="w-10" />
                </div>

                <div class="grid grid-cols-3 gap-1.5">
                    <button
                        v-for="(monthName, idx) in SHORT_MONTHS"
                        :key="monthName"
                        type="button"
                        @click="selectMonth(idx)"
                        :class="[
                            'cursor-pointer rounded-xl py-2 text-xs font-medium transition-colors',
                            idx === viewMonth
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-background/70 text-foreground hover:bg-accent',
                        ]"
                    >
                        {{ monthName }}
                    </button>
                </div>
            </template>

            <template v-else>
                <div class="mb-2.5 flex items-center justify-between">
                    <button
                        type="button"
                        @click="prevYearPage"
                        :disabled="yearPageStart <= minYear"
                        aria-label="Earlier years"
                        class="flex size-7 cursor-pointer items-center justify-center rounded-lg text-muted-foreground hover:bg-accent hover:text-foreground disabled:opacity-40"
                    >
                        <ChevronLeft class="size-4" />
                    </button>
                    <button
                        type="button"
                        @click="view = 'days'"
                        class="cursor-pointer rounded-lg px-2 py-1 text-xs font-semibold text-foreground hover:bg-accent"
                    >
                        {{ yearGrid[0] }} – {{ yearGrid[yearGrid.length - 1] }}
                    </button>
                    <button
                        type="button"
                        @click="nextYearPage"
                        :disabled="yearPageStart + 16 > currentYear"
                        aria-label="Later years"
                        class="flex size-7 cursor-pointer items-center justify-center rounded-lg text-muted-foreground hover:bg-accent hover:text-foreground disabled:opacity-40"
                    >
                        <ChevronRight class="size-4" />
                    </button>
                </div>

                <div class="grid grid-cols-4 gap-1.5">
                    <button
                        v-for="yr in yearGrid"
                        :key="yr"
                        type="button"
                        @click="selectYear(yr)"
                        :class="[
                            'cursor-pointer rounded-xl py-2 text-xs font-medium transition-colors',
                            yr === viewYear
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-background/70 text-foreground hover:bg-accent',
                        ]"
                    >
                        {{ yr }}
                    </button>
                </div>
            </template>

            <div class="mt-2.5 border-t border-border/70 pt-2.5">
                <div class="flex items-center gap-1.5">
                    <input
                        v-model="manualInput"
                        type="text"
                        inputmode="numeric"
                        placeholder="YYYY-MM-DD"
                        @keydown.enter.prevent="applyManualInput"
                        class="h-8 flex-1 rounded-lg border border-border/80 bg-background/80 px-2.5 text-xs focus:border-primary/50 focus:outline-none"
                    />
                    <button
                        type="button"
                        @click="applyManualInput"
                        class="h-8 cursor-pointer rounded-lg bg-secondary px-2.5 text-xs font-medium text-secondary-foreground hover:bg-accent"
                    >
                        Set
                    </button>
                </div>
                <p v-if="manualError" class="mt-1 text-[11px] text-destructive">
                    {{ manualError }}
                </p>
            </div>
        </div>
    </div>
</template>
