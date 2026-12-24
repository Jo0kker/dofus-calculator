<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationMark from './ApplicationMark.vue';
</script>

<template>
    <Link :href="route('home')" class="brand" aria-label="Dofus Calculator, accueil">
        <ApplicationMark aria-hidden="true" />
        <span>Dofus <em>Calculator</em></span>
    </Link>
</template>
