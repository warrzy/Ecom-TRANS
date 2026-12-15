import type { BadgeVariants } from '@/components/ui/variants';
import type { Invitation, Member } from '@/types/workspace';

export const memberStatusVariant: Record<Member['status'], NonNullable<BadgeVariants['variant']>> = {
    active: 'default',
    suspended: 'warning',
    revoked: 'destructive',
};

export const invitationStates: Record<Invitation['state'], { label: string; variant: NonNullable<BadgeVariants['variant']> }> = {
    pending: { label: 'En attente', variant: 'info' },
    expired: { label: 'Expirée', variant: 'warning' },
    accepted: { label: 'Acceptée', variant: 'default' },
    revoked: { label: 'Annulée', variant: 'secondary' },
};
