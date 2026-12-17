import type { ActorPhotoLayoutSize, ActorPhotoMediaType } from '@/types';

const VIDEO_EXTENSIONS = ['mp4', 'webm', 'mov', 'm4v'];

export function detectFileMediaType(file: File): ActorPhotoMediaType {
    if (file.type.startsWith('video/')) {
        return 'video';
    }
    const ext = file.name.split('.').pop()?.toLowerCase() ?? '';
    return VIDEO_EXTENSIONS.includes(ext) ? 'video' : 'image';
}

export function detectUrlMediaType(url: string): ActorPhotoMediaType {
    const cleanPath = url.split(/[?#]/)[0].toLowerCase();
    const ext = cleanPath.split('.').pop() ?? '';
    return VIDEO_EXTENSIONS.includes(ext) ? 'video' : 'image';
}

export function isValidHttpUrl(raw: string): boolean {
    try {
        const parsed = new URL(raw.trim());
        return parsed.protocol === 'http:' || parsed.protocol === 'https:';
    } catch {
        return false;
    }
}

export function isGifUrl(url: string): boolean {
    return url.split(/[?#]/)[0].toLowerCase().endsWith('.gif');
}

export function suggestLayoutFromDimensions(
    width: number,
    height: number,
): ActorPhotoLayoutSize {
    if (!width || !height) {
        return 'portrait';
    }
    const ratio = width / height;
    if (ratio >= 1.2) {
        return 'landscape';
    }
    if (ratio >= 0.85) {
        return 'square';
    }
    return 'portrait';
}

export function detectInitialLayoutSize(
    url: string,
    mediaType: ActorPhotoMediaType,
    onDetected: (size: ActorPhotoLayoutSize) => void,
): void {
    if (mediaType === 'video') {
        const video = document.createElement('video');
        video.preload = 'metadata';
        video.onloadedmetadata = () => {
            onDetected(
                suggestLayoutFromDimensions(
                    video.videoWidth,
                    video.videoHeight,
                ),
            );
        };
        video.src = url;
        return;
    }

    const img = new Image();
    img.onload = () => {
        onDetected(
            suggestLayoutFromDimensions(img.naturalWidth, img.naturalHeight),
        );
    };
    img.src = url;
}
