/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { createApp } from 'vue'
import AdminSettings from './pages/AdminSettings.vue'

import './scss/settings.scss'

const container = document.querySelector('#app-dock-admin-settings')

if (container) {
	createApp(AdminSettings).mount(container)
}
