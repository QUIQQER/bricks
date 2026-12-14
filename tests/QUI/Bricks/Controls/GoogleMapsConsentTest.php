<?php

namespace QUITests\Bricks\Controls;

use PHPUnit\Framework\TestCase;
use QUI\Bricks\Controls\SimpleGoogleMaps;

class GoogleMapsConsentTest extends TestCase
{
    public function testConsentPlaceholderAndDirectEmbedAcrossLayouts(): void
    {
        foreach (['standard', 'nextToEachOther', 'nextToEachOther.right'] as $template) {
            foreach ([true, false] as $preventLoadMap) {
                $map = new SimpleGoogleMaps([
                    'template' => $template,
                    'preventLoadMap' => $preventLoadMap,
                    'api' => '',
                    'city' => 'Berlin',
                    'cookieRef' => 'shop/de/17'
                ]);
                $body = $map->create();
                if ($preventLoadMap) {
                    self::assertStringContainsString('data-qui-cookie="shop/de/17"', $body);
                } else {
                    self::assertStringNotContainsString('data-qui-cookie=', $body);
                }
                self::assertStringContainsString('data-name="mapWrapper"', $body);
                self::assertStringContainsString('data-name="map"', $body);
                self::assertSame(!$preventLoadMap, str_contains($body, '<iframe'), $template);
            }
        }
    }
}
