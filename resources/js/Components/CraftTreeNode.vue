<script setup>
import { kamas } from '@/pricing';
import PriceSourceTag from './PriceSourceTag.vue';
import ItemImage from './ItemImage.vue';

defineProps({ node: Object });
</script>

<template>
    <div class="tree-row">
        <ItemImage :item="node" />
        <strong>{{ node.quantity }} × {{ node.name }}</strong>
        <span class="muted">{{ node.usedPrice == null ? 'Prix inconnu' : node.usedMethod === 'craft' ? 'Craft × ' + node.craftCount : 'Achat' }}</span>
        <PriceSourceTag :source="node.usedPriceSource" />
        <span class="ml-auto kamas">{{ kamas(node.totalPrice) }}</span>
    </div>
    <div v-if="node.craftTree" class="subtree">
        <CraftTreeNode v-for="child in node.craftTree.ingredients" :key="child.id"
            :node="child" />
    </div>
</template>

<style scoped>
.tree-row { display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; padding-block: .45rem; }
.item-image { width: 32px; height: 32px; }
.subtree { padding-left: .8rem; border-left: 2px solid var(--line); }
</style>
