<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle, LogIn } from '@lucide/vue';

defineProps<{ canRegister: boolean }>();

const form = useForm({ identifier: '', password: '', remember: false, website: '' });

function submit(): void {
    form.post('/connexion', { onFinish: () => form.reset('password') });
}
</script>

<template>
    <AuthLayout title="Connexion" description="Accédez à votre espace avec votre adresse e-mail ou votre numéro de téléphone.">
        <form class="flex flex-col gap-5" novalidate data-testid="login-form" @submit.prevent="submit">
            <FormField
                v-slot="{ id, describedBy, invalid }"
                label="E-mail ou téléphone"
                :error="form.errors.identifier"
                hint="Exemple : nom@exemple.com ou 70 12 34 56"
                required
            >
                <Input
                    :id="id"
                    v-model="form.identifier"
                    name="identifier"
                    autocomplete="username"
                    autofocus
                    class="h-11"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <FormField v-slot="{ id, describedBy, invalid }" label="Mot de passe" :error="form.errors.password" required>
                <PasswordInput
                    :id="id"
                    v-model="form.password"
                    name="password"
                    autocomplete="current-password"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <!-- Pot de miel anti-robots : invisible pour les humains -->
            <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />
            <div class="flex items-center justify-between gap-3">
                <Checkbox v-model="form.remember" name="remember">Se souvenir de moi</Checkbox>
                <Link href="/mot-de-passe/oublie" class="text-sm font-medium text-primary hover:underline">Mot de passe oublié ?</Link>
            </div>
            <Button type="submit" size="lg" :disabled="form.processing" data-testid="login-submit">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                <LogIn v-else aria-hidden="true" />
                Se connecter
            </Button>
        </form>
        <template v-if="canRegister" #footer>
            Pas encore de compte ?
            <Link href="/inscription" class="font-medium text-primary hover:underline">Créer un compte voyageur</Link>
            <span class="mx-1">·</span>
            <Link href="/inscription/compagnie" class="font-medium text-primary hover:underline">Inscrire ma compagnie</Link>
        </template>
    </AuthLayout>
</template>
