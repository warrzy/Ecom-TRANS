import KpiCard from '@/components/dashboard/KpiCard.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import { Bus } from '@lucide/vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

describe('KpiCard', () => {
    it('renders label, value and a positive delta', () => {
        const wrapper = mount(KpiCard, { props: { label: 'Billets vendus', value: '1 048', icon: Bus, delta: 6.6, hint: 'vs hier' } });
        expect(wrapper.text()).toContain('Billets vendus');
        expect(wrapper.get('[data-testid="kpi-value"]').text()).toBe('1 048');
        expect(wrapper.html()).toContain('text-success');
    });

    it('styles negative deltas as destructive', () => {
        const wrapper = mount(KpiCard, { props: { label: 'CA', value: '0', icon: Bus, delta: -3 } });
        expect(wrapper.html()).toContain('text-destructive');
    });
});

describe('EmptyState', () => {
    it('is announced as a status with its description', () => {
        const wrapper = mount(EmptyState, { props: { title: 'Aucun départ', description: 'Modifiez la recherche.' } });
        expect(wrapper.attributes('role')).toBe('status');
        expect(wrapper.text()).toContain('Aucun départ');
        expect(wrapper.text()).toContain('Modifiez la recherche.');
    });
});
