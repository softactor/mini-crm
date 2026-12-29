<script setup>
import {
    ref,
    computed,
    onMounted,
    nextTick,
} from 'vue';

import ClientFilters from './ClientFilters.vue';
import ClientTable from './ClientTable.vue';
import ClientPhoneModal from './ClientPhoneModal.vue';
import Pagination from '../common/Pagination.vue';

import { useClients } from '../../composables/useClients';
import { useClientPhoneEdit } from '../../composables/useClientPhoneEdit';

import { CLIENT_MESSAGES } from '../../constants/client';

const {
    clients,
    pagination,
    filters,
    loading,
    error,
    isEmpty,
    isUpdating,
    updatingClientId,
    fetchClients,
    setSearch,
    setCurrency,
    setSort,
    setPage,
    resetFilters,
    retry,
    saveClientPhone,
} = useClients();

const {
    isOpen,
    selectedClient,
    phone,
    fieldError,
    submitError,
    successMessage,
    isSaving,
    requiresRefresh,
    canSubmit,
    openModal,
    closeModal,
    setPhone,
    submit,
    markRefreshed,
    dismissSuccess,
} = useClientPhoneEdit(saveClientPhone);

const refreshing = ref(false);
const refreshError = ref('');
const listHeading = ref(null);

const editingDisabled = computed(() => {
    return loading.value
        || isUpdating.value
        || refreshing.value
        || requiresRefresh.value;
});

const listingDisabled = computed(() => {
    return isUpdating.value
        || refreshing.value;
});

const modalSubmitError = computed(() => {
    return [submitError.value, refreshError.value]
        .filter(Boolean)
        .join(' ');
});

function handleEditPhone(client) {
    if (editingDisabled.value || isOpen.value) {
        return;
    }

    refreshError.value = '';

    openModal(client);
}

function handleCloseModal() {
    if (refreshing.value || isSaving.value) {
        return;
    }

    closeModal();

    if (requiresRefresh.value) {
        nextTick(() => listHeading.value?.focus());
    }
}

async function handleRefreshList() {
    if (
        refreshing.value
        || isSaving.value
        || isUpdating.value
    ) {
        return;
    }

    refreshing.value = true;
    refreshError.value = '';

    try {
        await fetchClients();

        if (error.value) {
            refreshError.value =
                CLIENT_MESSAGES.LOAD_ERROR;

            return;
        }

        markRefreshed();

        await nextTick();

        listHeading.value?.focus();

    } finally {
        refreshing.value = false;
    }
}

onMounted(fetchClients);
</script>

<template>
    <section
        class="space-y-6 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6"
    >
        <!-- Section Header -->
        <div>
            <h2
                ref="listHeading"
                tabindex="-1"
                class="text-xl font-semibold text-slate-900"
            >
                Clients
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                View, search, filter and manage client information
                and account summaries.
            </p>
        </div>

        <!-- Success Notification -->
        <div
            v-if="successMessage"
            role="status"
            class="flex items-center justify-between gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"
        >
            <span>
                {{ successMessage }}
            </span>

            <button
                type="button"
                aria-label="Dismiss success message"
                class="rounded px-2 py-1 text-lg hover:bg-green-100 focus-visible:ring-2 focus-visible:ring-green-600"
                @click="dismissSuccess"
            >
                &times;
            </button>
        </div>

        <!-- Refresh Required Notification -->
        <div
            v-if="requiresRefresh && !isOpen"
            role="alert"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
        >
            <div>
                <p class="font-medium">
                    Refresh required
                </p>

                <p class="mt-1">
                    Refresh the client list before editing again.
                </p>

                <p
                    v-if="refreshError"
                    class="mt-1 text-red-700"
                >
                    {{ refreshError }}
                </p>
            </div>

            <button
                type="button"
                :disabled="refreshing || loading"
                class="rounded-lg border border-amber-300 bg-white px-3 py-2 font-medium hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-50"
                @click="handleRefreshList"
            >
                {{ refreshing ? 'Refreshing...' : 'Refresh list' }}
            </button>
        </div>

        <!-- Filters -->
        <fieldset
            :disabled="listingDisabled"
            class="min-w-0 disabled:opacity-60"
        >
            <legend class="sr-only">
                Client filters
            </legend>

            <ClientFilters
                :search="filters.search"
                :currency="filters.currency"
                :sort="filters.sort"
                @update:search="setSearch"
                @update:currency="setCurrency"
                @update:sort="setSort"
                @reset="resetFilters"
            />
        </fieldset>

        <!-- Client Results -->
        <div
            class="min-h-48"
            :aria-busy="loading"
        >
            <!-- Loading State -->
            <div
                v-if="loading"
                role="status"
                class="flex min-h-48 flex-col items-center justify-center gap-3 text-sm text-slate-500"
            >
                <span
                    aria-hidden="true"
                    class="h-8 w-8 animate-spin rounded-full border-4 border-slate-200 border-t-blue-600 motion-reduce:animate-none"
                ></span>

                {{ CLIENT_MESSAGES.LOADING }}
            </div>

            <!-- Error State -->
            <div
                v-else-if="error"
                role="alert"
                class="flex min-h-48 flex-col items-center justify-center gap-3 rounded-lg border border-red-200 bg-red-50 p-6 text-center"
            >
                <h3 class="font-semibold text-red-800">
                    Something went wrong
                </h3>

                <p class="text-sm text-red-700">
                    {{ error }}
                </p>

                <button
                    type="button"
                    :disabled="listingDisabled"
                    class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-100 disabled:opacity-50"
                    @click="retry"
                >
                    Try again
                </button>
            </div>

            <!-- Empty State -->
            <div
                v-else-if="isEmpty"
                role="status"
                class="flex min-h-48 flex-col items-center justify-center gap-3 rounded-lg border border-dashed border-slate-300 p-6 text-center"
            >
                <h3 class="font-semibold text-slate-700">
                    {{ CLIENT_MESSAGES.EMPTY }}
                </h3>

                <p class="text-sm text-slate-500">
                    Try changing your search or filter criteria.
                </p>

                <button
                    type="button"
                    :disabled="listingDisabled"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                    @click="resetFilters"
                >
                    Reset filters
                </button>
            </div>

            <!-- Client Table -->
            <ClientTable
                v-else
                :clients="clients"
                :editing-disabled="editingDisabled"
                :updating-client-id="updatingClientId"
                @edit-phone="handleEditPhone"
            />
        </div>

        <!-- Pagination -->
        <Pagination
            v-if="pagination && !error"
            :pagination="pagination"
            :disabled="loading || listingDisabled"
            @change="setPage"
        />

        <!-- Phone Edit Modal -->
        <ClientPhoneModal
            :open="isOpen"
            :client="selectedClient"
            :phone="phone"
            :field-error="fieldError"
            :submit-error="modalSubmitError"
            :saving="isSaving"
            :can-submit="canSubmit"
            :requires-refresh="requiresRefresh"
            :refreshing="refreshing"
            @update:phone="setPhone"
            @close="handleCloseModal"
            @submit="submit"
            @refresh="handleRefreshList"
        />
    </section>
</template>
