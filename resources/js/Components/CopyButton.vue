<script setup>
import { ref, onBeforeUnmount } from 'vue';
import { Copy, Check } from '@lucide/vue';
const props = defineProps({ text: String, label: String });
const status = ref('');
let timer;
async function copy() {
    try {
        await navigator.clipboard.writeText(props.text);
        status.value = 'Copié';
    } catch {
        status.value = 'Copie impossible';
    }
    clearTimeout(timer);
    timer = setTimeout(() => { status.value = ''; }, 1800);
}
onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <button type="button" :class="label ? 'text-link' : 'icon-button'" :title="label || 'Copier ' + text"
        :aria-label="label || 'Copier ' + text" @click="copy">
        <Check v-if="status === 'Copié'" :size="17" /><Copy v-else :size="16" />
        <span v-if="label">{{ label }}</span>
    </button>
    <span class="text-xs" role="status" v-if="status">{{ status }}</span>
</template>
