<script setup>
import axios from 'axios';
import { ref, reactive, onBeforeUnmount, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import { ArrowUpRight, X } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import CopyButton from '@/Components/CopyButton.vue';

defineProps({ tokens: Array });
const form = reactive({ name: '', abilities: ['read'] });
const newToken = ref('');
const processing = ref(false);
const error = ref('');
const date = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeZone: 'Europe/Paris' });

async function createToken() {
    if (processing.value || !form.abilities.length) return;
    processing.value = true;
    error.value = '';
    newToken.value = '';
    try {
        const { data } = await axios.post(route('api-tokens.store'), form);
        if (!data.token) throw new Error();
        newToken.value = data.token;
        form.name = '';
        form.abilities = ['read'];
        router.reload({ only: ['tokens'] });
    } catch {
        error.value = 'La création a échoué. Vérifiez le nom et les autorisations, puis réessayez.';
    } finally {
        processing.value = false;
    }
}

function dismiss() {
    newToken.value = '';
}
function revoke(token) {
    if (!confirm('Révoquer la clé « ' + token.name + ' » ? Les applications qui l’utilisent perdront leur accès.')) return;
    dismiss();
    router.delete(route('api-tokens.destroy', token.id), { preserveScroll: true });
}
onMounted(() => window.addEventListener('pagehide', dismiss));
onBeforeUnmount(() => window.removeEventListener('pagehide', dismiss));
</script>

<template>
    <AppLayout title="Clés API">
        <template #header>
            <h1>Clés API</h1>
            <p class="mt-2 muted">Donnez à chaque application uniquement les autorisations dont elle a besoin.</p>
        </template>
        <div class="wrap pb-12 mt-7 space-y-6">
            <section v-if="newToken" role="status" class="panel border-emerald-700">
                <div class="section-top">
                    <h2>Votre nouvelle clé</h2>
                    <button class="icon-button" aria-label="Masquer définitivement la clé" @click="dismiss"><X :size="18" /></button>
                </div>
                <p>Enregistrez cette clé dans un endroit sûr. Elle disparaîtra dès que vous quitterez cette page.</p>
                <div class="mt-4 flex flex-wrap items-center gap-4">
                    <code class="break-all bg-[var(--tint)] rounded p-2">{{ newToken }}</code>
                    <CopyButton :text="newToken" label="Copier la clé" />
                </div>
            </section>
            <div class="grid md:grid-cols-2 gap-6 items-start">
                <section class="panel">
                    <div class="section-top"><h2>Créer une clé</h2></div>
                    <form class="space-y-5" @submit.prevent="createToken">
                        <label class="block font-semibold text-sm">Nom de l’application
                            <input v-model.trim="form.name" type="text" class="field" placeholder="Mon outil de suivi" required maxlength="255">
                        </label>
                        <fieldset class="space-y-3">
                            <legend class="text-sm font-semibold">Autorisations</legend>
                            <label class="flex items-center gap-3">
                                <input v-model="form.abilities" type="checkbox" class="rounded text-emerald-800" value="read">
                                Consulter les objets et les prix
                            </label>
                            <label class="flex items-center gap-3">
                                <input v-model="form.abilities" type="checkbox" class="rounded text-emerald-800" value="write">
                                Publier des prix
                            </label>
                        </fieldset>
                        <p v-if="!form.abilities.length" role="status" class="text-sm muted">Choisissez au moins une autorisation.</p>
                        <p v-if="error" role="alert" class="text-sm text-red-700 dark:text-red-300">{{ error }}</p>
                        <button class="button" type="submit" :disabled="processing || !form.abilities.length">Créer la clé</button>
                    </form>
                </section>
                <section class="panel min-w-0">
                    <div class="section-top"><h2>Clés actives</h2></div>
                    <p v-if="!tokens.length" class="muted">Vous n’avez pas encore créé de clé.</p>
                    <div v-for="token in tokens" :key="token.id" class="flex flex-wrap gap-3 justify-between items-center py-4 border-t">
                        <div class="min-w-0">
                            <strong class="break-words">{{ token.name }}</strong>
                            <p class="text-sm muted">Créée le {{ date.format(new Date(token.created_at)) }}</p>
                            <p class="text-sm muted">{{ token.last_used_at ? 'Dernier accès le ' + date.format(new Date(token.last_used_at)) : 'Jamais utilisée' }}</p>
                            <small>{{ token.abilities.map(ability => ({ read: 'Lecture', write: 'Publication' })[ability] || ability).join(' · ') }}</small>
                        </div>
                        <button class="text-red-700 dark:text-red-300 text-sm font-bold" type="button" @click="revoke(token)">Révoquer</button>
                    </div>
                </section>
            </div>
            <section class="panel prose dark:prose-invert max-w-none">
                <h2>Utiliser l’API</h2>
                <p>Utilisez l’en-tête <code>Authorization: Bearer VOTRE_CLÉ</code> pour les requêtes protégées. Ne placez jamais votre clé dans l’URL.</p>
                <details>
                    <summary class="text-link cursor-pointer">Exemples de requêtes</summary>
                    <p>Vous pouvez lister les serveurs et rechercher les recettes sans clé.</p>
                    <pre>GET /api/servers
GET /api/items?search=gelano&amp;include=prices,recipe&amp;server_id=1
GET /api/items?level=gte:50&amp;sort=level&amp;order=desc&amp;per_page=20</pre>
                    <p>La publication des prix nécessite une clé disposant du droit de publication.</p>
                    <pre>POST /api/prices
{ "server_id": 1, "prices": [{ "item_id": 123, "price": 1000 }] }</pre>
                </details>
                <a class="text-link mt-5" href="/docs/api">Documentation de l’API <ArrowUpRight :size="16" /></a>
            </section>
        </div>
    </AppLayout>
</template>
