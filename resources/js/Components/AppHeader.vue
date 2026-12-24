<script setup>
import ThemeButton from '@/Components/ThemeButton.vue';
import { computed, ref, onBeforeUnmount, onMounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { LogOut, ArrowUpRight } from '@lucide/vue';
import GameIcon from './GameIcon.vue';
import ApplicationMark from './ApplicationMark.vue';
import Brand from './Brand.vue';
import GlobalSearch from './GlobalSearch.vue';

defineProps({ home: Boolean });
const page = usePage();
const user = computed(() => page.props.auth?.user);
const menu = ref(false);
const accountMenu = ref(null);
const trigger = ref(null);
const nav = [
    ['home', 'Accueil', 'Home', 'home'],
    ['items.index', 'Catalogue', 'Items/', 'bag'],
    ['calculator.index', 'Rentabilité', 'Calculator/', 'profit'],
    ['favorites.index', 'Favoris', 'Favorites/', 'favorite'],
];
const account = computed(() => {
    const links = [
        ['profile.show', 'Mon profil'],
        ['api-tokens.index', 'Clés API'],
        ['developer.oauth-applications.index', 'Mes applications'],
    ];
    if (user.value?.interface_mode === 'desktop') links.push(['desktop.index', 'Ouvrir le bureau']);
    if (['admin', 'moderator'].includes(user.value?.role)) {
        links.push(['moderation.reports', 'Modération'], ['admin.api-monitoring', 'Suivi API']);
    }
    if (user.value?.role === 'admin') {
        links.push(['admin.oauth-applications.index', 'Applications OAuth'], ['admin.commands', 'Commandes']);
    }
    return links;
});
function closeMenu() {
    if (!menu.value) return;
    menu.value = false;
    trigger.value?.focus();
}
function outside(event) {
    if (!accountMenu.value?.contains(event.target) && !trigger.value?.contains(event.target)) menu.value = false;
}
onMounted(() => document.addEventListener('pointerdown', outside));
onBeforeUnmount(() => document.removeEventListener('pointerdown', outside));
</script>

<template>
    <aside class="nav-rail" @keydown.esc="closeMenu"
        @focusout="!$event.currentTarget.contains($event.relatedTarget) && (menu = false)">
        <Link :href="route('home')" class="rail-logo" aria-label="Dofus Calculator, accueil"><ApplicationMark /></Link>
        <nav class="tool-links" aria-label="Navigation principale">
            <Link v-for="[name, label, prefix, icon] in nav" :key="name" :href="route(name)"
                :aria-current="page.component.startsWith(prefix) ? 'page' : undefined">
                <GameIcon :symbol="icon" />
                <span>{{ label }}</span>
            </Link>
            <Link v-if="user?.interface_mode === 'desktop'" :href="route('desktop.index')" class="rail-desktop">
                <GameIcon symbol="desktop" /><span>Bureau</span>
            </Link>
        </nav>
        <ThemeButton class="rail-theme" />
        <button ref="trigger" class="rail-account" type="button" :aria-expanded="menu" aria-controls="account-menu"
            :aria-label="'Menu de navigation · ' + (user?.name || 'Connexion et inscription')" @click="menu = !menu">
            <GameIcon symbol="user" />
            <span class="truncate">{{ user?.name || 'Compte' }}</span>
        </button>
        <nav ref="accountMenu" v-show="menu" id="account-menu" class="account-menu" aria-label="Pages et compte" @click="menu = false">
            <template v-if="user">
                <Link v-for="[name, label] in account" :key="name" :href="route(name)">{{ label }}</Link>
                <Link :href="route('logout')" method="post" as="button"><LogOut :size="16" />Déconnexion</Link>
            </template>
            <template v-else>
                <Link :href="route('login')">Connexion</Link>
                <Link :href="route('register')">S’inscrire</Link>
            </template>
            <ThemeButton />
            <Link :href="route('support')">Assistance <ArrowUpRight :size="16" /></Link>
        </nav>
    </aside>
    <header v-if="!home" class="app-header">
        <div class="wrap header-inner">
            <Brand />
            <GlobalSearch />
            <Link v-if="!user" :href="route('login')" class="header-login">Connexion</Link>
            <Link v-else :href="route('profile.show')" class="header-login truncate">{{ user.name }}</Link>
        </div>
    </header>
</template>
