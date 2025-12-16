<?php

declare(strict_types=1);

/*
 * Copyright (c) 2022 Heimrich & Hannot GmbH
 *
 * @license LGPL-3.0-or-later
 */

namespace HeimrichHannot\TinySliderBundle\Util;

use Contao\Controller;
use Contao\StringUtil;
use Contao\System;
use HeimrichHannot\TinySliderBundle\Asset\FrontendAssets;
use HeimrichHannot\TinySliderBundle\EventListener\CacheListener;
use HeimrichHannot\TinySliderBundle\Model\TinySliderConfigModel;
use Psr\Cache\InvalidArgumentException;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

class Config
{
    /**
     * Get tiny slider attributes from config model or config model id.
     *
     * @param string $container Selector of the tiny slider container
     *
     * @throws InvalidArgumentException
     */
    public function getAttributes($config, $container = '.tiny-slider-container'): string
    {
        $cache = new FilesystemAdapter(
            CacheListener::CACHE_NAMESPACE,
            0,
            System::getContainer()->get('kernel')->getCacheDir(),
        );
        $cacheItem = $cache->getItem(CacheListener::getCacheKey((int) (is_numeric($config) ? $config : $config->id)));
        $configData = $cacheItem->get();

        if (System::getContainer()->getParameter('kernel.debug') === true || !$cacheItem->isHit() || empty($configData)) {
            if (is_numeric($config)) {
                /** @var TinySliderConfigModel $adapter */
                $adapter = System::getContainer()->get('contao.framework')->getAdapter(TinySliderConfigModel::class);
                $config = $adapter->findById((int) $config);
            }

            if ($config === null) {
                return '';
            }

            $configData = $this->createConfig($config);
            $configData['container'] = $container;
            $configData['language'] = $GLOBALS['TL_LANGUAGE'];

            $translator = System::getContainer()->get('translator');
            $configData['navAriaLabel'] = $translator->trans('huh.tiny_slider.nav.aria_label.default');
            $configData['dotAriaLabel'] = $translator->trans('huh.tiny_slider.nav.dot.aria_label.default');
            $configData['dotCurrentAriaLabel'] = $translator->trans('huh.tiny_slider.nav.dot.current_aria_label.default');

            $cacheItem->expiresAfter(\DateInterval::createFromDateString('4 hour'));
            $cacheItem->set($configData);

            $cache->save($cacheItem);
        }

        System::getContainer()->get(FrontendAssets::class)->addFrontendAssets();

        $configData['container'] = $container;

        return ' data-tiny-slider-config="' . htmlspecialchars(json_encode($configData), ENT_QUOTES, \Contao\Config::get('characterSet')) . '"';
    }

    /**
     * @return mixed[]
     */
    public function createConfig($objConfig, $palette = 'default'): array
    {
        Controller::loadDataContainer('tl_tiny_slider_spread');

        $configModelAdapter = System::getContainer()->get('contao.framework')->getAdapter(TinySliderConfigModel::class);

        $arrConfig = [];

        $translations = System::getContainer()->get('translator')->getCatalogue()->all();
        $messages = $translations['messages'];

        $fields = System::getContainer()->get('huh.tiny_slider.util.dca')->getPaletteFields(
            $palette,
            $GLOBALS['TL_DCA']['tl_tiny_slider_spread'],
            'tl_tiny_slider_config',
        );

        $data = array_intersect_key($objConfig->row(), $fields);

        foreach ($data as $key => $value) {
            if (!str_contains((string) $key, 'tinySlider_')) {
                continue;
            }

            if (!isset($GLOBALS['TL_DCA']['tl_tiny_slider_spread']['fields'][$key])) {
                continue;
            }

            $arrData = $GLOBALS['TL_DCA']['tl_tiny_slider_spread']['fields'][$key];

            $tinySliderKey = substr((string) $key, \strlen('tinySlider_')); // trim tinySlider_ prefix

            if (isset($arrData['eval']['rgxp']) && $arrData['eval']['rgxp'] === 'digit') {
                $value = (int) $value;
            }

            if ($arrData['inputType'] === 'checkbox' && !isset($arrData['eval']['multiple'])) {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }

            if (\is_string($value) && isset($messages[$value])) {
                $value = System::getContainer()->get('translator')->trans($value);
            }

            if (isset($arrData['eval']['tinySliderArray']) && $value !== '') {
                $arrayKey = key($arrData['eval']['tinySliderArray']);
                $arrConfig[$arrayKey][$arrData['eval']['tinySliderArray'][$arrayKey]] = $value;

                continue;
            }

            if ((isset($arrData['eval']['multiple']) && $arrData['eval']['multiple']) || $arrData['inputType'] === 'multiColumnEditor') {
                $value = StringUtil::deserialize($value, true);
            }

            // check type as well, otherwise
            if ($value === '') {
                continue;
            }

            if ($key) {
                $arrConfig[$tinySliderKey] = $value;
            }
        }

        $arrResponsive = [];

        if ($palette !== 'responsive' && isset($arrConfig['responsive'])) {
            $value = $arrConfig['responsive'];

            // sort by breakpoint asc in order to maintain mobile first
            usort($value, static fn (array $a, array $b): int => $a['breakpoint'] <=> $b['breakpoint']);

            foreach ($value as $config) {
                if (empty($config['configuration'])) {
                    continue;
                }

                $objResponsiveConfig = $configModelAdapter->findById($config['configuration']);

                if ($objResponsiveConfig === null) {
                    continue;
                }

                $responsiveConfig = $this->createConfig($objResponsiveConfig, 'responsive');

                // only add differences between parent config or previous breakpoint responsive config
                if ($arrResponsive === []) {
                    $intersectArr = array_map(unserialize(...), array_intersect(array_map(serialize(...), $responsiveConfig), array_map(serialize(...), $arrConfig)));
                    $arrResponsive[$config['breakpoint']] = array_merge($intersectArr, $responsiveConfig);
                }
                else {
                    $prevResponsiveConfig = end($arrResponsive);
                    $arrResponsive[$config['breakpoint']] = array_merge($prevResponsiveConfig, $responsiveConfig);
                }

                $arrResponsive[$config['breakpoint']] = $responsiveConfig;
            }

            unset($arrConfig['responsive']);
        }

        if ($arrResponsive !== []) {
            $arrConfig['responsive'] = $arrResponsive;
        }

        return $arrConfig;
    }

    public function getTinySliderContainerSelectorFromModel($objConfig): string
    {
        return '.' . $this->getTinySliderCssClassFromModel($objConfig) . ' .tiny-slider-container';
    }

    public function getTinySliderCssClassFromModel($objConfig): string
    {
        $strClass = $this->stripNamespaceFromClassName($objConfig);

        return 'tiny-slider-' . substr(md5($strClass . '_' . $objConfig->id), 0, 6);
    }

    public function stripNamespaceFromClassName($obj): string
    {
        $classname = $obj::class;

        if (preg_match('@\\\\([\w]+)$@', $classname, $matches)) {
            return $matches[1];
        }

        return $classname;
    }

    /**
     * Get CSS Class from config model or config model id.
     *
     * @param int|TinySliderConfigModel $config
     */
    public function getCssClass($config): string
    {
        if (is_numeric($config)) {
            /** @var TinySliderConfigModel $adapter */
            $adapter = System::getContainer()->get('contao.framework')->getAdapter(TinySliderConfigModel::class);
            $config = $adapter->findById((int) $config);
        }

        if ($config === null) {
            return '';
        }

        return $this->getTinySliderCssClassFromModel($config) . ((string) $config->cssClass !== '' ? ' ' . $config->cssClass : '') . ' tiny-slider-uid-' . uniqid() . ' tiny-slider';
    }

    /**
     * @return TinySliderConfigModel
     */
    public function createSettings(array $data, TinySliderConfigModel $config)
    {
        Controller::loadDataContainer('tl_tiny_slider_spread');

        $settings = $config;

        foreach ($data as $key => $value) {
            if (!str_starts_with((string) $key, 'tinySlider')) {
                continue;
            }

            $data = &$GLOBALS['TL_DCA']['tl_tiny_slider_spread']['fields'][$key];

            if ((isset($data['eval']['multiple']) && $data['eval']['multiple']) || $key === 'tinySliderOrderSRC') {
                $value = StringUtil::deserialize($value, true);
            }

            $settings->{$key} = $value;
        }

        return $settings;
    }
}
