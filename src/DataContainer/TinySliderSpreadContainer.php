<?php

declare(strict_types=1);

/*
 * Copyright (c) 2021 Heimrich & Hannot GmbH
 *
 * @license LGPL-3.0-or-later
 */

namespace HeimrichHannot\TinySliderBundle\DataContainer;

use Contao\Backend;
use Contao\DataContainer;

class TinySliderSpreadContainer
{
    public const PALETTE_DEFAULT = 'default';

    public const PALETTE_PRESETCONFIG = 'presetConfig';

    public const PALETTE_GALLERY = 'gallery';

    public const PALETTE_CONTENT = 'tiny-slider';

    public const PALETTE_CONTENT_SLIDER_START = 'tiny-slider-content-start';

    public const PALETTE_CONTENT_SLIDER_END = 'tiny-slider-content-end';

    public const PALETTE_CONFIG_RESPONSIVE = 'responsive';

    public const PALETTE_CONFIG_BASE = 'flat';

    /**
     * @param DataContainer $dc
     */
    public function onTinySliderCustomTplOptionsCallback($dc)
    {
        return Backend::getTemplateGroup('ce_' . $dc->activeRecord->type);
    }
}
