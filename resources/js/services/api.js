import axios from 'axios';

const API_BASE_URL = '/api';
const REQUEST_TIMEOUT_MS = 10000;

const api = axios.create({
    baseURL: API_BASE_URL,
    timeout: REQUEST_TIMEOUT_MS,
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
});

export default api;
