<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';

const props = defineProps<{ token: string; email: string }>();
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });

function submit(): void {
    form.post('/mot-de-passe/reinitialiser', { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <AuthLayout title="Nouveau mot de passe" description="Choisissez un mot de passe que vous n'utilisez sur aucun autre site.">
        <form class="flex flex-col gap-5" novalidate @submit.prevent="submit">
            <FormField v-slot="{ id, describedBy, invalid }" label="Adresse e-mail" :error="form.errors.email" required>
                <Input
                    :id="id"
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    class="h-11"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <FormField v-slot="{ id, describedBy, invalid }" label="Nouveau mot de passe" :error="form.errors.password" required>
                <PasswordInput
                    :id="id"
                    v-model="form.password"
                    autocomplete="new-password"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <PasswordStrengthMeter :password="form.password" />
            <FormField v-slot="{ id, describedBy, invalid }" label="Confirmation" :error="form.errors.password_confirmation" required>
                <PasswordInput
                    :id="id"
                    v-model="form.password_confirmation"
                    autocomplete="new-password"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <Button type="submit" size="lg" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Enregistrer le mot de passe
            </Button>
        </form>
    </AuthLayout>
</template>
