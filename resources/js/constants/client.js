export const CLIENT_ENDPOINT = '/clients';

export const SEARCH_DEBOUNCE_MS = 300;

export const DEFAULT_PAGE = 1;

export const DEFAULT_SORT = 'desc';

export const DEFAULT_FILTERS = Object.freeze({
    search: '',
    currency: '',
    sort: DEFAULT_SORT,
});

export const CURRENCY_OPTIONS = Object.freeze([
    { value: '', label: 'All currencies' },
    { value: 'USD', label: 'USD' },
    { value: 'EUR', label: 'EUR' },
    { value: 'GBP', label: 'GBP' },
    { value: 'AUD', label: 'AUD' },
    { value: 'CAD', label: 'CAD' },
]);

export const SORT_OPTIONS = Object.freeze([
    { value: 'desc', label: 'Newest first' },
    { value: 'asc', label: 'Oldest first' },
]);

export const CLIENT_MESSAGES = Object.freeze({
    LOAD_ERROR: 'Unable to load clients. Please try again.',
    EMPTY: 'No clients found.',
    LOADING: 'Loading clients...',
});
