<script setup>
const appName = 'Mini CRM';
const appDescription = 'Client and Account Management';
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-7xl px-6 py-5">
                <h1 class="text-xl font-bold tracking-tight">
                    {{ appName }}
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    {{ appDescription }}
                </p>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-6 py-8">
            <section class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
                <h2 class="text-lg font-semibold">
                    Clients
                </h2>

                <p class="mt-2 text-sm text-slate-500">
                    Manage client information and account summaries.
                </p>
            </section>
        </main>
    </div>
</template>
