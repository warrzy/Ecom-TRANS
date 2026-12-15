<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Dialog from '@/components/ui/Dialog.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import type { Option } from '@/types/workspace';
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';

const props = defineProps<{ roles: Option[]; smsAvailable?: boolean }>();
const open = defineModel<boolean>('open', { default: false });

const form = useForm({ first_name: '', last_name: '', email: '', phone: '', role: props.roles[0]?.value ?? '' });

function submit(): void {
    form.post('/app/invitations', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            open.value = false;
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open" title="Inviter un collaborateur" description="Un lien d'activation personnel, valable 7 jours, lui sera envoyé.">
        <form class="grid gap-4 sm:grid-cols-2" novalidate data-testid="invite-form" @submit.prevent="submit">
            <FormField v-slot="{ id }" label="Prénom" :error="form.errors.first_name">
                <Input :id="id" v-model="form.first_name" autocomplete="off" />
            </FormField>
            <FormField v-slot="{ id }" label="Nom" :error="form.errors.last_name">
                <Input :id="id" v-model="form.last_name" autocomplete="off" />
            </FormField>
            <FormField v-slot="{ id, describedBy, invalid }" label="E-mail" :error="form.errors.email" class="sm:col-span-2">
                <Input
                    :id="id"
                    v-model="form.email"
                    type="email"
                    inputmode="email"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <FormField
                v-slot="{ id, describedBy, invalid }"
                label="Téléphone"
                :error="form.errors.phone"
                :hint="smsAvailable ? 'Utilisé si aucun e-mail n’est indiqué.' : 'L’envoi par SMS n’est pas encore disponible : l’e-mail est requis.'"
                class="sm:col-span-2"
            >
                <Input
                    :id="id"
                    v-model="form.phone"
                    type="tel"
                    inputmode="tel"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                />
            </FormField>
            <div class="grid gap-1.5 sm:col-span-2">
                <p class="text-sm font-medium" aria-hidden="true">Fonction <span class="text-destructive">*</span></p>
                <NativeSelect v-model="form.role" label="Fonction" :options="roles" data-testid="invite-role" />
                <p v-if="form.errors.role" class="text-xs font-medium text-destructive" role="alert">{{ form.errors.role }}</p>
            </div>
            <div class="flex flex-col-reverse gap-2 sm:col-span-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" @click="open = false">Annuler</Button>
                <Button type="submit" :disabled="form.processing" data-testid="invite-submit">
                    <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                    Envoyer l'invitation
                </Button>
            </div>
        </form>
    </Dialog>
</template>
