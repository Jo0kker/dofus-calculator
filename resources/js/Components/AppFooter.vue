<script setup>
import ThemeButton from '@/Components/ThemeButton.vue';
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight } from '@lucide/vue';
import Brand from './Brand.vue';
</script>

<template>
    <footer class="app-footer">
        <div class="wrap">
            <div class="footer-row">
                <Brand />
                <nav aria-label="Ressources">
                    <Link :href="route('items.index')">Catalogue</Link>
                    <a href="/docs/api">Documentation API</a>
                    <Link :href="route('developer.oauth-applications.index')">Mes applications</Link>
                    <Link :href="route('support')">Assistance</Link>
                    <a href="https://discord.gg/qCV4m7pyNz" target="_blank" rel="noopener">Discord <ArrowUpRight :size="14" /></a>
                </nav>
            </div>
            <div class="footer-row">
                <p>Données de <a href="https://dofusdb.fr">DofusDB</a>. Dofus et ses éléments graphiques appartiennent à <a href="https://www.ankama.com">Ankama</a>. Site non affilié.</p>
                <nav aria-label="Informations légales">
                    <ThemeButton />
                    <Link :href="route('terms.show')">Conditions d’utilisation</Link>
                    <Link :href="route('policy.show')">Confidentialité</Link>
                </nav>
            </div>
        </div>
    </footer>
</template>
