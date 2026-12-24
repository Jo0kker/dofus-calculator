<script setup>
import ItemImage from './ItemImage.vue';
defineProps({ item: Object });
</script>

<template>
    <div class="stand">
        <svg viewBox="0 0 52 46" fill="none" shape-rendering="crispEdges" aria-hidden="true">
            <path fill="#202138" d="M10 31h32v1h4v2h3v7h-5v2h-4v1H12v-1H8v-2H3v-7h3v-2h4z"/>
            <path fill="#624376" d="M5 36h42v4h-5v1h-3v1H13v-1h-3v-1H5z"/>
            <path fill="#b76143" d="M8 36h35v3h-5v2H14v-2H8z"/>
            <path fill="#e69b4d" d="M12 37h27v2h-4v2h-6v-2h-9v2h-4v-2h-4z"/>
            <path fill="#5f8836" d="M7 33h38v1h2v4h-6v1h-6v1H22v-1H10v-1H5v-4h2z"/>
            <path fill="#92c240" d="M10 32h32v1h3v2h-3v2h-4v1H14v-1H9v-1H6v-2h4z"/>
            <path fill="#c6ec60" d="M11 32h29v2h-5v1H16v-1h-5zM7 34h5v2H7zM39 34h5v2h-5zM15 36h8v1h-8z"/>
            <path fill="#48655e" d="M17 33h18v1h3v1H14v-1h3z"/>
            <path fill="#4a8f4e" d="M5 34h3v-5h1v3h2v4H6zM42 35v-4h1v2h2v-5h2v5h-1v2zM38 31h2v3h-1z"/>
            <path fill="#ffb534" d="M6 17h1v2h2v1H7v2H6v-2H4v-1h2zM41 6h2v3h3v2h-3v3h-2v-3h-3V9h3zM36 3h1v1h1v1h-1v1h-1V5h-1V4h1zM46 23h1v2h-1z"/>
            <path fill="#fff9cd" d="M41 9h2v2h-2zM9 29h2v2H9z"/>
        </svg>
        <ItemImage :item="item" />
    </div>
</template>

<style scoped>
.stand { position: relative; flex-shrink: 0; width: clamp(110px, 10vw, 146px); }
.item-image { width: 66%; height: 74%; position: absolute; top: 0; left: 17%; background: none; transition: transform .18s ease-out; }
.stand:hover .item-image { transform: translateY(-4px); }
.item-image :deep(img) { width: 100%; height: 100%; filter: drop-shadow(0 3px 1px #1216372b); }
@media (max-width: 720px) { .stand { width: 84px; } }
</style>
