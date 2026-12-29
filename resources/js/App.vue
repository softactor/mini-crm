<script setup>
import ClientList from './components/clients/ClientList.vue';

const appName = 'Mini CRM';
const appDescription = 'Client and Account Management';
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6">
                <h1 class="text-xl font-bold tracking-tight">
                    {{ appName }}
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    {{ appDescription }}
                </p>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <ClientList />
        </main>
    </div>
</template>
