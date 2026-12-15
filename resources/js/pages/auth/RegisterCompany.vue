<script setup lang="ts">
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';
import PhoneInput from '@/components/ui/PhoneInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { cn } from '@/lib/utils';
import type { Country, PhoneCountry } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Building2, Check, LoaderCircle, ShieldCheck, UserRound } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';

const props = defineProps<{ countries: Country[]; phoneCountries: PhoneCountry[] }>();

const form = useForm({
    company_name: '',
    legal_name: '',
    country_code: 'BF',
    city: '',
    fleet_size: '',
    message: '',
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    phone_country: 'BF',
    password: '',
    password_confirmation: '',
    terms: false,
    website: '',
});

type Key = keyof ReturnType<typeof form.data>;

const steps: { id: number; title: string; icon: typeof Building2; fields: Key[]; required: Key[] }[] = [
    {
        id: 1,
        title: 'Compagnie',
        icon: Building2,
        fields: ['company_name', 'legal_name', 'country_code', 'city', 'fleet_size', 'message'],
        required: ['company_name', 'city'],
    },
    {
        id: 2,
        title: 'Responsable',
        icon: UserRound,
        fields: ['first_name', 'last_name', 'email', 'phone'],
        required: ['first_name', 'last_name', 'email', 'phone'],
    },
    {
        id: 3,
        title: 'Sécurité',
        icon: ShieldCheck,
        fields: ['password', 'password_confirmation', 'terms'],
        required: ['password', 'password_confirmation'],
    },
];

const step = ref(1);
const stepHeading = ref<HTMLElement | null>(null);
const current = computed(() => steps[step.value - 1]!);
const countryOptions = props.countries.map((c) => ({ value: c.code, label: c.label }));
const countryLabel = computed(() => props.countries.find((c) => c.code === form.country_code)?.label ?? form.country_code);

function value(field: Key): unknown {
    return form.data()[field];
}

/** Contrôle minimal côté client avant de changer d'étape ; la validation complète reste serveur. */
function validateStep(): boolean {
    form.clearErrors(...current.value.fields);
    let ok = true;
    for (const field of current.value.required) {
        if (String(value(field) ?? '').trim() === '') {
            form.setError(field, 'Ce champ est obligatoire.');
            ok = false;
        }
    }
    if (step.value === 2 && form.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) {
        form.setError('email', 'Adresse e-mail invalide.');
        ok = false;
    }
    return ok;
}

async function goTo(target: number): Promise<void> {
    step.value = target;
    await nextTick();
    stepHeading.value?.focus();
}

function next(): void {
    if (validateStep()) void goTo(step.value + 1);
}

function submit(): void {
    form.post('/inscription/compagnie', {
        onError: (errors) => {
            // Revient à la première étape contenant une erreur serveur.
            const failing = steps.find((s) => s.fields.some((f) => f in errors));
            if (failing) void goTo(failing.id);
        },
    });
}
</script>

<template>
    <AuthLayout
        title="Inscrire ma compagnie"
        description="Trois étapes. Votre demande est examinée par ECOM TOUCH avant l'ouverture de votre espace."
        wide
    >
        <ol class="mb-6 grid grid-cols-3 gap-2" aria-label="Étapes de l'inscription" data-testid="company-steps">
            <li v-for="s in steps" :key="s.id">
                <button
                    type="button"
                    :disabled="s.id > step"
                    :aria-current="s.id === step ? 'step' : undefined"
                    :class="
                        cn(
                            'flex w-full flex-col items-start gap-1 rounded-lg border-t-4 px-1 pt-2 text-left text-xs transition-colors disabled:cursor-default',
                            s.id < step
                                ? 'border-primary text-primary'
                                : s.id === step
                                  ? 'border-highlight text-foreground'
                                  : 'border-muted text-muted-foreground',
                        )
                    "
                    @click="s.id < step && goTo(s.id)"
                >
                    <span class="flex items-center gap-1.5 font-semibold">
                        <Check v-if="s.id < step" class="size-3.5" aria-hidden="true" />
                        <component :is="s.icon" v-else class="size-3.5" aria-hidden="true" />
                        <span class="hidden sm:inline">Étape {{ s.id }} · </span>{{ s.title }}
                    </span>
                </button>
            </li>
        </ol>

        <h2 ref="stepHeading" tabindex="-1" class="mb-4 text-base font-semibold outline-none" data-testid="company-step-title">
            {{
                current.title === 'Compagnie'
                    ? 'Votre compagnie'
                    : current.title === 'Responsable'
                      ? 'Le responsable du compte'
                      : 'Sécurité et validation'
            }}
        </h2>

        <form novalidate data-testid="register-company-form" @submit.prevent="step < 3 ? next() : submit()">
            <div v-show="step === 1" class="grid gap-5 sm:grid-cols-2">
                <FormField v-slot="{ id, describedBy, invalid }" label="Nom commercial" :error="form.errors.company_name" required>
                    <Input
                        :id="id"
                        v-model="form.company_name"
                        autocomplete="organization"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" label="Raison sociale" :error="form.errors.legal_name">
                    <Input :id="id" v-model="form.legal_name" :aria-describedby="describedBy" :aria-invalid="invalid || undefined" />
                </FormField>
                <FormField v-slot="{ id }" label="Pays du siège" :error="form.errors.country_code" required>
                    <NativeSelect :id="id" v-model="form.country_code" label="Pays du siège" :options="countryOptions" />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" label="Ville" :error="form.errors.city" required>
                    <Input
                        :id="id"
                        v-model="form.city"
                        autocomplete="address-level2"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" label="Nombre de véhicules" :error="form.errors.fleet_size">
                    <Input
                        :id="id"
                        v-model="form.fleet_size"
                        type="number"
                        min="1"
                        inputmode="numeric"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" label="Message (facultatif)" :error="form.errors.message">
                    <Input :id="id" v-model="form.message" :aria-describedby="describedBy" :aria-invalid="invalid || undefined" />
                </FormField>
            </div>

            <div v-show="step === 2" class="grid gap-5 sm:grid-cols-2">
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
                <FormField v-slot="{ id, describedBy, invalid }" label="E-mail professionnel" :error="form.errors.email" required>
                    <Input
                        :id="id"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" label="Téléphone" :error="form.errors.phone" required>
                    <PhoneInput
                        :id="id"
                        v-model="form.phone"
                        v-model:country="form.phone_country"
                        :countries="phoneCountries"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
            </div>

            <div v-show="step === 3" class="flex flex-col gap-5">
                <dl class="grid gap-x-6 gap-y-2 rounded-lg border bg-muted/30 p-4 text-sm sm:grid-cols-2" data-testid="company-summary">
                    <div>
                        <dt class="text-xs text-muted-foreground">Compagnie</dt>
                        <dd class="font-medium">{{ form.company_name }} · {{ form.city }}, {{ countryLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Responsable</dt>
                        <dd class="font-medium">{{ form.first_name }} {{ form.last_name }} · {{ form.email }}</dd>
                    </div>
                </dl>
                <div class="grid gap-5 sm:grid-cols-2">
                    <FormField v-slot="{ id, describedBy, invalid }" label="Mot de passe" :error="form.errors.password" required>
                        <PasswordInput
                            :id="id"
                            v-model="form.password"
                            autocomplete="new-password"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid || undefined"
                        />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" label="Confirmation" :error="form.errors.password_confirmation" required>
                        <PasswordInput
                            :id="id"
                            v-model="form.password_confirmation"
                            autocomplete="new-password"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid || undefined"
                        />
                    </FormField>
                </div>
                <PasswordStrengthMeter :password="form.password" />
                <Alert tone="info"
                    >Après validation, vous serez propriétaire de l'espace et pourrez inviter vos collaborateurs. La double authentification sera
                    exigée.</Alert
                >
                <div>
                    <Checkbox v-model="form.terms">J'accepte les conditions d'utilisation et la politique de confidentialité de TRANSPRO.</Checkbox>
                    <p v-if="form.errors.terms" class="mt-1 text-xs font-medium text-destructive" role="alert">{{ form.errors.terms }}</p>
                </div>
            </div>

            <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />

            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                <Button v-if="step > 1" type="button" variant="outline" size="lg" data-testid="company-step-back" @click="goTo(step - 1)">
                    <ArrowLeft aria-hidden="true" />
                    Retour
                </Button>
                <span v-else class="hidden sm:block" />
                <Button v-if="step < 3" type="submit" size="lg" data-testid="company-step-next">
                    Continuer
                    <ArrowRight aria-hidden="true" />
                </Button>
                <Button v-else type="submit" size="lg" :disabled="form.processing" data-testid="register-company-submit">
                    <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                    Envoyer la demande
                </Button>
            </div>
        </form>
        <template #footer>Déjà un compte ? <Link href="/connexion" class="font-medium text-primary hover:underline">Se connecter</Link></template>
    </AuthLayout>
</template>
