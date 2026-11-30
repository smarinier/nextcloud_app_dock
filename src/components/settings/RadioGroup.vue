<!--
  - SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<div
		class="app-dock-settings-radio"
		role="radiogroup">
		<NcCheckboxRadioSwitch
			v-for="option in options"
			:key="option.id"
			v-model="model"
			:value="option.id"
			:name="name"
			type="radio">
			{{ option.label }}
		</NcCheckboxRadioSwitch>
	</div>
</template>

<script setup>
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'

const model = defineModel({ type: String })

defineProps({
	name: {
		type: String,
		required: true,
	},
	options: {
		type: Array,
		required: true,
	},
})
</script>
