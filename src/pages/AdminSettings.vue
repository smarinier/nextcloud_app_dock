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
			<SettingRow
				:label="t('app_dock', 'Show the dock by default')"
				:help="t('app_dock', 'Each user can choose another position, size and display, or no dock at all, unless the configuration is forced.')">
				<NcCheckboxRadioSwitch
					v-model="config['default-enabled']"
					type="switch" />
			</SettingRow>
			<SettingRow :label="t('app_dock', 'Force this configuration to users')">
				<NcCheckboxRadioSwitch
					v-model="config['force']"
					type="switch" />
			</SettingRow>
		</NcSettingsSection>

		<NcSettingsSection :name="t('app_dock', 'Apps')">
			<SettingRow
				:label="t('app_dock', 'Apps of the dock')"
				:help="t('app_dock', 'Users can organize their own apps, unless the configuration is forced. They cannot show the apps unchecked here.')">
				<AppOrganizer
					v-model:order="config['apps-order']"
					v-model:hidden="config['hidden-apps']"
					v-model:settings="config['settings-in-dock']" />
			</SettingRow>
		</NcSettingsSection>

		<NcSettingsSection :name="t('app_dock', 'Display')">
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
		</NcSettingsSection>

		<NcSettingsSection
			v-for="theme in themes"
			:key="theme.prefix"
			:name="theme.name">
			<ColorSettings
				v-model="config"
				:prefix="theme.prefix"
				:defaults="defaults" />
		</NcSettingsSection>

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
import { getAdminConfig, saveAdminConfig } from '../lib/api.js'
import { positions, positionsHelp, resolvePosition } from '../lib/options.js'
import { previewColors, previewDock } from '../lib/preview.js'

const config = ref(null)
const defaults = ref({})
const saving = ref(false)
const error = ref(null)

const themes = [
	{ prefix: '', name: t('app_dock', 'Colors') },
	{ prefix: 'dark-mode-', name: t('app_dock', 'Dark mode colors') },
]

/**
 * The dock of the page shows the global configuration, as a user who did not change it.
 */
function preview() {
	const value = config.value

	previewColors(value)
	previewDock({
		enabled: value['default-enabled'],
		...resolvePosition(value.position),
		'dock-size': value['dock-size'],
		magnification: value.magnification,
		'hide-header-menu': value['hide-header-menu'],
		'apps-order': value['apps-order'],
		'hidden-apps': value['hidden-apps'],
		'settings-in-dock': value['settings-in-dock'],
	})
}

/**
 * Saves the settings and reloads the page.
 */
async function save() {
	saving.value = true
	error.value = null

	try {
		await saveAdminConfig(config.value)
		window.location.reload()
	} catch {
		error.value = t('app_dock', 'The settings could not be saved.')
		saving.value = false
	}
}

onMounted(async () => {
	const data = await getAdminConfig()

	defaults.value = data.defaults
	config.value = data.config
	watch(config, preview, { deep: true })
})
</script>
