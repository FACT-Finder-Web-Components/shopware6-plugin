import template from './factfinder-export-endpoint-config.html.twig';
import './factfinder-export-endpoint-config.scss';

const { Component } = Shopware;

Component.register('factfinder-export-endpoint-config', {
    template,

    emits: ['update:value'],

    props: {
        value: {
            type: Object,
            required: false,
            default: null,
        },
        disabled: {
            type: Boolean,
            required: false,
            default: false,
        },
    },

    computed: {
        normalizedValue() {
            const current = this.value && typeof this.value === 'object' ? this.value : {};

            return {
                enabled: Boolean(current.enabled),
                username: typeof current.username === 'string' ? current.username : '',
                password: typeof current.password === 'string' ? current.password : '',
            };
        },

        isEnabled() {
            return this.normalizedValue.enabled;
        },

        username() {
            return this.normalizedValue.username;
        },

        password() {
            return this.normalizedValue.password;
        },
    },

    methods: {
        emitUpdatedValue(patch) {
            this.$emit('update:value', {
                ...this.normalizedValue,
                ...patch,
            });
        },

        onUpdateEnabled(enabled) {
            this.emitUpdatedValue({ enabled: Boolean(enabled) });
        },

        onUpdateUsername(username) {
            this.emitUpdatedValue({ username: username ?? '' });
        },

        onUpdatePassword(password) {
            this.emitUpdatedValue({ password: password ?? '' });
        },
    },
});
