import { onScopeDispose } from 'vue';

export function useDebounce(callback, delay) {
    let timeoutId = null;

    function cancel() {
        if (timeoutId !== null) {
            clearTimeout(timeoutId);
            timeoutId = null;
        }
    }

    function execute(...args) {
        cancel();

        timeoutId = setTimeout(() => {
            timeoutId = null;
            callback(...args);
        }, delay);
    }

    onScopeDispose(cancel);

    return {
        execute,
        cancel,
    };
}
