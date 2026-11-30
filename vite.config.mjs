/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { createAppConfig } from '@nextcloud/vite-config'
import { join, resolve } from 'node:path'

export default createAppConfig({
	main: resolve(join('src', 'main.js')),
	admin: resolve(join('src', 'admin.js')),
	user: resolve(join('src', 'user.js')),
}, {
	inlineCSS: { relativeCSSInjection: true },
	config: {
		build: {
			// Images are embedded as data URIs, as the sources already live in img/
			assetsInlineLimit: () => true,
		},
	},
})
