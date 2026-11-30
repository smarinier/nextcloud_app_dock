<!--
  - SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<SettingRow :label="t('app_dock', 'Size')">
		<NcRadioGroup
			v-model="size"
			:label="t('app_dock', 'Size')"
			hideLabel>
			<NcRadioGroupButton
				v-for="option in dockSizes"
				:key="option.id"
				:value="option.id"
				:label="option.label" />
		</NcRadioGroup>
	</SettingRow>
	<SettingRow
		:label="t('app_dock', 'Effect')">
		<NcCheckboxRadioSwitch v-model="magnification">
			{{ t('app_dock', 'Magnification effect') }}
		</NcCheckboxRadioSwitch>
	</SettingRow>
	<SettingRow
		:label="t('app_dock', 'App Menu')"
		:help="t('app_dock', 'Without the app menu of the header, its button is shown at the start of the dock.')">
		<NcCheckboxRadioSwitch v-model="hideHeaderMenu">
			{{ t('app_dock', 'Hide the app menu of the header') }}
		</NcCheckboxRadioSwitch>
	</SettingRow>
</template>

<script setup>
import { translate as t } from '@nextcloud/l10n'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcRadioGroup from '@nextcloud/vue/components/NcRadioGroup'
import NcRadioGroupButton from '@nextcloud/vue/components/NcRadioGroupButton'
import SettingRow from './SettingRow.vue'
import { dockSizes } from '../../lib/options.js'

const size = defineModel('size', { type: String })
const magnification = defineModel('magnification', { type: Boolean })
const hideHeaderMenu = defineModel('hideHeaderMenu', { type: Boolean })
</script>
