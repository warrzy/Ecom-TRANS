<script setup lang="ts">
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { formatDate } from '@/lib/format';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Building2, LoaderCircle } from '@lucide/vue';

interface Invitation {
    company: string;
    role: string;
    email: string | null;
    phone: string | null;
    first_name: string | null;
    last_name: string | null;
    expires_at: string;
}

const props = defineProps<{
    token: string;
    state: string;
    message: string | null;
    invitation: Invitation | null;
    viewer: { name: string; matches: boolean } | null;
}>();

const join = useForm({});
function joinCompany(): void {
    join.post(`/invitations/${props.token}/rejoindre`);
}

const form = useForm({
    first_name: props.invitation?.first_name ?? '',
    last_name: props.invitation?.last_name ?? '',
    password: '',
    password_confirmation: '',
    terms: false,
});

const page = usePage();
const tokenError = computed(() => (page.props.errors as Record<string, string | undefined>).token);

function submit(): void {
    form.post(`/invitations/${props.token}`);
}
</script>

<template>
    <AuthLayout
        :title="invitation ? `Rejoindre ${invitation.company}` : 'Invitation'"
        description="Activez votre compte en choisissant votre mot de passe."
    >
        <Alert v-if="!invitation" tone="error" data-testid="invitation-invalid">{{ message }}</Alert>
        <template v-else>
            <div class="mb-6 flex items-center gap-3 rounded-xl border bg-card p-4">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    ><Building2 class="size-5" aria-hidden="true"
                /></span>
                <div class="min-w-0 text-sm">
                    <p class="font-medium">{{ invitation.company }} · {{ invitation.role }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ invitation.email ?? invitation.phone }} · expire le
                        {{ formatDate(invitation.expires_at, { day: 'numeric', month: 'long' }) }}
                    </p>
                </div>
            </div>
            <Alert v-if="tokenError" tone="error" class="mb-5" data-testid="invitation-error">{{ tokenError }}</Alert>
            <div v-if="viewer" class="space-y-4" data-testid="invitation-join">
                <template v-if="viewer.matches">
                    <p class="text-sm text-muted-foreground">
                        Vous êtes connecté en tant que <strong class="text-foreground">{{ viewer.name }}</strong>. Rejoignez
                        {{ invitation.company }} avec ce compte : vos autres compagnies restent accessibles depuis le sélecteur.
                    </p>
                    <Button size="lg" class="w-full" :disabled="join.processing" data-testid="invitation-join-submit" @click="joinCompany">
                        <LoaderCircle v-if="join.processing" class="animate-spin" aria-hidden="true" />
                        Rejoindre {{ invitation.company }}
                    </Button>
                </template>
                <Alert v-else tone="warning">
                    Cette invitation est destinée à un autre compte que celui de {{ viewer.name }}. Déconnectez-vous, puis rouvrez le lien.
                </Alert>
            </div>
            <form v-else class="grid gap-5 sm:grid-cols-2" novalidate data-testid="invitation-form" @submit.prevent="submit">
                <FormField v-slot="{ id, describedBy, invalid }" label="Prénom" :error="form.errors.first_name" required>
                    <Input
                        :id="id"
                        v-model="form.first_name"
                        autocomplete="given-name"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" label="Nom" :error="form.errors.last_name" required>
                    <Input
                        :id="id"
                        v-model="form.last_name"
                        autocomplete="family-name"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" label="Mot de passe" :error="form.errors.password" class="sm:col-span-2" required>
                    <PasswordInput
                        :id="id"
                        v-model="form.password"
                        autocomplete="new-password"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
                <PasswordStrengthMeter :password="form.password" class="sm:col-span-2" />
                <FormField
                    v-slot="{ id, describedBy, invalid }"
                    label="Confirmation"
                    :error="form.errors.password_confirmation"
                    class="sm:col-span-2"
                    required
                >
                    <PasswordInput
                        :id="id"
                        v-model="form.password_confirmation"
                        autocomplete="new-password"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
                <div class="sm:col-span-2">
                    <Checkbox v-model="form.terms">J'accepte les conditions d'utilisation de TRANSPRO.</Checkbox>
                    <p v-if="form.errors.terms" class="mt-1 text-xs font-medium text-destructive" role="alert">{{ form.errors.terms }}</p>
                </div>
                <Button type="submit" size="lg" class="sm:col-span-2" :disabled="form.processing" data-testid="invitation-submit">
                    <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                    Activer mon compte
                </Button>
            </form>
        </template>
        <template #footer>
            <Link v-if="viewer" href="/deconnexion" method="post" as="button" class="font-medium text-primary hover:underline">Se déconnecter</Link>
            <Link v-else href="/connexion" class="font-medium text-primary hover:underline">J'ai déjà un compte</Link>
        </template>
    </AuthLayout>
</template>
