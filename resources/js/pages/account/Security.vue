<script setup lang="ts">
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import CardDescription from '@/components/ui/CardDescription.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import CardTitle from '@/components/ui/CardTitle.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import FormField from '@/components/ui/FormField.vue';
import OtpInput from '@/components/ui/OtpInput.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { Copy, KeyRound, LoaderCircle, ShieldCheck, ShieldOff } from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { ref } from 'vue';
import { toast } from 'vue-sonner';

const props = defineProps<{
    twoFactor: {
        enabled: boolean;
        pending: boolean;
        required: boolean;
        qr_image: string | null;
        secret: string | null;
        recovery_codes_remaining: number;
        confirmed_at: string | null;
    };
    recoveryCodes: string[] | null;
    warning: string | null;
}>();

const password = useForm({ current_password: '', password: '', password_confirmation: '' });
const confirm = useForm({ code: '' });
const enabling = ref(false);
const confirmDisable = ref(false);
const { copy } = useClipboard({ legacy: true });

function updatePassword(): void {
    password.put('/compte/securite/mot-de-passe', {
        preserveScroll: true,
        onSuccess: () => password.reset(),
        onError: () => password.reset('password', 'password_confirmation'),
    });
}

function enable(): void {
    enabling.value = true;
    router.post('/compte/securite/double-authentification', {}, { preserveScroll: true, onFinish: () => (enabling.value = false) });
}

function copyCodes(): void {
    void copy((props.recoveryCodes ?? []).join('\n'));
    toast.success('Codes copiés.');
}
</script>

<template>
    <AppLayout title="Sécurité" :breadcrumbs="[{ title: 'Mon espace', href: '/espace' }, { title: 'Sécurité' }]">
        <div class="mx-auto flex max-w-3xl flex-col gap-6">
            <h1 class="text-2xl font-bold tracking-tight">Sécurité du compte</h1>

            <Card data-testid="two-factor-card">
                <CardHeader>
                    <div>
                        <CardTitle class="flex items-center gap-2">
                            Double authentification
                            <Badge v-if="twoFactor.enabled">Activée</Badge>
                            <Badge v-else-if="twoFactor.required" variant="warning">Obligatoire</Badge>
                            <Badge v-else variant="secondary">Désactivée</Badge>
                        </CardTitle>
                        <CardDescription
                            >Un code à 6 chiffres généré par une application (Google Authenticator, Microsoft Authenticator, 2FAS…) vous sera demandé
                            à chaque connexion.</CardDescription
                        >
                    </div>
                </CardHeader>
                <CardContent class="flex flex-col gap-5">
                    <Alert v-if="recoveryCodes?.length" tone="warning" data-sensitive data-testid="recovery-codes">
                        <p class="font-medium">Conservez ces codes de récupération en lieu sûr.</p>
                        <p class="mt-1 text-xs">
                            Ils permettent de vous connecter sans votre téléphone. Chacun ne fonctionne qu'une fois et ils ne seront plus affichés.
                        </p>
                        <ul class="mt-3 grid grid-cols-2 gap-1.5 font-mono text-sm">
                            <li v-for="code in recoveryCodes" :key="code" class="rounded bg-card px-2 py-1">{{ code }}</li>
                        </ul>
                        <Button variant="outline" size="sm" class="mt-3" @click="copyCodes"><Copy aria-hidden="true" />Copier</Button>
                    </Alert>

                    <template v-if="twoFactor.pending">
                        <ol class="flex flex-col gap-4 text-sm">
                            <li>1. Scannez ce QR code avec votre application d'authentification.</li>
                        </ol>
                        <div class="flex flex-col items-center gap-3 sm:flex-row sm:items-start">
                            <img
                                v-if="twoFactor.qr_image"
                                :src="twoFactor.qr_image"
                                alt="QR code de configuration de la double authentification"
                                class="size-48 rounded-lg bg-white p-3"
                                data-sensitive
                                data-testid="two-factor-qr"
                            />
                            <div class="text-sm">
                                <p class="text-muted-foreground">Ou saisissez cette clé manuellement :</p>
                                <code
                                    class="mt-1 block rounded bg-muted px-2 py-1 font-mono text-xs break-all"
                                    data-sensitive
                                    data-testid="two-factor-secret"
                                    >{{ twoFactor.secret }}</code
                                >
                            </div>
                        </div>
                        <form
                            class="flex flex-col gap-3"
                            novalidate
                            data-testid="two-factor-confirm-form"
                            @submit.prevent="confirm.post('/compte/securite/double-authentification/confirmer', { preserveScroll: true })"
                        >
                            <p class="text-sm">2. Saisissez le code affiché par l'application pour confirmer l'activation.</p>
                            <OtpInput v-model="confirm.code" :invalid="!!confirm.errors.code" />
                            <p v-if="confirm.errors.code" class="text-center text-xs font-medium text-destructive" role="alert">
                                {{ confirm.errors.code }}
                            </p>
                            <Button type="submit" :disabled="confirm.processing" class="self-center" data-testid="two-factor-confirm">
                                <LoaderCircle v-if="confirm.processing" class="animate-spin" aria-hidden="true" />
                                Confirmer l'activation
                            </Button>
                        </form>
                    </template>

                    <div v-else-if="!twoFactor.enabled">
                        <Button :disabled="enabling" data-testid="two-factor-enable" @click="enable">
                            <ShieldCheck aria-hidden="true" />
                            Activer la double authentification
                        </Button>
                    </div>

                    <div v-else class="flex flex-wrap items-center gap-2">
                        <p class="w-full text-sm text-muted-foreground">
                            {{ twoFactor.recovery_codes_remaining }} code(s) de récupération restant(s).
                        </p>
                        <Button
                            variant="outline"
                            data-testid="recovery-regenerate"
                            @click="router.post('/compte/securite/codes-de-recuperation', {}, { preserveScroll: true })"
                        >
                            <KeyRound aria-hidden="true" />
                            Régénérer les codes
                        </Button>
                        <Button
                            v-if="!twoFactor.required"
                            variant="ghost"
                            class="text-destructive"
                            data-testid="two-factor-disable"
                            @click="confirmDisable = true"
                        >
                            <ShieldOff aria-hidden="true" />
                            Désactiver
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <div>
                        <CardTitle>Mot de passe</CardTitle>
                        <CardDescription>Après modification, vos autres appareils sont déconnectés.</CardDescription>
                    </div>
                </CardHeader>
                <CardContent>
                    <form class="grid gap-5 sm:grid-cols-2" novalidate data-testid="password-form" @submit.prevent="updatePassword">
                        <FormField
                            v-slot="{ id, describedBy, invalid }"
                            label="Mot de passe actuel"
                            :error="password.errors.current_password"
                            class="sm:col-span-2"
                            required
                        >
                            <PasswordInput
                                :id="id"
                                v-model="password.current_password"
                                autocomplete="current-password"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                            />
                        </FormField>
                        <FormField v-slot="{ id, describedBy, invalid }" label="Nouveau mot de passe" :error="password.errors.password" required>
                            <PasswordInput
                                :id="id"
                                v-model="password.password"
                                autocomplete="new-password"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                            />
                        </FormField>
                        <FormField v-slot="{ id, describedBy, invalid }" label="Confirmation" :error="password.errors.password_confirmation" required>
                            <PasswordInput
                                :id="id"
                                v-model="password.password_confirmation"
                                autocomplete="new-password"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                            />
                        </FormField>
                        <PasswordStrengthMeter :password="password.password" class="sm:col-span-2" />
                        <div class="sm:col-span-2">
                            <Button type="submit" :disabled="password.processing" data-testid="password-submit">
                                <LoaderCircle v-if="password.processing" class="animate-spin" aria-hidden="true" />
                                Modifier le mot de passe
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>

        <ConfirmDialog
            v-model:open="confirmDisable"
            title="Désactiver la double authentification ?"
            description="Votre compte ne sera plus protégé que par votre mot de passe. Votre mot de passe vous sera demandé."
            confirm-label="Désactiver"
            destructive
            @confirm="router.delete('/compte/securite/double-authentification', { preserveScroll: true })"
        />
    </AppLayout>
</template>
