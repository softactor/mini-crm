<script setup>
import {
    ref,
    computed,
    watch,
    nextTick,
    onBeforeUnmount,
} from 'vue';

import {
    PHONE_MAX_LENGTH,
    CLIENT_MESSAGES,
} from '../../constants/client';

const props = defineProps({
    open: {
        type: Boolean,
        required: true,
    },

    client: {
        type: Object,
        default: null,
    },

    phone: {
        type: String,
        default: '',
    },

    fieldError: {
        type: String,
        default: '',
    },

    submitError: {
        type: String,
        default: '',
    },

    saving: {
        type: Boolean,
        default: false,
    },

    canSubmit: {
        type: Boolean,
        default: false,
    },

    requiresRefresh: {
        type: Boolean,
        default: false,
    },

    refreshing: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits([
    'update:phone',
    'close',
    'submit',
    'refresh',
]);

const dialog = ref(null);
const phoneInput = ref(null);

let previousActiveElement = null;

const isBusy = computed(() => {
    return props.saving || props.refreshing;
});

const characterCount = computed(() => {
    return [...props.phone].length;
});

function restoreFocus() {
    if (previousActiveElement?.isConnected) {
        previousActiveElement.focus();
    }

    previousActiveElement = null;
}

async function synchronizeDialog(open) {
    await nextTick();

    const element = dialog.value;

    if (!element || open !== props.open) {
        return;
    }

    if (open && !element.open) {
        previousActiveElement = document.activeElement;

        element.showModal();

        await nextTick();

        phoneInput.value?.focus();

        return;
    }

    if (!open && element.open) {
        element.close();

        restoreFocus();
    }
}

function requestClose() {
    if (isBusy.value) {
        return;
    }

    emit('close');
}

function handleCancel(event) {
    event.preventDefault();

    requestClose();
}

function handleSubmit() {
    if (
        isBusy.value
        || !props.canSubmit
        || props.requiresRefresh
    ) {
        return;
    }

    emit('submit');
}

function requestRefresh() {
    if (isBusy.value) {
        return;
    }

    emit('refresh');
}

watch(
    () => props.open,
    synchronizeDialog,
    {
        immediate: true,
        flush: 'post',
    },
);

onBeforeUnmount(() => {
    if (dialog.value?.open) {
        dialog.value.close();
    }

    restoreFocus();
});
</script>

<template>
    <dialog
        ref="dialog"
        aria-labelledby="phone-modal-title"
        class="fixed inset-0 m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/50"
        @cancel="handleCancel"
    >
        <form
            novalidate
            :aria-busy="isBusy"
            @submit.prevent="handleSubmit"
        >
            <!-- Modal Header -->
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <h2
                    id="phone-modal-title"
                    class="text-lg font-semibold"
                >
                    Edit client phone
                </h2>

                <button
                    type="button"
                    aria-label="Close phone editing modal"
                    :disabled="isBusy"
                    class="rounded-md px-2 py-1 text-xl text-slate-500 hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="requestClose"
                >
                    &times;
                </button>
            </div>

            <!-- Modal Body -->
            <div class="space-y-5 px-6 py-5">
                <div
                    v-if="client"
                    class="rounded-lg bg-slate-50 p-4"
                >
                    <p class="text-xs text-slate-500">
                        Client #{{ client.id }}
                    </p>

                    <p class="mt-1 font-semibold">
                        {{ client.name }}
                    </p>

                    <p class="mt-1 break-all text-sm text-slate-500">
                        {{ client.email }}
                    </p>
                </div>

                <!-- Phone Input -->
                <div>
                    <label
                        for="client-phone"
                        class="mb-2 block text-sm font-medium text-slate-700"
                    >
                        Phone number
                    </label>

                    <input
                        id="client-phone"
                        ref="phoneInput"
                        type="tel"
                        autocomplete="tel"
                        :value="phone"
                        :disabled="isBusy || requiresRefresh"
                        :aria-invalid="Boolean(fieldError)"
                        :aria-describedby="fieldError
                            ? 'phone-help phone-error'
                            : 'phone-help'"
                        placeholder="Enter phone number"
                        class="w-full rounded-lg border px-3 py-2.5 text-sm outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-100"
                        :class="fieldError
                            ? 'border-red-500 focus:ring-red-200'
                            : 'border-slate-300 focus:border-blue-500 focus:ring-blue-100'"
                        @input="emit(
                            'update:phone',
                            $event.target.value,
                        )"
                    />

                    <div
                        id="phone-help"
                        class="mt-2 flex justify-between gap-3 text-xs text-slate-500"
                    >
                        <span>
                            Leave empty to remove the phone number.
                        </span>

                        <span
                            class="shrink-0"
                            :class="{
                                'font-medium text-red-600':
                                    characterCount > PHONE_MAX_LENGTH,
                            }"
                        >
                            {{ characterCount }}/{{ PHONE_MAX_LENGTH }}
                        </span>
                    </div>

                    <p
                        v-if="fieldError"
                        id="phone-error"
                        role="alert"
                        class="mt-2 text-sm text-red-600"
                    >
                        {{ fieldError }}
                    </p>
                </div>

                <!-- Submission Error -->
                <div
                    v-if="submitError"
                    role="alert"
                    class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
                >
                    {{ submitError }}
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                <button
                    type="button"
                    :disabled="isBusy"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="requestClose"
                >
                    Cancel
                </button>

                <button
                    v-if="requiresRefresh"
                    type="button"
                    :disabled="isBusy"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus-visible:ring-2 focus-visible:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="requestRefresh"
                >
                    {{ refreshing ? 'Refreshing...' : 'Refresh list' }}
                </button>

                <button
                    v-else
                    type="submit"
                    :disabled="isBusy || !canSubmit"
                    class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus-visible:ring-2 focus-visible:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span
                        v-if="saving"
                        aria-hidden="true"
                        class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white motion-reduce:animate-none"
                    ></span>

                    {{
                        saving
                            ? CLIENT_MESSAGES.SAVING
                            : 'Save changes'
                    }}
                </button>
            </div>
        </form>
    </dialog>
</template>
