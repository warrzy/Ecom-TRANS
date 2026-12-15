<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import CardDescription from '@/components/ui/CardDescription.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import CardTitle from '@/components/ui/CardTitle.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import PhoneInput from '@/components/ui/PhoneInput.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Country, PhoneCountry } from '@/types';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Camera, LoaderCircle, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';

interface Profile {
    first_name: string;
    last_name: string;
    email: string | null;
    email_verified: boolean;
    phone: string | null;
    phone_verified: boolean;
    country_code: string | null;
    city: string | null;
    locale: string;
    timezone: string;
    avatar_url: string | null;
    preferences: { notifications: Record<'email' | 'sms' | 'whatsapp' | 'marketing', boolean>; display: { theme: string; density: string } };
}

const props = defineProps<{ profile: Profile; countries: Country[]; phoneCountries: PhoneCountry[]; timezones: string[] }>();
const page = usePage();
const initials = computed(() => page.props.auth.user?.initials ?? '');

const form = useForm({
    first_name: props.profile.first_name,
    last_name: props.profile.last_name,
    email: props.profile.email ?? '',
    phone: props.profile.phone ?? '',
    phone_country: 'BF',
    country_code: props.profile.country_code ?? '',
    city: props.profile.city ?? '',
    locale: props.profile.locale,
    timezone: props.profile.timezone,
    notifications: { ...props.profile.preferences.notifications },
    display: { ...props.profile.preferences.display },
});

const avatar = useForm<{ avatar: File | null }>({ avatar: null });
const fileInput = ref<HTMLInputElement | null>(null);
const confirmDelete = ref(false);

function onFile(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file) return;
    avatar.avatar = file;
    avatar.post('/compte/profil/photo', { forceFormData: true, preserveScroll: true, onFinish: () => avatar.reset() });
}

const countryOptions = computed(() => props.countries.map((c) => ({ value: c.code, label: c.label })));
const timezoneOptions = computed(() => props.timezones.map((tz) => ({ value: tz, label: tz.replace('_', ' ') })));
const notificationLabels = { email: 'E-mail', sms: 'SMS', whatsapp: 'WhatsApp', marketing: 'Offres et actualités' } as const;
</script>

<template>
    <AppLayout title="Profil" :breadcrumbs="[{ title: 'Mon espace', href: '/espace' }, { title: 'Profil' }]">
        <div class="mx-auto flex max-w-3xl flex-col gap-6">
            <h1 class="text-2xl font-bold tracking-tight">Profil</h1>

            <Card>
                <CardContent class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                    <img v-if="profile.avatar_url" :src="profile.avatar_url" alt="Photo de profil" class="size-20 rounded-full object-cover" />
                    <span
                        v-else
                        class="flex size-20 items-center justify-center rounded-full bg-primary text-2xl font-semibold text-primary-foreground"
                        >{{ initials }}</span
                    >
                    <div class="flex flex-1 flex-col gap-2">
                        <p class="text-sm font-medium">Photo de profil</p>
                        <p class="text-xs text-muted-foreground">JPG, PNG ou WebP, 2 Mo maximum.</p>
                        <p v-if="avatar.errors.avatar" class="text-xs font-medium text-destructive" role="alert">{{ avatar.errors.avatar }}</p>
                        <div class="flex gap-2">
                            <input
                                ref="fileInput"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="sr-only"
                                aria-label="Choisir une photo"
                                data-testid="avatar-input"
                                @change="onFile"
                            />
                            <Button variant="outline" size="sm" :disabled="avatar.processing" @click="fileInput?.click()">
                                <LoaderCircle v-if="avatar.processing" class="animate-spin" aria-hidden="true" />
                                <Camera v-else aria-hidden="true" />
                                Changer
                            </Button>
                            <Button v-if="profile.avatar_url" variant="ghost" size="sm" @click="confirmDelete = true"
                                ><Trash2 aria-hidden="true" />Supprimer</Button
                            >
                        </div>
                    </div>
                </CardContent>
            </Card>

            <form
                class="flex flex-col gap-6"
                novalidate
                data-testid="profile-form"
                @submit.prevent="form.put('/compte/profil', { preserveScroll: true })"
            >
                <Card>
                    <CardHeader>
                        <div>
                            <CardTitle>Informations personnelles</CardTitle>
                            <CardDescription>Modifier l'e-mail ou le téléphone demande une nouvelle vérification.</CardDescription>
                        </div>
                    </CardHeader>
                    <CardContent class="grid gap-5 sm:grid-cols-2">
                        <FormField v-slot="{ id, describedBy, invalid }" label="Prénom" :error="form.errors.first_name" required>
                            <Input
                                :id="id"
                                v-model="form.first_name"
                                autocomplete="given-name"
                                class="h-10"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                            />
                        </FormField>
                        <FormField v-slot="{ id, describedBy, invalid }" label="Nom" :error="form.errors.last_name" required>
                            <Input
                                :id="id"
                                v-model="form.last_name"
                                autocomplete="family-name"
                                class="h-10"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                            />
                        </FormField>
                        <FormField v-slot="{ id, describedBy, invalid }" label="Adresse e-mail" :error="form.errors.email">
                            <Input
                                :id="id"
                                v-model="form.email"
                                type="email"
                                autocomplete="email"
                                class="h-10"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                            />
                            <Badge v-if="profile.email" :variant="profile.email_verified ? 'default' : 'warning'">{{
                                profile.email_verified ? 'Vérifiée' : 'Non vérifiée'
                            }}</Badge>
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
                            <Badge v-if="profile.phone" :variant="profile.phone_verified ? 'default' : 'warning'">{{
                                profile.phone_verified ? 'Vérifié' : 'Non vérifié'
                            }}</Badge>
                        </FormField>
                        <FormField v-slot="{ id }" label="Pays" :error="form.errors.country_code">
                            <NativeSelect :id="id" v-model="form.country_code" label="Pays" :options="countryOptions" placeholder="—" />
                        </FormField>
                        <FormField v-slot="{ id, describedBy, invalid }" label="Ville" :error="form.errors.city">
                            <Input
                                :id="id"
                                v-model="form.city"
                                autocomplete="address-level2"
                                class="h-10"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                            />
                        </FormField>
                        <FormField v-slot="{ id }" label="Langue" :error="form.errors.locale">
                            <NativeSelect
                                :id="id"
                                v-model="form.locale"
                                label="Langue"
                                :options="[
                                    { value: 'fr', label: 'Français' },
                                    { value: 'en', label: 'English (bientôt)' },
                                ]"
                            />
                        </FormField>
                        <FormField v-slot="{ id }" label="Fuseau horaire" :error="form.errors.timezone">
                            <NativeSelect :id="id" v-model="form.timezone" label="Fuseau horaire" :options="timezoneOptions" />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <div>
                            <CardTitle>Préférences</CardTitle>
                            <CardDescription
                                >Canaux de notification et affichage. Les envois SMS et WhatsApp seront actifs avec le module
                                Notifications.</CardDescription
                            >
                        </div>
                    </CardHeader>
                    <CardContent class="grid gap-6 sm:grid-cols-2">
                        <fieldset class="flex flex-col gap-3">
                            <legend class="mb-1 text-sm font-medium">Notifications</legend>
                            <Checkbox v-for="(label, key) in notificationLabels" :key="key" v-model="form.notifications[key]">{{ label }}</Checkbox>
                        </fieldset>
                        <fieldset class="flex flex-col gap-4">
                            <legend class="mb-1 text-sm font-medium">Affichage</legend>
                            <NativeSelect
                                v-model="form.display.theme"
                                label="Thème"
                                :options="[
                                    { value: 'auto', label: 'Thème : système' },
                                    { value: 'light', label: 'Thème : clair' },
                                    { value: 'dark', label: 'Thème : sombre' },
                                ]"
                            />
                            <NativeSelect
                                v-model="form.display.density"
                                label="Densité"
                                :options="[
                                    { value: 'comfortable', label: 'Densité : confortable' },
                                    { value: 'compact', label: 'Densité : compacte' },
                                ]"
                            />
                        </fieldset>
                    </CardContent>
                </Card>

                <div class="flex justify-end">
                    <Button type="submit" :disabled="form.processing || !form.isDirty" data-testid="profile-submit">
                        <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                        Enregistrer
                    </Button>
                </div>
            </form>
        </div>

        <ConfirmDialog
            v-model:open="confirmDelete"
            title="Supprimer la photo de profil ?"
            description="Vos initiales seront affichées à la place."
            confirm-label="Supprimer"
            destructive
            @confirm="router.delete('/compte/profil/photo', { preserveScroll: true })"
        />
    </AppLayout>
</template>
