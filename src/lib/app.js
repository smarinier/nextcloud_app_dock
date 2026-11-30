/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { loadState } from '@nextcloud/initial-state'
import { translate as t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'
import SettingsIcon from '../../img/dock-settings.svg'

/**
 * The settings pages are not an app of the navigation: they are given an entry of their own,
 * to which their bookmarks are attached.
 */
function getSettingsApp() {
	const entry = loadState('core', 'settingsNavEntries', {}).settings

	return {
		id: 'settings',
		name: entry?.name ?? t('app_dock', 'Settings'),
		href: entry?.href ?? generateUrl('/settings/user'),
		icon: SettingsIcon,
	}
}

/**
 * Sorts the apps and the settings with an order. The apps out of the order come after the others,
 * in their own order, and the settings last.
 *
 * @param {Array<object>} apps Apps of the navigation
 * @param {string[]} order Order of the apps
 */
function orderApps(apps, order) {
	const rank = (app) => (order.includes(app.id) ? order.indexOf(app.id) : Infinity)

	return [...apps, getSettingsApp()].sort((a, b) => {
		const ra = rank(a)
		const rb = rank(b)

		return ra === rb ? 0 : (ra < rb ? -1 : 1)
	})
}

const isSettingsPage = () => window.location.pathname.startsWith(generateUrl('/settings/'))

/**
 * App of the current page, the settings pages included.
 */
function getActiveApp() {
	const app = Object.values(loadState('core', 'apps', {})).find((app) => app.active)

	return app ?? (isSettingsPage() ? getSettingsApp() : null)
}

/**
 * The apps menu of the header is mounted by the core scripts, possibly after the dock.
 */
function getHeaderAppMenu() {
	return new Promise((resolve) => {
		const header = document.querySelector('#header')
		const find = () => header?.querySelector('.app-menu')

		if (!header || find()) {
			resolve(find() ?? null)

			return
		}

		const observer = new MutationObserver(() => {
			if (find()) {
				observer.disconnect()
				resolve(find())
			}
		})

		observer.observe(header, { childList: true, subtree: true })
	})
}

export { getActiveApp, getHeaderAppMenu, getSettingsApp, orderApps }
