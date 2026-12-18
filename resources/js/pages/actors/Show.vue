<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Calendar,
    Film,
    Globe,
    Heart,
    Images,
    Pencil,
    Trash2,
} from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import ActorAvatar from '@/components/ActorAvatar.vue';
import ActorAvatarEditor from '@/components/ActorAvatarEditor.vue';
import ActorGalleryField from '@/components/ActorGalleryField.vue';
import ActorPhotoGallery from '@/components/ActorPhotoGallery.vue';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import BirthDateInput from '@/components/BirthDateInput.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import InputError from '@/components/InputError.vue';
import UnsavedChangesDialog from '@/components/UnsavedChangesDialog.vue';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard';
import { isValidHttpUrl } from '@/lib/actorAlbum';
import { serializeActorForm } from '@/lib/actorForm';
import { getDetailSource, withDetailSource } from '@/lib/detailNavigation';
import { dashboard } from '@/routes';
import {
    DEFAULT_AVATAR_POSITION,
    normalizeAvatarPosition,
} from '@/lib/avatarPosition';
import {
    destroy as destroyActor,
    favorite as toggleFavoriteRoute,
    index as actorsIndex,
    update as updateActor,
} from '@/routes/actors';
import { show as showDrama } from '@/routes/dramas';
import type { ActorItem, AvatarPosition } from '@/types';

const props = defineProps<{
    actor: ActorItem;
}>();

const page = usePage();
const backLink = computed(() =>
    getDetailSource(page.url) === 'home'
        ? { href: dashboard().url, label: 'Back to Home' }
        : { href: actorsIndex().url, label: 'Back to Actors' },
);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Actors & Actresses', href: actorsIndex() },
            { title: 'Profile', href: '#' },
        ],
    },
});

const editOpen = ref(false);
const deleteOpen = ref(false);
const deleting = ref(false);
const processing = ref(false);
const errors = ref<Record<string, string>>({});
const avatarPreview = ref<string | null>(props.actor.avatarUrl ?? null);
const pendingGalleryLink = ref('');
const initialSnapshot = ref('');

const form = reactive({
    name: props.actor.name,
    chinese_name: props.actor.chineseName ?? '',
    nationality: props.actor.nationality ?? '',
    birth_date: props.actor.birthDate ?? '',
    bio: props.actor.bio ?? '',
    is_favorite: props.actor.isFavorite,
    avatar: null as File | null,
    avatar_url: '',
    remove_avatar: false,
    avatar_position: normalizeAvatarPosition(
        props.actor.avatarPosition,
    ) as AvatarPosition,
    gallery_photos: [] as File[],
    gallery_links: [] as string[],
    remove_photo_ids: [] as number[],
});

const isFormDirty = computed(
    () =>
        editOpen.value &&
        serializeActorForm(form, pendingGalleryLink.value) !==
            initialSnapshot.value,
);

const revokePreviewBlob = () => {
    if (avatarPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(avatarPreview.value);
    }
};

const openEdit = () => {
    errors.value = {};
    form.name = props.actor.name;
    form.chinese_name = props.actor.chineseName ?? '';
    form.nationality = props.actor.nationality ?? '';
    form.birth_date = props.actor.birthDate ?? '';
    form.bio = props.actor.bio ?? '';
    form.is_favorite = props.actor.isFavorite;
    form.avatar = null;
    form.avatar_url = '';
    form.remove_avatar = false;
    form.avatar_position = normalizeAvatarPosition(props.actor.avatarPosition);
    form.gallery_photos = [];
    form.gallery_links = [];
    pendingGalleryLink.value = '';
    form.remove_photo_ids = [];
    revokePreviewBlob();
    avatarPreview.value = props.actor.avatarUrl ?? null;
    initialSnapshot.value = serializeActorForm(form, pendingGalleryLink.value);
    editOpen.value = true;
};

const handleAvatarSelect = (file: File) => {
    revokePreviewBlob();
    form.avatar = file;
    form.avatar_url = '';
    form.remove_avatar = false;
    form.avatar_position = { ...DEFAULT_AVATAR_POSITION };
    avatarPreview.value = URL.createObjectURL(file);
};

const handleAvatarUrl = (value: string) => {
    revokePreviewBlob();
    form.avatar = null;
    form.avatar_url = value;
    form.remove_avatar = false;
    form.avatar_position = { ...DEFAULT_AVATAR_POSITION };
    avatarPreview.value = value.trim() || props.actor.avatarUrl || null;
};

const clearAvatar = () => {
    revokePreviewBlob();
    form.avatar = null;
    form.avatar_url = '';
    form.remove_avatar = true;
    form.avatar_position = { ...DEFAULT_AVATAR_POSITION };
    avatarPreview.value = null;
};

const submitEdit = (guardCallbacks?: {
    onSaved: () => void;
    onFailed: () => void;
}) => {
    errors.value = {};

    const trimmedPendingLink = pendingGalleryLink.value.trim();
    if (trimmedPendingLink !== '') {
        if (!isValidHttpUrl(trimmedPendingLink)) {
            errors.value = {
                gallery_links: 'Enter a valid http:// or https:// URL.',
            };
            toast.error('Please check the highlighted fields.');
            guardCallbacks?.onFailed();
            return;
        }
        form.gallery_links.push(trimmedPendingLink);
        pendingGalleryLink.value = '';
    }

    processing.value = true;

    const payload: Record<string, unknown> = {
        _method: 'put',
        name: form.name,
        chinese_name: form.chinese_name || null,
        nationality: form.nationality || null,
        birth_date: form.birth_date || null,
        bio: form.bio || null,
        is_favorite: form.is_favorite ? 1 : 0,
        remove_avatar: form.remove_avatar ? 1 : 0,
    };

    if (form.avatar) {
        payload.avatar = form.avatar;
    }
    if (form.avatar_url.trim()) {
        payload.avatar_url = form.avatar_url.trim();
    }

    if (avatarPreview.value && !form.remove_avatar) {
        payload.avatar_position = form.avatar_position;
    }

    if (form.gallery_photos.length > 0) {
        payload.gallery_photos = form.gallery_photos;
    }

    if (form.gallery_links.length > 0) {
        payload.gallery_links = form.gallery_links;
    }

    if (form.remove_photo_ids.length > 0) {
        payload.remove_photo_ids = form.remove_photo_ids;
    }

    router.post(updateActor(props.actor.id).url, payload as any, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            if (guardCallbacks) {
                guardCallbacks.onSaved();
            } else {
                editOpen.value = false;
            }
        },
        onError: (serverErrors) => {
            errors.value = serverErrors;
            toast.error('Please check the highlighted fields.');
            guardCallbacks?.onFailed();
        },
        onFinish: () => {
            processing.value = false;
        },
    });
};

const {
    confirmOpen: unsavedConfirmOpen,
    saving: unsavedSaving,
    requestClose,
    handleDialogOpenChange,
    handleInteractOutside,
    handleEscapeKeyDown,
    handleCancel: cancelUnsavedConfirm,
    handleDiscard: discardUnsavedChanges,
    handleSave: saveUnsavedChanges,
} = useUnsavedChangesGuard({
    isActive: () => editOpen.value,
    isDirty: () => isFormDirty.value,
    onDiscardClose: () => {
        editOpen.value = false;
    },
    onSave: (callbacks) => submitEdit(callbacks),
});

const toggleFavorite = () => {
    router.patch(
        toggleFavoriteRoute(props.actor.id).url,
        {},
        {
            preserveScroll: true,
            onError: () => toast.error('Could not update favorite status.'),
        },
    );
};

const confirmDelete = () => {
    deleting.value = true;
    router.delete(destroyActor(props.actor.id).url, {
        onError: () => toast.error('Could not delete actor.'),
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <Head :title="actor.name" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <BaseButton :href="backLink.href" variant="secondary" size="sm">
                <ArrowLeft class="size-4" />
                <span>{{ backLink.label }}</span>
            </BaseButton>

            <div class="flex flex-wrap items-center gap-2">
                <BaseButton
                    variant="secondary"
                    size="sm"
                    @click="toggleFavorite"
                >
                    <Heart
                        class="size-4"
                        :class="
                            actor.isFavorite
                                ? 'fill-primary text-primary'
                                : 'text-muted-foreground'
                        "
                    />
                    <span>{{
                        actor.isFavorite ? 'Favorited ♡' : 'Favorite'
                    }}</span>
                </BaseButton>
                <BaseButton variant="secondary" size="sm" @click="openEdit">
                    <Pencil class="size-3.5" />
                    <span>Edit</span>
                </BaseButton>
                <BaseButton
                    variant="destructive"
                    size="sm"
                    @click="deleteOpen = true"
                >
                    <Trash2 class="size-3.5" />
                    <span>Delete</span>
                </BaseButton>
            </div>
        </div>

        <BaseCard variant="blush" padding="lg">
            <div class="flex flex-col items-start gap-6 sm:flex-row">
                <ActorAvatar
                    :src="actor.avatarUrl"
                    :alt="actor.name"
                    :position="actor.avatarPosition"
                    loading="eager"
                    class="size-28 border-2 border-primary/30 bg-card shadow-card sm:size-32"
                    fallback-class="text-3xl text-foreground"
                />

                <div class="min-w-0 flex-1 space-y-3">
                    <div>
                        <h1
                            class="font-editorial text-3xl font-semibold text-foreground sm:text-4xl"
                        >
                            {{ actor.name }}
                        </h1>
                        <p
                            v-if="actor.chineseName"
                            class="font-editorial text-xl text-primary"
                        >
                            {{ actor.chineseName }}
                        </p>
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-4 text-xs text-muted-foreground"
                    >
                        <span
                            v-if="actor.nationality"
                            class="inline-flex items-center gap-1.5"
                        >
                            <Globe class="size-3.5 text-primary" />
                            <span>{{ actor.nationality }}</span>
                        </span>
                        <span
                            v-if="actor.birthDate"
                            class="inline-flex items-center gap-1.5"
                        >
                            <Calendar class="size-3.5 text-primary" />
                            <span>{{ actor.birthDate }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <Film class="size-3.5 text-primary" />
                            <span>
                                {{ actor.dramas?.length ?? 0 }} linked dramas
                            </span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <Images class="size-3.5 text-primary" />
                            <span>
                                {{ actor.photos?.length ?? 0 }}
                                {{
                                    (actor.photos?.length ?? 0) === 1
                                        ? 'album item'
                                        : 'album items'
                                }}
                            </span>
                        </span>
                    </div>

                    <p
                        v-if="actor.bio"
                        class="text-sm leading-relaxed whitespace-pre-line text-foreground/90"
                    >
                        {{ actor.bio }}
                    </p>
                    <p v-else class="text-sm text-muted-foreground italic">
                        No biography written yet.
                    </p>
                </div>
            </div>
        </BaseCard>

        <!-- Photo Gallery -->
        <ActorPhotoGallery
            :actor-id="actor.id"
            :actor-name="actor.name"
            :photos="actor.photos ?? []"
        />

        <!-- Filmography -->
        <BaseCard padding="md">
            <h2 class="font-editorial text-2xl font-semibold text-foreground">
                Drama Filmography
            </h2>

            <div
                v-if="actor.dramas && actor.dramas.length > 0"
                class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3"
            >
                <Link
                    v-for="drama in actor.dramas"
                    :key="drama.id"
                    :href="withDetailSource(showDrama(drama.id), 'actors')"
                    class="group flex items-center gap-3 rounded-2xl border border-border/70 bg-background/60 p-3 transition hover:border-primary/40 hover:bg-secondary/40"
                >
                    <div
                        class="h-18 w-13 shrink-0 overflow-hidden rounded-xl bg-muted"
                    >
                        <img
                            v-if="drama.posterUrl"
                            :src="drama.posterUrl"
                            :alt="drama.title"
                            class="size-full object-cover"
                        />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="font-editorial truncate text-lg font-semibold text-foreground group-hover:text-primary"
                        >
                            {{ drama.title }}
                        </p>
                        <p
                            v-if="drama.characterName"
                            class="truncate text-xs text-muted-foreground"
                        >
                            as {{ drama.characterName }}
                        </p>
                        <p
                            v-if="drama.year"
                            class="text-[11px] text-muted-foreground"
                        >
                            {{ drama.year }}
                        </p>
                    </div>
                </Link>
            </div>
            <p v-else class="mt-3 text-sm text-muted-foreground">
                No dramas linked to this actor yet. Link cast members from any
                drama’s Edit form.
            </p>
        </BaseCard>

        <Dialog :open="editOpen" @update:open="handleDialogOpenChange">
            <DialogContent
                class="max-h-[90vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground sm:max-w-lg"
                @interact-outside="handleInteractOutside"
                @escape-key-down="handleEscapeKeyDown"
            >
                <DialogHeader>
                    <DialogTitle class="font-editorial text-2xl font-semibold">
                        Edit Actor Profile
                    </DialogTitle>
                </DialogHeader>

                <form @submit.prevent="() => submitEdit()" class="space-y-4">
                    <ActorAvatarEditor
                        v-model="form.avatar_position"
                        :avatar-url="form.avatar_url"
                        :preview-url="avatarPreview"
                        :error="
                            errors.avatar_url ||
                            errors.avatar ||
                            errors['avatar_position.zoom']
                        "
                        @select-file="handleAvatarSelect"
                        @update:avatar-url="handleAvatarUrl"
                        @remove="clearAvatar"
                    />

                    <ActorGalleryField
                        v-model:new-files="form.gallery_photos"
                        v-model:new-links="form.gallery_links"
                        v-model:pending-link="pendingGalleryLink"
                        v-model:removed-photo-ids="form.remove_photo_ids"
                        :existing-photos="actor.photos ?? []"
                        :error="
                            errors.gallery_photos ||
                            errors['gallery_photos.0'] ||
                            errors.gallery_links ||
                            errors['gallery_links.0']
                        "
                    />

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <label class="text-xs font-medium">Name *</label>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                            <InputError :message="errors.name" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium">
                                Chinese Name
                            </label>
                            <input
                                v-model="form.chinese_name"
                                type="text"
                                class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium">
                                Nationality
                            </label>
                            <input
                                v-model="form.nationality"
                                type="text"
                                class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium">
                                Birth Date
                            </label>
                            <BirthDateInput v-model="form.birth_date" />
                            <InputError :message="errors.birth_date" />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium">Bio</label>
                        <textarea
                            v-model="form.bio"
                            rows="3"
                            class="w-full rounded-xl border border-border/80 bg-background/80 px-3 py-2 text-sm"
                        />
                    </div>

                    <DialogFooter class="gap-2">
                        <BaseButton
                            type="button"
                            variant="secondary"
                            :disabled="processing"
                            @click="requestClose"
                        >
                            Cancel
                        </BaseButton>
                        <BaseButton type="submit" :loading="processing">
                            Save Changes
                        </BaseButton>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <UnsavedChangesDialog
            :open="unsavedConfirmOpen"
            :saving="unsavedSaving"
            title="Unsaved Actor Changes"
            description="You have unsaved changes for this actor profile. Save them before closing or leaving?"
            @save="saveUnsavedChanges"
            @discard="discardUnsavedChanges"
            @cancel="cancelUnsavedConfirm"
        />

        <ConfirmDeleteDialog
            :open="deleteOpen"
            @update:open="deleteOpen = $event"
            :title="`Delete “${actor.name}”?`"
            description="This actor will be removed from the catalog and detached from any drama casts."
            confirm-label="Delete Actor"
            :loading="deleting"
            @confirm="confirmDelete"
        />
    </div>
</template>
