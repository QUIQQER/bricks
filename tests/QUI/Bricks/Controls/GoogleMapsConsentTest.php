<?php

namespace QUITests\Bricks\Controls;

use PHPUnit\Framework\TestCase;
use QUI\Bricks\Controls\SimpleGoogleMaps;

class GoogleMapsConsentTest extends TestCase
{
    public function testConsentAndDirectEmbedUseTheSameMapAcrossTemplates(): void
    {
        $map = '//*[@data-name="mapWrapper"]//*[@data-name="map"]';
        $button = $map . '//*[@data-name="consent"]//button[@data-name="consentButton"]';

        foreach (['standard', 'nextToEachOther', 'nextToEachOther.right'] as $template) {
            $settings = [
                'template' => $template,
                'cookieRef' => 'shop/de/17',
                'api' => 'test-key',
                'place' => 'Kunst & Kultur',
                'street' => 'Pariser Platz',
                'zip' => '10117',
                'city' => 'Berlin',
                'zoom' => 12
            ];

            $blocked = $this->renderMap($settings);
            self::assertFalse($blocked->evaluate('boolean(//iframe)'), $template);
            self::assertSame(1.0, $blocked->evaluate("count($button)"), $template);
            self::assertSame('shop/de/17', $blocked->evaluate('string(/html/body/*[1]/@data-qui-cookie)'), $template);

            $url = $blocked->evaluate('string(/html/body/*[1]/@data-qui-url)');
            self::assertStringStartsWith('https://www.google.com/maps/embed/v1/place?', $url, $template);
            parse_str(parse_url($url, PHP_URL_QUERY) ?: '', $query);
            self::assertSame('test-key', $query['key'] ?? null, $template);
            self::assertSame('Kunst & Kultur,10117,Pariser Platz,Berlin', $query['q'] ?? null, $template);
            self::assertSame('12', $query['zoom'] ?? null, $template);

            $direct = $this->renderMap($settings + ['preventLoadMap' => false]);
            self::assertFalse($direct->evaluate('boolean(//@data-qui-cookie | //*[@data-name="consent"])'), $template);
            self::assertSame(1.0, $direct->evaluate('count(//iframe)'), $template);
            self::assertSame($url, $direct->evaluate("string($map//iframe/@src)"), $template);
        }
    }

    public function testPlaceholderRendersSelectedLayoutAndPreview(): void
    {
        $notice = \QUI::getLocale()->get('quiqqer/bricks', 'brick.control.simplegooglemaps.frontend.consentText');
        $cases = ['glass' => 'blur', 'address' => 'gray', 'switch' => 'blur', 'chip' => 'gray'];

        foreach ($cases as $layout => $preview) {
            $map = $this->renderMap(['consentLayout' => $layout, 'consentPreview' => $preview]);
            $classes = $map->evaluate('string(//*[@data-name="consent"]/@class)');
            self::assertStringContainsString('__consent--' . $layout, $classes);
            self::assertStringContainsString('__consent--' . $preview, $classes);
            self::assertSame(1.0, $map->evaluate('count(//button[@data-name="consentButton"])'), $layout);
            self::assertSame(1, substr_count($map->evaluate('string(//*[@data-name="consent"])'), $notice), $layout);
            self::assertSame($layout === 'switch', $map->evaluate('boolean(//button[@role="switch"])'), $layout);
        }
    }

    public function testInvalidPlaceholderSettingsFallBackToDefaults(): void
    {
        $map = $this->renderMap(['consentLayout' => 'unknown', 'consentPreview' => 'sepia']);
        $classes = $map->evaluate('string(//*[@data-name="consent"]/@class)');

        self::assertStringContainsString('__consent--glass', $classes);
        self::assertStringContainsString('__consent--blur', $classes);
    }

    public function testAddressOnPreviewIsEscaped(): void
    {
        $map = $this->renderMap([
            'consentLayout' => 'address',
            'street' => 'Pariser Platz',
            'zip' => '10117',
            'city' => '<script>alert(1)</script>'
        ]);

        self::assertSame(
            'Pariser Platz, 10117 <script>alert(1)</script>',
            $map->evaluate('normalize-space(//p[contains(@class, "__address")])')
        );
        self::assertFalse($map->evaluate('boolean(//script)'));
    }

    public function testMinHeightPreservesUnitsAndAddsPixelsToNumbers(): void
    {
        foreach ([['25rem', '25rem'], ['40vh', '40vh'], ['400', '400px']] as [$input, $expected]) {
            $map = $this->renderMap(['mapMinHeight' => $input]);
            self::assertSame($expected, $this->configValue($map, 'mapMinHeight'), $input);
        }
    }

    public function testInvalidMinHeightIsIgnored(): void
    {
        foreach (['', 'auto', '300px;background:red', 'calc(1px)'] as $input) {
            $map = $this->renderMap(['mapMinHeight' => $input]);
            self::assertNull($this->configValue($map, 'mapMinHeight'), $input);
        }
    }

    public function testMapSideAndAddressOrderInSideBySideTemplates(): void
    {
        foreach (['nextToEachOther' => 'above', 'nextToEachOther.right' => 'below'] as $template => $position) {
            $map = $this->renderMap([
                'template' => $template,
                'addressPosition' => $position,
                'zip' => '10117',
                'city' => '<b>Berlin</b>',
                'content' => '<p>Directions</p>'
            ]);

            $reverse = $map->evaluate(
                'boolean(//*[@data-name="mapWrapper"]/ancestor::*[contains(@class, "simpleGoogleMap-nextToEachOther-reverseContent")])'
            );
            self::assertSame($template === 'nextToEachOther.right', $reverse, $template);
            self::assertSame(1.0, $map->evaluate('count(//address)'), $template);
            self::assertSame('10117 <b>Berlin</b>', $map->evaluate('normalize-space(//address)'), $template);
            $sibling = $position === 'above' ? 'following-sibling' : 'preceding-sibling';
            self::assertTrue($map->evaluate("boolean(//address/{$sibling}::p[.='Directions'])"), $template);
        }
    }

    public function testAddressInContentIsOptionalAndWorksWithoutEditorText(): void
    {
        $side = ['template' => 'nextToEachOther', 'addressPosition' => 'above', 'city' => 'Berlin'];
        $map = $this->renderMap($side);
        self::assertSame('Berlin', $map->evaluate('normalize-space(//address)'));

        $cases = [
            'disabled' => ['addressPosition' => ''],
            'invalid' => ['addressPosition' => 'left'],
            'standard' => ['template' => 'standard'],
            'empty' => ['city' => '']
        ];

        foreach ($cases as $case => $overrides) {
            $map = $this->renderMap($overrides + $side);
            self::assertFalse($map->evaluate('boolean(//address)'), $case);
        }
    }

    public function testContentPositionAndAlignmentAreIndependent(): void
    {
        $cases = [
            ['top', 'right', 'start', 'end'],
            ['bottom', 'center', 'end', 'center'],
            ['invalid', 'invalid', 'center', 'start']
        ];

        foreach ($cases as [$position, $alignment, $vertical, $horizontal]) {
            $map = $this->renderMap([
                'template' => 'nextToEachOther',
                'contentPosition' => $position,
                'contentAlignment' => $alignment,
                'content' => '<p>Directions</p>'
            ]);

            self::assertSame($vertical, $this->configValue($map, 'contentAlign'), $position);
            self::assertSame($horizontal, $this->configValue($map, 'contentJustify'), $alignment);
        }
    }

    private function configValue(\DOMXPath $map, string $name): ?string
    {
        $style = $map->evaluate('string(/html/body/*[1]/@style)');
        $pattern = '/(?:^|;)\s*--_q-controlConf-' . $name . '\s*:\s*([^;]*)/';

        return preg_match($pattern, $style, $matches) ? trim($matches[1]) : null;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function renderMap(array $attributes): \DOMXPath
    {
        $map = new SimpleGoogleMaps($attributes + ['preventLoadMap' => true, 'api' => '']);
        $document = new \DOMDocument();
        $document->loadHTML('<meta charset="UTF-8">' . $map->create(), LIBXML_NOERROR | LIBXML_NOWARNING);

        return new \DOMXPath($document);
    }
}
