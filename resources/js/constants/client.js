export const CLIENT_ENDPOINT = '/clients';

export const SEARCH_DEBOUNCE_MS = 300;

export const DEFAULT_PAGE = 1;

export const DEFAULT_SORT = 'desc';

export const PHONE_MAX_LENGTH = 32;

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

export const HTTP_STATUS = Object.freeze({
    NOT_FOUND: 404,
    UNPROCESSABLE_ENTITY: 422,
});

export const CLIENT_MESSAGES = Object.freeze({
    LOAD_ERROR: 'Unable to load clients. Please try again.',
    EMPTY: 'No clients found.',
    LOADING: 'Loading clients...',

    PHONE_UPDATE_SUCCESS: 'Phone number updated successfully.',
    PHONE_UPDATE_ERROR: 'Unable to update the phone number. Please try again.',
    PHONE_VALIDATION_ERROR: 'Please check the phone number.',
    PHONE_MAX_LENGTH_ERROR: `Phone number must not exceed ${PHONE_MAX_LENGTH} characters.`,
    CLIENT_NOT_FOUND: 'This client no longer exists. Please refresh the list.',
    PHONE_UPDATE_UNCERTAIN: 'Unable to confirm the update. Please refresh the list before trying again.',
    SAVING: 'Saving...',
});
