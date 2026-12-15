<script setup lang="ts">
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import CardDescription from '@/components/ui/CardDescription.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import CardTitle from '@/components/ui/CardTitle.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatRelative } from '@/lib/format';
import { Head, router, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Send } from '@lucide/vue';

const props = defineProps<{
    config: {
        mailer: string;
        host: string | null;
        port: number | null;
        scheme: string | null;
        username: string | null;
        passwordSet: boolean;
        fromAddress: string | null;
        fromName: string | null;
        source: 'platform' | 'environment';
        sandbox: string | null;
        isHostinger: boolean;
    };
    marketing: { configured: boolean };
    logs: { id: string; template: string; recipient: string; subject: string | null; status: string; error: string | null; created_at: string }[];
    stats: Record<string, number>;
}>();

const form = useForm({
    host: props.config.host ?? 'smtp.hostinger.com',
    port: String(props.config.port ?? 465),
    scheme: props.config.scheme ?? 'smtps',
    username: props.config.username ?? '',
    password: '',
    from_address: props.config.fromAddress ?? '',
    from_name: props.config.fromName ?? 'TRANSPRO',
});
const standardPorts = [
    { value: '465', label: '465 — SSL/TLS (Hostinger)' },
    { value: '587', label: '587 — STARTTLS' },
    { value: '2525', label: '2525' },
    { value: '25', label: '25' },
];
// Port actuel hors liste (ex. Mailpit 1025 en développement) : affiché, mais à remplacer pour enregistrer.
const portOptions =
    props.config.port !== null && !standardPorts.some((o) => o.value === String(props.config.port))
        ? [{ value: String(props.config.port), label: `${props.config.port} — actuel (environnement)` }, ...standardPorts]
        : standardPorts;
const schemeOptions = [
    { value: 'smtps', label: 'smtps (SSL implicite)' },
    { value: 'smtp', label: 'smtp (STARTTLS)' },
];
const statusVariant: Record<string, 'default' | 'warning' | 'destructive' | 'secondary'> = {
    sent: 'default',
    sending: 'warning',
    failed: 'destructive',
    suppressed: 'secondary',
};
const statusLabel: Record<string, string> = { sent: 'Envoyé', sending: 'En cours', failed: 'Échec', suppressed: 'Doublon évité' };

function save(): void {
    form.put('/super-admin/e-mails', { preserveScroll: true, onSuccess: () => form.reset('password') });
}
const testing = useForm({});
function sendTest(): void {
    testing.post('/super-admin/e-mails/test', { preserveScroll: true });
}
function resetToEnv(): void {
    router.put('/super-admin/e-mails', { reset: true }, { preserveScroll: true });
}
</script>

<template>
    <Head title="E-mails" />
    <AppLayout title="E-mails" :breadcrumbs="[{ title: 'Administration ECOM TOUCH', href: '/super-admin' }, { title: 'E-mails' }]">
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">E-mails transactionnels</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Serveur SMTP (Hostinger par défaut), e-mail de test et journal des envois. Le mot de passe n’est jamais réaffiché.
                </p>
            </div>

            <Alert v-if="config.sandbox" tone="warning">Bac à sable actif : tous les e-mails sont redirigés vers {{ config.sandbox }}.</Alert>
            <Alert v-if="config.mailer !== 'smtp'" tone="info">
                Pilote actuel : « {{ config.mailer }} » (aucun envoi réel vers Internet). Un test Mailpit ou « log » ne valide pas la connexion au
                serveur Hostinger réel.
            </Alert>

            <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
                <Card>
                    <CardHeader>
                        <CardTitle>Serveur SMTP</CardTitle>
                        <CardDescription>
                            Source : {{ config.source === 'platform' ? 'réglages de la plateforme (chiffrés)' : 'variables d’environnement' }} · mot
                            de passe
                            {{ config.passwordSet ? 'défini' : 'non défini' }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form class="grid gap-4 sm:grid-cols-2" data-testid="smtp-form" novalidate @submit.prevent="save">
                            <FormField v-slot="{ id, describedBy, invalid }" label="Hôte" :error="form.errors.host" required class="sm:col-span-2">
                                <Input
                                    :id="id"
                                    v-model="form.host"
                                    autocomplete="off"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid || undefined"
                                />
                            </FormField>
                            <div class="grid gap-1.5">
                                <p class="text-sm font-medium" aria-hidden="true">Port</p>
                                <NativeSelect v-model="form.port" label="Port" :options="portOptions" />
                                <p v-if="form.errors.port" class="text-xs font-medium text-destructive" role="alert">{{ form.errors.port }}</p>
                            </div>
                            <div class="grid gap-1.5">
                                <p class="text-sm font-medium" aria-hidden="true">Chiffrement</p>
                                <NativeSelect v-model="form.scheme" label="Chiffrement" :options="schemeOptions" />
                            </div>
                            <FormField v-slot="{ id, describedBy, invalid }" label="Identifiant" :error="form.errors.username" required>
                                <Input
                                    :id="id"
                                    v-model="form.username"
                                    autocomplete="off"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid || undefined"
                                />
                            </FormField>
                            <FormField
                                v-slot="{ id, describedBy, invalid }"
                                label="Mot de passe"
                                :error="form.errors.password"
                                :hint="config.passwordSet ? 'Laisser vide pour conserver le mot de passe actuel.' : undefined"
                            >
                                <PasswordInput
                                    :id="id"
                                    v-model="form.password"
                                    autocomplete="new-password"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid || undefined"
                                />
                            </FormField>
                            <FormField v-slot="{ id, describedBy, invalid }" label="Adresse d’expédition" :error="form.errors.from_address" required>
                                <Input
                                    :id="id"
                                    v-model="form.from_address"
                                    type="email"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid || undefined"
                                />
                            </FormField>
                            <FormField v-slot="{ id, describedBy, invalid }" label="Nom d’expéditeur" :error="form.errors.from_name" required>
                                <Input :id="id" v-model="form.from_name" :aria-describedby="describedBy" :aria-invalid="invalid || undefined" />
                            </FormField>
                            <div class="flex flex-col-reverse gap-2 sm:col-span-2 sm:flex-row sm:justify-between">
                                <Button v-if="config.source === 'platform'" type="button" variant="ghost" @click="resetToEnv"
                                    >Revenir aux variables d’environnement</Button
                                >
                                <Button type="submit" class="sm:ml-auto" :disabled="form.processing" data-testid="smtp-save">Enregistrer</Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <div class="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle>E-mail de test</CardTitle>
                            <CardDescription>Envoyé à votre propre adresse avec la configuration active.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <Button class="w-full" :disabled="testing.processing" data-testid="smtp-test" @click="sendTest">
                                <LoaderCircle v-if="testing.processing" class="animate-spin" aria-hidden="true" /><Send
                                    v-else
                                    aria-hidden="true"
                                />Envoyer un e-mail de test
                            </Button>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Marketing (MailerLite)</CardTitle>
                            <CardDescription>Campagnes et lettres d’information, séparées des e-mails transactionnels.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <Badge :variant="marketing.configured ? 'default' : 'secondary'" data-testid="mailerlite-status">
                                {{ marketing.configured ? 'Clé API configurée' : 'Non configuré (MAILERLITE_API_KEY)' }}
                            </Badge>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Journal des envois</CardTitle>
                    <CardDescription>
                        Dernières 24 h : {{ stats.sent ?? 0 }} envoyé(s), {{ stats.failed ?? 0 }} échec(s), {{ stats.suppressed ?? 0 }} doublon(s)
                        évité(s). Destinataires masqués, aucun contenu conservé.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <p v-if="logs.length === 0" class="text-sm text-muted-foreground">Aucun e-mail envoyé.</p>
                    <ul v-else class="divide-y text-sm" data-testid="mail-logs">
                        <li v-for="log in logs" :key="log.id" class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2">
                            <Badge :variant="statusVariant[log.status] ?? 'secondary'">{{ statusLabel[log.status] ?? log.status }}</Badge>
                            <span class="font-mono text-xs">{{ log.template }}</span>
                            <span class="text-muted-foreground">{{ log.recipient }}</span>
                            <span class="min-w-0 flex-1 truncate">{{ log.subject }}</span>
                            <time :datetime="log.created_at" class="text-xs text-muted-foreground">{{ formatRelative(log.created_at) }}</time>
                            <p v-if="log.error" class="w-full text-xs text-destructive">{{ log.error }}</p>
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
