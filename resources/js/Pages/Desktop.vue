<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, onBeforeUnmount, ref } from 'vue';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import FlashToast from '@/Components/FlashToast.vue';

const media = typeof window !== 'undefined' && window.matchMedia('(max-width: 759px), (max-height: 479px)');
const compact = ref(media && media.matches);
const adapt = () => { compact.value = media.matches; };
onMounted(() => {
    media.addEventListener('change', adapt);
});
onBeforeUnmount(() => media?.removeEventListener('change', adapt));
</script>

<template>
    <AppLayout v-if="compact" title="Bureau">
        <template #header><h1>Bureau</h1></template>
        <div class="wrap my-6">
            <p>Les fenêtres côte à côte demandent davantage de place. Sur cet écran, retrouvez vos outils en pleine page.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <Link class="button" :href="route('items.index')">Catalogue</Link>
                <Link class="button" :href="route('calculator.index')">Rentabilité</Link>
                <Link class="button" :href="route('favorites.index')">Favoris</Link>
            </div>
        </div>
    </AppLayout>
    <template v-else>
        <Head title="Bureau" />
        <FlashToast />
        <DesktopLayout />
    </template>
</template>
