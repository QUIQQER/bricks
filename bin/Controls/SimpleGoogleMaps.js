define('package/quiqqer/bricks/bin/Controls/SimpleGoogleMaps', [

    'qui/QUI',
    'qui/controls/Control',
    'qui/controls/loader/Loader',
    'Locale'

], function (QUI, QUIControl, QUILoader, QUILocale) {
    "use strict";

    const lg = 'quiqqer/bricks';
    const labels = {
        preferences: 'brick.control.simplegooglemaps.frontend.allowPreferences',
        statistics: 'brick.control.simplegooglemaps.frontend.allowStatistics',
        marketing: 'brick.control.simplegooglemaps.frontend.allowMarketing'
    };

    return new Class({

        Extends: QUIControl,
        Type: 'package/quiqqer/bricks/bin/Controls/SimpleGoogleMaps',

        Binds: [
            'onIframeLoad',
            'syncConsent'
        ],

        initialize: function (options) {
            this.parent(options);

            this.Wrapper = null;
            this.MapContainer = null;
            this.Consent = null;
            this.Button = null;

            this.addEvents({
                onImport: this.$onImport,
                onDestroy: () => QUI.removeEvent('cookieCategoriesAccepted', this.syncConsent)
            });

        },

        /**
         * event : on import
         */
        $onImport: function () {
            this.$Elm = this.getElm();
            this.Wrapper = this.$Elm.querySelector('[data-name="mapWrapper"]');
            this.MapContainer = this.Wrapper?.querySelector('[data-name="map"]');
            if (!this.MapContainer) {
                return;
            }

            this.Consent = this.$Elm.querySelector('[data-name="consent"]');
            this.Button = this.$Elm.querySelector('[data-name="consentButton"]');

            this.Loader = new QUILoader({
                'type': 'ball-clip-rotate'
            });
            this.$Elm.style.opacity = '0';
            this.Loader.inject(this.MapContainer);

            const ref = this.$Elm.getAttribute('data-qui-cookie');
            this.category = window.GDPR?.manualCookieCategories?.[ref];
            if (this.category === 'essential') {
                this.activeMaps();
            } else {
                if (!this.Consent) {
                    this.createElm();
                }

                this.setupConsent();

                if (Object.hasOwn(labels, this.category)) {
                    QUI.addEvent('cookieCategoriesAccepted', this.syncConsent);
                    this.syncConsent();
                }
            }
            this.showMapWrapper();
        },

        /**
         * Fallback for overridden templates without the placeholder markup: a plain button
         */
        createElm: function () {
            const button = document.createElement('button');
            const label = document.createElement('span');

            button.type = 'button';
            button.className = 'btn btn-large btn-active-map';
            label.setAttribute('data-name', 'consentLabel');
            label.textContent = QUILocale.get(lg, 'brick.control.simplegooglemaps.frontend.buttonShow');

            button.appendChild(label);
            this.MapContainer.appendChild(button);

            this.Button = button;
            this.Consent = button;
            return Promise.resolve();
        },

        /**
         * Names the linked cookie category on the button and loads the map on click
         */
        setupConsent: function () {
            const hasCategory = Object.hasOwn(labels, this.category);
            const Label = this.$Elm.querySelector('[data-name="consentLabel"]');

            if (hasCategory && Label) {
                Label.textContent = QUILocale.get(lg, labels[this.category]);
            }

            this.Button?.addEventListener('click', () => {
                const hadFocus = document.activeElement === this.Button;

                if (hasCategory) {
                    window.GDPR.acceptCookieCategory(this.category);
                }

                this.activeMaps();

                // Hand off focus now, before the visitor can move on while the map loads.
                if (hadFocus) {
                    this.Iframe.focus({preventScroll: true});
                }
            });
        },

        /**
         * Shows or hides the placeholder and keeps the switch state in sync
         *
         * @param {Boolean} visible
         */
        toggleConsent: function (visible) {
            if (this.Consent) {
                this.Consent.style.display = visible ? '' : 'none';
            }

            if (this.Button?.getAttribute('role') === 'switch') {
                this.Button.setAttribute('aria-checked', visible ? 'false' : 'true');
            }
        },

        syncConsent: function () {
            const gdpr = window.GDPR;
            const accepted = gdpr.isCookieCategoryAccepted(this.category);
            if (accepted && !(gdpr.settings.showBannerOnCookieChange && gdpr.areAcceptedCookiesOutdated())) {
                this.activeMaps();
            } else if (this.Iframe) {
                this.Iframe.remove();
                this.Iframe = null;
                this.Loader.hide();
                this.toggleConsent(true);
            }
        },

        /**
         * Show map wrapper (it concerns only wrapper)
         *
         * @returns {Promise}
         */
        showMapWrapper: function () {
            const self = this;
            return new Promise(function (resolve) {
                moofx(self.$Elm).animate({
                    opacity: 1
                }, {
                    duration: 500,
                    callback: resolve
                });
            });
        },

        /**
         * Activate Google Maps
         */
        activeMaps: function () {
            if (this.Iframe) {
                return;
            }

            this.toggleConsent(false);
            this.Loader.show();

            const iframe = document.createElement('iframe');
            iframe.className = 'simpleGoogleMap-iframe';
            iframe.title = 'Google Maps';
            iframe.style.opacity = '0';
            iframe.addEventListener('load', this.onIframeLoad);
            iframe.src = this.$Elm.getAttribute('data-qui-url');
            this.Iframe = iframe;
            this.MapContainer.appendChild(iframe);
        },

        /**
         * Perform this when iFrame with Google Maps has been loaded
         */
        onIframeLoad: function (event) {
            const iframe = event.currentTarget;

            if (iframe !== this.Iframe) {
                return;
            }

            moofx(iframe).animate({
                position: null,
                opacity: 1
            }, {
                callback: () => {
                    if (iframe === this.Iframe) {
                        this.Loader.hide();
                    }
                }
            });
        }

    });
});
