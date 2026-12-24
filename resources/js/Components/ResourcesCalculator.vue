<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { kamas, resolvePrice } from '@/pricing';
import { useServerSelection } from '@/Composables/useServerSelection';
import ItemImage from './ItemImage.vue';
import CopyButton from './CopyButton.vue';
import FavoriteToggleButton from './FavoriteToggleButton.vue';

const props = defineProps({ recipe: Object, itemName: String, favoriteItemIds: Array });
const { selectedServerId } = useServerSelection();
const count = defineModel('count', { type: [Number, String], default: 1 });
const valid = computed(() => Number.isSafeInteger(count.value) && count.value > 0 && count.value <= 99999);
const resources = computed(() => {
    const list = new Map();
    function collect(recipe, amount) {
        for (const item of recipe.ingredients) {
            const quantity = item.pivot.quantity * amount;
            if (item.recipe?.ingredients) {
                collect(item.recipe, Math.ceil(quantity / item.recipe.quantity_produced));
            } else {
                const previous = list.get(item.id)?.quantity ?? 0;
                list.set(item.id, { ...item, quantity: quantity + previous, ...resolvePrice(item, selectedServerId.value) });
            }
        }
    }
    if (valid.value) collect(props.recipe, count.value);
    return [...list.values()].sort((a, b) => b.level - a.level || a.name.localeCompare(b.name, 'fr'));
});
const total = computed(() => resources.value.reduce((sum, item) => sum + item.price * item.quantity, 0));
const missing = computed(() => resources.value.some(item => item.price == null));
const shoppingList = computed(() => resources.value.map(item => item.quantity + 'x ' + item.name).join('\n'));
</script>

<template>
    <div class="pt-4">
        <div class="flex flex-wrap gap-3 justify-between items-center">
            <label class="flex items-center gap-3 font-semibold text-sm">Nombre de crafts
                <input type="number" v-model.number="count" class="field max-w-28" min="1" max="99999" inputmode="numeric">
            </label>
            <CopyButton v-if="resources.length" label="Copier la liste" :text="shoppingList" />
        </div>
        <p v-if="!valid" class="text-red-700 dark:text-red-300 mt-3" role="alert">Choisissez entre 1 et 99 999 crafts.</p>
        <template v-else>
            <p class="muted text-sm my-4">Pour {{ count * recipe.quantity_produced }} × {{ itemName }}, avec achat des ingrédients.</p>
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
                        <small class="block muted">{{ kamas(item.price) }} / unité</small>
                    </template>
                    <span v-else class="muted">Prix inconnu</span>
                </div>
            </div>
            <p class="border-t pt-4 text-right font-bold">{{ missing ? 'Sous-total connu' : 'Total' }} · {{ kamas(total) }}</p>
        </template>
    </div>
</template>
