<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import FormField from '@/components/ui/FormField.vue';
import OtpInput from '@/components/ui/OtpInput.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';

const props = defineProps<{ phone: string }>();
const form = useForm({ phone: props.phone, code: '', password: '', password_confirmation: '' });

function submit(): void {
    form.post('/mot-de-passe/reinitialiser', { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <AuthLayout
        title="Code de réinitialisation"
        description="Saisissez le code reçu par SMS puis votre nouveau mot de passe. Le code expire après 10 minutes."
    >
        <form class="flex flex-col gap-5" novalidate data-testid="reset-code-form" @submit.prevent="submit">
            <div>
                <p class="mb-2 text-sm font-medium">Code reçu par SMS</p>
                <OtpInput v-model="form.code" :invalid="!!form.errors.code" />
                <p v-if="form.errors.code" class="mt-2 text-center text-xs font-medium text-destructive" role="alert">{{ form.errors.code }}</p>
            </div>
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
            <Button type="submit" size="lg" :disabled="form.processing" data-testid="reset-code-submit">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Réinitialiser
            </Button>
        </form>
        <template #footer
            ><Link href="/mot-de-passe/oublie" class="font-medium text-primary hover:underline">Demander un nouveau code</Link></template
        >
    </AuthLayout>
</template>
