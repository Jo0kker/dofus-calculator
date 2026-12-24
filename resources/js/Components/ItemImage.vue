<script setup>
import { ref, watch } from 'vue';
import { Package } from '@lucide/vue';

const props = defineProps({ item: { type: Object, required: true } });
const failed = ref(false);
watch(() => props.item.image_url, () => { failed.value = false; });
</script>

<template>
    <span class="item-image" aria-hidden="true">
        <img v-if="item.image_url && !failed" :src="item.image_url" alt="" loading="lazy"
            decoding="async" @error="failed = true">
        <Package v-else :size="22" />
    </span>
</template>
