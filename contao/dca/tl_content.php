<?php

declare(strict_types=1);

$dc = &$GLOBALS['TL_DCA']['tl_content'];

/*
 * Palettes
 */
$dc['palettes']['tiny-slider-content-start'] = '{type_legend},type,headline;{tiny_slider_config},tinySliderConfig;{template_legend:collapsed},customTpl;{protected_legend:collapsed},protected;{expert_legend:collapsed},guests,cssID,space;{invisible_legend:collapsed},invisible,start,stop';
$dc['palettes']['tiny-slider-content-stop'] = '{type_legend},type,headline;{template_legend:collapsed},customTpl;{protected_legend:collapsed},protected;{expert_legend:collapsed},guests;{invisible_legend:collapsed},invisible,start,stop';
$dc['palettes']['tiny-slider-content-separator'] = '{type_legend},type,headline;{template_legend:collapsed},customTpl;{protected_legend:collapsed},protected;{expert_legend:collapsed},guests,cssID,space;{invisible_legend:collapsed},invisible,start,stop';
