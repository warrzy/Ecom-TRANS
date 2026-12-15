<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';

const form = useForm({ identifier: '', website: '' });
</script>

<template>
    <AuthLayout
        title="Mot de passe oublié"
        description="Indiquez votre e-mail (vous recevrez un lien) ou votre téléphone (vous recevrez un code par SMS)."
    >
        <form class="flex flex-col gap-5" novalidate @submit.prevent="form.post('/mot-de-passe/oublie')">
            <FormField v-slot="{ id, describedBy, invalid }" label="E-mail ou téléphone" :error="form.errors.identifier" required>
                <Input
                    :id="id"
                    v-model="form.identifier"
                    autocomplete="username"
                    autofocus
                    class="h-11"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />
            <Button type="submit" size="lg" :disabled="form.processing" data-testid="forgot-submit">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Recevoir les instructions
            </Button>
        </form>
        <template #footer><Link href="/connexion" class="font-medium text-primary hover:underline">Retour à la connexion</Link></template>
    </AuthLayout>
</template>
