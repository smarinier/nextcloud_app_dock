<!--
  - SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<label class="app-dock-settings-range">
		<em>{{ min }}</em>
		<input
			v-model.number="model"
			type="range"
			min="0"
			max="100"
			:aria-label="label">
		<em>{{ max }}</em>
	</label>
</template>

<script setup>
const model = defineModel({ type: Number })

defineProps({
	label: {
		type: String,
		required: true,
	},
	min: {
		type: String,
		required: true,
	},
	max: {
		type: String,
		required: true,
	},
})
</script>
