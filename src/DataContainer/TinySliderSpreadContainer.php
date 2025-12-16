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
    public const string PALETTE_DEFAULT = 'default';

    public const string PALETTE_PRESETCONFIG = 'presetConfig';

    public const string PALETTE_GALLERY = 'gallery';

    public const string PALETTE_CONTENT = 'tiny-slider';

    public const string PALETTE_CONTENT_SLIDER_START = 'tiny-slider-content-start';

    public const string PALETTE_CONTENT_SLIDER_END = 'tiny-slider-content-end';

    public const string PALETTE_CONFIG_RESPONSIVE = 'responsive';

    public const string PALETTE_CONFIG_BASE = 'flat';

    /**
     * @param DataContainer $dc
     */
    public function onTinySliderCustomTplOptionsCallback($dc): array
    {
        return Backend::getTemplateGroup('ce_' . $dc->activeRecord->type);
    }
}
