<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.transform(data => ({
        ...data,
        remember: form.remember ? 'on' : '',
    })).post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <AuthenticationCard title="Connexion">
        <div v-if="status" class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-sm text-green-700">
            {{ status }}
        </div>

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
                <InputLabel for="password" value="Mot de passe" class="text-gray-700 dark:text-gray-200" />
                <TextInput
                    id="password"
                    v-model="form.password"
                    type="password"
                    class="mt-1 block w-full"
                    required
                    autocomplete="current-password"
                />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between mt-4">
                <label class="flex items-center">
                    <Checkbox v-model:checked="form.remember" name="remember" class="rounded border-gray-300 text-emerald-800 focus:ring-emerald-700" />
                    <span class="ms-2 text-sm text-gray-600 dark:text-gray-300">Se souvenir de moi</span>
                </label>

                <Link v-if="canResetPassword" :href="route('password.request')" class="text-sm text-emerald-800 dark:text-emerald-200 hover:text-amber-700">
                    Mot de passe oublié ?
                </Link>
            </div>

            <button type="submit"
                    class="button w-full mt-6"
                    :disabled="form.processing">
                Se connecter
            </button>

            <div class="mt-6 text-center">
                <span class="text-gray-600 dark:text-gray-300">Pas encore de compte ?</span>
                <Link :href="route('register')" class="ml-1 font-medium text-emerald-800 dark:text-emerald-200 hover:text-amber-700">
                    S'inscrire
                </Link>
            </div>
        </form>
    </AuthenticationCard>
</template>
