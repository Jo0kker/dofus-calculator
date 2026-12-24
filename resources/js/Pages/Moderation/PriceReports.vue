<script setup>
import { ref } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import ItemImage from '@/Components/ItemImage.vue';
import { kamas } from '@/pricing';

const props = defineProps({ reports: Object, filters: Object });
const processing = ref(false);
const labels = { pending: 'En attente', reviewed: 'Traité', dismissed: 'Rejeté' };
const date = value => new Date(value).toLocaleString('fr-FR', { dateStyle: 'medium', timeStyle: 'short' });
function filter(status) {
    router.get(route('moderation.reports'), status ? { status } : {}, { replace: true });
}
function review(report, action) {
    if (processing.value) return;
    if (action === 'reject_price' && !confirm('Valider le signalement et retirer le prix signalé ?')) return;
    processing.value = true;
    const target = action === 'dismiss' ? 'moderation.reports.dismiss' : 'moderation.reports.approve';
    router.post(route(target, report.id), { action }, {
        preserveScroll: true,
        onFinish: () => { processing.value = false; },
    });
}
</script>

<template>
    <AppLayout title="Modération des prix">
        <template #header>
            <h1>Modération des prix</h1>
            <p class="muted mt-2">{{ reports.total }} signalement{{ reports.total > 1 ? 's' : '' }} · Tous les serveurs</p>
        </template>
        <div class="wrap pb-12">
            <div class="switcher flex-wrap my-6" role="group" aria-label="Statut du signalement">
                <button :aria-pressed="!filters.status" @click="filter('')">Tous</button>
                <button v-for="(label, value) in labels" :key="value" :aria-pressed="filters.status === value"
                    @click="filter(value)">{{ label }}</button>
            </div>
            <p v-if="!reports.data.length" class="panel empty-state">Aucun signalement à afficher.</p>
            <div v-else class="space-y-4">
                <article v-for="report in reports.data" :key="report.id" class="panel">
                    <div class="flex flex-wrap gap-4 justify-between items-center">
                        <Link v-if="report.item_price?.item" :href="route('items.show', report.item_price.item.id)" class="row-name hover:underline">
                            <ItemImage :item="report.item_price.item" />
                            <div>
                                <strong>{{ report.item_price.item.name }}</strong>
                                <small>{{ report.item_price.server?.name }} · {{ kamas(report.price_history?.price ?? report.item_price.price) }}
                                    <template v-if="report.price_history"> · Relevé nº {{ report.price_history.id }}</template>
                                </small>
                            </div>
                        </Link>
                        <strong v-else>Objet retiré du catalogue</strong>
                        <span class="text-sm font-bold">{{ labels[report.status] }}</span>
                    </div>
                    <p class="mt-4 muted text-sm">Signalé par {{ report.reporter?.name || 'Compte supprimé' }} le {{ date(report.created_at) }}</p>
                    <p class="my-2 break-words whitespace-pre-wrap">{{ report.comment }}</p>
                    <p v-if="report.item_price?.user" class="text-sm muted">
                        Prix soumis par {{ report.item_price.user.name }}
                        <template v-if="report.item_price.user.rejected_prices_count"> · {{ report.item_price.user.rejected_prices_count }} prix rejetés</template>
                    </p>
                    <div v-if="report.status === 'pending'" class="mt-5 flex flex-wrap gap-4">
                        <button class="button" :disabled="processing" @click="review(report, 'approve')">Valider le signalement</button>
                        <button class="text-link" :disabled="processing" @click="review(report, 'dismiss')">Rejeter le signalement</button>
                        <button class="text-red-700 dark:text-red-300 text-sm font-bold" :disabled="processing" @click="review(report, 'reject_price')">Valider et retirer le prix</button>
                    </div>
                    <p v-else-if="report.reviewed_at" class="text-sm muted mt-3">
                        Traité par {{ report.reviewer?.name || 'Système' }} le {{ date(report.reviewed_at) }}
                    </p>
                </article>
            </div>
            <nav v-if="reports.last_page > 1" class="pagination" aria-label="Pages des signalements">
                <Link v-if="reports.prev_page_url" :href="reports.prev_page_url" aria-label="Page précédente"><ArrowLeft :size="18" /></Link>
                <div>Page {{ reports.current_page }} sur {{ reports.last_page }}</div>
                <Link v-if="reports.next_page_url" :href="reports.next_page_url" aria-label="Page suivante"><ArrowRight :size="18" /></Link>
            </nav>
        </div>
    </AppLayout>
</template>
