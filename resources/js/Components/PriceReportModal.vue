<script setup>
import { useForm } from '@inertiajs/vue3';
import Modal from './Modal.vue';
import ItemImage from './ItemImage.vue';
import { kamas } from '@/pricing';

const props = defineProps({ itemPrice: Object });
const emit = defineEmits(['close']);
const form = useForm({ comment: '' });

function submit() {
    if (form.processing || !form.comment.trim()) return;
    form.post(route('prices.report', props.itemPrice.id), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <Modal show max-width="lg" :closeable="!form.processing" @close="emit('close')">
        <div class="p-6 bg-[var(--surface)]">
            <div class="section-top"><h2>Signaler un prix</h2></div>
            <div class="row-name mb-5">
                <ItemImage :item="itemPrice.item" />
                <div>
                    <strong>{{ itemPrice.item.name }}</strong>
                    <small>{{ kamas(itemPrice.price) }} · {{ itemPrice.server?.name }}</small>
                </div>
            </div>
            <form @submit.prevent="submit">
                <label class="block text-sm font-semibold">Pourquoi ce prix vous semble-t-il incorrect ?
                    <textarea v-model="form.comment" rows="4" class="field resize-y !h-auto" autofocus
                        placeholder="Précisez le prix observé et la date du relevé." maxlength="500" required />
                </label>
                <p class="text-xs muted mt-1 text-right">{{ form.comment.length }} / 500</p>
                <p v-if="form.errors.comment || form.errors.report" role="alert" class="text-red-700 text-sm">
                    {{ form.errors.comment || form.errors.report }}
                </p>
                <div class="flex flex-wrap gap-4 justify-end mt-5">
                    <button class="text-link" type="button" :disabled="form.processing" @click="emit('close')">Annuler</button>
                    <button class="button" type="submit" :disabled="form.processing || !form.comment.trim()">
                        {{ form.processing ? 'Envoi…' : 'Envoyer le signalement' }}
                    </button>
                </div>
            </form>
        </div>
    </Modal>
</template>
