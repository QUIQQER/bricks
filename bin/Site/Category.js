/**
 * Area manager for the site object
 *
 * @event onLoaded
 */
define('package/quiqqer/bricks/bin/Site/Category', [

    'qui/QUI',
    'qui/controls/Control',
    'qui/controls/loader/Loader',
    'Ajax',
    'Locale',
    'Permissions',
    'package/quiqqer/bricks/bin/Site/Area',

    'css!package/quiqqer/bricks/bin/Site/Category.css'

], function (QUI, QUIControl, QUILoader, QUIAjax, QUILocale, Permissions, Area) {
    "use strict";

    function getSavedAreas(Site) {
        const savedAreas = Site.getAttribute('quiqqer.bricks.areas');

        try {
            const areas = JSON.parse(savedAreas || '{}');
            return areas && typeof areas === 'object' ? areas : {};
        } catch {
            return {};
        }
    }

    return new Class({

        Extends: QUIControl,
        Type: 'package/quiqqer/bricks/bin/Site/Category',

        Binds: [
            '$onInject',
            '$onSiteSave',
            '$onDestroy'
        ],

        initialize: function (options) {
            this.parent(options);

            this.Loader = new QUILoader();
            this.areas = [];
            this.$canCreateBricks = false;
            this.$canAssignBricks = false;

            this.$Areas = null;

            this.addEvents({
                onInject: this.$onInject,
                onDestroy: this.$onDestroy
            });
        },

        /**
         * Return the domnode element
         * @return {HTMLElement}
         */
        create: function () {
            this.$Elm = new Element('div', {
                'class': 'quiqqer-bricks-site-category',
                'html': '<div class="quiqqer-bricks-site-category-areas"></div>' +
                    '<div class="quiqqer-bricks-site-category-image"></div>'
            });

            this.Loader.inject(this.$Elm);

            this.$Areas = this.$Elm.getElement('.quiqqer-bricks-site-category-areas');
            this.$Image = this.$Elm.getElement('.quiqqer-bricks-site-category-image');

            return this.$Elm;
        },

        /**
         * event : on inject
         */
        $onInject: function () {
            this.Loader.show();

            const self = this,
                Site = this.getAttribute('Site'),
                Project = Site.getProject();

            Site.addEvent('save', this.$onSiteSave);

            let layout = Site.getAttribute('layout');

            Promise.all([
                Permissions.hasPermission('quiqqer.bricks.create'),
                Permissions.hasPermission('quiqqer.bricks.assign'),
                Project.getLayouts()
            ]).then(function (result) {
                self.$canCreateBricks = !!result[0];
                self.$canAssignBricks = !!result[1];

                const layouts = result[2];

                layout = layouts.find(function (entry) {
                    return entry.type === layout;
                });

                if (layout && "image" in layout && layout.image !== '') {
                    new Element('img', {
                        src: layout.image
                    }).inject(self.$Image);
                } else {
                    self.$Image.setStyle('display', 'none');
                    self.$Areas.setStyle('width', '100%');
                }

                return self.getBrickAreas();
            }).then(function (bricks) {
                if (!bricks.length) {
                    self.$Areas.set(
                        'html',
                        QUILocale.get('quiqqer/bricks', 'bricks.message.no.areas.found')
                    );

                    self.Loader.hide();
                    return;
                }

                const areas = getSavedAreas(Site);

                for (const brickArea of bricks) {
                    const AreaControl = self.$insertBrickAreaEdit(brickArea);
                    const placements = areas[AreaControl.getAttribute('name')];

                    if (!placements || typeof placements !== 'object') {
                        continue;
                    }

                    for (const placement of Object.values(placements)) {
                        AreaControl.addBrick(placement);
                    }
                }

                self.Loader.hide();
                self.fireEvent('loaded');
            });
        },

        /**
         * event : on destroy
         */
        $onDestroy: function () {
            this.getAttribute('Site').removeEvent('save', this.$onSiteSave);
            this.updateSite();

            // destroy areas
            this.areas.each(function (Area) {
                Area.destroy();
            });
        },

        /**
         * on control unload
         */
        unload: function () {
            this.updateSite();
        },

        /**
         * Update the internal site object
         */
        updateSite: function () {
            if (this.areas.length === 0) {
                return;
            }

            const Site = this.getAttribute('Site');
            const areas = {...getSavedAreas(Site)};

            for (const area of this.areas) {
                areas[area.getAttribute('name')] = area.getData(true);
            }

            Site.setAttribute('quiqqer.bricks.areas', JSON.stringify(areas));
        },

        $onSiteSave: function (Site) {
            const areas = getSavedAreas(Site);
            for (const area of this.areas) {
                area.applySavedPlacementIds(areas[area.getAttribute('name')] || []);
            }
        },

        /**
         * Return the available areas for the site
         *
         * @param {Function} [callback] - callback function
         * @return {Promise}
         */
        getBrickAreas: function (callback) {
            const Site = this.getAttribute('Site'),
                Project = Site.getProject();

            return new Promise(function (resolve, reject) {
                Project.getConfig(function (layout) {
                    if (Site.getAttribute('layout')) {
                        layout = Site.getAttribute('layout');
                    }

                    QUIAjax.get('package_quiqqer_bricks_ajax_project_getAreas', function (result) {
                        if (typeof callback === 'function') {
                            callback(result);
                        }

                        resolve(result);
                    }, {
                        'package': 'quiqqer/bricks',
                        project: Project.encode(),
                        layout: layout,
                        siteType: Site.getAttribute('type'),
                        onError: reject
                    });

                }, 'layout');
            });
        },

        /**
         * Create a brick area edit container
         *
         * @param {Object} area - Data of the area
         * @return Area
         */
        $insertBrickAreaEdit: function (area) {
            const Site = this.getAttribute('Site'),
                Project = Site.getProject(),
                Control = new Area();

            Control.setAttribute('Project', Project);
            Control.setAttribute('Site', Site);
            Control.setAttribute('canCreateBricks', this.$canCreateBricks);
            Control.setAttribute('canAssignBricks', this.$canAssignBricks);
            Control.setAttributes(area);

            Control.inject(this.$Areas);

            this.areas.push(Control);

            return Control;
        }
    });
});
