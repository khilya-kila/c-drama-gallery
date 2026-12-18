export type ReviewFormState = {
    drama_id: string | number;
    headline: string;
    content: string;
    mood_tag: string;
    entry_date: string;
    keep_stills: string[];
    new_stills: File[];
    new_still_urls: string[];
    pending_still_url: string;
};

export function serializeReviewForm(form: ReviewFormState): string {
    return JSON.stringify({
        drama_id: String(form.drama_id ?? ''),
        headline: form.headline,
        content: form.content,
        mood_tag: form.mood_tag,
        entry_date: form.entry_date,
        keep_stills: [...form.keep_stills],
        new_still_urls: [...form.new_still_urls],
        pending_still_url: form.pending_still_url.trim(),
        new_stills: form.new_stills.map(
            (file) => `${file.name}:${file.size}:${file.lastModified}`,
        ),
    });
}
