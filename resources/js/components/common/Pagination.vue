<script setup>
import { computed } from 'vue';

const props = defineProps({
    pagination: {
        type: Object,
        required: true,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['change']);

const FIRST_PAGE = 1;
const PAGE_WINDOW = 2;

const numberFormatter = new Intl.NumberFormat('en-US');

const currentPage = computed(
    () => props.pagination.current_page,
);

const lastPage = computed(
    () => props.pagination.last_page,
);

const visiblePages = computed(() => {
    const pages = new Set([
        FIRST_PAGE,
        lastPage.value,
    ]);

    const start = Math.max(
        FIRST_PAGE,
        currentPage.value - PAGE_WINDOW,
    );

    const end = Math.min(
        lastPage.value,
        currentPage.value + PAGE_WINDOW,
    );

    for (let page = start; page <= end; page++) {
        pages.add(page);
    }

    const sortedPages = [...pages].sort((a, b) => a - b);
    const result = [];

    sortedPages.forEach((page, index) => {
        if (
            index > 0
            && page - sortedPages[index - 1] > 1
        ) {
            result.push(`ellipsis-${page}`);
        }

        result.push(page);
    });

    return result;
});

const hasPrevious = computed(
    () => currentPage.value > FIRST_PAGE,
);

const hasNext = computed(
    () => currentPage.value < lastPage.value,
);

function changePage(page) {
    if (
        props.disabled
        || !Number.isInteger(page)
        || page < FIRST_PAGE
        || page > lastPage.value
        || page === currentPage.value
    ) {
        return;
    }

    emit('change', page);
}

function formatNumber(value) {
    return numberFormatter.format(value ?? 0);
}
</script>

<template>
    <div class="flex flex-col gap-4 border-t border-slate-200 pt-4 lg:flex-row lg:items-center lg:justify-between">

        <!-- Pagination Summary -->
        <p
            v-if="pagination.total > 0"
            class="text-sm text-slate-600"
        >
            Showing
            <span class="font-semibold">
                {{ formatNumber(pagination.from) }}
            </span>
            to
            <span class="font-semibold">
                {{ formatNumber(pagination.to) }}
            </span>
            of
            <span class="font-semibold">
                {{ formatNumber(pagination.total) }}
            </span>
            results
        </p>

        <p v-else class="text-sm text-slate-600">
            No results
        </p>

        <!-- Pagination Controls -->
        <nav
            v-if="lastPage > FIRST_PAGE"
            aria-label="Pagination"
            class="flex flex-wrap items-center gap-1.5"
        >
            <button
                type="button"
                :disabled="disabled || !hasPrevious"
                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                @click="changePage(currentPage - 1)"
            >
                Previous
            </button>

            <template
                v-for="item in visiblePages"
                :key="item"
            >
                <span
                    v-if="typeof item === 'string'"
                    class="px-2 text-sm text-slate-500"
                    aria-hidden="true"
                >
                    ...
                </span>

                <button
                    v-else
                    type="button"
                    :disabled="disabled || item === currentPage"
                    :aria-current="item === currentPage ? 'page' : undefined"
                    :aria-label="`Page ${item}`"
                    :class="[
                        'min-w-9 rounded-md border px-3 py-2 text-sm font-medium transition',
                        item === currentPage
                            ? 'border-blue-600 bg-blue-600 text-white'
                            : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100',
                        disabled ? 'cursor-not-allowed opacity-50' : '',
                    ]"
                    @click="changePage(item)"
                >
                    {{ item }}
                </button>
            </template>

            <button
                type="button"
                :disabled="disabled || !hasNext"
                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                @click="changePage(currentPage + 1)"
            >
                Next
            </button>
        </nav>

    </div>
</template>
