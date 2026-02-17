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

class Dca
{
    public function getPaletteFields($strPalette, array $dc, $table = 'tl_tiny_slider_spread', $type = 'palettes'): array
    {
        Controller::loadDataContainer($table);

        $boxes = StringUtil::trimsplit(';', $GLOBALS['TL_DCA'][$table][$type][$strPalette] ?? null);

        $arrFields = [];

        if (!empty($boxes)) {
            foreach ($boxes as $k => $v) {
                $eCount = 1;
                $boxes[$k] = StringUtil::trimsplit(',', $v);

                foreach ($boxes[$k] as $kk => $vv) {
                    if (preg_match('/^\[.*\]$/', (string) $vv)) {
                        ++$eCount;

                        continue;
                    }

                    if (preg_match('/^\{.*\}$/', (string) $vv)) {
                        unset($boxes[$k][$kk]);
                    }
                    else {
                        if (isset($GLOBALS['TL_DCA'][$table]['fields'][$vv])) {
                            $arrField = $GLOBALS['TL_DCA'][$table]['fields'][$vv];
                        }
                        elseif (isset($dc['fields'][$vv])) {
                            $arrField = $dc['fields'][$vv];
                        }
                        else {
                            continue;
                        }

                        $arrFields[$vv] = $arrField;

                        // orderSRC support // ToDo: Drop (Not supported in C5 anymore)
                        if (isset($arrField['eval']['orderField'], $GLOBALS['TL_DCA'][$table]['fields'][$arrField['eval']['orderField']])) {
                            $arrFields[$arrField['eval']['orderField']] = $GLOBALS['TL_DCA'][$table]['fields'][$arrField['eval']['orderField']];
                        }
                    }
                }
            }

            // Unset a box if it does not contain any fields
            // ToDo: $k and $eCount are undefined
            if (\count($boxes[$k]) < $eCount) {
                unset($boxes[$k]);
            }
        }

        return $arrFields;
    }
}
