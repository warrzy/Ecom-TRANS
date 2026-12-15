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
import type { Country, PhoneCountry } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';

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

const countryOptions = props.countries.map((c) => ({ value: c.code, label: c.label }));

function submit(): void {
    form.post('/inscription/compagnie');
}
</script>

<template>
    <AuthLayout
        title="Inscrire ma compagnie"
        description="Votre demande est examinée par ECOM TOUCH avant l'ouverture de votre espace compagnie."
        wide
    >
        <Alert tone="info" class="mb-6"
            >Après validation, vous serez propriétaire de l'espace et pourrez inviter vos employés. La double authentification sera exigée.</Alert
        >
        <form class="grid gap-5 sm:grid-cols-2" novalidate data-testid="register-company-form" @submit.prevent="submit">
            <fieldset class="contents">
                <legend class="text-sm font-semibold sm:col-span-2">La compagnie</legend>
                <FormField v-slot="{ id, describedBy, invalid }" label="Nom commercial" :error="form.errors.company_name" required>
                    <Input
                        :id="id"
                        v-model="form.company_name"
                        autocomplete="organization"
                        class="h-11"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" label="Raison sociale" :error="form.errors.legal_name">
                    <Input :id="id" v-model="form.legal_name" class="h-11" :aria-describedby="describedBy" :aria-invalid="invalid || undefined" />
                </FormField>
                <FormField v-slot="{ id }" label="Pays du siège" :error="form.errors.country_code" required>
                    <NativeSelect :id="id" v-model="form.country_code" label="Pays du siège" :options="countryOptions" class="[&_select]:h-11" />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" label="Ville" :error="form.errors.city" required>
                    <Input
                        :id="id"
                        v-model="form.city"
                        autocomplete="address-level2"
                        class="h-11"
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
                        class="h-11"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" label="Message (facultatif)" :error="form.errors.message">
                    <Input :id="id" v-model="form.message" class="h-11" :aria-describedby="describedBy" :aria-invalid="invalid || undefined" />
                </FormField>
            </fieldset>
            <fieldset class="contents">
                <legend class="mt-2 text-sm font-semibold sm:col-span-2">Le responsable</legend>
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
                <FormField v-slot="{ id, describedBy, invalid }" label="E-mail professionnel" :error="form.errors.email" required>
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
            </fieldset>
            <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />
            <div class="sm:col-span-2">
                <Checkbox v-model="form.terms">J'accepte les conditions d'utilisation et la politique de confidentialité d'ECOM TRANS.</Checkbox>
                <p v-if="form.errors.terms" class="mt-1 text-xs font-medium text-destructive" role="alert">{{ form.errors.terms }}</p>
            </div>
            <Button type="submit" size="lg" class="sm:col-span-2" :disabled="form.processing" data-testid="register-company-submit">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Envoyer la demande
            </Button>
        </form>
        <template #footer>Déjà un compte ? <Link href="/connexion" class="font-medium text-primary hover:underline">Se connecter</Link></template>
    </AuthLayout>
</template>
