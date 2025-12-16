<?php

declare(strict_types=1);

/*
 * Copyright (c) 2021 Heimrich & Hannot GmbH
 *
 * @license LGPL-3.0-or-later
 */

namespace HeimrichHannot\TinySliderBundle\ConfigElementType;

use HeimrichHannot\ConfigElementTypeBundle\ConfigElementType\ConfigElementData;
use HeimrichHannot\ConfigElementTypeBundle\ConfigElementType\ConfigElementResult;
use HeimrichHannot\ConfigElementTypeBundle\ConfigElementType\ConfigElementTypeInterface;
use HeimrichHannot\TinySliderBundle\Asset\FrontendAssets;
use HeimrichHannot\TinySliderBundle\Frontend\Gallery;
use HeimrichHannot\TinySliderBundle\Model\TinySliderConfigModel;
use HeimrichHannot\TinySliderBundle\Util\Config;
use HeimrichHannot\UtilsBundle\Template\TemplateUtil;
use Twig\Environment;

class TinySliderConfigElementType implements ConfigElementTypeInterface
{
    /**
     * @var TemplateUtil
     */
    protected TemplateUtil $templateUtil;

    public function __construct(
        Environment $twig,
        private readonly FrontendAssets $frontendAssets,
        protected Config $tsConfigUtil,
        TemplateUtil $templateUtil,
    ) {
        $this->templateUtil = $templateUtil;
    }

    /**
     * Return the reader config element type alias.
     */
    public static function getType(): string
    {
        return 'tiny_slider';
    }

    /**
     * Return the reader config element type palette.
     */
    public function getPalette(string $prependPalette, string $appendPalette): string
    {
        return $prependPalette
            . '{config_legend},tinySliderConfig,imageSelectorField,imageField,tinySliderSortBy,orderField,imgSize;'
            . $appendPalette;
    }

    public function applyConfiguration(ConfigElementData $configElementData): ConfigElementResult
    {
        $configuration = $configElementData->getConfiguration();
        $item = $configElementData->getItemData();

        if (!$configuration->tinySliderConfig || !($tinySliderConfig = TinySliderConfigModel::findById($configuration->tinySliderConfig))) {
            return new ConfigElementResult(ConfigElementResult::TYPE_NONE, null);
        }

        if (
            ($imageSelectorField = $configuration->imageSelectorField) && !$item[$imageSelectorField]
            || !($imageField = $configuration->imageField) || !$item[$imageField]
        ) {
            return new ConfigElementResult(ConfigElementResult::TYPE_NONE, null);
        }

        $this->frontendAssets->addFrontendAssets();

        $config = [
            'tinySliderMultiSRC' => $item[$imageField],
            'tinySliderUseHomeDir' => $item['tinySliderUseHomeDir'],
            'tinySliderFullsize' => $item['tinySliderFullsize'],
            'tinySliderNumberOfItems' => $item['tinySliderNumberOfItems'],
            'tinySliderCustomTpl' => $item['tinySliderCustomTpl'],
            'tinySliderGalleryTpl' => $item['tinySliderGalleryTpl'],
            'tinySliderConfig' => $tinySliderConfig->id,
        ];

        if ($configuration->orderField && ($item[$configuration->orderField] ?? false)) {
            $config['tinySliderOrderSRC'] = $item[$configuration->orderField];
            $config['tinySliderSortBy'] = 'custom';
        }
        else {
            $config['tinySliderSortBy'] = $configuration->tinySliderSortBy;
        }

        if ($configuration->imgSize) {
            $config['tinySliderSize'] = $configuration->imgSize;
        }
        else {
            $config['tinySliderSize'] = $item['tinySliderSize'];
        }

        $gallery = new Gallery($this->tsConfigUtil->createSettings($config, $tinySliderConfig));
        $galleryImages = $gallery->getImages();
        $tinySliderGallery = [
            'html' => $this->templateUtil->renderTwigTemplate('tiny_slider_config_element', [
                'tinySliderSlides' => $galleryImages,
                'config' => $tinySliderConfig->id,
            ]),
            'images' => $galleryImages,
        ];

        return new ConfigElementResult(ConfigElementResult::TYPE_FORMATTED_VALUE, $tinySliderGallery);
    }
}
