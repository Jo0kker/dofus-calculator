<script setup>
defineProps({ modelValue: String, disabled: Boolean });
defineEmits(['select']);
</script>

<template>
    <div class="switcher" role="group" aria-label="Source du prix">
        <button type="button" :disabled="disabled" :aria-pressed="modelValue !== 'personal'" @click="$emit('select', 'community')">Prix HDV</button>
        <button type="button" :disabled="disabled" :aria-pressed="modelValue === 'personal'" @click="$emit('select', 'personal')">Personnel</button>
    </div>
</template>
