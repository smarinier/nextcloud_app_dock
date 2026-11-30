<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\AppDock\Service;

use OCP\Defaults;

/**
 * Default colors of the dock, derived from the theming colors.
 */
class Color
{
    public function __construct(protected Defaults $defaults)
    {
    }

    public function adjustBrightness(string $hexCode, float $adjustPercent): string
    {
        $hexCode = ltrim($hexCode, '#');

        if (3 === strlen($hexCode)) {
            $hexCode = $hexCode[0].$hexCode[0].$hexCode[1].$hexCode[1].$hexCode[2].$hexCode[2];
        }

        $hexCode = array_map('hexdec', str_split($hexCode, 2));

        foreach ($hexCode as &$color) {
            $adjustableLimit = $adjustPercent < 0 ? $color : 255 - $color;
            $adjustAmount = ceil($adjustableLimit * $adjustPercent);

            $color = str_pad(dechex((int) ($color + $adjustAmount)), 2, '0', STR_PAD_LEFT);
        }

        return '#'.implode($hexCode);
    }

    public function getPrimaryColor(): string
    {
        return $this->defaults->getColorPrimary();
    }

    public function getDarkenPrimaryColor(): string
    {
        return $this->adjustBrightness($this->getPrimaryColor(), -0.2);
    }

    public function getDarkenPrimaryColor2(): string
    {
        return $this->adjustBrightness($this->getPrimaryColor(), -0.3);
    }

    public function getTextColorPrimary(): string
    {
        return $this->defaults->getTextColorPrimary();
    }
}
