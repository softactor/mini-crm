import { ref, reactive, computed, onScopeDispose } from 'vue';

import { getClients } from '../services/clientService';
import { useDebounce } from './useDebounce';

import {
    DEFAULT_FILTERS,
    DEFAULT_PAGE,
    SEARCH_DEBOUNCE_MS,
    CLIENT_MESSAGES,
} from '../constants/client';

export function useClients() {
    const clients = ref([]);
    const pagination = ref(null);

    const loading = ref(false);
    const error = ref(null);

    const filters = reactive({
        ...DEFAULT_FILTERS,
    });

    const page = ref(DEFAULT_PAGE);

    let activeController = null;
    let requestId = 0;

    const isEmpty = computed(() => {
        return !loading.value
            && !error.value
            && clients.value.length === 0;
    });

    function cancelActiveRequest() {
        requestId++;

        if (activeController) {
            activeController.abort();
            activeController = null;
        }
    }

    async function fetchClients() {
        cancelActiveRequest();

        const currentRequestId = requestId;
        const controller = new AbortController();

        activeController = controller;

        loading.value = true;
        error.value = null;

        try {
            const response = await getClients({
                search: filters.search,
                currency: filters.currency,
                sort: filters.sort,
                page: page.value,
                signal: controller.signal,
            });

            if (currentRequestId !== requestId) {
                return;
            }

            clients.value = response.data;
            pagination.value = response.meta;

        } catch (exception) {
            if (
                controller.signal.aborted
                || currentRequestId !== requestId
            ) {
                return;
            }

            clients.value = [];
            pagination.value = null;

            error.value = CLIENT_MESSAGES.LOAD_ERROR;

        } finally {
            if (currentRequestId === requestId) {
                loading.value = false;
                activeController = null;
            }
        }
    }

    const searchDebounce = useDebounce(
        fetchClients,
        SEARCH_DEBOUNCE_MS,
    );

    function fetchImmediately() {
        searchDebounce.cancel();

        return fetchClients();
    }

    function setSearch(value) {
        filters.search = value;
        page.value = DEFAULT_PAGE;

        cancelActiveRequest();

        loading.value = true;
        error.value = null;

        searchDebounce.execute();
    }

    function setCurrency(value) {
        filters.currency = value;
        page.value = DEFAULT_PAGE;

        return fetchImmediately();
    }

    function setSort(value) {
        filters.sort = value;
        page.value = DEFAULT_PAGE;

        return fetchImmediately();
    }

    function setPage(value) {
        const lastPage = pagination.value?.last_page
            ?? DEFAULT_PAGE;

        if (
            loading.value
            || !Number.isInteger(value)
            || value < DEFAULT_PAGE
            || value > lastPage
            || value === page.value
        ) {
            return;
        }

        page.value = value;

        return fetchImmediately();
    }

    function resetFilters() {
        Object.assign(filters, DEFAULT_FILTERS);

        page.value = DEFAULT_PAGE;

        return fetchImmediately();
    }

    function retry() {
        return fetchImmediately();
    }

    onScopeDispose(() => {
        searchDebounce.cancel();
        cancelActiveRequest();
    });

    return {
        clients,
        pagination,
        filters,
        page,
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
    };
}
