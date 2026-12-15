<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import OtpInput from '@/components/ui/OtpInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { KeyRound, LoaderCircle, Smartphone } from '@lucide/vue';
import { ref } from 'vue';

const useRecovery = ref(false);
const form = useForm({ code: '', recovery_code: '' });

function submit(): void {
    form.transform((data) => (useRecovery.value ? { recovery_code: data.recovery_code } : { code: data.code })).post('/double-authentification', {
        onError: () => form.reset('code'),
    });
}

function toggle(): void {
    useRecovery.value = !useRecovery.value;
    form.clearErrors();
    form.reset();
}
</script>

<template>
    <AuthLayout
        title="Double authentification"
        :description="
            useRecovery
                ? 'Saisissez l\'un de vos codes de récupération. Chaque code ne fonctionne qu\'une fois.'
                : 'Ouvrez votre application d\'authentification et saisissez le code à 6 chiffres.'
        "
    >
        <form class="flex flex-col gap-5" novalidate data-testid="two-factor-form" @submit.prevent="submit">
            <div v-if="!useRecovery">
                <OtpInput v-model="form.code" :invalid="!!form.errors.code" label="Code d'authentification" @complete="submit" />
                <p v-if="form.errors.code" class="mt-2 text-center text-xs font-medium text-destructive" role="alert">{{ form.errors.code }}</p>
            </div>
            <FormField v-else v-slot="{ id, describedBy, invalid }" label="Code de récupération" :error="form.errors.recovery_code" required>
                <Input
                    :id="id"
                    v-model="form.recovery_code"
                    autocomplete="one-time-code"
                    placeholder="XXXXX-XXXXX"
                    class="h-11 font-mono uppercase"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <Button type="submit" size="lg" :disabled="form.processing" data-testid="two-factor-submit">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Vérifier
            </Button>
            <Button type="button" variant="ghost" @click="toggle">
                <component :is="useRecovery ? Smartphone : KeyRound" aria-hidden="true" />
                {{ useRecovery ? "Utiliser l'application d'authentification" : 'Utiliser un code de récupération' }}
            </Button>
        </form>
    </AuthLayout>
</template>
