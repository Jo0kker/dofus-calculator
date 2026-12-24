<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { kamas } from '@/pricing';
import { useServerSelection } from '@/Composables/useServerSelection';
import ItemImage from './ItemImage.vue';
import CopyButton from './CopyButton.vue';
import FavoriteToggleButton from './FavoriteToggleButton.vue';

const props = defineProps({ plan: Object, itemName: String, favoriteItemIds: Array, standalone: Boolean });
const { count, validCount, amount, manual, resources, loading, error, retry, subtotal, total } = props.plan;
const { selectedServerId } = useServerSelection();
const shoppingList = computed(() => resources.value.map(item => item.quantity + 'x ' + item.name).join('\n'));
</script>

<template>
    <div class="pt-4">
        <label v-if="standalone || !selectedServerId" class="flex flex-wrap items-center gap-3 font-semibold text-sm mb-3">
            Nombre de crafts
            <input type="number" v-model.number="count" class="field max-w-28" min="1" max="99999" inputmode="numeric">
        </label>
        <p v-if="!validCount" class="text-red-700 dark:text-red-300 mt-3" role="alert">Choisissez entre 1 et 99 999 crafts.</p>
        <p v-else-if="loading" role="status" class="muted my-4">Calcul des quantités…</p>
        <p v-else-if="error" role="alert" class="my-4">
            Liste indisponible. <button class="text-link" @click="retry++">Réessayer</button>
        </p>
        <p v-else-if="!resources.length" class="muted my-4">{{ total === 0 ? 'Vous avez déjà tous les ingrédients.' : 'Aucune ressource connue.' }}</p>
        <template v-else>
            <div class="flex flex-wrap gap-3 justify-between items-center mb-4">
                <p class="text-sm">
                    <strong>{{ amount }} × {{ itemName }}</strong>
                    <span class="muted block">{{ manual ? 'Sélection manuelle' : selectedServerId ? 'Achats du craft optimisé' : 'Ingrédients de la recette' }}</span>
                </p>
                <CopyButton label="Copier la liste" :text="shoppingList" />
            </div>
            <div v-for="item in resources" :key="item.id" class="flex flex-wrap items-center gap-2 border-t py-3 text-sm">
                <Link class="row-name hover:underline" :data-item-name="item.name" :href="route('items.show', item.id)">
                    <ItemImage :item="item" />
                    <strong>{{ item.quantity.toLocaleString('fr-FR') }} × {{ item.name }}</strong>
                </Link>
                <CopyButton :text="item.name" />
                <FavoriteToggleButton :item-id="item.id" :item-name="item.name" :initial-favorite="favoriteItemIds.includes(item.id)" />
                <div class="ml-auto text-right">
                    <template v-if="item.price != null">
                        <strong>{{ kamas(item.price * item.quantity) }}</strong>
                        <small class="block muted">{{ item.source?.type === 'personal' ? 'Perso' : 'HDV' }} · {{ kamas(item.price) }} / unité</small>
                    </template>
                    <span v-else class="muted">Prix inconnu</span>
                </div>
            </div>
            <p class="border-t pt-4 text-right font-bold" role="status">
                <template v-if="total != null">Total · {{ kamas(total) }}</template>
                <template v-else-if="subtotal">Sous-total connu · {{ kamas(subtotal) }}</template>
                <template v-else>Prix inconnus</template>
            </p>
        </template>
    </div>
</template>
