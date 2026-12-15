<script setup lang="ts">
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import OtpInput from '@/components/ui/OtpInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';

defineProps<{ phone: string | null; smsAvailable: boolean }>();
const form = useForm({ code: '' });
const resend = useForm({});
</script>

<template>
    <AuthLayout title="Vérifiez votre téléphone" :description="`Saisissez le code envoyé par SMS au ${phone}.`">
        <Alert v-if="!smsAvailable" tone="warning" class="mb-5">
            L'envoi de SMS n'est pas encore disponible sur cette installation. Vous pourrez vérifier votre numéro plus tard depuis votre profil.
        </Alert>
        <form class="flex flex-col gap-5" novalidate data-testid="verify-phone-form" @submit.prevent="form.post('/telephone/verification')">
            <div>
                <OtpInput v-model="form.code" :invalid="!!form.errors.code" />
                <p v-if="form.errors.code" class="mt-2 text-center text-xs font-medium text-destructive" role="alert">{{ form.errors.code }}</p>
            </div>
            <Button type="submit" size="lg" :disabled="form.processing || !smsAvailable" data-testid="verify-phone-submit">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Vérifier
            </Button>
            <Button
                type="button"
                variant="ghost"
                :disabled="resend.processing || !smsAvailable"
                @click="resend.post('/telephone/verification/renvoyer')"
                >Renvoyer un code</Button
            >
        </form>
        <template #footer><Link href="/espace" class="font-medium text-primary hover:underline">Plus tard</Link></template>
    </AuthLayout>
</template>
