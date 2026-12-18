<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Film,
    Heart,
    Images,
    Pencil,
    Plus,
    Search,
    Trash2,
    Users,
    X,
} from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import ActorAvatar from '@/components/ActorAvatar.vue';
import ActorAvatarEditor from '@/components/ActorAvatarEditor.vue';
import ActorGalleryField from '@/components/ActorGalleryField.vue';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import BirthDateInput from '@/components/BirthDateInput.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import InputError from '@/components/InputError.vue';
import UnsavedChangesDialog from '@/components/UnsavedChangesDialog.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard';
import { isValidHttpUrl } from '@/lib/actorAlbum';
import { serializeActorForm } from '@/lib/actorForm';
import { withDetailSource } from '@/lib/detailNavigation';
import {
    DEFAULT_AVATAR_POSITION,
    normalizeAvatarPosition,
} from '@/lib/avatarPosition';
import {
    destroy as destroyActor,
    favorite as toggleFavoriteRoute,
    index as actorsIndex,
    show as showActor,
    store as storeActor,
    update as updateActor,
} from '@/routes/actors';
import type { ActorItem, AvatarPosition } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Actors & Actresses', href: actorsIndex() }],
    },
});

const props = defineProps<{
    actors: ActorItem[];
}>();

const searchQuery = ref('');
const filterMode = ref<'all' | 'favorites'>('all');

const formOpen = ref(false);
const editingActor = ref<ActorItem | null>(null);
const deleteTarget = ref<ActorItem | null>(null);
const deleting = ref(false);
const processing = ref(false);
const errors = ref<Record<string, string>>({});
const avatarPreview = ref<string | null>(null);
const pendingGalleryLink = ref('');
const initialSnapshot = ref('');

const form = reactive({
    name: '',
    chinese_name: '',
    nationality: '',
    birth_date: '',
    bio: '',
    is_favorite: false,
    avatar: null as File | null,
    avatar_url: '',
    remove_avatar: false,
    avatar_position: { ...DEFAULT_AVATAR_POSITION } as AvatarPosition,
    gallery_photos: [] as File[],
    gallery_links: [] as string[],
    remove_photo_ids: [] as number[],
});

const isFormDirty = computed(
    () =>
        formOpen.value &&
        serializeActorForm(form, pendingGalleryLink.value) !==
            initialSnapshot.value,
);

const filteredActors = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.actors.filter((actor) => {
        if (filterMode.value === 'favorites' && !actor.isFavorite) {
            return false;
        }
        if (q) {
            const matchName = actor.name.toLowerCase().includes(q);
            const matchCn =
                actor.chineseName?.toLowerCase().includes(q) ?? false;
            if (!matchName && !matchCn) {
                return false;
            }
        }
        return true;
    });
});

const revokePreviewBlob = () => {
    if (avatarPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(avatarPreview.value);
    }
};

const openCreate = () => {
    editingActor.value = null;
    errors.value = {};
    form.name = '';
    form.chinese_name = '';
    form.nationality = '';
    form.birth_date = '';
    form.bio = '';
    form.is_favorite = false;
    form.avatar = null;
    form.avatar_url = '';
    form.remove_avatar = false;
    form.avatar_position = { ...DEFAULT_AVATAR_POSITION };
    form.gallery_photos = [];
    form.gallery_links = [];
    pendingGalleryLink.value = '';
    form.remove_photo_ids = [];
    revokePreviewBlob();
    avatarPreview.value = null;
    initialSnapshot.value = serializeActorForm(form, pendingGalleryLink.value);
    formOpen.value = true;
};

const openEdit = (actor: ActorItem) => {
    editingActor.value = actor;
    errors.value = {};
    form.name = actor.name;
    form.chinese_name = actor.chineseName ?? '';
    form.nationality = actor.nationality ?? '';
    form.birth_date = actor.birthDate ?? '';
    form.bio = actor.bio ?? '';
    form.is_favorite = actor.isFavorite;
    form.avatar = null;
    form.avatar_url = '';
    form.remove_avatar = false;
    form.avatar_position = normalizeAvatarPosition(actor.avatarPosition);
    form.gallery_photos = [];
    form.gallery_links = [];
    pendingGalleryLink.value = '';
    form.remove_photo_ids = [];
    revokePreviewBlob();
    avatarPreview.value = actor.avatarUrl ?? null;
    initialSnapshot.value = serializeActorForm(form, pendingGalleryLink.value);
    formOpen.value = true;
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
    avatarPreview.value = value.trim() || editingActor.value?.avatarUrl || null;
};

const clearAvatar = () => {
    revokePreviewBlob();
    form.avatar = null;
    form.avatar_url = '';
    form.remove_avatar = true;
    form.avatar_position = { ...DEFAULT_AVATAR_POSITION };
    avatarPreview.value = null;
};

const submitForm = (guardCallbacks?: {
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
        name: form.name,
        chinese_name: form.chinese_name || null,
        nationality: form.nationality || null,
        birth_date: form.birth_date || null,
        bio: form.bio || null,
        is_favorite: form.is_favorite ? 1 : 0,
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

    const targetUrl = editingActor.value
        ? updateActor(editingActor.value.id).url
        : storeActor().url;

    if (editingActor.value) {
        payload._method = 'put';
        payload.remove_avatar = form.remove_avatar ? 1 : 0;
        if (form.remove_photo_ids.length > 0) {
            payload.remove_photo_ids = form.remove_photo_ids;
        }
    }

    router.post(targetUrl, payload as any, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            if (guardCallbacks) {
                guardCallbacks.onSaved();
            } else {
                formOpen.value = false;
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
    isActive: () => formOpen.value,
    isDirty: () => isFormDirty.value,
    onDiscardClose: () => {
        formOpen.value = false;
    },
    onSave: (callbacks) => submitForm(callbacks),
});

const toggleFavorite = (actor: ActorItem) => {
    router.patch(
        toggleFavoriteRoute(actor.id).url,
        {},
        {
            preserveScroll: true,
            onError: () => toast.error('Could not update favorite actor.'),
        },
    );
};

const confirmDelete = () => {
    if (!deleteTarget.value) {
        return;
    }
    deleting.value = true;
    router.delete(destroyActor(deleteTarget.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
        },
        onError: () => toast.error('Could not delete actor.'),
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <Head title="Actors & Actresses" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <!-- Header -->
        <header
            class="flex flex-col justify-between gap-4 rounded-2xl border border-border/70 bg-card/85 px-5 py-5 shadow-card backdrop-blur-sm sm:flex-row sm:items-center sm:px-6"
        >
            <div class="space-y-1.5">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-blush px-2.5 py-0.5 text-xs font-medium text-blush-foreground"
                >
                    <Users class="size-3.5 text-primary" />
                    <span>Cast Gallery</span>
                </span>
                <h1
                    class="font-editorial text-3xl font-semibold text-foreground sm:text-4xl"
                >
                    Actors &amp; Actresses ♡
                </h1>
                <p class="max-w-2xl text-sm text-muted-foreground">
                    Curate profiles of your favorite performers, link them to
                    dramas, and revisit their filmographies.
                </p>
            </div>

            <BaseButton variant="primary" size="md" @click="openCreate">
                <Plus class="size-4" />
                <span>Add Actor</span>
            </BaseButton>
        </header>

        <!-- Search & Filter Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="filterMode = 'all'"
                    :class="[
                        'cursor-pointer rounded-full border px-4 py-1.5 text-xs font-medium transition-all sm:text-sm',
                        filterMode === 'all'
                            ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                            : 'border-border bg-card text-foreground/80 hover:border-primary/40',
                    ]"
                >
                    All ({{ actors.length }})
                </button>
                <button
                    type="button"
                    @click="filterMode = 'favorites'"
                    :class="[
                        'cursor-pointer rounded-full border px-4 py-1.5 text-xs font-medium transition-all sm:text-sm',
                        filterMode === 'favorites'
                            ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                            : 'border-border bg-card text-foreground/80 hover:border-primary/40',
                    ]"
                >
                    Favorites ({{ actors.filter((a) => a.isFavorite).length }})
                </button>
            </div>

            <label class="relative flex w-full items-center sm:w-72">
                <Search
                    class="pointer-events-none absolute left-3.5 size-4 text-muted-foreground"
                />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search actor name..."
                    class="h-9.5 w-full rounded-full border border-border/80 bg-card/90 pr-9 pl-9.5 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    @click="searchQuery = ''"
                    class="absolute right-2.5 flex size-5 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-secondary"
                >
                    <X class="size-3.5" />
                </button>
            </label>
        </div>

        <!-- Actor Cards Grid -->
        <div
            v-if="filteredActors.length > 0"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <BaseCard
                v-for="actor in filteredActors"
                :key="actor.id"
                interactive
                padding="md"
                as="article"
                class="group flex flex-col justify-between gap-4"
            >
                <Link
                    :href="withDetailSource(showActor(actor.id), 'actors')"
                    class="flex flex-col gap-3"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3.5">
                            <ActorAvatar
                                :src="actor.avatarUrl"
                                :alt="actor.name"
                                :position="actor.avatarPosition"
                                class="size-16 border-2 border-primary/25 shadow-xs transition-transform duration-300 group-hover:scale-105"
                                fallback-class="text-lg"
                            />

                            <div class="min-w-0">
                                <h2
                                    class="font-editorial truncate text-xl leading-tight font-semibold text-foreground transition-colors group-hover:text-primary"
                                >
                                    {{ actor.name }}
                                </h2>
                                <p
                                    v-if="actor.chineseName"
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ actor.chineseName }}
                                </p>
                                <div
                                    class="mt-1 flex flex-wrap items-center gap-2.5 text-[11px] text-muted-foreground"
                                >
                                    <span
                                        class="inline-flex items-center gap-1"
                                    >
                                        <Film class="size-3 text-primary" />
                                        <span>
                                            {{ actor.dramasCount }}
                                            {{
                                                actor.dramasCount === 1
                                                    ? 'drama'
                                                    : 'dramas'
                                            }}
                                        </span>
                                    </span>
                                    <span
                                        v-if="(actor.photosCount ?? 0) > 0"
                                        class="inline-flex items-center gap-1"
                                    >
                                        <Images class="size-3 text-primary" />
                                        <span>
                                            {{ actor.photosCount }}
                                            {{
                                                actor.photosCount === 1
                                                    ? 'photo'
                                                    : 'photos'
                                            }}
                                        </span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click.stop.prevent="toggleFavorite(actor)"
                            :aria-label="
                                actor.isFavorite
                                    ? 'Remove from favorites'
                                    : 'Add to favorites'
                            "
                            class="flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-full border border-border/80 bg-background/80 transition hover:border-primary/40 hover:bg-blush"
                        >
                            <Heart
                                class="size-3.5"
                                :class="
                                    actor.isFavorite
                                        ? 'fill-primary text-primary'
                                        : 'text-muted-foreground'
                                "
                            />
                        </button>
                    </div>

                    <p
                        v-if="actor.bio"
                        class="line-clamp-2 text-xs leading-relaxed text-muted-foreground"
                    >
                        {{ actor.bio }}
                    </p>
                </Link>

                <div
                    class="flex items-center justify-between border-t border-border/60 pt-2.5"
                >
                    <Link
                        :href="withDetailSource(showActor(actor.id), 'actors')"
                        class="text-xs font-medium text-primary hover:underline"
                    >
                        View profile →
                    </Link>

                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            @click="openEdit(actor)"
                            class="flex size-7.5 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-secondary hover:text-foreground"
                            :aria-label="`Edit ${actor.name}`"
                        >
                            <Pencil class="size-3.5" />
                        </button>
                        <button
                            type="button"
                            @click="deleteTarget = actor"
                            class="flex size-7.5 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-destructive/12 hover:text-destructive"
                            :aria-label="`Delete ${actor.name}`"
                        >
                            <Trash2 class="size-3.5" />
                        </button>
                    </div>
                </div>
            </BaseCard>
        </div>

        <!-- Empty State -->
        <BaseCard v-else variant="blush" padding="lg" class="text-center">
            <div class="mx-auto max-w-md space-y-2.5">
                <p
                    class="font-editorial text-2xl font-semibold text-foreground"
                >
                    {{
                        actors.length === 0
                            ? 'No actors added yet ♡'
                            : 'No actors match your filter'
                    }}
                </p>
                <p class="text-sm text-muted-foreground">
                    {{
                        actors.length === 0
                            ? 'Add your favorite C-Drama actors and actresses to connect them to your drama entries.'
                            : 'Try clearing your search or switching back to All actors.'
                    }}
                </p>
                <div class="pt-2">
                    <BaseButton
                        v-if="actors.length === 0"
                        variant="primary"
                        @click="openCreate"
                    >
                        <Plus class="size-4" />
                        <span>Add First Actor</span>
                    </BaseButton>
                    <BaseButton
                        v-else
                        variant="secondary"
                        @click="
                            searchQuery = '';
                            filterMode = 'all';
                        "
                    >
                        Reset Filters
                    </BaseButton>
                </div>
            </div>
        </BaseCard>

        <!-- Create / Edit Actor Modal -->
        <Dialog :open="formOpen" @update:open="handleDialogOpenChange">
            <DialogContent
                class="max-h-[90vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground shadow-card-hover sm:max-w-lg"
                @interact-outside="handleInteractOutside"
                @escape-key-down="handleEscapeKeyDown"
            >
                <DialogHeader>
                    <DialogTitle
                        class="font-editorial text-2xl font-semibold text-foreground"
                    >
                        {{
                            editingActor
                                ? 'Edit Actor Profile'
                                : 'Add Actor / Actress'
                        }}
                    </DialogTitle>
                    <DialogDescription class="text-sm text-muted-foreground">
                        Save cast profiles to feature them in your library and
                        drama detail pages.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="() => submitForm()" class="space-y-4">
                    <!-- Avatar Upload & Framing -->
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

                    <!-- Additional Gallery Photos -->
                    <ActorGalleryField
                        v-model:new-files="form.gallery_photos"
                        v-model:new-links="form.gallery_links"
                        v-model:pending-link="pendingGalleryLink"
                        v-model:removed-photo-ids="form.remove_photo_ids"
                        :existing-photos="editingActor?.photos ?? []"
                        :error="
                            errors.gallery_photos ||
                            errors['gallery_photos.0'] ||
                            errors.gallery_links ||
                            errors['gallery_links.0']
                        "
                    />

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <label class="text-xs font-medium text-foreground">
                                Name <span class="text-primary">*</span>
                            </label>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                placeholder="e.g. Xiao Zhan"
                                class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm focus:border-primary/50 focus:outline-none"
                            />
                            <InputError :message="errors.name" />
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-medium text-foreground">
                                Chinese Name
                            </label>
                            <input
                                v-model="form.chinese_name"
                                type="text"
                                placeholder="e.g. 肖战"
                                class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm focus:border-primary/50 focus:outline-none"
                            />
                            <InputError :message="errors.chinese_name" />
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-medium text-foreground">
                                Nationality
                            </label>
                            <input
                                v-model="form.nationality"
                                type="text"
                                placeholder="e.g. Chinese"
                                class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm focus:border-primary/50 focus:outline-none"
                            />
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-medium text-foreground">
                                Birth Date
                            </label>
                            <BirthDateInput v-model="form.birth_date" />
                            <InputError :message="errors.birth_date" />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium text-foreground">
                            Biography / Notes
                        </label>
                        <textarea
                            v-model="form.bio"
                            rows="3"
                            placeholder="Notable performances, favorite roles..."
                            class="w-full rounded-xl border border-border/80 bg-background/80 px-3 py-2 text-sm focus:border-primary/50 focus:outline-none"
                        />
                    </div>

                    <button
                        type="button"
                        @click="form.is_favorite = !form.is_favorite"
                        :class="[
                            'flex h-9.5 w-full cursor-pointer items-center justify-center gap-2 rounded-xl border text-xs font-medium transition-all',
                            form.is_favorite
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-border bg-background/80 text-foreground hover:border-primary/40',
                        ]"
                    >
                        <Heart
                            class="size-3.5"
                            :class="form.is_favorite ? 'fill-current' : ''"
                        />
                        <span>
                            {{
                                form.is_favorite
                                    ? 'Favorite Performer ♡'
                                    : 'Mark as Favorite'
                            }}
                        </span>
                    </button>

                    <DialogFooter class="gap-2 pt-2">
                        <BaseButton
                            type="button"
                            variant="secondary"
                            :disabled="processing"
                            @click="requestClose"
                        >
                            Cancel
                        </BaseButton>
                        <BaseButton type="submit" :loading="processing">
                            {{ editingActor ? 'Save Changes' : 'Add Actor' }}
                        </BaseButton>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <UnsavedChangesDialog
            :open="unsavedConfirmOpen"
            :saving="unsavedSaving"
            :title="
                editingActor ? 'Unsaved Actor Changes' : 'Unsaved Actor Profile'
            "
            description="You have unsaved changes for this actor profile. Save them before closing or leaving?"
            @save="saveUnsavedChanges"
            @discard="discardUnsavedChanges"
            @cancel="cancelUnsavedConfirm"
        />

        <ConfirmDeleteDialog
            :open="deleteTarget !== null"
            @update:open="if (!$event) deleteTarget = null;"
            :title="`Delete “${deleteTarget?.name ?? ''}”?`"
            description="This actor will be removed from the catalog and detached from any drama casts."
            confirm-label="Delete Actor"
            :loading="deleting"
            @confirm="confirmDelete"
        />
    </div>
</template>
