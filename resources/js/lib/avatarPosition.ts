import type { CSSProperties } from 'vue';
import type { AvatarPosition } from '@/types';

export const DEFAULT_AVATAR_POSITION: AvatarPosition = {
    x: 50,
    y: 50,
    zoom: 1,
};

export function clamp(value: number, min: number, max: number): number {
    return Math.min(max, Math.max(min, value));
}

export function normalizeAvatarPosition(
    position?: Partial<AvatarPosition> | null,
): AvatarPosition {
    const x =
        typeof position?.x === 'number' && Number.isFinite(position.x)
            ? position.x
            : DEFAULT_AVATAR_POSITION.x;
    const y =
        typeof position?.y === 'number' && Number.isFinite(position.y)
            ? position.y
            : DEFAULT_AVATAR_POSITION.y;
    const zoom =
        typeof position?.zoom === 'number' && Number.isFinite(position.zoom)
            ? position.zoom
            : DEFAULT_AVATAR_POSITION.zoom;

    return {
        x: Math.round(clamp(x, 0, 100) * 100) / 100,
        y: Math.round(clamp(y, 0, 100) * 100) / 100,
        zoom: Math.round(clamp(zoom, 1, 3) * 100) / 100,
    };
}

export function avatarImageStyle(
    position?: Partial<AvatarPosition> | null,
): CSSProperties {
    const pos = normalizeAvatarPosition(position);

    return {
        objectPosition: `${pos.x}% ${pos.y}%`,
        transformOrigin: `${pos.x}% ${pos.y}%`,
        transform: pos.zoom === 1 ? undefined : `scale(${pos.zoom})`,
    };
}
