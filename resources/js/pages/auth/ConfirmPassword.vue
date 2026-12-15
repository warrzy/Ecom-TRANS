<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import FormField from '@/components/ui/FormField.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';

const form = useForm({ password: '' });
</script>

<template>
    <AuthLayout title="Confirmez votre identité" description="Pour cette action sensible, saisissez à nouveau votre mot de passe.">
        <form class="flex flex-col gap-5" novalidate @submit.prevent="form.post('/confirmer-mot-de-passe', { onFinish: () => form.reset() })">
            <FormField v-slot="{ id, describedBy, invalid }" label="Mot de passe" :error="form.errors.password" required>
                <PasswordInput
                    :id="id"
                    v-model="form.password"
                    autocomplete="current-password"
                    autofocus
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <Button type="submit" size="lg" :disabled="form.processing" data-testid="confirm-password-submit">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Confirmer
            </Button>
        </form>
    </AuthLayout>
</template>
