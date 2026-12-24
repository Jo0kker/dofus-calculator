<script setup>
import ThemeButton from '@/Components/ThemeButton.vue';
import { computed, ref, onBeforeUnmount, onMounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X, ChevronDown, LogOut, UserRound } from '@lucide/vue';
import Brand from './Brand.vue';
import ServerSelector from './ServerSelector.vue';
import GlobalSearch from './GlobalSearch.vue';

defineProps({ home: Boolean });
const page = usePage();
const user = computed(() => page.props.auth?.user);
const menu = ref(false);
const accountMenu = ref(null);
const trigger = ref(null);
const nav = [
    ['items.index', 'Catalogue', 'Items/'],
    ['calculator.index', 'Rentabilité', 'Calculator/'],
    ['favorites.index', 'Favoris', 'Favorites/'],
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
    <header class="app-header" :class="{ 'sticky-header': !home }" @keydown.esc="closeMenu"
        @focusout="!$event.currentTarget.contains($event.relatedTarget) && (menu = false)">
        <div class="wrap header-inner" :class="{ 'header-home': home }">
            <Brand />
            <nav class="desktop-links" aria-label="Navigation principale">
                <Link v-for="[name, label, prefix] in nav" :key="name" :href="route(name)"
                    :aria-current="page.component.startsWith(prefix) ? 'page' : undefined">{{ label }}</Link>
            </nav>
            <GlobalSearch v-if="!home" />
            <ServerSelector />
            <template v-if="!user">
                <Link :href="route('login')" class="header-login">Connexion</Link>
                <Link :href="route('register')" class="button register-link">S’inscrire</Link>
            </template>
            <button ref="trigger" class="menu-button" :class="{ 'only-mobile': !user }"
                type="button" :aria-expanded="menu" aria-controls="account-menu" aria-label="Menu de navigation"
                @click="menu = !menu">
                <template v-if="user">
                    <Menu class="nav-menu-icon" :size="20" />
                    <UserRound class="account-icon" :size="18" />
                    <span class="truncate">{{ user.name }}</span>
                    <ChevronDown :size="15" />
                </template>
                <X v-else-if="menu" :size="22" />
                <Menu v-else :size="22" />
            </button>
            <nav ref="accountMenu" v-show="menu" id="account-menu" class="account-menu" aria-label="Pages et compte" @click="menu = false">
                <div class="mobile-links">
                    <Link v-for="[name, label] in nav" :key="name" :href="route(name)">{{ label }}</Link>
                </div>
                <ThemeButton />
                <template v-if="user">
                    <Link v-for="[name, label] in account" :key="name" :href="route(name)">{{ label }}</Link>
                    <Link :href="route('logout')" method="post" as="button"><LogOut :size="16" />Déconnexion</Link>
                </template>
                <template v-else>
                    <Link :href="route('login')">Connexion</Link>
                    <Link :href="route('register')">S’inscrire</Link>
                </template>
            </nav>
        </div>
    </header>
</template>
