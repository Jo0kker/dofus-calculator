<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Check, Flag, Pencil, X } from '@lucide/vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import { kamas } from '@/pricing';
import CommunityContributorBadge from './CommunityContributorBadge.vue';
import PriceModeSelector from './PriceModeSelector.vue';
import PriceReportModal from './PriceReportModal.vue';

const props = defineProps({ ingredient: Object, main: Boolean });
const { selectedServer, selectedServerId } = useServerSelection();
const editing = ref(false);
const editButton = ref(null);
const priceInput = ref(null);
const report = ref(false);
const savingMode = ref(false);
const onServer = entry => entry.server_id === selectedServerId.value;
const community = computed(() => props.ingredient.prices?.find(onServer));
const personal = computed(() => props.ingredient.personal_prices?.find(onServer));
const mode = computed(() => props.ingredient.price_preferences?.find(onServer)?.mode === 'personal' ? 'personal' : 'community');
const isPersonal = computed(() => mode.value === 'personal' && !!personal.value);
const current = computed(() => isPersonal.value ? personal.value : community.value);
const form = useForm({ price: '' });
const busy = computed(() => savingMode.value || form.processing);
const date = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Europe/Paris' });

watch([selectedServerId, () => props.ingredient.id], () => {
    editing.value = false;
    report.value = false;
    form.reset();
});

watch(mode, () => {
    if (editing.value) openEditor();
});

function openEditor() {
    // Le prix HDV utilisé par défaut n'est pas un prix personnel enregistré.
    form.price = (mode.value === 'personal' ? personal.value : community.value)?.price ?? '';
    form.clearErrors();
    editing.value = true;
    nextTick(() => {
        const input = priceInput.value;
        if (!input) return;
        input.focus({ preventScroll: true });
        input.select();
        // Garder aussi le choix public / privé au-dessus de la navigation mobile.
        input.form.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    });
}

function closeEditor() {
    editing.value = false;
    form.reset();
    nextTick(() => editButton.value?.focus({ preventScroll: true }));
}

function selectMode(value) {
    if (mode.value === value || busy.value) return;
    savingMode.value = true;
    router.put(route('prices.item-preference'), {
        item_id: props.ingredient.id, server_id: selectedServerId.value, price_mode: value,
    }, { preserveScroll: true, onFinish: () => { savingMode.value = false; } });
}

function submit() {
    if (busy.value) return;
    form.transform(data => ({
        ...data, item_id: props.ingredient.id, server_id: selectedServerId.value, price_mode: mode.value,
    })).post(route('prices.store'), {
        preserveScroll: true,
        onSuccess: closeEditor,
    });
}
</script>

<template>
    <div v-if="selectedServerId" class="pricing" :class="{ 'pricing-main': main }">
        <form v-if="editing && $page.props.auth?.user" class="price-editor" :aria-busy="busy"
            @submit.prevent="submit" @keydown.esc.stop.prevent="!busy && closeEditor()">
            <div class="price-entry">
                <div class="amount">
                    <input ref="priceInput" v-model="form.price" class="field" type="number" inputmode="numeric"
                        min="1" max="999999999" required :readonly="busy" placeholder="Prix"
                        :aria-label="'Prix en kamas de ' + ingredient.name"
                        :aria-description="mode === 'personal' ? 'Prix personnel privé. Sans prix personnel, le prix HDV est utilisé.' : 'Prix HDV partagé avec la communauté.'">
                    <span aria-hidden="true">K</span>
                </div>
                <button class="icon-button save-price" type="submit" :disabled="busy"
                    :aria-label="'Enregistrer le prix de ' + ingredient.name" title="Enregistrer (Entrée)">
                    <Check :size="19" :stroke-width="2.5" />
                </button>
                <button class="icon-button" type="button" :disabled="busy" aria-label="Annuler la saisie"
                    title="Annuler la saisie (Échap)" @click="closeEditor">
                    <X :size="18" />
                </button>
            </div>
            <div class="price-options">
                <PriceModeSelector :model-value="mode" :disabled="busy" @select="selectMode" />
                <button v-if="community && !isPersonal" type="button" class="icon-button report-price" :disabled="busy"
                    aria-label="Signaler le prix HDV" title="Signaler le prix HDV" @click="report = true">
                    <Flag :size="15" />
                </button>
            </div>
            <p v-if="form.errors.price" class="text-sm text-[var(--negative)]" role="alert">{{ form.errors.price }}</p>
        </form>
        <template v-else>
            <div class="price-line">
                <div>
                    <strong v-if="current" class="kamas">{{ kamas(current.price) }}</strong>
                    <span v-else class="muted text-sm">Prix inconnu</span>
                    <small v-if="current">
                        {{ isPersonal ? 'Personnel' : mode === 'personal' ? 'HDV par défaut' : 'HDV' }}
                        <template v-if="current.updated_at"> · {{ date.format(new Date(current.updated_at)) }}</template>
                    </small>
                </div>
                <button v-if="$page.props.auth?.user" ref="editButton" class="icon-button" type="button"
                    :aria-label="'Modifier le prix de ' + ingredient.name" title="Modifier le prix" @click="openEditor">
                    <Pencil :size="16" />
                </button>
            </div>
            <div v-if="community?.user && !isPersonal" class="mt-1">
                <CommunityContributorBadge :name="community.user.name" :contribution-count="community.user.price_contributions_count" compact />
            </div>
            <Link v-if="!$page.props.auth?.user && main && !current" :href="route('login')" class="text-link mt-2">Se connecter pour ajouter un prix</Link>
        </template>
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
.price-editor {
    display: flex; flex-wrap: wrap; gap: 4px 12px; width: 13rem; max-width: 100%;
    text-align: left; scroll-margin-block: .5rem;
}
.price-entry, .price-options { display: flex; gap: 4px; align-items: center; flex: 1 1 13rem; min-width: 0; }
.amount { position: relative; flex: 1; min-width: 0; }
.amount input {
    margin: 0; height: 36px; padding: 0 1.35rem 0 .45rem; font-size: 1rem; font-weight: 600;
    font-variant-numeric: tabular-nums; appearance: textfield;
}
.amount input::-webkit-inner-spin-button, .amount input::-webkit-outer-spin-button { appearance: none; margin: 0; }
.amount input::placeholder { color: var(--placeholder); }
.amount span { position: absolute; right: .45rem; top: 50%; transform: translateY(-50%); font-size: .85rem; font-weight: 600; color: var(--muted); pointer-events: none; }
.save-price { background: var(--gold); color: var(--midnight); }
.save-price:hover { background: #ffda73; color: var(--midnight); }
.report-price { height: 30px; }
.report-price:hover { color: var(--negative); }
.price-line button { background: var(--tint); color: var(--pine); }
@media (min-width: 741px) {
    .pricing-main .price-editor { margin-top: .25rem; }
}
@media (max-width: 740px) {
    .pricing-main .price-editor { width: 100%; }
}
@media (min-width: 621px) and (max-width: 740px) {
    .framed .pricing-main .price-line > div { display: flex; flex-wrap: wrap; align-items: baseline; gap: .1rem .65rem; }
}
@media (max-width: 620px) {
    .pricing { text-align: left; }
    .price-editor { width: 100%; }
    .pricing-main strong { font-size: 1.3rem; }
    .price-line { justify-content: space-between; }
    .price-line > div { display: flex; flex-wrap: wrap; align-items: baseline; gap: .1rem .5rem; }
}
</style>
