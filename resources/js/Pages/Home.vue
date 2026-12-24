<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, ChevronRight, ChevronDown, Anvil, Axe, Gem, Hammer, Wheat, FlaskConical, Scissors, Fish, Pickaxe, Wand, Footprints, Brush, Utensils } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import GlobalSearch from '@/Components/GlobalSearch.vue';
import ItemImage from '@/Components/ItemImage.vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import atelier from '../../images/atelier.webp';
import atelierSmall from '../../images/atelier-480.webp';
import atelierMedium from '../../images/atelier-760.webp';

const props = defineProps({ recentPrices: Array, professions: Array, examples: Array });
const { selectedServer } = useServerSelection();
const expanded = ref(false);
const jobs = computed(() => expanded.value ? props.professions : props.professions.slice(0, 6));
const icons = {
    Alchimiste: FlaskConical, Bijoutier: Gem, Bûcheron: Axe, Cordonnier: Footprints, Forgeron: Anvil,
    Paysan: Wheat, Pêcheur: Fish, Mineur: Pickaxe, Tailleur: Scissors, Sculpteur: Wand,
    Façonneur: Brush, Chasseur: Utensils,
};
const day = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', timeZone: 'Europe/Paris' });
function lastUpdate(date) {
    const minutes = Math.floor((Date.now() - Date.parse(date)) / 60000);
    if (minutes < 1) return 'À l’instant';
    if (minutes < 60) return 'Il y a ' + minutes + ' min';
    if (minutes < 1440) return 'Il y a ' + Math.floor(minutes / 60) + ' h';
    return day.format(new Date(date));
}
</script>

<template>
    <AppLayout title="Calculateur de craft Dofus" home>
        <section class="wrap hero">
            <div class="hero-copy">
                <h1>Acheter ou<br><em>crafter ?</em></h1>
                <p>Comparez les prix de l’hôtel de vente et le coût de fabrication sur <strong>{{ selectedServer?.name || 'votre serveur' }}</strong>.</p>
                <GlobalSearch large />
                <div class="examples">
                    <Link :href="route('items.index')">Tous les objets <ArrowRight :size="15" /></Link>
                    <Link v-for="item in examples" :key="item.id" :href="route('items.show', item.id)">{{ item.name }}</Link>
                </div>
            </div>
            <img class="hero-art" :src="atelierMedium" alt="" width="1536" height="1024" fetchpriority="high"
                :srcset="atelierSmall + ' 480w, ' + atelierMedium + ' 760w, ' + atelier + ' 1536w'"
                sizes="(min-width: 1334px) 611px, (max-width: 520px) 41vw, 46vw">
        </section>

        <div class="market">
            <div class="wrap market-grid">
                <section>
                    <div class="section-top">
                        <h2>Derniers prix</h2>
                        <Link :href="route('items.index')" class="text-link">Catalogue <ArrowRight :size="16" /></Link>
                    </div>
                    <template v-if="recentPrices.length">
                        <div class="market-cols market-labels">
                            <span>Objet</span><span>Niveau</span><span>Prix HDV</span><span>Relevé</span>
                        </div>
                        <Link v-for="price in recentPrices" :key="price.item_id" :href="route('items.show', price.item.id)"
                            class="market-cols market-row">
                            <div class="row-name">
                                <ItemImage :item="price.item" />
                                <div><strong>{{ price.item.name }}</strong><small>{{ price.item.type }}</small></div>
                            </div>
                            <span class="muted">{{ price.item.level ?? '–' }}</span>
                            <span class="kamas">{{ price.price.toLocaleString('fr-FR') }} K</span>
                            <time :datetime="price.updated_at" class="muted">{{ lastUpdate(price.updated_at) }}</time>
                        </Link>
                    </template>
                    <p v-else class="empty-state">Aucun prix publié pour {{ selectedServer?.name || 'ce serveur' }}. Les recettes restent disponibles dans le catalogue.</p>
                </section>
                <section class="jobs">
                    <div class="section-top"><h2>Par métier</h2></div>
                    <Link v-for="job in jobs" :key="job.profession"
                        :href="route('items.index', { profession: job.profession })" class="job-link">
                        <component :is="icons[job.profession] || Hammer" :size="21" aria-hidden="true" />
                        <strong>{{ job.profession }}</strong>
                        <span>{{ Number(job.total).toLocaleString('fr-FR') }} recette{{ job.total > 1 ? 's' : '' }}</span>
                        <ChevronRight :size="16" aria-hidden="true" />
                    </Link>
                    <button v-if="professions.length > 6" class="text-link mt-5" :aria-expanded="expanded" @click="expanded = !expanded">
                        {{ expanded ? 'Réduire la liste' : 'Tous les métiers' }} <ChevronDown :size="16" :class="{ 'rotate-180': expanded }" />
                    </button>
                    <p v-else-if="!professions.length" class="muted">Aucune recette disponible.</p>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
