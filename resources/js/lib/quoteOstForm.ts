export type QuoteFormState = {
    drama_id: string | number;
    english_line: string;
    chinese_line: string;
    speaker: string;
    episode_number: string | number;
    is_favorite: boolean;
};

export type OstFormState = {
    drama_id: string | number;
    entry_type: 'track' | 'playlist';
    title: string;
    chinese_title: string;
    artist: string;
    mood: string;
    lyrics_snippet: string;
    external_url: string;
    is_favorite: boolean;
};

export function serializeQuoteForm(form: QuoteFormState): string {
    return JSON.stringify({
        drama_id: String(form.drama_id ?? ''),
        english_line: form.english_line,
        chinese_line: form.chinese_line,
        speaker: form.speaker,
        episode_number: String(form.episode_number ?? ''),
        is_favorite: Boolean(form.is_favorite),
    });
}

export function serializeOstForm(form: OstFormState): string {
    return JSON.stringify({
        drama_id: String(form.drama_id ?? ''),
        entry_type: form.entry_type,
        title: form.title,
        chinese_title: form.chinese_title,
        artist: form.artist,
        mood: form.mood,
        lyrics_snippet: form.lyrics_snippet,
        external_url: form.external_url,
        is_favorite: Boolean(form.is_favorite),
    });
}
