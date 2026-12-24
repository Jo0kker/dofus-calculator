<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    terms: false,
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AuthenticationCard title="Inscription">
        <form @submit.prevent="submit">
            <div>
                <InputLabel for="name" value="Nom" class="text-gray-700 dark:text-gray-200" />
                <TextInput
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="mt-1 block w-full"
                    required
                    autofocus
                    autocomplete="name"
                />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div class="mt-4">
                <InputLabel for="email" value="Adresse e-mail" class="text-gray-700 dark:text-gray-200" />
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full"
                    required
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

            <div v-if="$page.props.jetstream.hasTermsAndPrivacyPolicyFeature" class="mt-4">
                <InputLabel for="terms">
                    <div class="flex items-center">
                        <Checkbox id="terms" v-model:checked="form.terms" name="terms" required class="rounded border-gray-300 text-emerald-800 focus:ring-emerald-700" />

                        <div class="ms-2 text-sm text-gray-600 dark:text-gray-300">
                            J'accepte les <a target="_blank" :href="route('terms.show')" class="text-emerald-800 dark:text-emerald-200 hover:text-amber-700">Conditions d'utilisation</a> et la <a target="_blank" :href="route('policy.show')" class="text-emerald-800 dark:text-emerald-200 hover:text-amber-700">Politique de confidentialité</a>
                        </div>
                    </div>
                    <InputError class="mt-2" :message="form.errors.terms" />
                </InputLabel>
            </div>

            <button type="submit"
                    class="button w-full mt-6"
                    :disabled="form.processing">
                S'inscrire
            </button>

            <div class="mt-6 text-center">
                <span class="text-gray-600 dark:text-gray-300">Déjà un compte ?</span>
                <Link :href="route('login')" class="ml-1 font-medium text-emerald-800 dark:text-emerald-200 hover:text-amber-700">
                    Se connecter
                </Link>
            </div>
        </form>
    </AuthenticationCard>
</template>
