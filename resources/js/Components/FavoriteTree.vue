<script setup>
import { Link } from '@inertiajs/vue3';
import ItemImage from './ItemImage.vue';
import { kamas } from '@/pricing';

defineProps({ nodes: Array });
</script>

<template>
    <ul class="pl-3 border-l">
        <li v-for="node in nodes" :key="node.item.id">
            <Link :data-item-name="node.item.name" :href="route('items.show', node.item.id)" class="flex flex-wrap gap-2 items-center text-sm py-1.5 hover:underline">
                <ItemImage :item="node.item" class="!size-8" />
                <span>{{ node.quantity }} × {{ node.item.name }}</span>
                <span class="ml-auto muted">
                    <template v-if="node.chosen_method === 'buy'">Achat · {{ kamas(node.total_price) }}</template>
                    <template v-else-if="node.chosen_method === 'craft'">Craft × {{ node.craft_count }} · {{ kamas(node.total_price) }}</template>
                    <template v-else>Prix inconnu</template>
                </span>
            </Link>
            <FavoriteTree v-if="node.subtree?.length" :nodes="node.subtree" />
        </li>
    </ul>
</template>
