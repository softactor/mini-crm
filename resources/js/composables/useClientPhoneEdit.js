import { ref, computed } from 'vue';

import {
    PHONE_MAX_LENGTH,
    HTTP_STATUS,
    CLIENT_MESSAGES,
} from '../constants/client';

export function useClientPhoneEdit(saveClientPhone) {
    const isOpen = ref(false);
    const selectedClient = ref(null);

    const phone = ref('');
    const fieldError = ref('');
    const submitError = ref('');
    const successMessage = ref('');

    const isSaving = ref(false);
    const requiresRefresh = ref(false);

    const normalizedPhone = computed(() => {
        return phone.value.trim() || null;
    });

    const hasChanges = computed(() => {
        if (!selectedClient.value) {
            return false;
        }

        return normalizedPhone.value
            !== (selectedClient.value.phone || null);
    });

    const canSubmit = computed(() => {
        return isOpen.value
            && !isSaving.value
            && !requiresRefresh.value
            && hasChanges.value;
    });

    function clearErrors() {
        fieldError.value = '';
        submitError.value = '';
    }

    function openModal(client) {
        if (isSaving.value || requiresRefresh.value) {
            return;
        }

        selectedClient.value = {
            id: client.id,
            name: client.name,
            email: client.email,
            phone: client.phone,
        };

        phone.value = client.phone ?? '';

        clearErrors();

        successMessage.value = '';
        isOpen.value = true;
    }

    function resetModal() {
        isOpen.value = false;
        selectedClient.value = null;
        phone.value = '';

        clearErrors();
    }

    function closeModal() {
        if (isSaving.value) {
            return;
        }

        resetModal();
    }

    function setPhone(value) {
        if (isSaving.value || requiresRefresh.value) {
            return;
        }

        phone.value = value;

        clearErrors();
    }

    function validatePhone() {
        if (
            normalizedPhone.value !== null
            && [...normalizedPhone.value].length > PHONE_MAX_LENGTH
        ) {
            fieldError.value =
                CLIENT_MESSAGES.PHONE_MAX_LENGTH_ERROR;

            return false;
        }

        return true;
    }

    function handleSubmitError(exception) {
        const status = exception.response?.status;

        if (status === HTTP_STATUS.UNPROCESSABLE_ENTITY) {
            const errors = exception.response?.data?.errors;

            fieldError.value = errors?.phone?.[0]
                ?? CLIENT_MESSAGES.PHONE_VALIDATION_ERROR;

            return;
        }

        if (status === HTTP_STATUS.NOT_FOUND) {
            submitError.value =
                CLIENT_MESSAGES.CLIENT_NOT_FOUND;

            requiresRefresh.value = true;

            return;
        }

        if (
            exception.isAxiosError
            && (!exception.response || status >= 500)
        ) {
            submitError.value =
                CLIENT_MESSAGES.PHONE_UPDATE_UNCERTAIN;

            requiresRefresh.value = true;

            return;
        }

        submitError.value =
            CLIENT_MESSAGES.PHONE_UPDATE_ERROR;
    }

    async function submit() {
        if (!canSubmit.value) {
            return false;
        }

        clearErrors();

        if (!validatePhone()) {
            return false;
        }

        isSaving.value = true;

        try {
            await saveClientPhone(
                selectedClient.value.id,
                normalizedPhone.value,
            );

            successMessage.value =
                CLIENT_MESSAGES.PHONE_UPDATE_SUCCESS;

            resetModal();

            return true;

        } catch (exception) {
            handleSubmitError(exception);

            return false;

        } finally {
            isSaving.value = false;
        }
    }

    function markRefreshed() {
        requiresRefresh.value = false;

        resetModal();
    }

    function dismissSuccess() {
        successMessage.value = '';
    }

    return {
        isOpen,
        selectedClient,
        phone,
        fieldError,
        submitError,
        successMessage,
        isSaving,
        requiresRefresh,
        hasChanges,
        canSubmit,
        openModal,
        closeModal,
        setPhone,
        submit,
        markRefreshed,
        dismissSuccess,
    };
}
