<?php

/**
 * Renders the Google Maps placeholder for the live preview in the brick settings.
 * The real control and template are used, so the preview always matches the frontend.
 */

use QUI\Bricks\Controls\SimpleGoogleMaps;

QUI::getAjax()->registerFunction(
    'package_quiqqer_bricks_ajax_getGoogleMapsConsentPreview',
    static function (string $settings): array {
        $settings = json_decode($settings, true);

        if (!is_array($settings)) {
            $settings = [];
        }

        $attributes = [
            'preventLoadMap' => true,
            'api' => ''
        ];

        foreach (['consentLayout', 'consentPreview', 'place', 'street', 'zip', 'city'] as $name) {
            if (isset($settings[$name]) && is_string($settings[$name])) {
                $attributes[$name] = $settings[$name];
            }
        }

        $Map = new SimpleGoogleMaps($attributes);
        $html = $Map->create();
        $css = '';

        foreach ($Map->getCSSFiles() as $file) {
            if (is_file($file)) {
                $css .= file_get_contents($file) . "\n";
            }
        }

        return [
            'html' => $html,
            'css' => $css
        ];
    },
    ['settings'],
    'Permission::checkAdminUser'
);
