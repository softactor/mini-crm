<script setup>
import { onMounted } from 'vue';

import ClientFilters from './ClientFilters.vue';
import ClientTable from './ClientTable.vue';
import Pagination from '../common/Pagination.vue';

import { useClients } from '../../composables/useClients';
import { CLIENT_MESSAGES } from '../../constants/client';

const {
    clients,
    pagination,
    filters,
    loading,
    error,
    isEmpty,
    fetchClients,
    setSearch,
    setCurrency,
    setSort,
    setPage,
    resetFilters,
    retry,
} = useClients();

onMounted(fetchClients);
</script>

<template>
    <section
        class="space-y-6 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6"
    >
        <!-- Section Header -->
        <div>
            <h2 class="text-lg font-semibold text-slate-900">
                Clients
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Manage client information and account summaries.
            </p>
        </div>

        <!-- Filters -->
        <ClientFilters
            :search="filters.search"
            :currency="filters.currency"
            :sort="filters.sort"
            @update:search="setSearch"
            @update:currency="setCurrency"
            @update:sort="setSort"
            @reset="resetFilters"
        />

        <!-- Results -->
        <div
            class="min-h-48"
            :aria-busy="loading"
        >
            <!-- Loading State -->
            <div
                v-if="loading"
                role="status"
                class="flex min-h-48 flex-col items-center justify-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-8"
            >
                <div
                    class="h-8 w-8 animate-spin rounded-full border-4 border-slate-200 border-t-blue-600 motion-reduce:animate-none"
                    aria-hidden="true"
                ></div>

                <p class="text-sm font-medium text-slate-600">
                    {{ CLIENT_MESSAGES.LOADING }}
                </p>
            </div>

            <!-- Error State -->
            <div
                v-else-if="error"
                role="alert"
                class="rounded-lg border border-red-200 bg-red-50 p-6 text-center"
            >
                <h3 class="font-semibold text-red-800">
                    Something went wrong
                </h3>

                <p class="mt-2 text-sm text-red-700">
                    {{ error }}
                </p>

                <button
                    type="button"
                    class="mt-4 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-700 focus-visible:ring-2 focus-visible:ring-red-500"
                    @click="retry"
                >
                    Try again
                </button>
            </div>

            <!-- Empty State -->
            <div
                v-else-if="isEmpty"
                role="status"
                class="flex min-h-48 flex-col items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 p-8 text-center"
            >
                <h3 class="font-semibold text-slate-800">
                    {{ CLIENT_MESSAGES.EMPTY }}
                </h3>

                <p class="mt-2 text-sm text-slate-500">
                    Try changing your search or filter criteria.
                </p>

                <button
                    type="button"
                    class="mt-4 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-blue-500"
                    @click="resetFilters"
                >
                    Reset filters
                </button>
            </div>

            <!-- Success State -->
            <ClientTable
                v-else
                :clients="clients"
            />
        </div>

        <!-- Pagination -->
        <Pagination
            v-if="pagination && !error"
            :pagination="pagination"
            :disabled="loading"
            @change="setPage"
        />
    </section>
</template>
