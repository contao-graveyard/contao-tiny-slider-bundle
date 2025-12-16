<?php

declare(strict_types=1);

/*
 * Copyright (c) 2021 Heimrich & Hannot GmbH
 *
 * @license LGPL-3.0-or-later
 */

namespace HeimrichHannot\TinySliderBundle\Twig;

use HeimrichHannot\TinySliderBundle\Asset\FrontendAssets;
use HeimrichHannot\TinySliderBundle\Util\Config;
use Psr\Cache\InvalidArgumentException;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerAwareTrait;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class TinySliderExtension extends AbstractExtension implements ContainerAwareInterface
{
    // ToDo: Deprecated since Sf 6
    use ContainerAwareTrait;

    /**
     * Get list of twig filters.
     *
     * @return array|TwigFilter[]
     */
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('tiny_slider_wrapper_class', $this->getWrapperClass(...)),
            new TwigFilter('tiny_slider_container_attributes', $this->getContainerAttributes(...)),
        ];
    }

    /**
     * Get tiny slider wrapper CSS class for given tiny slider config.
     *
     * @param int|null $config Tiny slider config id
     *
     * @return string Wrapper CSS class
     */
    public function getWrapperClass(int|null $config = null): string
    {
        if (!$config) {
            return '';
        }

        $this->container->get(FrontendAssets::class)->addFrontendAssets();

        return $this->container->get(Config::class)->getCssClass($config);
    }

    /**
     * Get tiny slider container data attributes for given tiny slider config.
     *
     * @return string                   Data attributes as string
     * @throws InvalidArgumentException
     */
    public function getContainerAttributes(int|null $config = null, string $containerSelector = '.tiny-slider-container'): string
    {
        if (!$config) {
            return '';
        }

        $this->container->get(FrontendAssets::class)->addFrontendAssets();

        return $this->container->get(Config::class)->getAttributes($config, $containerSelector);
    }
}
