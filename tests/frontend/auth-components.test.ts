import OtpInput from '@/components/ui/OtpInput.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { defineComponent, nextTick, ref } from 'vue';

describe('PasswordInput', () => {
    it('toggles visibility with an accessible button', async () => {
        const wrapper = mount(PasswordInput, { props: { modelValue: 'secret' } });
        const input = wrapper.get('input');
        const button = wrapper.get('button');

        expect(input.attributes('type')).toBe('password');
        expect(button.attributes('aria-label')).toBe('Afficher le mot de passe');

        await button.trigger('click');
        expect(input.attributes('type')).toBe('text');
        expect(button.attributes('aria-pressed')).toBe('true');
    });
});

describe('PasswordStrengthMeter', () => {
    it('is hidden until something is typed and announces the strength', () => {
        expect(mount(PasswordStrengthMeter, { props: { password: '' } }).html()).not.toContain('password-strength');
        const wrapper = mount(PasswordStrengthMeter, { props: { password: 'Bonjour-Faso-2026' } });
        expect(wrapper.get('[aria-live="polite"]').text()).toBe('Excellent');
    });
});

describe('OtpInput', () => {
    it('fills all digits from a paste and emits complete', async () => {
        const wrapper = mount(OtpInput, { props: { modelValue: '' } });
        const first = wrapper.findAll('input')[0]!;

        await first.trigger('paste', { clipboardData: { getData: () => '12 34 56' } });
        await nextTick();

        expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual(['123456']);
        expect(wrapper.emitted('complete')?.at(-1)).toEqual(['123456']);
        expect(wrapper.findAll('input').map((i) => (i.element as HTMLInputElement).value)).toEqual(['1', '2', '3', '4', '5', '6']);
    });

    it('emits complete when bound with v-model to a parent (real usage)', async () => {
        const Parent = defineComponent({
            components: { OtpInput },
            setup() {
                const code = ref('');
                const completed = ref<string[]>([]);
                return { code, completed };
            },
            template: '<OtpInput v-model="code" @complete="(v) => completed.push(v)" />',
        });
        const wrapper = mount(Parent);
        const inputs = wrapper.findAll('input');
        for (const [i, digit] of ['4', '2', '0', '1', '9', '7'].entries()) {
            (inputs[i]!.element as HTMLInputElement).value = digit;
            await inputs[i]!.trigger('input');
        }
        await nextTick();
        expect(wrapper.vm.code).toBe('420197');
        expect(wrapper.vm.completed).toEqual(['420197']);
    });

    it('ignores non-digit input', async () => {
        const wrapper = mount(OtpInput, { props: { modelValue: '' } });
        const first = wrapper.findAll('input')[0]!;
        (first.element as HTMLInputElement).value = 'a';
        await first.trigger('input');
        expect(wrapper.emitted('update:modelValue')?.at(-1) ?? ['']).toEqual(['']);
    });
});
