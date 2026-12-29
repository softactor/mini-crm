import api from './api';

import {
    CLIENT_ENDPOINT,
    DEFAULT_FILTERS,
    DEFAULT_PAGE,
} from '../constants/client';

export async function getClients({
    search = DEFAULT_FILTERS.search,
    currency = DEFAULT_FILTERS.currency,
    sort = DEFAULT_FILTERS.sort,
    page = DEFAULT_PAGE,
    signal,
} = {}) {
    const params = {
        page,
        sort,
    };

    const normalizedSearch = search.trim();

    if (normalizedSearch) {
        params.search = normalizedSearch;
    }

    if (currency) {
        params.currency = currency;
    }

    const response = await api.get(CLIENT_ENDPOINT, {
        params,
        signal,
    });

    return response.data;
}

export async function updateClientPhone(clientId, phone) {
    const response = await api.patch(
        `${CLIENT_ENDPOINT}/${clientId}`,
        {
            phone,
        },
    );

    return response.data.data;
}
