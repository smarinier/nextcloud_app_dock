/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { createApp } from 'vue'
import UserSettings from './pages/UserSettings.vue'

import './scss/settings.scss'

const container = document.querySelector('#app-dock-personal-settings')

if (container) {
	createApp(UserSettings).mount(container)
}
