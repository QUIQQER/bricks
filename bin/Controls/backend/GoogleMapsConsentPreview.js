/**
 * Live preview of the Google Maps placeholder in the brick settings.
 *
 * Attached to the "Placeholder view" select. The select stays as it is; the preview below it
 * follows the view, the map preview and the address fields and is rendered by the server
 * with the real frontend template.
 */
define('package/quiqqer/bricks/bin/Controls/backend/GoogleMapsConsentPreview', [
    'qui/controls/Control',
    'Ajax',
    'Locale',
    'css!package/quiqqer/bricks/bin/Controls/backend/GoogleMapsConsentPreview.css'
], function (QUIControl, QUIAjax, QUILocale) {
    "use strict";

    const lg = 'quiqqer/bricks';
    const fieldNames = ['consentLayout', 'consentPreview', 'place', 'street', 'zip', 'city'];
    const typingDelay = 400;

    return new Class({
        Extends: QUIControl,
        Type: 'package/quiqqer/bricks/bin/Controls/backend/GoogleMapsConsentPreview',

        Binds: [
            '$onImport',
            '$onDestroy',
            'refresh',
            'scheduleRefresh'
        ],

        initialize: function (options) {
            this.parent(options);

            this.$Input = null;
            this.$Container = null;
            this.$Frame = null;
            this.$Style = null;
            this.$Status = null;
            this.$fields = [];
            this.$timer = null;
            this.$request = 0;
            this.$lastKey = null;

            this.addEvents({
                onImport: this.$onImport,
                onDestroy: this.$onDestroy
            });
        },

        $onImport: function () {
            this.$Input = this.getElm();

            if (!this.$Input) {
                return;
            }

            const Caption = document.createElement('span');
            Caption.className = 'quiqqer-bricks-googleMapsConsentPreview__caption';
            Caption.textContent = QUILocale.get(lg, 'brick.control.simplegooglemaps.settings.consentLayout.preview');

            // purely visual: the preview buttons must not be reachable or clickable
            this.$Frame = document.createElement('div');
            this.$Frame.className = 'quiqqer-bricks-googleMapsConsentPreview__frame';
            this.$Frame.inert = true;

            this.$Status = document.createElement('p');
            this.$Status.className = 'quiqqer-bricks-googleMapsConsentPreview__status';
            this.$Status.hidden = true;

            this.$Style = document.createElement('style');

            this.$Container = document.createElement('div');
            this.$Container.className = 'quiqqer-bricks-googleMapsConsentPreview';
            this.$Container.append(Caption, this.$Style, this.$Frame, this.$Status);

            // the select sits in a flex row next to its label; the preview goes below that row
            const FieldRow = this.$Input.closest('.field-container') || this.$Input;
            FieldRow.after(this.$Container);

            const form = this.$Input.form;

            this.$fields = fieldNames
                .map((name) => form?.elements.namedItem(name))
                .filter((Field) => Field && 'value' in Field);

            this.$fields.forEach((Field) => {
                Field.addEventListener('change', this.refresh);
                Field.addEventListener('input', this.scheduleRefresh);
            });

            this.refresh();
        },

        $onDestroy: function () {
            clearTimeout(this.$timer);
            this.$request++;

            this.$fields.forEach((Field) => {
                Field.removeEventListener('change', this.refresh);
                Field.removeEventListener('input', this.scheduleRefresh);
            });

            this.$Container?.remove();
        },

        /**
         * Waits until the editor stops typing before the preview is rendered again
         */
        scheduleRefresh: function () {
            clearTimeout(this.$timer);
            this.$timer = setTimeout(this.refresh, typingDelay);
        },

        /**
         * Renders the preview for the current field values
         */
        refresh: function () {
            clearTimeout(this.$timer);

            const settings = {};

            this.$fields.forEach((Field) => {
                settings[Field.name] = Field.value;
            });

            const key = JSON.stringify(settings);

            if (key === this.$lastKey) {
                return;
            }

            this.$lastKey = key;

            const request = ++this.$request;
            this.$Frame.setAttribute('aria-busy', 'true');

            QUIAjax.get('package_quiqqer_bricks_ajax_getGoogleMapsConsentPreview', (result) => {
                if (request !== this.$request) {
                    return;
                }

                this.$Style.textContent = result.css;

                // server-rendered by the brick template, which escapes all field values
                this.$Frame.innerHTML = result.html;
                this.$Frame.querySelectorAll('[data-qui]').forEach((Node) => Node.removeAttribute('data-qui'));

                this.$Frame.removeAttribute('aria-busy');
                this.$Status.hidden = true;
            }, {
                'package': 'quiqqer/bricks',
                settings: key,
                showError: false,
                onError: () => {
                    if (request !== this.$request) {
                        return;
                    }

                    this.$lastKey = null;
                    this.$Frame.removeAttribute('aria-busy');
                    this.$Status.textContent = QUILocale.get(
                        lg,
                        'brick.control.simplegooglemaps.settings.consentLayout.previewError'
                    );
                    this.$Status.hidden = false;
                }
            });
        }
    });
});
