/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

/** @type {import('stylelint').Config} */
export default {
	extends: '@nextcloud/stylelint-config',
	ignoreFiles: [
		'**/*.(!(vue|scss))',
	],
}
