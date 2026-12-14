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

            this.Loader = new QUILoader({
                'type': 'ball-clip-rotate'
            });
            this.$Elm.style.opacity = '0';
            this.Wrapper.style.backgroundImage = 'url(' + this.$Elm.getAttribute('data-qui-imgUrl') + ')';
            this.Loader.inject(this.MapContainer);

            const ref = this.$Elm.getAttribute('data-qui-cookie');
            this.category = window.GDPR?.manualCookieCategories?.[ref];
            if (this.category === 'essential') {
                this.activeMaps();
            } else {
                this.createElm();
                if (Object.hasOwn(labels, this.category)) {
                    QUI.addEvent('cookieCategoriesAccepted', this.syncConsent);
                    this.syncConsent();
                }
            }
            this.showMapWrapper();
        },

        createElm: function () {
            const button = document.createElement('button');
            const hasCategory = Object.hasOwn(labels, this.category);
            const label = hasCategory ? labels[this.category] : 'brick.control.simplegooglemaps.frontend.buttonShow';
            button.type = 'button';
            button.className = 'btn btn-large btn-active-map';
            button.textContent = QUILocale.get(lg, label);
            button.addEventListener('click', () => {
                if (hasCategory) {
                    window.GDPR.acceptCookieCategory(this.category);
                }
                this.activeMaps();
            });
            this.MapContainer.appendChild(button);
            this.Button = button;
            return Promise.resolve();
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
                this.MapContainer.appendChild(this.Button);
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
         * Active Google Maps
         */
        activeMaps: function () {
            if (this.Iframe) {
                return;
            }

            this.Button?.remove();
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
        onIframeLoad: function () {
            const self = this;

            moofx(this.Iframe).animate({
                position: null,
                opacity: 1
            }, {
                callback: function () {
                    self.Loader.hide();
                }
            });
        }

    });
});
