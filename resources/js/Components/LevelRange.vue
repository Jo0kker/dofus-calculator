<script setup>
const min = defineModel('min');
const max = defineModel('max');
defineEmits(['change']);
</script>

<template>
    <fieldset class="min-w-0">
        <legend>Niveau</legend>
        <div class="flex items-center gap-2">
            <input v-model.number="min" type="number" placeholder="Min." min="1" max="200" inputmode="numeric"
                aria-label="Niveau minimum" @input="$emit('change')">
            <span aria-hidden="true">–</span>
            <input v-model.number="max" type="number" placeholder="Max." min="1" max="200" inputmode="numeric"
                aria-label="Niveau maximum" @input="$emit('change')">
        </div>
    </fieldset>
</template>
