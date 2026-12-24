<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    status: String,
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <AuthenticationCard title="Mot de passe oublié">
        <p class="text-gray-600 dark:text-gray-300 mb-6">
            Entrez votre email pour recevoir un lien de réinitialisation
        </p>

        <div v-if="status" class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-sm text-green-700">
            {{ status }}
        </div>

        <form @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Adresse email" class="text-gray-700 dark:text-gray-200" />
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full"
                    placeholder="vous@exemple.com"
                    required
                    autofocus
                    autocomplete="username"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <button type="submit"
                    class="button w-full mt-6"
                    :disabled="form.processing">
                Envoyer le lien de réinitialisation
            </button>

            <div class="mt-6 text-center">
                <Link :href="route('login')" class="text-sm text-emerald-800 dark:text-emerald-200 hover:text-amber-700">
                    ← Retour à la connexion
                </Link>
            </div>
        </form>
    </AuthenticationCard>
</template>
