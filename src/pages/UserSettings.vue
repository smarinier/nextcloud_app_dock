<!--
  - SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<div
		v-if="config"
		class="app-dock-settings">
		<NcSettingsSection
			:name="t('app_dock', 'App Dock')"
			:description="t('app_dock', 'The dock displays the apps on an edge of the window.')">
			<NcNoteCard
				v-if="forced"
				type="info">
				{{ t('app_dock', 'The configuration of the dock is defined by your administrator.') }}
			</NcNoteCard>
			<SettingRow
				v-else
				:label="t('app_dock', 'Show the dock')">
				<NcCheckboxRadioSwitch
					v-model="config['enabled']"
					type="switch" />
			</SettingRow>
		</NcSettingsSection>

		<template v-if="!forced">
			<template v-if="config['enabled']">
				<NcSettingsSection :name="t('app_dock', 'Apps')">
					<SettingRow
						:label="t('app_dock', 'Apps of the dock')"
						:help="t('app_dock', 'In the dock, the apps can also be moved by dragging them, and removed with a right click.')">
						<AppOrganizer
							v-model:order="config['apps-order']"
							v-model:hidden="config['hidden-apps']"
							v-model:settings="config['settings-in-dock']"
							:baseOrder="global['apps-order']"
							:excluded="global['hidden-apps']" />
					</SettingRow>
				</NcSettingsSection>

				<NcSettingsSection :name="t('app_dock', 'Display')">
					<SettingRow
						:label="t('app_dock', 'Custom display')"
						:help="t('app_dock', 'Without it, the position, the size, the effects and the colors are those of the global setting.')">
						<NcCheckboxRadioSwitch
							v-model="config['custom-display']"
							type="switch" />
					</SettingRow>
					<template v-if="config['custom-display']">
						<SettingRow
							:label="t('app_dock', 'Position')"
							:help="positionsHelp">
							<RadioGroup
								v-model="config['position']"
								name="position"
								:options="positions" />
						</SettingRow>
						<DisplaySettings
							v-model:size="config['dock-size']"
							v-model:magnification="config['magnification']"
							v-model:hideHeaderMenu="config['hide-header-menu']" />
					</template>
				</NcSettingsSection>

				<NcSettingsSection
					v-if="config['custom-display']"
					:name="t('app_dock', 'Colors')"
					:description="t('app_dock', 'These colors apply to the light and dark themes.')">
					<ColorSettings
						v-model="config"
						:defaults="global" />
				</NcSettingsSection>
			</template>

			<div class="app-dock-settings-save">
				<p class="app-dock-settings-save-help">
					{{ t('app_dock', 'The changes are previewed on this page, and applied once saved.') }}
				</p>
				<NcNoteCard
					v-if="error"
					type="error">
					{{ error }}
				</NcNoteCard>
				<NcButton
					variant="primary"
					:disabled="saving"
					@click="save">
					<template
						v-if="saving"
						#icon>
						<NcLoadingIcon />
					</template>
					{{ t('app_dock', 'Save') }}
				</NcButton>
			</div>
		</template>
	</div>
</template>

<script setup>
import { translate as t } from '@nextcloud/l10n'
import { onMounted, ref, watch } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcSettingsSection from '@nextcloud/vue/components/NcSettingsSection'
import AppOrganizer from '../components/settings/AppOrganizer.vue'
import ColorSettings from '../components/settings/ColorSettings.vue'
import DisplaySettings from '../components/settings/DisplaySettings.vue'
import RadioGroup from '../components/settings/RadioGroup.vue'
import SettingRow from '../components/settings/SettingRow.vue'
import { getUserConfig, saveUserConfig } from '../lib/api.js'
import { COLOR_KEYS, positions, positionsHelp, resolvePosition } from '../lib/options.js'
import { previewColors, previewDock } from '../lib/preview.js'

// Keys of the display, replaced by the global setting without a custom display.
const DISPLAY_KEYS = ['position', 'dock-size', 'magnification', 'hide-header-menu', ...COLOR_KEYS]

const config = ref(null)
const forced = ref(false)
const global = ref(null)
const saving = ref(false)
const error = ref(null)
// Configuration as loaded, to save only the changed choices: the others keep following the global setting.
let initial = {}

/**
 * The dock of the page shows the configuration of the user, resolved with the global one.
 */
function preview() {
	const value = config.value
	const display = value['custom-display'] ? value : global.value

	if (value['custom-display']) {
		previewColors(value, '')
	} else {
		previewColors(global.value)
	}

	previewDock({
		enabled: value.enabled,
		...resolvePosition(display.position),
		'dock-size': display['dock-size'],
		magnification: display.magnification,
		'hide-header-menu': display['hide-header-menu'],
		'apps-order': value['apps-order'].length ? value['apps-order'] : global.value['apps-order'],
		'hidden-apps': [...global.value['hidden-apps'], ...value['hidden-apps']],
		'settings-in-dock': value['settings-in-dock'],
	})
}

/**
 * Saves the changed settings, and the whole display when it is custom, then reloads the page.
 */
async function save() {
	const value = config.value
	const changed = Object.fromEntries(Object.entries(value).filter(([key, item]) => {
		return JSON.stringify(item) !== JSON.stringify(initial[key])
			|| (value['custom-display'] && DISPLAY_KEYS.includes(key))
	}))

	saving.value = true
	error.value = null

	try {
		await saveUserConfig(changed)
		window.location.reload()
	} catch {
		error.value = t('app_dock', 'The settings could not be saved.')
		saving.value = false
	}
}

onMounted(async () => {
	const data = await getUserConfig()

	forced.value = data.forced
	global.value = data.global
	config.value = data.config
	initial = structuredClone(data.config)

	if (!forced.value) {
		watch(config, preview, { deep: true })
	}
})
</script>
