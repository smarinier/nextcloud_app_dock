/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

/**
 * The settings pages preview their changes on the dock of the page, until they are saved.
 */

const PREVIEW_EVENT = 'app-dock:preview'
const STYLE_ID = 'app-dock-preview-colors'

/**
 * Sends the configuration to preview to the dock.
 *
 * @param {object} config Configuration of the dock, as given by the server to the dock
 */
function previewDock(config) {
	window.dispatchEvent(new CustomEvent(PREVIEW_EVENT, { detail: config }))
}

/**
 * @param {(config: object) => void} handler Applies a configuration to the dock
 * @return {() => void} Removes the handler
 */
function onDockPreview(handler) {
	const listener = (event) => handler(event.detail)

	window.addEventListener(PREVIEW_EVENT, listener)

	return () => window.removeEventListener(PREVIEW_EVENT, listener)
}

/**
 * @param {string} color Color as #rgb or #rrggbb
 */
function toLongHex(color) {
	return color.length === 4 ? `#${color[1]}${color[1]}${color[2]}${color[2]}${color[3]}${color[3]}` : color
}

/**
 * CSS variables of a theme, computed as by the stylesheet of the server.
 *
 * @param {object} config Configuration holding the colors
 * @param {string} prefix Prefix of the keys of the theme
 */
function getColorVars(config, prefix) {
	const opacity = Math.round(config[`${prefix}background-color-opacity`] * 255 / 100).toString(16).padStart(2, '0')

	return {
		'background-color': `${toLongHex(config[`${prefix}background-color`])}${opacity}`,
		'background-color-to': `${toLongHex(config[`${prefix}background-color-to`])}${opacity}`,
		'current-app-background-color': config[`${prefix}current-app-background-color`],
		'text-color': config[`${prefix}text-color`],
		'icon-invert-filter': `${config[`${prefix}icon-invert-filter`]}%`,
		'icon-opacity': config[`${prefix}icon-opacity`] / 100,
	}
}

/**
 * @param {object} vars CSS variables of a theme
 */
function toDeclarations(vars) {
	return Object.entries(vars).map(([key, value]) => `--app-dock-${key}: ${value};`).join(' ')
}

/**
 * Overrides the colors of the stylesheet of the server, with the same selectors.
 *
 * @param {object} config Configuration holding the colors
 * @param {string} darkPrefix Prefix of the keys of the dark theme, empty when both themes share the colors
 */
function previewColors(config, darkPrefix = 'dark-mode-') {
	const light = toDeclarations(getColorVars(config, ''))
	const dark = toDeclarations(getColorVars(config, darkPrefix))
	let style = document.getElementById(STYLE_ID)

	if (!style) {
		style = document.createElement('style')
		style.id = STYLE_ID
		document.head.appendChild(style)
	}

	style.textContent = `
		:root { ${light} }
		@media (prefers-color-scheme: dark) { :root { ${dark} } }
		body[data-theme-dark], body[data-theme-dark-highcontrast] { ${dark} }
		body[data-theme-light], body[data-theme-light-highcontrast] { ${light} }
	`
}

export { onDockPreview, previewColors, previewDock }
