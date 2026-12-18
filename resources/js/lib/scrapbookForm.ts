import type { ScrapbookLayoutSize } from '@/types';

export type ScrapbookFormState = {
    drama_id: string | number;
    title: string;
    caption: string;
    mood_tag: string;
    pinned_date: string;
    layout_size: ScrapbookLayoutSize;
    image: File | null;
    image_url: string;
    remove_image: boolean;
};

export function serializeScrapbookForm(form: ScrapbookFormState): string {
    return JSON.stringify({
        drama_id: String(form.drama_id ?? ''),
        title: form.title,
        caption: form.caption,
        mood_tag: form.mood_tag,
        pinned_date: form.pinned_date,
        layout_size: form.layout_size,
        image: form.image
            ? `${form.image.name}:${form.image.size}:${form.image.lastModified}`
            : null,
        image_url: form.image_url.trim(),
        remove_image: Boolean(form.remove_image),
    });
}
