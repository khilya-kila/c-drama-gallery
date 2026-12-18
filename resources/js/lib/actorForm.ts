import { normalizeAvatarPosition } from '@/lib/avatarPosition';
import type { AvatarPosition } from '@/types';

export type ActorFormState = {
    name: string;
    chinese_name: string;
    nationality: string;
    birth_date: string;
    bio: string;
    is_favorite: boolean;
    avatar: File | null;
    avatar_url: string;
    remove_avatar: boolean;
    avatar_position: AvatarPosition;
    gallery_photos: File[];
    gallery_links: string[];
    remove_photo_ids: number[];
};

export function serializeActorForm(
    form: ActorFormState,
    pendingLinkInput = '',
): string {
    return JSON.stringify({
        name: form.name,
        chinese_name: form.chinese_name,
        nationality: form.nationality,
        birth_date: form.birth_date,
        bio: form.bio,
        is_favorite: Boolean(form.is_favorite),
        avatar: form.avatar
            ? `${form.avatar.name}:${form.avatar.size}:${form.avatar.lastModified}`
            : null,
        avatar_url: form.avatar_url.trim(),
        remove_avatar: Boolean(form.remove_avatar),
        avatar_position: normalizeAvatarPosition(form.avatar_position),
        gallery_photos: form.gallery_photos.map(
            (file) => `${file.name}:${file.size}:${file.lastModified}`,
        ),
        gallery_links: [...form.gallery_links],
        pending_link_input: pendingLinkInput.trim(),
        remove_photo_ids: [...form.remove_photo_ids].sort((a, b) => a - b),
    });
}
