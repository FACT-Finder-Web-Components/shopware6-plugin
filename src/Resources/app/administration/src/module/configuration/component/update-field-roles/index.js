import template from './update-field-roles.html.twig';

const { Component, Mixin } = Shopware;

Component.register('update-field-roles', {
    template,

    inject: ['fieldRolesService'],

    mixins: [
        Mixin.getByName('notification'),
        Mixin.getByName('sw-inline-snippet'),
    ],

    data() {
        return {
            isLoading: false,
            isSaveSuccessful: false,
        };
    },

    methods: {
        async onClick() {
            this.isLoading = true;
            this.isSaveSuccessful = false;

            try {
                await this.fieldRolesService.sendUpdateFieldRoles();
                this.isSaveSuccessful = true;
                this.createNotificationSuccess({
                    message: Shopware.Snippet.tc('configuration.updateFieldRoles.successMessage'),
                });
            } catch (error) {
                const errorMessage = error.response?.data?.message
                    || Shopware.Snippet.tc('configuration.updateFieldRoles.errorMessage');

                this.createNotificationError({
                    title: Shopware.Snippet.tc('configuration.updateFieldRoles.errorTitle'),
                    message: errorMessage,
                });
            } finally {
                this.isLoading = false;
            }
        },
    },
});
