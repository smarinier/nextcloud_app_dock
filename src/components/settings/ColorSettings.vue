<!--
  - SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<SettingRow :label="t('app_dock', 'Background color')">
		<ColorField
			v-model="config[`${prefix}background-color`]"
			:label="t('app_dock', 'Gradient start')" />
		<ColorField
			v-model="config[`${prefix}background-color-to`]"
			:label="t('app_dock', 'Gradient end')" />
		<RangeField
			v-model="config[`${prefix}background-color-opacity`]"
			:label="t('app_dock', 'Opacity')"
			:min="t('app_dock', 'Transparent')"
			:max="t('app_dock', 'Opaque')" />
	</SettingRow>
	<SettingRow :label="t('app_dock', 'Background color of the hovered and current app')">
		<ColorField
			v-model="config[`${prefix}current-app-background-color`]"
			:label="t('app_dock', 'Background color of the hovered and current app')" />
	</SettingRow>
	<SettingRow :label="t('app_dock', 'Color of the indicators')">
		<ColorField
			v-model="config[`${prefix}text-color`]"
			:label="t('app_dock', 'Color of the indicators')" />
	</SettingRow>
	<SettingRow :label="t('app_dock', 'Icons')">
		<RangeField
			v-model="config[`${prefix}icon-invert-filter`]"
			:label="t('app_dock', 'Icon color')"
			:min="t('app_dock', 'Same color')"
			:max="t('app_dock', 'Opposite color')" />
		<RangeField
			v-model="config[`${prefix}icon-opacity`]"
			:label="t('app_dock', 'Icon opacity')"
			:min="t('app_dock', 'Transparent')"
			:max="t('app_dock', 'Opaque')" />
	</SettingRow>
	<div class="app-dock-settings-section-footer">
		<NcButton @click="reset">
			{{ t('app_dock', 'Reset the colors') }}
		</NcButton>
	</div>
</template>

<script setup>
import { translate as t } from '@nextcloud/l10n'
import NcButton from '@nextcloud/vue/components/NcButton'
import ColorField from './ColorField.vue'
import RangeField from './RangeField.vue'
import SettingRow from './SettingRow.vue'
import { COLOR_KEYS } from '../../lib/options.js'

const config = defineModel({ type: Object, required: true })

const props = defineProps({
	// Prefix of the keys of the colors in the configuration.
	prefix: {
		type: String,
		default: '',
	},
	// Colors restored by the reset, with the keys of the configuration.
	defaults: {
		type: Object,
		required: true,
	},
})

/**
 * Restores the default colors.
 */
function reset() {
	COLOR_KEYS.forEach((key) => {
		config.value[`${props.prefix}${key}`] = props.defaults[`${props.prefix}${key}`]
	})
}
</script>
