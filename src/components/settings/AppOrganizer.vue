<!--
  - SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<div class="app-dock-settings-organizer">
		<NcButton @click="openModal">
			{{ t('app_dock', 'Organize the apps') }}
		</NcButton>

		<NcModal
			v-if="open"
			size="small"
			:name="t('app_dock', 'Organize the apps')"
			@close="open = false">
			<div class="app-dock-settings-modal">
				<h2>{{ t('app_dock', 'Organize the apps') }}</h2>
				<p class="app-dock-settings-modal-help">
					{{ t('app_dock', 'Checked apps are shown in the dock. Drag the apps to change their order.') }}
				</p>
				<draggable
					v-model="rows"
					itemKey="id"
					handle=".app-dock-settings-draggable-handle"
					@end="order = rows.map((row) => row.id)">
					<template #item="{ element }">
						<div class="app-dock-settings-draggable">
							<NcCheckboxRadioSwitch
								:modelValue="isPresent(element)"
								@update:modelValue="setPresent(element, $event)">
								<img
									class="app-dock-settings-app-icon"
									:src="element.icon"
									alt="">
								{{ element.name }}
							</NcCheckboxRadioSwitch>
							<span
								class="app-dock-settings-draggable-handle"
								:title="t('app_dock', 'Drag to change the order')"
								aria-hidden="true">⇅</span>
						</div>
					</template>
				</draggable>

				<div class="app-dock-settings-modal-footer">
					<NcButton @click="reset">
						{{ t('app_dock', 'Reset') }}
					</NcButton>
					<NcButton
						variant="primary"
						@click="open = false">
						{{ t('app_dock', 'Close') }}
					</NcButton>
				</div>
			</div>
		</NcModal>
	</div>
</template>

<script setup>
import { translate as t } from '@nextcloud/l10n'
import { ref } from 'vue'
import draggable from 'vuedraggable'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcModal from '@nextcloud/vue/components/NcModal'
import { getApps } from '../../lib/api.js'
import { orderApps } from '../../lib/app.js'

const order = defineModel('order', { type: Array })

const hidden = defineModel('hidden', { type: Array })

const settings = defineModel('settings', { type: Boolean })

const props = defineProps({
	/**
	 * Order applied while the order is empty, such as the global order for a user.
	 */
	baseOrder: {
		type: Array,
		required: false,
		default: () => [],
	},
	/**
	 * Apps that cannot be chosen, such as the apps hidden by the administrator for a user.
	 */
	excluded: {
		type: Array,
		required: false,
		default: () => [],
	},
})

const open = ref(false)
const rows = ref([])
let apps = []

/**
 * Sorts the apps with the order, the apps out of the order keeping theirs after the others.
 * Out of the order, the settings come last.
 *
 * @param {string[]} current Order of the apps, given as is since the model is only updated by the parent afterwards
 */
function sort(current) {
	rows.value = orderApps(apps, current)
}

/**
 * @param {object} app App of the list
 */
function isPresent(app) {
	return app.id === 'settings' ? settings.value : !hidden.value.includes(app.id)
}

/**
 * @param {object} app App of the list
 * @param {boolean} present Shows the app in the dock
 */
function setPresent(app, present) {
	if (app.id === 'settings') {
		settings.value = present
	} else {
		hidden.value = present ? hidden.value.filter((id) => id !== app.id) : [...hidden.value, app.id]
	}
}

/**
 * Opens the dialog with the sorted apps.
 */
async function openModal() {
	apps = (await getApps()).filter((app) => !props.excluded.includes(app.id))
	sort(order.value.length ? order.value : props.baseOrder)
	open.value = true
}

/**
 * Restores the default order and presence of the apps.
 */
function reset() {
	order.value = []
	hidden.value = []
	settings.value = false
	sort(props.baseOrder)
}
</script>
