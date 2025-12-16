<?php

declare(strict_types=1);

/*
 * Copyright (c) 2022 Heimrich & Hannot GmbH
 *
 * @license LGPL-3.0-or-later
 */

namespace HeimrichHannot\TinySliderBundle\Asset;

use Contao\System;
use HeimrichHannot\EncoreContracts\PageAssetsTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

class FrontendAssets implements ServiceSubscriberInterface
{
    use PageAssetsTrait;

    public function setContainer(ContainerInterface|null $container): void
    {
        $this->container = $container;
    }

    /**
     * Set up the frontend assets needed for tiny slider bundle.
     */
    public function addFrontendAssets(): void
    {
        $request = System::getContainer()->get('request_stack')->getCurrentRequest();

        if ($request && System::getContainer()->get('contao.routing.scope_matcher')->isFrontendRequest($request)) {
            $this->addPageEntrypoint('contao-tiny-slider-bundle', [
                'TL_CSS' => [
                    'tiny-slider' => 'bundles/contaotinyslider/tiny-slider.css',
                ],
                'TL_JAVASCRIPT' => [
                    'tiny-slider' => 'bundles/contaotinyslider/tiny-slider.js',
                    'contao-tiny-slider-bundle' => 'bundles/contaotinyslider/contao-tiny-slider-bundle.js',
                ],
            ]);
            $this->addPageEntryPoint('contao-tiny-slider-bundle-theme', [
                'TL_CSS' => [
                    'contao-tiny-slider-bundle' => 'bundles/contaotinyslider/contao-tiny-slider-bundle-theme.css',
                ],
            ]);
        }
    }
}
