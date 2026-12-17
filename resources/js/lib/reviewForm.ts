export type ReviewFormState = {
    drama_id: string | number;
    headline: string;
    content: string;
    mood_tag: string;
    entry_date: string;
    keep_stills: string[];
    new_stills: File[];
};

export function serializeReviewForm(form: ReviewFormState): string {
    return JSON.stringify({
        drama_id: String(form.drama_id ?? ''),
        headline: form.headline,
        content: form.content,
        mood_tag: form.mood_tag,
        entry_date: form.entry_date,
        keep_stills: [...form.keep_stills],
        new_stills: form.new_stills.map(
            (file) => `${file.name}:${file.size}:${file.lastModified}`,
        ),
    });
}
