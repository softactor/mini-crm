<script setup>
import {
    CURRENCY_OPTIONS,
    SORT_OPTIONS,
} from '../../constants/client';

defineProps({
    search: {
        type: String,
        required: true,
    },
    currency: {
        type: String,
        required: true,
    },
    sort: {
        type: String,
        required: true,
    },
});

const emit = defineEmits([
    'update:search',
    'update:currency',
    'update:sort',
    'reset',
]);
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12">

        <!-- Search -->
        <div class="sm:col-span-2 lg:col-span-5">
            <label
                for="client-search"
                class="mb-1.5 block text-sm font-medium text-slate-700"
            >
                Search clients
            </label>

            <input
                id="client-search"
                type="search"
                :value="search"
                maxlength="150"
                placeholder="Search by name or email..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                @input="emit('update:search', $event.target.value)"
            />
        </div>

        <!-- Currency Filter -->
        <div class="lg:col-span-3">
            <label
                for="client-currency"
                class="mb-1.5 block text-sm font-medium text-slate-700"
            >
                Currency
            </label>

            <select
                id="client-currency"
                :value="currency"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                @change="emit('update:currency', $event.target.value)"
            >
                <option
                    v-for="option in CURRENCY_OPTIONS"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>
        </div>

        <!-- Sorting -->
        <div class="lg:col-span-2">
            <label
                for="client-sort"
                class="mb-1.5 block text-sm font-medium text-slate-700"
            >
                Sort by
            </label>

            <select
                id="client-sort"
                :value="sort"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                @change="emit('update:sort', $event.target.value)"
            >
                <option
                    v-for="option in SORT_OPTIONS"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>
        </div>

        <!-- Reset Filters -->
        <div class="flex items-end sm:col-span-2 lg:col-span-2">
            <button
                type="button"
                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-blue-500"
                @click="emit('reset')"
            >
                Reset filters
            </button>
        </div>

    </div>
</template>
