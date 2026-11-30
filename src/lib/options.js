/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { translate as t } from '@nextcloud/l10n'

/**
 * Positions of the dock, shared by the administration and the personal settings, as the sizes below.
 * Except at the bottom with a permanent display, the dock is hidden and shown over the content.
 */
const positions = [
	{ id: 'left', label: t('app_dock', 'Left') },
	{ id: 'right', label: t('app_dock', 'Right') },
	{ id: 'bottom', label: t('app_dock', 'Bottom') },
	{ id: 'bottom-permanent', label: t('app_dock', 'Bottom (permanent display)') },
	{ id: 'top', label: t('app_dock', 'Top') },
]

// Keys of the colors of a theme, without the prefix of the theme.
const COLOR_KEYS = [
	'background-color',
	'background-color-to',
	'background-color-opacity',
	'current-app-background-color',
	'text-color',
	'icon-invert-filter',
	'icon-opacity',
]

const dockSizes = [
	{ id: 'big', label: t('app_dock', 'Big') },
	{ id: 'normal', label: t('app_dock', 'Normal') },
	{ id: 'small', label: t('app_dock', 'Reduced') },
]

const positionsHelp = t('app_dock', 'Except at the bottom with a permanent display, the dock is shown over the content when the pointer reaches the edge of the window, or the sides of the header at the top.')

/**
 * @param {string} position Position chosen in the settings
 * @return {{position: string, 'auto-hide': boolean}} Position of the dock, and its automatic hiding
 */
function resolvePosition(position) {
	return {
		position: position === 'bottom-permanent' ? 'bottom' : position,
		'auto-hide': position !== 'bottom-permanent',
	}
}

export { COLOR_KEYS, dockSizes, positions, positionsHelp, resolvePosition }
