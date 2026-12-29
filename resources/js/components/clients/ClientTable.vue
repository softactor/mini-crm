<script setup>
defineProps({
    clients: {
        type: Array,
        required: true,
    },
});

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
            <table class="w-full min-w-[900px] text-left text-sm">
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
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 bg-white">
                    <tr
                        v-for="client in clients"
                        :key="client.id"
                        class="transition-colors hover:bg-slate-50"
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
