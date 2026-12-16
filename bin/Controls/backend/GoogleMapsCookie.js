define('package/quiqqer/bricks/bin/Controls/backend/GoogleMapsCookie', [
    'qui/controls/Control',
    'Ajax',
    'Locale'
], function (QUIControl, Ajax, Locale) {
    "use strict";

    return new Class({
        Extends: QUIControl,
        Type: 'package/quiqqer/bricks/bin/Controls/backend/GoogleMapsCookie',

        initialize: function (options) {
            this.parent(options);
            this.inheritedPreventLoad = true;
            this.onToggle = () => this.updateVisibility();
            this.addEvents({
                onImport: () => {
                    this.input = this.getElm();
                    this.container = document.createElement('div');
                    this.input.after(this.container);
                    this.row = this.input.closest('tr') || this.container;
                    this.description = this.row.querySelector('[data-name="settingDescription"]');
                    this.checkbox = this.input.form?.elements.namedItem('preventLoadMap');
                    this.checkbox?.addEventListener('change', this.onToggle);
                },
                onDestroy: () => {
                    this.project = null;
                    this.checkbox?.removeEventListener('change', this.onToggle);
                    this.selector?.destroy();
                    this.container?.remove();
                }
            });
        },

        setInheritedBrickSettings: function (settings) {
            this.inheritedPreventLoad = ![false, 0, '0', ''].includes(settings.preventLoadMap);
        },

        setProject: function (project) {
            if (!project || this.project === project) {
                return;
            }

            this.project = project;
            this.selector?.destroy();
            this.selector = null;
            this.container.replaceChildren();
            this.requested = false;
            this.updateVisibility();
        },

        updateVisibility: function () {
            this.row.hidden = !(this.checkbox?.checked ?? this.inheritedPreventLoad);
            if (this.row.hidden || !this.project || this.requested) {
                return;
            }

            this.requested = true;
            const project = this.project;
            const projectName = project.getName();
            const projectLanguage = project.getLang();
            const showStatus = status => {
                if (this.project === project) {
                    if (this.description) {
                        this.description.hidden = true;
                    }
                    this.container.textContent = Locale.get(
                        'quiqqer/bricks', 'brick.control.simplegooglemaps.cookie.' + status
                    );
                }
            };

            Ajax.get('package_quiqqer_bricks_ajax_getGoogleMapsCookieOptions', options => {
                if (this.project !== project) {
                    return;
                }
                if (options.status !== 'available') {
                    showStatus(options.status);
                    return;
                }

                require(['package/quiqqer/gdpr/bin/controls/CookieSelect'], CookieSelect => {
                    if (this.project !== project) {
                        return;
                    }

                    if (this.description) {
                        this.description.hidden = false;
                    }
                    this.selector = new CookieSelect({
                        projectName,
                        projectLanguage,
                        defaults: options.defaults,
                        value: this.input.value,
                        events: {
                            onChange: value => {
                                this.input.value = value;
                                this.input.dispatchEvent(new Event('change', {bubbles: true}));
                            }
                        }
                    });
                    this.selector.inject(this.container);
                }, () => showStatus('update'));
            }, {
                'package': 'quiqqer/bricks',
                projectName,
                projectLanguage,
                onError: () => showStatus('error')
            });
        }
    });
});
