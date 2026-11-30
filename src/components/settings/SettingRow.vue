<!--
  - SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<div
		class="app-dock-settings-row"
		:class="{ 'app-dock-settings-row--disabled': disabled }">
		<div class="app-dock-settings-row-label">
			{{ label }}
			<em v-if="help">{{ help }}</em>
		</div>
		<div class="app-dock-settings-row-value">
			<slot />
		</div>
	</div>
</template>

<script setup>
defineProps({
	label: {
		type: String,
		required: true,
	},
	help: {
		type: String,
		required: false,
		default: null,
	},
	disabled: {
		type: Boolean,
		required: false,
		default: false,
	},
})
</script>
