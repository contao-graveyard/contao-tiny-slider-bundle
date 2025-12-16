<?php

declare(strict_types=1);

/*
 * Copyright (c) 2021 Heimrich & Hannot GmbH
 *
 * @license LGPL-3.0-or-later
 */

namespace HeimrichHannot\TinySliderBundle\EventListener;

use Contao\CoreBundle\Framework\ContaoFramework;
use HeimrichHannot\ListBundle\Event\ListBeforeRenderEvent;
use HeimrichHannot\TinySliderBundle\Asset\FrontendAssets;
use HeimrichHannot\TinySliderBundle\Model\TinySliderConfigModel;
use HeimrichHannot\TinySliderBundle\Util\Config;
use Terminal42\ServiceAnnotationBundle\Annotation\ServiceTag;

class ListBeforeRenderListener
{
    public function __construct(
        private readonly ContaoFramework $contaoFramework,
        private readonly Config $configUtil,
        private readonly FrontendAssets $frontendAssets,
    ) {
    }

    /**
     * @ServiceTag("kernel.event_listener", event="huh.list.event.list_before_render")
     */
    public function onListBeforeRender(ListBeforeRenderEvent $event): void
    {
        $templateData = $event->getTemplateData();
        $listConfig = $event->getListConfig();

        /** @var TinySliderConfigModel $tinyConfigModel */
        $tinyConfigModel = $this->contaoFramework->getAdapter(TinySliderConfigModel::class);

        if ($listConfig->addTinySlider && null !== ($config = $tinyConfigModel->findById($listConfig->tinySliderConfig))) {
            $dataAttributes = $templateData['dataAttributes'] ?: '';
            $dataAttributes .= $this->configUtil->getAttributes($config);
            $templateData['wrapperClass'] = $this->configUtil->getCssClass($config);
            $templateData['dataAttributes'] = $dataAttributes;
            $templateData['itemsClass'] = 'tiny-slider-container';

            $this->frontendAssets->addFrontendAssets();

            $event->setTemplateData($templateData);
        }
    }
}
