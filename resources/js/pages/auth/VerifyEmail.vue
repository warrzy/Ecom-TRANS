<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle, MailCheck } from '@lucide/vue';

defineProps<{ email: string | null }>();
const form = useForm({});
</script>

<template>
    <AuthLayout title="Confirmez votre adresse e-mail" description="Un lien de confirmation vous a été envoyé. Il expire dans 60 minutes.">
        <div class="flex flex-col items-center gap-4 rounded-xl border bg-card p-6 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-primary/10 text-primary"
                ><MailCheck class="size-6" aria-hidden="true"
            /></span>
            <p class="text-sm">
                Lien envoyé à <strong>{{ email }}</strong>.
            </p>
            <p class="text-xs text-muted-foreground">Pensez à vérifier vos courriers indésirables.</p>
            <Button variant="outline" :disabled="form.processing" @click="form.post('/email/verification/renvoyer')">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Renvoyer le lien
            </Button>
        </div>
        <template #footer><Link href="/espace" class="font-medium text-primary hover:underline">Continuer vers mon espace</Link></template>
    </AuthLayout>
</template>
