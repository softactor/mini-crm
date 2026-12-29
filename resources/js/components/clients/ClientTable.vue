<script setup>
import { CLIENT_MESSAGES } from '../../constants/client';

defineProps({
    clients: {
        type: Array,
        required: true,
    },

    editingDisabled: {
        type: Boolean,
        default: false,
    },

    updatingClientId: {
        type: Number,
        default: null,
    },
});

const emit = defineEmits([
    'edit-phone',
]);

const dateFormatter = new Intl.DateTimeFormat('en-GB', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});

function formatDate(value) {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    return dateFormatter.format(date);
}

function formatBalance(value) {
    const [integer, fraction] = String(value ?? '0.0000')
        .split('.');

    const formattedInteger = integer.replace(
        /\B(?=(\d{3})+(?!\d))/g,
        ',',
    );

    return `${formattedInteger}.${(fraction ?? '').padEnd(4, '0')}`;
}
</script>

<template>
    <div>
        <div class="overflow-x-auto rounded-lg border border-slate-200">
            <table class="w-full min-w-[1050px] text-left text-sm">
                <caption class="sr-only">
                    Client information and account summaries
                </caption>

                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3">
                            ID
                        </th>

                        <th scope="col" class="px-4 py-3">
                            Client
                        </th>

                        <th scope="col" class="px-4 py-3">
                            Phone
                        </th>

                        <th scope="col" class="px-4 py-3 text-right">
                            Accounts
                        </th>

                        <th scope="col" class="px-4 py-3 text-right">
                            Total balance
                        </th>

                        <th scope="col" class="px-4 py-3">
                            Created at (UTC)
                        </th>

                        <th scope="col" class="px-4 py-3 text-right">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 bg-white">
                    <tr
                        v-for="client in clients"
                        :key="client.id"
                        class="transition-colors hover:bg-slate-50"
                        :class="{
                            'bg-blue-50':
                                updatingClientId === client.id,
                        }"
                    >
                        <td class="whitespace-nowrap px-4 py-4 text-slate-500">
                            {{ client.id }}
                        </td>

                        <td class="px-4 py-4">
                            <div class="font-semibold text-slate-900">
                                {{ client.name }}
                            </div>

                            <div class="mt-1 break-all text-xs text-slate-500">
                                {{ client.email }}
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-4 py-4">
                            <span
                                v-if="client.phone"
                                class="text-slate-700"
                            >
                                {{ client.phone }}
                            </span>

                            <span
                                v-else
                                class="text-xs italic text-slate-500"
                            >
                                Not provided
                            </span>

                            <div
                                v-if="updatingClientId === client.id"
                                role="status"
                                class="mt-1 text-xs font-medium text-blue-600"
                            >
                                {{ CLIENT_MESSAGES.SAVING }}
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-4 py-4 text-right">
                            <span class="inline-flex min-w-8 items-center justify-center rounded-md bg-slate-100 px-2 py-1 font-medium text-slate-700">
                                {{ client.accounts_count }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-4 py-4 text-right font-semibold tabular-nums text-slate-900">
                            {{ formatBalance(client.total_balance) }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                            {{ formatDate(client.created_at) }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-4 text-right">
                            <button
                                type="button"
                                :disabled="
                                    editingDisabled
                                    || updatingClientId !== null
                                "
                                :aria-label="`Edit phone for ${client.name}`"
                                class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-white px-3 py-2 text-xs font-medium text-blue-700 transition hover:bg-blue-50 focus-visible:ring-2 focus-visible:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-50"
                                @click="emit('edit-phone', client)"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    class="h-4 w-4"
                                    aria-hidden="true"
                                >
                                    <path d="m16 3 5 5" />
                                    <path d="M4 20l4-1 13-13-4-4L4 15l-1 5z" />
                                </svg>

                                Edit phone
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="mt-3 text-xs leading-relaxed text-slate-500">
            Total balance is the raw sum of all account balances,
            without currency conversion. Currency filtering does not
            change the account summary totals.
        </p>
    </div>
</template>
