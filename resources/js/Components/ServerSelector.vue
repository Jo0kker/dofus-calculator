<script setup>
import { ref } from 'vue';
import { ChevronDown, LoaderCircle } from '@lucide/vue';
import GameIcon from './GameIcon.vue';
import { useServerSelection } from '@/Composables/useServerSelection';

defineProps({ compact: Boolean });
const { selectedServerId, servers, setSelectedServer } = useServerSelection();
const saving = ref(false);

function select(event) {
    const field = event.target;
    const server = servers.value.find(entry => entry.id === Number(field.value));
    field.value = selectedServerId.value;
    if (!server || server.id === selectedServerId.value) return;
    saving.value = true;
    setSelectedServer(server, { onFinish: () => { saving.value = false; } });
}
</script>

<template>
    <label class="server-select" :class="{ 'server-compact': compact }">
        <LoaderCircle v-if="saving" :size="17" class="animate-spin" />
        <GameIcon v-else symbol="planet" />
        <select :value="selectedServerId" :disabled="saving || !servers.length"
            aria-label="Serveur de jeu" @change="select">
            <option v-if="!servers.length" :value="null">Aucun serveur</option>
            <option v-for="server in servers" :key="server.id" :value="server.id">{{ server.name }}</option>
        </select>
        <ChevronDown :size="15" aria-hidden="true" />
    </label>
</template>
