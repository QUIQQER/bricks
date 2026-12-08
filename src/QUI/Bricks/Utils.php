<?php

/**
 * This file contains \QUI\Bricks\Utils
 */

namespace QUI\Bricks;

use DOMElement;
use DOMNameSpaceNode;
use DOMNode;
use DOMXPath;
use QUI;
use QUI\Projects\Project;
use QUI\Utils\Text\XML;

use function array_filter;
use function array_values;
use function explode;
use function file_exists;
use function in_array;
use function is_array;
use function is_bool;
use function is_scalar;
use function is_string;
use function json_decode;
use function md5;
use function preg_match;
use function preg_replace;
use function realpath;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;
use function trim;

use const OPT_DIR;
use const USR_DIR;

/**
 * Class Utils
 * Bricks helper class
 */
class Utils
{
    /**
     * Return the bricks from an XML file
     *
     * @param string $file - path to file
     * @return array<int, array<string, mixed>>
     */
    public static function getBricksFromXML(string $file): array
    {
        if (!file_exists($file)) {
            return [];
        }

        $Dom = XML::getDomFromXml($file);
        $Path = new DOMXPath($Dom);

        $bricks = $Path->query("//quiqqer/bricks/brick");
        $list = [];

        if (!$bricks || !$bricks->length) {
            return $list;
        }

        foreach ($bricks as $Brick) {
            if (!method_exists($Brick, 'getAttribute')) {
                continue;
            }

            if ($Brick->getAttribute('control') == '*') {
                continue;
            }

            $list[] = self::parseAreaToArray($Brick, $Path);
        }

        return $list;
    }

    /**
     * Return the template areas from an XML file.
     * An area can restrict its availability with a comma-separated site-type attribute.
     *
     * @param string $file - path to XML file
     * @param bool|string $layoutType - optional, return only the bricks for the specific layout type
     * @param bool|string $siteType - optional, return only the bricks for the specific site type
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getTemplateAreasFromXML(
        string $file,
        bool | string $layoutType = false,
        bool | string $siteType = false
    ): array {
        if (!file_exists($file)) {
            return [];
        }

        $Dom = XML::getDomFromXml($file);
        $Path = new DOMXPath($Dom);

        $globalAreas = $Path->query("//quiqqer/bricks/templateAreas/areas/area");

        if ($layoutType) {
            $typeAreas = $Path->query(
                "//quiqqer/bricks/templateAreas/layouts/layout[@layout='$layoutType']/area"
            );
        } else {
            $typeAreas = $Path->query("//quiqqer/bricks/templateAreas/layouts/layout/area");
        }

        if ($siteType) {
            $siteTypeAreas = $Path->query(
                "//quiqqer/bricks/templateAreas/siteTypes/type[@type='$siteType']/area"
            );
        } else {
            $siteTypeAreas = $Path->query(
                "//quiqqer/bricks/templateAreas/siteTypes/type/area"
            );
        }

        $requestedSiteType = $siteType ? self::normalizeAreaSiteType((string)$siteType) : '';
        $list = [];

        foreach ([$globalAreas, $typeAreas, $siteTypeAreas] as $areaNodes) {
            if ($areaNodes === false) {
                continue;
            }

            foreach ($areaNodes as $Area) {
                if (!$Area instanceof DOMElement) {
                    continue;
                }

                if (
                    $requestedSiteType !== ''
                    && !self::matchesAreaSiteType($Area->getAttribute('site-type'), $requestedSiteType)
                ) {
                    continue;
                }

                $list[] = self::parseAreaToArray($Area, $Path);
            }
        }

        return $list;
    }

    private static function matchesAreaSiteType(string $siteTypes, string $requestedSiteType): bool
    {
        $hasRestriction = false;

        foreach (explode(',', $siteTypes) as $siteType) {
            $siteType = trim($siteType);

            if ($siteType === '') {
                continue;
            }

            $hasRestriction = true;

            if (self::normalizeAreaSiteType($siteType) === $requestedSiteType) {
                return true;
            }
        }

        return !$hasRestriction;
    }

    private static function normalizeAreaSiteType(string $siteType): string
    {
        // Existing templates use products/category for quiqqer/products:types/category.
        return preg_replace('~^quiqqer/([^:/]+):types/(.+)$~D', '$1/$2', $siteType) ?? $siteType;
    }

    public static function getGlobalTemplateAreasFromXML(): void
    {
    }

    /**
     * @param string $file
     * @param string $siteType
     */
    public static function getTypeTemplateAreasFromXML(string $file, string $siteType): void
    {
    }

    /**
     * parse a <area> XML node to an array
     *
     * @param DOMNode|DOMElement|DOMNameSpaceNode $Brick
     * @param DOMXPath $Path
     *
     * @return array<string, mixed>
     */
    public static function parseAreaToArray(DOMNode | DOMElement | DOMNameSpaceNode $Brick, DOMXPath $Path): array
    {
        $control = '';
        $name = '';

        if (method_exists($Brick, 'getAttribute')) {
            $control = $Brick->getAttribute('control');
            $name = $Brick->getAttribute('name');
        }

        $hasContent = 1;
        $cacheable = 1;
        $deprecated = 0;
        $recommended = 0;
        $supportsWindowAutoHeight = 0;

        if (
            method_exists($Brick, 'getAttribute')
            && method_exists($Brick, 'hasAttribute')
            && $Brick->hasAttribute('deprecated')
            && (int)$Brick->getAttribute('deprecated') === 1
        ) {
            $deprecated = 1;
        }

        if (
            method_exists($Brick, 'getAttribute')
            && method_exists($Brick, 'hasAttribute')
            && $Brick->hasAttribute('hasContent')
            && (int)$Brick->getAttribute('hasContent') === 0
        ) {
            $hasContent = 0;
        }

        if (
            method_exists($Brick, 'getAttribute')
            && method_exists($Brick, 'hasAttribute')
            && $Brick->hasAttribute('cacheable')
            && (int)$Brick->getAttribute('cacheable') === 0
        ) {
            $cacheable = 0;
        }

        if (
            method_exists($Brick, 'getAttribute')
            && method_exists($Brick, 'hasAttribute')
            && $Brick->hasAttribute('recommended')
            && (int)$Brick->getAttribute('recommended') === 1
        ) {
            $recommended = 1;
        }

        if (
            method_exists($Brick, 'getAttribute')
            && method_exists($Brick, 'hasAttribute')
            && $Brick->hasAttribute('supportsWindowAutoHeight')
            && (int)$Brick->getAttribute('supportsWindowAutoHeight') === 1
        ) {
            $supportsWindowAutoHeight = 1;
        }

        // optional, comma separated categories: they say what a brick is good
        // for, so another package can offer a filtered choice of bricks
        // without naming a control class. A brick without categories is the
        // normal case and stays selectable everywhere.
        $categories = [];

        if (method_exists($Brick, 'getAttribute')) {
            $categories = self::parseBrickCategories($Brick->getAttribute('category'));
        }

        $title = [];
        $description = [];

        $contextNode = $Brick instanceof DOMNameSpaceNode ? $Brick->ownerDocument : $Brick;
        $titleLocale = $Path->query('./title/locale', $contextNode);
        $descLocale = $Path->query('./description/locale', $contextNode);

        if (
            $titleLocale
            && $titleLocale->length
            && $titleLocale->item(0)
            && method_exists($titleLocale->item(0), 'getAttribute')
        ) {
            $title = [
                'group' => $titleLocale->item(0)->getAttribute('group'),
                'var' => $titleLocale->item(0)->getAttribute('var')
            ];
        }

        if (
            $descLocale
            && $descLocale->length
            && $descLocale->item(0)
            && method_exists($descLocale->item(0), 'getAttribute')
        ) {
            $description = [
                'group' => $descLocale->item(0)->getAttribute('group'),
                'var' => $descLocale->item(0)->getAttribute('var')
            ];
        }

        // mockups
        $mockupList = [];
        $mainMockup = null;
        $thumbnailMockup = null;
        $galleryMockups = [];
        $mockups = $Path->query('./mockups/mockup', $contextNode);

        if (
            $mockups
            && $mockups->length
            && $mockups->item(0)
        ) {
            foreach ($mockups as $mockup) {
                if (
                    !method_exists($mockup, 'getAttribute')
                    || empty($mockup->getAttribute('src'))
                ) {
                    continue;
                }

                $src = $mockup->getAttribute('src');
                $src = str_replace(
                    [
                        '{URL_BIN_DIR}',
                        '{URL_OPT_DIR}',
                        '{URL_USR_DIR}',
                        '{BIN_DIR}',
                        '{OPT_DIR}',
                        '{URL_DIR}',
                        '{SYS_DIR}',
                        '{CMS_DIR}',
                        '{USR_DIR}'
                    ],
                    [
                        URL_BIN_DIR,
                        URL_OPT_DIR,
                        URL_USR_DIR,
                        BIN_DIR,
                        OPT_DIR,
                        URL_DIR,
                        SYS_DIR,
                        CMS_DIR,
                        USR_DIR
                    ],
                    $src
                );

                $type = $mockup->getAttribute('type');

                $mockupList[] = $src;

                if ($type === 'preview') {
                    $mainMockup = $src;
                }

                if ($type === 'thumbnail') {
                    $thumbnailMockup = $src;
                }

                if ($type !== 'thumbnail' && $type !== 'preview') {
                    $galleryMockups[] = $src;
                }
            }

            if (
                empty($mainMockup)
                && method_exists($mockups->item(0), 'getAttribute')
                && !empty($mockups->item(0)->getAttribute('src'))
            ) {
                $mainMockup = $mockups->item(0)->getAttribute('src');
            }
        }

        if (empty($thumbnailMockup)) {
            $thumbnailMockup = $mainMockup;
        }

        return [
            'control' => $control,
            'hasContent' => $hasContent,
            'cacheable' => $cacheable,
            'recommended' => $recommended,
            'supportsWindowAutoHeight' => $supportsWindowAutoHeight,
            'categories' => $categories,
            'name' => $name,
            'title' => $title,
            'description' => $description,
            'inheritance' => method_exists($Brick, 'getAttribute') ? $Brick->getAttribute('inheritance') : '',
            'priority' => method_exists($Brick, 'getAttribute') ? $Brick->getAttribute('priority') : '',
            'deprecated' => $deprecated,
            'mockups' => $mockupList,
            'galleryMockups' => $galleryMockups,
            'mockup' => $mainMockup,
            'thumbnail' => $thumbnailMockup
        ];
    }

    /**
     *
     * @param Project $Project
     * @param string $areaName
     *
     * @return bool
     */
    public static function hasInheritance(
        Project $Project,
        string $areaName
    ): bool {
        $template = $Project->getAttribute('template');

        if (!is_string($template) || $template === '') {
            return false;
        }

        // getAreasByProject
        $brickXML = realpath(OPT_DIR . $template . '/bricks.xml');
        $bricks = $brickXML ? self::getTemplateAreasFromXML($brickXML) : [];

        foreach ($bricks as $brickData) {
            if ($brickData['name'] != $areaName) {
                continue;
            }

            if (isset($brickData['inheritance']) && $brickData['inheritance']) {
                return true;
            }

            return false;
        }

        return true;
    }

    /**
     * List of available bricks.xml files
     *
     * @return array<int, string>
     */
    public static function getBricksXMLFiles(): array
    {
        $cache = 'quiqqer/bricks/availableBrickFiles';

        try {
            return QUI\Cache\Manager::get($cache);
        } catch (QUI\Exception) {
        }

        $PKM = QUI::getPackageManager();
        $Projects = QUI::getProjectManager();
        $packages = $PKM->getInstalled();
        $result = [];

        // package bricks
        foreach ($packages as $package) {
            $bricksXML = OPT_DIR . $package['name'] . '/bricks.xml';

            if (file_exists($bricksXML)) {
                $result[] = $bricksXML;
            }
        }

        // project bricks
        $projects = $Projects->getProjects();

        foreach ($projects as $project) {
            $bricksXML = USR_DIR . $project . '/bricks.xml';

            if (file_exists($bricksXML)) {
                $result[] = $bricksXML;
            }
        }


        QUI\Cache\Manager::set($cache, $result);

        return $result;
    }

    /**
     * Return all available attributes for a brick
     *
     * @param Brick $Brick
     * @return array<int, string>
     */
    public static function getAttributesForBrick(Brick $Brick): array
    {
        $attributes = [];
        $files = Panel::getInstance()->getXMLFilesForBricks($Brick);

        // main path
        $type = $Brick->getAttribute('type');
        $type = '\\' . trim($type, '\\');

        $path = '//quiqqer/bricks/brick[@control="' . $type . '"]';
        $cache = 'quiqqer/bricks/' . md5($type) . '/attributes';

        try {
            return QUI\Cache\Manager::get($cache);
        } catch (QUI\Exception) {
        }


        $settingsPath = $path . '/settings/setting';
        $categoriesPath = $path . '/window/categories/category/settings';

        foreach ($files as $file) {
            $Dom = QUI\Utils\Text\XML::getDomFromXml($file);
            $Path = new DOMXPath($Dom);

            // settings
            $settings = $Path->query($settingsPath);

            if ($settings) {
                foreach ($settings as $Setting) {
                    if (method_exists($Setting, 'getAttribute')) {
                        $attributes[] = $Setting->getAttribute('name');
                    }
                }
            }

            // categories
            $categories = $Path->query($categoriesPath);

            if ($categories) {
                /* @var $Settings DOMElement */
                foreach ($categories as $Settings) {
                    if (!($Settings instanceof DOMElement)) {
                        continue;
                    }

                    $children = $Settings->childNodes;

                    /* @var $Child DOMElement */
                    foreach ($children as $Child) {
                        if (!($Child instanceof DOMElement)) {
                            continue;
                        }

                        switch ($Child->nodeName) {
                            case 'input':
                            case 'textarea':
                                $attributes[] = $Child->getAttribute('conf');
                                break;
                        }
                    }
                }
            }
        }

        QUI\Cache\Manager::set($cache, $attributes);

        return $attributes;
    }

    /**
     * Convert the data-* attribute editor entries into the associative
     * name/value map that QUI\Components\Controls\Button expects.
     *
     * The editor (package/quiqqer/components/bin/Controls/DataAttributes)
     * stores a list of entries carrying the full attribute name, e.g.
     * [['name' => 'data-foo', 'value' => 'bar'], ...]. The button component
     * wants a map without the data- prefix (it prepends the prefix again on
     * output), so the prefix is stripped here.
     *
     * @param mixed $entries Stored editor entries (list or JSON string)
     * @return array<string, string> Associative data attribute map without prefix
     */
    public static function dataAttributesFromEntries(mixed $entries): array
    {
        if (is_string($entries)) {
            $entries = json_decode($entries, true);
        }

        if (!is_array($entries)) {
            return [];
        }

        $normalized = [];

        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $name = strtolower(trim((string)($entry['name'] ?? '')));

            if (!str_starts_with($name, 'data-')) {
                continue;
            }

            $name = substr($name, 5);

            if ($name === '') {
                continue;
            }

            $normalized[$name] = (string)($entry['value'] ?? '');
        }

        return $normalized;
    }

    /**
     * Clean a user entered anchor (fragment id) for deep links, e.g. to an
     * accordion entry.
     *
     * Uses the same rules as site URLs: forbidden URL signs are removed and
     * whitespace becomes the URL space character. Case and umlauts are kept,
     * so the anchor stays what the editor entered.
     *
     * Mirrors cleanup() / finalize() in package/quiqqer/bricks/bin/utils/Anchor.
     *
     * @param string $anchor Raw anchor, a leading "#" is allowed
     * @return string Cleaned anchor, empty if nothing usable is left
     */
    public static function cleanupAnchor(string $anchor): string
    {
        $anchor = (string)preg_replace('/\s+/u', ' ', $anchor);
        $anchor = QUI\Projects\Site\Utils::clearUrl($anchor);

        return trim($anchor, QUI\Rewrite::URL_SPACE_CHARACTER . ' ');
    }

    /**
     * Normalise the "category" attribute of a brick definition.
     *
     * Categories are a free vocabulary, written as a comma separated list, so
     * a brick can belong to more than one. They are lowercased and trimmed;
     * empty entries are dropped and every category appears once.
     *
     * @param mixed $category Raw attribute value
     * @return array<int, string>
     */
    public static function parseBrickCategories(mixed $category): array
    {
        if (!is_string($category) || trim($category) === '') {
            return [];
        }

        $categories = [];

        foreach (explode(',', $category) as $entry) {
            $entry = strtolower(trim($entry));

            if ($entry === '' || in_array($entry, $categories, true)) {
                continue;
            }

            $categories[] = $entry;
        }

        return $categories;
    }

    /**
     * All available brick definitions that carry the given category.
     *
     * Answers "can this system do X at all", not "does this project already
     * contain such a brick" - the definitions come from the installed
     * packages, not from the project's bricks.
     *
     * @param string $category
     * @return array<int, array<string, mixed>>
     */
    public static function getBrickDefinitionsByCategory(string $category): array
    {
        $category = strtolower(trim($category));

        if ($category === '') {
            return [];
        }

        $bricks = Manager::init()?->getAvailableBricks() ?? [];

        return array_values(
            array_filter($bricks, static function (array $brick) use ($category): bool {
                return isset($brick['categories'])
                    && is_array($brick['categories'])
                    && in_array($category, $brick['categories'], true);
            })
        );
    }

    /**
     * Prefix that every externally supplied brick parameter carries as a brick
     * setting. Brick::setSetting() writes straight through to the control, so
     * an unprefixed passthrough would let a visitor overwrite real settings
     * (a system prompt, a recipient address). With the prefix a collision is
     * structurally impossible and a brick opts in by reading "param-<name>".
     */
    public const BRICK_PARAM_PREFIX = 'param-';

    /**
     * Normalise the brick parameters handed in by an untrusted client.
     *
     * Accepts the JSON string sent by BrickWindow (or an already decoded map)
     * and returns a validated map keyed by the prefixed setting name. Only
     * simple scalars survive; names follow the same rule as data attribute
     * names, so nothing nested or markup-like can be smuggled in.
     *
     * Applying the prefix is idempotent: a name that already carries it is
     * taken as is instead of being prefixed twice. A brick that hands its own
     * parameters on to a nested brick holds them under the prefixed name and
     * would otherwise produce "param-param-<name>" - silently wrong rather
     * than rejected, because the doubled name passes the name rule. This
     * opens no door: the result stays inside the reserved "param-" namespace,
     * so a real setting remains unreachable either way.
     *
     * @param mixed $brickParams Raw parameters (JSON string or array)
     * @return array<string, string> Validated map, keys already prefixed
     */
    public static function brickParamsFromRequest(mixed $brickParams): array
    {
        if (is_string($brickParams)) {
            $brickParams = json_decode($brickParams, true);
        }

        if (!is_array($brickParams)) {
            return [];
        }

        $normalized = [];

        foreach ($brickParams as $name => $value) {
            $name = strtolower(trim((string)$name));

            if (str_starts_with($name, self::BRICK_PARAM_PREFIX)) {
                $name = substr($name, strlen(self::BRICK_PARAM_PREFIX));
            }

            if ($name === '' || !preg_match('/^[a-z0-9][a-z0-9_-]*$/', $name)) {
                continue;
            }

            if (!is_scalar($value) || is_bool($value)) {
                continue;
            }

            $normalized[self::BRICK_PARAM_PREFIX . $name] = (string)$value;
        }

        return $normalized;
    }
}
