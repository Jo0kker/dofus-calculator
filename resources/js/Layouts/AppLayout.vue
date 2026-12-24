<script setup>
import { onMounted, onBeforeUnmount } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppHeader from '@/Components/AppHeader.vue';
import Banner from '@/Components/Banner.vue';
import FlashToast from '@/Components/FlashToast.vue';
import AppFooter from '@/Components/AppFooter.vue';
import { useDesktopBridge, normalizeDesktopScale } from '@/Composables/useDesktopBridge';

defineProps({ title: String, home: Boolean });
const { isDesktopFrame, openDesktopWindow, notifyDesktop } = useDesktopBridge();
const scale = isDesktopFrame.value ? normalizeDesktopScale(new URLSearchParams(window.location.search).get('desktop_scale')) : 1;

function refreshFrame(event) {
    if (event.origin !== window.location.origin || event.source !== window.parent
        || event.data?.type !== 'dofus-desktop:refresh') return;
    router.reload({
        onSuccess: page => window.parent.postMessage({
            type: 'dofus-desktop:ready', server: page.props.selected_server_id,
        }, window.location.origin),
    });
}
onMounted(() => {
    if (isDesktopFrame.value) window.addEventListener('message', refreshFrame);
});
onBeforeUnmount(() => window.removeEventListener('message', refreshFrame));

// Les liens conservent leur comportement normal hors du bureau et avec une touche de modification.
function openLinkedItem(event) {
    if (!isDesktopFrame.value || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button) return;
    const link = event.target.closest('a');
    if (!link || link.origin !== window.location.origin || link.pathname === window.location.pathname) return;
    const id = link.pathname.match(/^\/items\/(\d+)$/)?.[1];
    if (!id && link.pathname !== '/items') return;
    const title = id ? (link.dataset.itemName || link.querySelector('strong')?.textContent || 'Fiche objet') : 'Catalogue';
    if (openDesktopWindow({ id: id ? 'item-' + id : 'itemSearch', url: link.href, title })) {
        event.preventDefault();
        event.stopPropagation();
    }
}

function shortcut(event) {
    if (isDesktopFrame.value && (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        notifyDesktop('search');
    }
}
</script>

<template>
    <Head :title="title">
        <meta head-key="description" name="description" content="Comparez le coût de fabrication des objets Dofus et les prix de votre serveur, puis trouvez les crafts les plus rentables.">
    </Head>
    <FlashToast />
    <div class="site" :class="{ framed: isDesktopFrame }" @pointerdown.capture="notifyDesktop('focus')" @click.capture="openLinkedItem" @keydown="shortcut"
        :style="isDesktopFrame ? { zoom: scale } : undefined">
        <a href="#contenu" class="skip-link">Aller au contenu</a>
        <Banner />
        <AppHeader v-if="!isDesktopFrame" :home="home" />
        <main id="contenu" tabindex="-1" class="flex-1">
            <div v-if="$slots.header" class="wrap page-title">
                <slot name="header" />
            </div>
            <slot />
        </main>
        <AppFooter v-if="!isDesktopFrame" />
    </div>
</template>
