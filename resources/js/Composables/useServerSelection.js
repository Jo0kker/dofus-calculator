import { computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';

export function useServerSelection() {
    const page = usePage();
    const servers = computed(() => page.props.servers ?? []);
    const selectedServer = computed(() =>
        servers.value.find(server => server.id === page.props.selected_server_id) ?? null,
    );
    const selectedServerId = computed(() => selectedServer.value?.id ?? null);
    const isServerSelected = computed(() => selectedServer.value !== null);

    // Les prix et le nom du serveur changent ensemble à réception de la réponse.
    const setSelectedServer = (server, options = {}) => {
        if (!server || server.id === selectedServerId.value) return;
        router.post(route('server.select'), { server_id: server.id }, {
            preserveState: true,
            preserveScroll: true,
            ...options,
        });
    };

    return { selectedServer, selectedServerId, servers, isServerSelected, setSelectedServer };
}
