<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import { kamas } from '@/pricing';
import CommunityContributorBadge from './CommunityContributorBadge.vue';
import PriceModeSelector from './PriceModeSelector.vue';
import PriceReportModal from './PriceReportModal.vue';

const props = defineProps({ ingredient: Object, main: Boolean });
const { selectedServer, selectedServerId } = useServerSelection();
const editing = ref(false);
const report = ref(false);
const savingMode = ref(false);
const onServer = entry => entry.server_id === selectedServerId.value;
const community = computed(() => props.ingredient.prices?.find(onServer));
const personal = computed(() => props.ingredient.personal_prices?.find(onServer));
const mode = computed(() => props.ingredient.price_preferences?.find(onServer)?.mode === 'personal' ? 'personal' : 'community');
const isPersonal = computed(() => mode.value === 'personal' && !!personal.value);
const current = computed(() => isPersonal.value ? personal.value : community.value);
const form = useForm({ price: '' });
const date = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Europe/Paris' });

watch([selectedServerId, mode], () => {
    form.reset();
    form.clearErrors();
    report.value = false;
});

function selectMode(value) {
    if (mode.value === value || savingMode.value) return;
    savingMode.value = true;
    router.put(route('prices.item-preference'), {
        item_id: props.ingredient.id, server_id: selectedServerId.value, price_mode: value,
    }, { preserveScroll: true, onFinish: () => { savingMode.value = false; } });
}

function submit() {
    if (form.processing || savingMode.value) return;
    form.transform(data => ({
        ...data, item_id: props.ingredient.id, server_id: selectedServerId.value, price_mode: mode.value,
    })).post(route('prices.store'), {
        preserveScroll: true,
        onSuccess: () => { form.reset(); editing.value = false; },
    });
}
</script>

<template>
    <div v-if="selectedServerId" class="pricing" :class="{ 'pricing-main': main }">
        <div class="price-line">
            <div>
                <strong v-if="current" class="kamas">{{ kamas(current.price) }}</strong>
                <span v-else class="muted text-sm">Prix inconnu</span>
                <small v-if="current">
                    {{ isPersonal ? 'Personnel' : mode === 'personal' ? 'HDV par défaut' : 'HDV' }}
                    <template v-if="current.updated_at"> · {{ date.format(new Date(current.updated_at)) }}</template>
                </small>
            </div>
            <button v-if="$page.props.auth?.user" class="icon-button" :aria-expanded="editing"
                :aria-label="'Modifier le prix de ' + ingredient.name" title="Modifier le prix" @click="editing = !editing">
                <Pencil :size="16" />
            </button>
        </div>
        <div v-if="community?.user && !isPersonal" class="mt-1">
            <CommunityContributorBadge :name="community.user.name" :contribution-count="community.user.price_contributions_count" compact />
        </div>
        <Link v-if="!$page.props.auth?.user && main && !current" :href="route('login')" class="text-link mt-2">Se connecter pour ajouter un prix</Link>
        <div v-if="editing && $page.props.auth?.user" class="price-editor">
            <PriceModeSelector :model-value="mode" :disabled="savingMode || form.processing" @select="selectMode" />
            <p class="text-sm muted my-2">{{ mode === 'personal' ? 'Ce prix reste privé. À défaut, le prix HDV est utilisé.' : 'Ce prix sera partagé avec la communauté.' }}</p>
            <form class="flex gap-2" @submit.prevent="submit">
                <input v-model="form.price" class="field" type="number" inputmode="numeric" min="1" max="999999999"
                    :aria-label="'Prix en kamas de ' + ingredient.name" placeholder="Kamas" required>
                <button class="button" type="submit" :disabled="form.processing || savingMode">Enregistrer</button>
            </form>
            <p v-if="form.errors.price" class="text-sm text-red-700 dark:text-red-300" role="alert">{{ form.errors.price }}</p>
            <button v-if="community && !isPersonal" type="button" class="mt-3 text-red-700 dark:text-red-300 text-sm" @click="report = true">Signaler le prix HDV</button>
        </div>
        <PriceReportModal v-if="report && community" :item-price="{ ...community, item: ingredient, server: selectedServer }" @close="report = false" />
    </div>
    <span v-else class="muted">Aucun serveur actif</span>
</template>

<style scoped>
.pricing { text-align: right; min-width: 0; }
.price-line { display: flex; gap: .45rem; align-items: center; justify-content: flex-end; }
.price-line small { display: block; color: var(--muted); font-size: .79rem; }
.pricing-main { text-align: left; }
.pricing-main .price-line { justify-content: space-between; }
.pricing-main strong { font-size: 1.65rem; }
.price-editor { text-align: left; margin-top: .75rem; }
.price-editor input { margin-top: 0; }
.price-line button { background: var(--tint); color: var(--pine); }
@media (min-width: 621px) and (max-width: 740px) {
    .framed .pricing-main .price-line > div { display: flex; flex-wrap: wrap; align-items: baseline; gap: .1rem .65rem; }
}
@media (max-width: 620px) {
    .pricing { text-align: left; }
    .pricing-main strong { font-size: 1.3rem; }
    .price-line { justify-content: space-between; }
    .price-line > div { display: flex; flex-wrap: wrap; align-items: baseline; gap: .1rem .5rem; }
}
</style>
