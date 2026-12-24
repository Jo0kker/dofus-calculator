<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
defineProps({ policy: String });
</script>

<template>
    <AppLayout title="Confidentialité">
        <article class="wrap prose dark:prose-invert py-12 max-w-3xl" v-html="policy" />
    </AppLayout>
</template>
