<script setup lang="ts">
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Link } from '@inertiajs/vue3';
import { ShieldAlert } from '@lucide/vue';
</script>

<template>
    <AuthLayout title="Compte suspendu" description="L'accès à ce compte a été suspendu.">
        <div
            class="flex flex-col items-center gap-4 rounded-xl border border-destructive/30 bg-destructive/5 p-6 text-center"
            data-testid="account-suspended"
        >
            <span class="flex size-12 items-center justify-center rounded-full bg-destructive/10 text-destructive"
                ><ShieldAlert class="size-6" aria-hidden="true"
            /></span>
            <p class="text-sm">
                Toutes les sessions ont été fermées. Si vous pensez qu'il s'agit d'une erreur, contactez votre compagnie ou le support ECOM TOUCH.
            </p>
        </div>
        <template #footer><Link href="/" class="font-medium text-primary hover:underline">Retour à l'accueil</Link></template>
    </AuthLayout>
</template>
