import type { PendingVisit } from '@inertiajs/core';
import { router } from '@inertiajs/core';
import { onBeforeUnmount, onMounted, ref, type Ref } from 'vue';

type GuardOptions = {
    isActive: () => boolean;
    isPaused?: () => boolean;
    isDirty: () => boolean;
    onDiscardClose: () => void;
    onSave: (callbacks: { onSaved: () => void; onFailed: () => void }) => void;
};

export function useUnsavedChangesGuard(options: GuardOptions) {
    const confirmOpen = ref(false);
    const saving = ref(false);
    const bypassNavigationGuard = ref(false);
    const pendingVisit: Ref<PendingVisit | null> = ref(null);

    let removeBeforeListener: (() => void) | null = null;

    const proceedPendingAction = () => {
        const visit = pendingVisit.value;
        pendingVisit.value = null;
        confirmOpen.value = false;

        if (visit) {
            bypassNavigationGuard.value = true;
            options.onDiscardClose();
            router.visit(visit.url, {
                method: visit.method,
                data: visit.data,
                replace: visit.replace,
                preserveScroll: visit.preserveScroll,
                preserveState: visit.preserveState,
                only: visit.only,
                except: visit.except,
                headers: visit.headers,
                onFinish: () => {
                    bypassNavigationGuard.value = false;
                },
            });
            return;
        }

        options.onDiscardClose();
    };

    const requestClose = () => {
        if (!options.isActive() || options.isPaused?.() || confirmOpen.value) {
            return;
        }

        if (!options.isDirty()) {
            options.onDiscardClose();
            return;
        }

        pendingVisit.value = null;
        confirmOpen.value = true;
    };

    const handleDialogOpenChange = (nextOpen: boolean) => {
        if (!nextOpen) {
            requestClose();
        }
    };

    const handleInteractOutside = (event: Event) => {
        if (confirmOpen.value || options.isPaused?.()) {
            event.preventDefault();
            return;
        }

        // Ignore clicks inside a stacked child/sibling dialog (e.g. Genre management)
        const target = event.target as HTMLElement | null;
        if (target?.closest('[role="dialog"]')) {
            event.preventDefault();
            return;
        }

        if (options.isDirty()) {
            event.preventDefault();
            requestClose();
        }
    };

    const handleEscapeKeyDown = (event: KeyboardEvent) => {
        if (confirmOpen.value || options.isPaused?.()) {
            event.preventDefault();
            return;
        }

        if (options.isDirty()) {
            event.preventDefault();
            requestClose();
        }
    };

    const handleCancel = () => {
        if (saving.value) {
            return;
        }
        pendingVisit.value = null;
        confirmOpen.value = false;
    };

    const handleDiscard = () => {
        if (saving.value) {
            return;
        }
        proceedPendingAction();
    };

    const handleSave = () => {
        if (saving.value) {
            return;
        }

        saving.value = true;
        options.onSave({
            onSaved: () => {
                saving.value = false;
                proceedPendingAction();
            },
            onFailed: () => {
                saving.value = false;
                confirmOpen.value = false;
            },
        });
    };

    const handleBeforeUnload = (event: BeforeUnloadEvent) => {
        if (
            options.isActive() &&
            options.isDirty() &&
            !bypassNavigationGuard.value
        ) {
            event.preventDefault();
            event.returnValue = '';
        }
    };

    onMounted(() => {
        window.addEventListener('beforeunload', handleBeforeUnload);
        removeBeforeListener = router.on('before', (event) => {
            if (
                bypassNavigationGuard.value ||
                !options.isActive() ||
                !options.isDirty() ||
                event.detail.visit.method !== 'get'
            ) {
                return;
            }

            event.preventDefault();
            pendingVisit.value = event.detail.visit;
            confirmOpen.value = true;
        });
    });

    onBeforeUnmount(() => {
        window.removeEventListener('beforeunload', handleBeforeUnload);
        removeBeforeListener?.();
    });

    return {
        confirmOpen,
        saving,
        requestClose,
        handleDialogOpenChange,
        handleInteractOutside,
        handleEscapeKeyDown,
        handleCancel,
        handleDiscard,
        handleSave,
    };
}
