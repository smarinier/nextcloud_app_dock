/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

const url = (path) => generateUrl(`/apps/app_dock${path}`)
const cache = {}

/**
 * Shares the result of a loader between the calls with the same key.
 *
 * @param {string} key Cache key
 * @param {() => Promise<unknown>} loader Loads the value
 */
function cached(key, loader) {
	if (!cache[key]) {
		cache[key] = loader()
	}

	return cache[key]
}

const getDockConfig = () => cached('dock', async () => (await axios.get(url('/dock/config'))).data)

const getApps = () => cached('apps', async () => (await axios.get(url('/apps'))).data)

const getAdminConfig = async () => (await axios.get(url('/admin/config'))).data

const getUserConfig = async () => (await axios.get(url('/user/config'))).data

const saveUserConfig = async (config) => (await axios.post(url('/user/config'), { config })).data

/**
 * The route requires a recent password confirmation of the administrator.
 */
function confirmPassword() {
	return new Promise((resolve) => {
		if (!window.OC?.PasswordConfirmation?.requiresPasswordConfirmation()) {
			resolve()

			return
		}

		window.OC.PasswordConfirmation.requirePasswordConfirmation(resolve)
	})
}

/**
 * Saves the global configuration.
 *
 * @param {object} config Configuration values
 */
async function saveAdminConfig(config) {
	await confirmPassword()

	return (await axios.post(url('/admin/config'), { config })).data
}

export { getAdminConfig, getApps, getDockConfig, getUserConfig, saveAdminConfig, saveUserConfig }
