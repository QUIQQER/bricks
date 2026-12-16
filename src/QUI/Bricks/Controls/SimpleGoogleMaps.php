<?php

/**
 * This file contains QUI\Bricks\Controls\SimpleGoogleMaps
 */

namespace QUI\Bricks\Controls;

use QUI;

/**
 * Class SimpleGoogleMaps
 */
class SimpleGoogleMaps extends QUI\Control
{
    private const CONSENT_LAYOUTS = [
        'glass',
        'address',
        'switch',
        'chip'
    ];

    private const CONSENT_PREVIEWS = [
        'blur',
        'gray'
    ];

    /**
     * Vertical position of the content next to the map, mapped to CSS alignment values.
     */
    private const CONTENT_POSITIONS = [
        'top' => 'start',
        'center' => 'center',
        'bottom' => 'end'
    ];

    /**
     * Horizontal alignment of the content next to the map, mapped to CSS alignment values.
     */
    private const CONTENT_ALIGNMENTS = [
        'left' => 'start',
        'center' => 'center',
        'right' => 'end'
    ];

    /**
     * constructor
     *
     * @param array<string, mixed> $attributes
     */
    public function __construct(array $attributes = [])
    {
        // default options
        $this->setAttributes([
            'class' => 'quiqqer-bricks-controls-simpleGoogleMaps',
            'title' => '',
            'preventLoadMap' => true,
            'template' => 'standard',
            'zoom' => 15,
            'mapPosition' => '',
            'consentLayout' => 'glass',
            'consentPreview' => 'blur',
            'addressPosition' => '',
            'contentPosition' => 'center',
            'contentAlignment' => 'left'
        ]);

        parent::__construct($attributes);
    }

    public function getBody(): string
    {
        $Engine = QUI::getTemplateManager()->getEngine();
        $brickPlace = $this->getAttribute('place');
        $brickZip = $this->getAttribute('zip');
        $brickStreet = $this->getAttribute('street');
        $brickCity = $this->getAttribute('city');
        $zoom = $this->getAttribute('zoom') ?: 15;
        $preventLoadMap = $this->getAttribute('preventLoadMap');
        $mapPosition = $this->getAttribute('mapPosition');
        $addressLines = $this->getAddressLines();

        $query = http_build_query([
            'key' => trim($this->getAttribute('api')),
            'q' => "$brickPlace,$brickZip,$brickStreet,$brickCity"
        ]);

        $url = 'https://www.google.com/maps/embed/v1/place?' . $query . "&zoom=" . $zoom;

        $this->setCustomVariable(
            'mapMinHeight',
            $this->sanitizeCssLength((string)$this->getAttribute('mapMinHeight'))
        );

        $consentHtml = '';

        if ($preventLoadMap) {
            $this->setAttributes([
                'qui-class' => "package/quiqqer/bricks/bin/Controls/SimpleGoogleMaps",
                'data-qui-url' => $url,
                'data-qui-cookie' => $this->getAttribute('cookieRef') ?: ''
            ]);

            // the preview pattern needs an id that is unique per map on the page
            $Engine->assign('previewId', 'quiqqer-bricks-simpleGoogleMaps-' . bin2hex(random_bytes(4)));
            $previewHtml = $Engine->fetch(dirname(__FILE__) . '/SimpleGoogleMaps.Preview.html');

            $Engine->assign([
                'consentLayout' => $this->getConsentLayout(),
                'consentPreview' => $this->getConsentPreview(),
                'previewHtml' => $previewHtml,
                'address' => $this->getAddress()
            ]);

            $this->addCSSFile(dirname(__FILE__) . '/SimpleGoogleMaps.Consent.css');
            $consentHtml = $Engine->fetch(dirname(__FILE__) . '/SimpleGoogleMaps.Consent.html');
        }

        // address above or below the content; only the side-by-side templates have a content column
        $addressPosition = (string)$this->getAttribute('addressPosition');

        if (!in_array($addressPosition, ['above', 'below'], true) || $addressLines === []) {
            $addressPosition = '';
        }

        if (in_array($this->getAttribute('template'), ['nextToEachOther', 'nextToEachOther.right'], true)) {
            $this->setCustomVariable(
                'contentAlign',
                self::CONTENT_POSITIONS[(string)$this->getAttribute('contentPosition')] ?? 'center'
            );

            $this->setCustomVariable(
                'contentJustify',
                self::CONTENT_ALIGNMENTS[(string)$this->getAttribute('contentAlignment')] ?? 'start'
            );
        }

        // template
        switch ($this->getAttribute('template')) {
            case 'nextToEachOther':
                $template = dirname(__FILE__) . '/SimpleGoogleMaps.NextToEachOther.html';
                $css = dirname(__FILE__) . '/SimpleGoogleMaps.NextToEachOther.css';
                break;

            case 'nextToEachOther.right':
                $mapPosition = 'simpleGoogleMap-nextToEachOther-reverseContent';
                $template = dirname(__FILE__) . '/SimpleGoogleMaps.NextToEachOther.html';
                $css = dirname(__FILE__) . '/SimpleGoogleMaps.NextToEachOther.css';
                break;

            case 'default':
            default:
                $template = dirname(__FILE__) . '/SimpleGoogleMaps.Standard.html';
                $css = dirname(__FILE__) . '/SimpleGoogleMaps.Standard.css';
        }

        $Engine->assign([
            'this' => $this,
            'url' => $url,
            'preventLoadMap' => $preventLoadMap,
            'mapPosition' => $mapPosition,
            'consentHtml' => $consentHtml,
            'addressPosition' => $addressPosition,
            'addressLines' => $addressLines
        ]);

        $this->addCSSFile($css);

        return $Engine->fetch($template);
    }

    /**
     * Sanitize an editor entered CSS length. A bare number becomes pixels, values with a unit
     * (px, rem, vh, %, ...) are kept, anything else returns an empty string so the CSS fallback applies.
     */
    private function sanitizeCssLength(string $value): string
    {
        $value = trim($value);

        if (preg_match('/^[0-9]+(?:\.[0-9]+)?[a-zA-Z%]*$/', $value) !== 1) {
            return '';
        }

        if (preg_match('/^[0-9]+(?:\.[0-9]+)?$/', $value) === 1) {
            return $value . 'px';
        }

        return $value;
    }

    /**
     * Write a control config CSS variable to the root element style. The CSS picks it up
     * through the long, themeable variable as a fallback layer.
     */
    private function setCustomVariable(string $name, string $value): void
    {
        if ($value === '') {
            return;
        }

        $this->setStyle('--_q-controlConf-' . $name, $value);
    }

    /**
     * Placeholder layout shown until the map is loaded; unknown values fall back to the glass card.
     */
    private function getConsentLayout(): string
    {
        $layout = $this->getAttribute('consentLayout');

        if (!in_array($layout, self::CONSENT_LAYOUTS, true)) {
            return 'glass';
        }

        return $layout;
    }

    /**
     * Appearance of the local map preview behind the placeholder; unknown values fall back to blur.
     */
    private function getConsentPreview(): string
    {
        $preview = $this->getAttribute('consentPreview');

        if (!in_array($preview, self::CONSENT_PREVIEWS, true)) {
            return 'blur';
        }

        return $preview;
    }

    /**
     * Readable address from the place, street, ZIP code and city settings, e.g. "Pariser Platz, 10117 Berlin".
     */
    private function getAddress(): string
    {
        return implode(', ', $this->getAddressLines());
    }

    /**
     * Non-empty address lines: place, street, then ZIP code and city.
     *
     * @return list<string>
     */
    private function getAddressLines(): array
    {
        $zip = trim((string)$this->getAttribute('zip'));
        $city = trim((string)$this->getAttribute('city'));

        $lines = [
            trim((string)$this->getAttribute('place')),
            trim((string)$this->getAttribute('street')),
            trim($zip . ' ' . $city)
        ];

        return array_values(array_filter($lines, fn($line) => $line !== ''));
    }
}
