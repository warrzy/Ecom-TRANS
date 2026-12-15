<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';
import PhoneInput from '@/components/ui/PhoneInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import type { Country, PhoneCountry } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';

const props = defineProps<{ countries: Country[]; phoneCountries: PhoneCountry[] }>();

const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    phone_country: 'BF',
    country_code: 'BF',
    password: '',
    password_confirmation: '',
    terms: false,
    website: '',
});

const countryOptions = props.countries.map((c) => ({ value: c.code, label: c.label }));

function submit(): void {
    form.post('/inscription');
}
</script>

<template>
    <AuthLayout title="Créer un compte voyageur" description="Réservez vos trajets, suivez vos colis et retrouvez vos billets." wide>
        <form class="grid gap-5 sm:grid-cols-2" novalidate data-testid="register-form" @submit.prevent="submit">
            <FormField v-slot="{ id, describedBy, invalid }" label="Prénom" :error="form.errors.first_name" required>
                <Input
                    :id="id"
                    v-model="form.first_name"
                    autocomplete="given-name"
                    class="h-11"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <FormField v-slot="{ id, describedBy, invalid }" label="Nom" :error="form.errors.last_name" required>
                <Input
                    :id="id"
                    v-model="form.last_name"
                    autocomplete="family-name"
                    class="h-11"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <FormField
                v-slot="{ id, describedBy, invalid }"
                label="Adresse e-mail"
                :error="form.errors.email"
                hint="E-mail ou téléphone : au moins l'un des deux."
            >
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
            <FormField v-slot="{ id, describedBy, invalid }" label="Téléphone" :error="form.errors.phone">
                <PhoneInput
                    :id="id"
                    v-model="form.phone"
                    v-model:country="form.phone_country"
                    :countries="phoneCountries"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <FormField v-slot="{ id }" label="Pays de résidence" :error="form.errors.country_code" class="sm:col-span-2" required>
                <NativeSelect :id="id" v-model="form.country_code" label="Pays de résidence" :options="countryOptions" class="[&_select]:h-11" />
            </FormField>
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
            <PasswordStrengthMeter :password="form.password" class="sm:col-span-2" />
            <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />
            <div class="sm:col-span-2">
                <Checkbox v-model="form.terms" name="terms"
                    >J'accepte les conditions d'utilisation et la politique de confidentialité d'ECOM TRANS.</Checkbox
                >
                <p v-if="form.errors.terms" class="mt-1 text-xs font-medium text-destructive" role="alert">{{ form.errors.terms }}</p>
            </div>
            <Button type="submit" size="lg" class="sm:col-span-2" :disabled="form.processing" data-testid="register-submit">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Créer mon compte
            </Button>
        </form>
        <template #footer>
            Déjà inscrit ? <Link href="/connexion" class="font-medium text-primary hover:underline">Se connecter</Link>
            <span class="mx-1">·</span>
            Vous êtes une compagnie ? <Link href="/inscription/compagnie" class="font-medium text-primary hover:underline">Demander un accès</Link>
        </template>
    </AuthLayout>
</template>
