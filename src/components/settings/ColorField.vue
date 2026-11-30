<!--
  - SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<div class="app-dock-settings-color">
		<NcColorPicker
			v-model="model"
			advancedFields>
			<button
				type="button"
				class="app-dock-settings-color-value"
				:style="{ backgroundColor: model }"
				:aria-label="label" />
		</NcColorPicker>
	</div>
</template>

<script setup>
import NcColorPicker from '@nextcloud/vue/components/NcColorPicker'

const model = defineModel({ type: String })

defineProps({
	label: {
		type: String,
		required: true,
	},
})
</script>
