<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    email: String,
    token: String,
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.update'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AuthenticationCard title="Réinitialiser le mot de passe">
        <form @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Adresse e-mail" class="text-gray-700 dark:text-gray-200" />
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full"
                    required
                    autofocus
                    autocomplete="username"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div class="mt-4">
                <InputLabel for="password" value="Nouveau mot de passe" class="text-gray-700 dark:text-gray-200" />
                <TextInput
                    id="password"
                    v-model="form.password"
                    type="password"
                    class="mt-1 block w-full"
                    required
                    autocomplete="new-password"
                />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="mt-4">
                <InputLabel for="password_confirmation" value="Confirmer le mot de passe" class="text-gray-700 dark:text-gray-200" />
                <TextInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    class="mt-1 block w-full"
                    required
                    autocomplete="new-password"
                />
                <InputError class="mt-2" :message="form.errors.password_confirmation" />
            </div>

            <button type="submit"
                    class="button w-full mt-6"
                    :disabled="form.processing">
                Réinitialiser le mot de passe
            </button>

            <div class="mt-6 text-center">
                <Link :href="route('login')" class="text-sm text-emerald-800 dark:text-emerald-200 hover:text-amber-700">
                    ← Retour à la connexion
                </Link>
            </div>
        </form>
    </AuthenticationCard>
</template>
