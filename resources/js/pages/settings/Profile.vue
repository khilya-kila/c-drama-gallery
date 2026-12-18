<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import ActorAvatarEditor from '@/components/ActorAvatarEditor.vue';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    DEFAULT_AVATAR_POSITION,
    normalizeAvatarPosition,
} from '@/lib/avatarPosition';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';
import type { AvatarPosition } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profile settings',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const processing = ref(false);
const errors = ref<Record<string, string>>({});
const avatarPreview = ref<string | null>(user.value.avatar ?? null);

const form = reactive({
    name: user.value.name,
    email: user.value.email,
    bio: user.value.bio ?? '',
    avatar: null as File | null,
    avatar_url: '',
    remove_avatar: false,
    avatar_position: normalizeAvatarPosition(
        user.value.avatar_position,
    ) as AvatarPosition,
});

const revokePreviewBlob = () => {
    if (avatarPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(avatarPreview.value);
    }
};

onBeforeUnmount(() => {
    revokePreviewBlob();
});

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
    avatarPreview.value = value.trim() || user.value.avatar || null;
};

const clearAvatar = () => {
    revokePreviewBlob();
    form.avatar = null;
    form.avatar_url = '';
    form.remove_avatar = true;
    form.avatar_position = { ...DEFAULT_AVATAR_POSITION };
    avatarPreview.value = null;
};

const submitProfile = () => {
    errors.value = {};
    processing.value = true;

    const payload: Record<string, unknown> = {
        _method: 'patch',
        name: form.name,
        email: form.email,
        bio: form.bio.trim() ? form.bio.trim() : null,
        remove_avatar: form.remove_avatar ? 1 : 0,
    };

    if (form.avatar_url.trim()) {
        payload.avatar_url = form.avatar_url.trim();
    }

    if (form.avatar) {
        payload.avatar = form.avatar;
    }

    if (avatarPreview.value && !form.remove_avatar) {
        payload.avatar_position = form.avatar_position;
    }

    router.post(ProfileController.update.url(), payload as any, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            revokePreviewBlob();
            form.avatar = null;
            form.avatar_url = '';
            form.remove_avatar = false;
            form.name = user.value.name;
            form.email = user.value.email;
            form.bio = user.value.bio ?? '';
            form.avatar_position = normalizeAvatarPosition(
                user.value.avatar_position,
            );
            avatarPreview.value = user.value.avatar ?? null;
        },
        onError: (serverErrors) => {
            errors.value = serverErrors;
            toast.error('Please check the highlighted fields.');
        },
        onFinish: () => {
            processing.value = false;
        },
    });
};
</script>

<template>
    <Head title="Profile settings" />

    <h1 class="sr-only">Profile settings</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Profile"
            description="Update your profile photo, name, personal description, and email address"
        />

        <form @submit.prevent="submitProfile" class="space-y-6">
            <div class="grid gap-2">
                <Label>Profile photo</Label>
                <ActorAvatarEditor
                    v-model="form.avatar_position"
                    :avatar-url="form.avatar_url"
                    :preview-url="avatarPreview"
                    :error="
                        errors.avatar_url ||
                        errors.avatar ||
                        errors['avatar_position.zoom']
                    "
                    upload-label="Upload Photo"
                    change-label="Change Photo"
                    hint="Drag & zoom to frame your photo after uploading or pasting a link."
                    @select-file="handleAvatarSelect"
                    @update:avatar-url="handleAvatarUrl"
                    @remove="clearAvatar"
                />
            </div>

            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    v-model="form.name"
                    class="mt-1 block w-full"
                    name="name"
                    required
                    autocomplete="name"
                    placeholder="Full name"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between gap-2">
                    <Label for="bio">Personal description</Label>
                    <span class="text-xs text-muted-foreground tabular-nums">
                        {{ form.bio.length }}/500
                    </span>
                </div>
                <textarea
                    id="bio"
                    v-model="form.bio"
                    name="bio"
                    rows="3"
                    maxlength="500"
                    placeholder="Somewhere between late-night episodes, favorite OSTs, and quiet story reflections."
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                />
                <p class="text-xs text-muted-foreground">
                    Displayed in the greeting card on your Home page. Leave
                    blank to use the default tagline.
                </p>
                <InputError class="mt-1" :message="errors.bio" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    required
                    autocomplete="username"
                    placeholder="Email address"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    Your email address is unverified.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing" data-test="update-profile-button"
                    >Save</Button
                >
            </div>
        </form>
    </div>

    <DeleteUser />
</template>
