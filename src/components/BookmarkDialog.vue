<!--
  - SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<NcDialog
		v-model:open="open"
		:name="title"
		:buttons="buttons"
		size="small"
		isForm
		@submit="submit">
		<NcTextField
			v-model="name"
			:label="t('app_dock', 'Name')"
			:maxlength="255"
			:error="!!error"
			:helperText="error ?? ''"
			required />
	</NcDialog>
</template>

<script setup>
import { translate as t } from '@nextcloud/l10n'
import { computed, ref, watch } from 'vue'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcTextField from '@nextcloud/vue/components/NcTextField'

const open = defineModel('open', { type: Boolean, default: false })
const { title, defaultName, save } = defineProps({
	title: {
		type: String,
		required: true,
	},
	defaultName: {
		type: String,
		required: false,
		default: '',
	},
	save: {
		type: Function,
		required: true,
	},
})

const name = ref('')
const error = ref(null)
const saving = ref(false)

const buttons = computed(() => [
	{ label: t('app_dock', 'Cancel'), variant: 'tertiary' },
	// The dialog is closed by submit() once the bookmark is saved.
	{ label: t('app_dock', 'Save'), variant: 'primary', type: 'submit', disabled: saving.value, callback: () => false },
])

watch(
	open,
	(value) => {
		if (value) {
			name.value = defaultName
			error.value = null
		}
	},
	{ immediate: true },
)

/**
 * Saves the name and closes the dialog.
 */
async function submit() {
	if (!name.value.trim() || saving.value) {
		return
	}

	saving.value = true
	error.value = null

	try {
		await save(name.value.trim())
		open.value = false
	} catch {
		error.value = t('app_dock', 'The bookmark could not be saved.')
	} finally {
		saving.value = false
	}
}
</script>
