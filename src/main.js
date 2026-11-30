/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { createApp } from 'vue'
import DockMenu from './components/DockMenu.vue'

import './scss/dock.scss'

const container = document.createElement('div')

container.id = 'app-dock-container'
document.body.appendChild(container)

createApp(DockMenu).mount(container)
