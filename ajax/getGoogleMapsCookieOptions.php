<?php

use QUI\Permissions\Permission;

QUI::getAjax()->registerFunction(
    'package_quiqqer_bricks_ajax_getGoogleMapsCookieOptions',
    static function (string $projectName, string $projectLanguage): array {
        if (!QUI::getPackageManager()->isInstalled('quiqqer/gdpr')) {
            return ['status' => 'missing'];
        }

        if (!is_file(OPT_DIR . 'quiqqer/gdpr/bin/controls/CookieSelect.js')) {
            return ['status' => 'update'];
        }

        if (!Permission::hasPermission('quiqqer.gdpr.cookies.manage')) {
            return ['status' => 'denied'];
        }

        $Project = QUI::getProject($projectName, $projectLanguage);

        if (QUI\GDPR\CookieManager::isConsentDisabledForProject($Project)) {
            return ['status' => 'disabled'];
        }

        return [
            'status' => 'available',
            'defaults' => [
                'name' => 'Google Maps',
                'origin' => 'https://www.google.com',
                'category' => 'preferences',
                'purpose' => QUI::getLocale()->getByLang(
                    $Project->getLang(),
                    'quiqqer/bricks',
                    'brick.control.simplegooglemaps.cookiePurpose'
                )
            ]
        ];
    },
    ['projectName', 'projectLanguage'],
    'Permission::checkAdminUser'
);
