<!--
  - SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<nav
		v-if="enabled && apps.length"
		ref="dock"
		class="app-dock"
		:class="[
			`app-dock--${position}`,
			{
				'app-dock--scrollable': scrollable,
				'app-dock--dragging': dragging,
				'app-dock--autohide': autoHide,
				'app-dock--revealed': revealed,
			},
		]"
		:aria-label="t('app_dock', 'Applications')">
		<div
			ref="bar"
			class="app-dock-bar"
			@mouseenter="reveal"
			@mouseleave="scheduleHide"
			@focusin="reveal"
			@focusout="scheduleHide">
			<div
				v-if="autoHide && position !== 'top'"
				class="app-dock-strip"
				aria-hidden="true" />
			<ul
				class="app-dock-apps"
				@mousemove="onMouseMove"
				@mouseleave="resetMagnification"
				@focusin="onFocusIn"
				@focusout="resetMagnification"
				@dragover="onDockDragOver"
				@drop="onDrop">
				<template
					v-for="(item, index) in items"
					:key="item.key">
					<li
						v-if="item.kind === 'separator'"
						class="app-dock-separator"
						role="separator"
						:aria-orientation="isVertical() ? 'horizontal' : 'vertical'" />
					<li
						v-else-if="item.kind === 'menu'"
						:ref="attachAppMenu"
						class="app-dock-app app-dock-app--menu"
						:style="{ '--app-dock-item-size': `${baseSize}px` }"
						:data-index="index" />
					<li
						v-else
						class="app-dock-app"
						:class="{
							active: item.active,
							'app-dock-app--add': item.kind === 'add',
							'app-dock-app--others': item.kind === 'others',
							'app-dock-app--has-bookmarks': item.kind !== 'others' && item.bookmarks.length,
							'app-dock-app--dragged': isMovable(item) && item.id === dragging?.id,
						}"
						:style="{ '--app-dock-item-size': `${baseSize * (scales[index] ?? 1)}px` }"
						:data-index="index"
						@mouseenter="placePanel($event.currentTarget, item.key)"
						@focusin="placePanel($event.currentTarget, item.key)"
						@dragstart="onDragStart($event, item)"
						@dragover="onDragOver($event, item)"
						@dragend="onDragEnd">
						<button
							v-if="item.kind === 'add'"
							type="button"
							class="app-dock-app-button"
							:aria-label="item.name"
							@click="openCreateDialog">
							<img
								class="app-dock-app-icon"
								:src="item.icon"
								alt="">
							<span class="app-dock-app-label">{{ item.name }}</span>
						</button>
						<!-- Its panel opens on hover and focus, a click has no action. -->
						<button
							v-else-if="item.kind === 'others'"
							type="button"
							class="app-dock-app-button"
							:aria-label="item.name">
							<img
								class="app-dock-app-icon"
								:src="item.icon"
								alt="">
						</button>
						<a
							v-else
							:href="item.href"
							:aria-label="item.bookmarks.length ? t('app_dock', '{app}, with bookmarks', { app: item.name }) : item.name"
							:aria-current="item.active ? 'page' : undefined"
							@contextmenu="openAppContextMenu($event, item)">
							<img
								class="app-dock-app-icon"
								:src="item.icon"
								alt="">
							<span
								v-if="!item.bookmarks.length"
								class="app-dock-app-label">{{ item.name }}</span>
						</a>

						<div
							v-if="item.bookmarks.length"
							class="app-dock-panel"
							:style="{ '--app-dock-panel-shift': `${panelShifts[item.key] ?? 0}px` }">
							<div class="app-dock-panel-content">
								<p class="app-dock-panel-title">
									{{ item.panelTitle }}
								</p>
								<ul :aria-label="item.panelTitle">
									<li
										v-for="bookmark in item.bookmarks"
										:key="bookmark.id">
										<a
											class="app-dock-bookmark"
											:class="{ active: isCurrentPage(bookmark.url) }"
											:href="bookmark.url"
											:aria-current="isCurrentPage(bookmark.url) ? 'page' : undefined"
											aria-haspopup="menu"
											@contextmenu="openContextMenu($event, getBookmarkActions(bookmark))"
											@keydown="onBookmarkKeydown($event, bookmark)">
											<img
												class="app-dock-bookmark-icon"
												:src="BookmarkIcon"
												alt="">
											<span class="app-dock-bookmark-name">{{ bookmark.name }}</span>
										</a>
									</li>
								</ul>
							</div>
						</div>
					</li>
				</template>
			</ul>
		</div>

		<div
			v-if="contextMenu"
			ref="contextMenuElement"
			class="app-dock-contextmenu"
			role="menu"
			:style="{ left: `${contextMenu.x}px`, top: `${contextMenu.y}px` }"
			@keydown="onContextMenuKeydown">
			<template
				v-for="(action, index) in contextMenu.actions"
				:key="index">
				<div
					v-if="action.separator"
					class="app-dock-contextmenu-separator"
					role="separator" />
				<button
					v-else
					type="button"
					class="app-dock-contextmenu-item"
					role="menuitem"
					@click="action.run">
					{{ action.label }}
				</button>
			</template>
		</div>

		<BookmarkDialog
			v-model:open="dialog.open"
			:title="dialog.title"
			:defaultName="dialog.name"
			:save="dialog.save" />
	</nav>
</template>

<script setup>
import { translate as t } from '@nextcloud/l10n'
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, useTemplateRef, watch } from 'vue'
import BookmarkDialog from './BookmarkDialog.vue'
import AddIcon from '../../img/dock-add.svg'
import BookmarkIcon from '../../img/dock-bookmark.svg'
import { getApps, getDockConfig, getUserConfig, saveUserConfig } from '../lib/api.js'
import { getActiveApp, getHeaderAppMenu, orderApps } from '../lib/app.js'
import { createBookmark, deleteBookmark, getBookmarks, getCurrentPageUrl, getDefaultBookmarkName, isCurrentPage, renameBookmark } from '../lib/bookmarks.js'
import { onDockPreview } from '../lib/preview.js'
import logger from '../logger.js'

const DOCK_SIZES = { big: 44, normal: 33, small: 22 }
const MIN_SIZE = 20
const GAP = 4
const PADDING = 6
const SEPARATOR_SIZE = 10
const MAX_SCALE = 1.6
const MAGNIFICATION_RANGE = 3
const HIDE_DELAY = 600
// Leaving the browser window often means the pointer went past the edge of the screen.
const WINDOW_LEAVE_HIDE_DELAY = 2000
const DRAG_TYPE = 'application/x-app-dock-app'
const SETTINGS_ID = 'settings'
const POSITIONS = ['left', 'right', 'bottom', 'top']

const dock = useTemplateRef('dock')
const bar = useTemplateRef('bar')
const contextMenuElement = useTemplateRef('contextMenuElement')
const enabled = ref(true)
const position = ref('left')
// Apps of the navigation, as given by the server.
let navigationApps = []
const allApps = ref([])
const apps = ref([])
const sortable = ref(false)
// The settings join the apps with their first bookmark, and stay until removed explicitly.
const settingsInDock = ref(false)
const dragging = ref(null)
const activeApp = ref(null)
const bookmarks = ref(null)
const configuredSize = ref(DOCK_SIZES.normal)
const baseSize = ref(DOCK_SIZES.normal)
const scrollable = ref(false)
const magnification = ref(true)
const autoHide = ref(false)
const revealed = ref(false)
let hideTimer = null
// At the top, the sides of the header reveal the dock, the search in its center does not.
// An overlay on the header would block its own controls.
let revealAreas = []
const scales = ref([])
const contextMenu = ref(null)
const appMenu = ref(null)
// Place of the apps menu in the header, where it is put back when the dock no longer shows it.
let appMenuHome = null
let appMenuWanted = false
let stopPreview = null
const dialog = reactive({ open: false, title: '', name: '', save: async () => {} })
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)')
let frame = null

const panelShifts = reactive({})

const items = computed(() => {
	const byApp = new Map()

  ;(bookmarks.value ?? []).forEach((bookmark) => {
		byApp.set(bookmark.appId, [...(byApp.get(bookmark.appId) ?? []), bookmark])
	})

	const result = apps.value.filter((app) => app.id !== SETTINGS_ID || settingsInDock.value).map((app) => ({
		kind: app.id === SETTINGS_ID ? 'settings' : 'app',
		key: `app-${app.id}`,
		id: app.id,
		name: app.name,
		href: app.href,
		icon: app.icon,
		active: app.id === activeApp.value?.id,
		panelTitle: app.name,
		bookmarks: byApp.get(app.id) ?? [],
	}))

	if (appMenu.value) {
		result.unshift({ kind: 'menu', key: 'menu' }, { kind: 'separator', key: 'menu-separator' })
	}

	// Bookmarks are only available to logged-in users.
	if (bookmarks.value === null) {
		return result
	}

	// Bookmarks whose app is not in the dock have their own item, before the add button.
	const shown = new Set(result.flatMap((item) => item.bookmarks))
	const others = bookmarks.value.filter((bookmark) => !shown.has(bookmark))

	result.push({ kind: 'separator', key: 'separator' })

	if (others.length) {
		result.push({
			kind: 'others',
			key: 'others',
			name: t('app_dock', 'Other bookmarks'),
			icon: BookmarkIcon,
			panelTitle: t('app_dock', 'Other bookmarks'),
			bookmarks: others,
		})
	}

	result.push({
		kind: 'add',
		key: 'add',
		name: t('app_dock', 'Add this page to bookmarks'),
		icon: AddIcon,
		bookmarks: [],
	})

	return result
})

const isMovable = (item) => ['app', 'settings'].includes(item.kind)

const isVertical = () => ['left', 'right'].includes(position.value)

const getItemLength = (item) => (item.kind === 'separator' ? SEPARATOR_SIZE : baseSize.value)

/**
 * Length of the dock along its axis.
 */
function getDockLength() {
	const rect = dock.value.getBoundingClientRect()

	return isVertical() ? rect.height : rect.width
}

/**
 * Fits the size of the items in the available length.
 */
function updateBaseSize() {
	if (!dock.value) {
		return
	}

	const separators = items.value.filter((item) => item.kind === 'separator').length
	const count = items.value.length - separators
	const available = getDockLength() - 2 * PADDING - (items.value.length - 1) * GAP - separators * SEPARATOR_SIZE
	const size = Math.min(configuredSize.value, Math.floor(available / Math.max(count, 1)))
	const minSize = Math.min(MIN_SIZE, configuredSize.value)

	baseSize.value = Math.max(size, minSize)
	scrollable.value = size < minSize
}

/**
 * Centers are computed from the unmagnified layout so that the dock does not
 * shift under the pointer while it grows.
 */
function getItemCenters() {
	const rect = dock.value.getBoundingClientRect()
	const center = isVertical() ? rect.top + rect.height / 2 : rect.left + rect.width / 2
	const length = items.value.reduce((sum, item) => sum + getItemLength(item), 0) + (items.value.length - 1) * GAP
	let offset = center - length / 2

	return items.value.map((item) => {
		const itemCenter = offset + getItemLength(item) / 2

		offset += getItemLength(item) + GAP

		return itemCenter
	})
}

/**
 * Gives the items their base size back.
 */
function resetMagnification() {
	scales.value = []
}

/**
 * Magnifies the items around a position of the pointer.
 *
 * @param {number} pointer Position along the dock, in pixels
 */
function magnifyAt(pointer) {
	if (!magnification.value || scrollable.value || reducedMotion.matches) {
		return
	}

	const step = baseSize.value + GAP

	scales.value = getItemCenters().map((center, index) => {
		const distance = Math.abs(pointer - center) / step

		if (['separator', 'add', 'menu'].includes(items.value[index].kind) || distance >= MAGNIFICATION_RANGE) {
			return 1
		}

		return 1 + ((MAX_SCALE - 1) * (1 + Math.cos((Math.PI * distance) / MAGNIFICATION_RANGE))) / 2
	})
}

/**
 * @param {MouseEvent} event Mouse event
 */
function onMouseMove(event) {
	if (event.target.closest('.app-dock-panel')) {
		return
	}

	const pointer = isVertical() ? event.clientY : event.clientX

	if (frame) {
		cancelAnimationFrame(frame)
	}

	frame = requestAnimationFrame(() => magnifyAt(pointer))
}

/**
 * @param {FocusEvent} event Focus event
 */
function onFocusIn(event) {
	const item = event.target.closest('.app-dock-app')

	if (item) {
		magnifyAt(getItemCenters()[parseInt(item.dataset.index, 10)])
	}
}

/**
 * Keeps the bookmarks panel of an item inside the viewport.
 *
 * @param {HTMLElement} element Item of the dock
 * @param {string} key Key of the item
 */
async function placePanel(element, key) {
	const panel = element.querySelector('.app-dock-panel-content')

	if (!panel) {
		return
	}

	const rect = panel.getBoundingClientRect()
	const shift = panelShifts[key] ?? 0
	const margin = 8

	if (isVertical()) {
		const top = rect.top - shift
		const header = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--header-height'), 10) || 0

		panelShifts[key] = Math.max(header + margin - top, Math.min(0, window.innerHeight - margin - (top + rect.height)))
	} else {
		const left = rect.left - shift

		panelShifts[key] = Math.max(margin - left, Math.min(0, window.innerWidth - margin - (left + rect.width)))
	}
}

/**
 * The apps menu of the header is moved as is, so that it keeps its own behavior.
 *
 * @param {HTMLElement|null} element Item that receives the menu
 */
function attachAppMenu(element) {
	if (element && appMenu.value && appMenu.value.parentNode !== element) {
		element.appendChild(appMenu.value)
	}
}

/**
 * Order of all the apps, the hidden ones keeping their place.
 */
function getAppsOrder() {
	const visible = apps.value.map((app) => app.id)
	const shown = new Set(visible)
	let index = 0

	return allApps.value.map((app) => (shown.has(app.id) ? visible[index++] : app.id))
}

/**
 * @param {DragEvent} event Drag event
 * @param {object} item Dragged item
 */
function onDragStart(event, item) {
	// Bookmarks keep the default drag of links.
	if (!sortable.value || !isMovable(item) || event.target.closest('.app-dock-panel')) {
		return
	}

	const icon = event.currentTarget.querySelector('.app-dock-app-icon')

	closeContextMenu()
	resetMagnification()
	dragging.value = { id: item.id, apps: apps.value, dropped: false }

	event.dataTransfer.effectAllowed = 'move'
	event.dataTransfer.setData(DRAG_TYPE, item.id)

	if (icon) {
		event.dataTransfer.setDragImage(icon, icon.width / 2, icon.height / 2)
	}
}

/**
 * The dragged app takes the place of the hovered one, the others making room.
 *
 * @param {DragEvent} event Drag event
 * @param {object} item Hovered item
 */
function onDragOver(event, item) {
	if (!dragging.value || !isMovable(item) || item.id === dragging.value.id) {
		return
	}

	const next = [...apps.value]
	const from = next.findIndex((app) => app.id === dragging.value.id)
	const to = next.findIndex((app) => app.id === item.id)

	next.splice(to, 0, ...next.splice(from, 1))
	apps.value = next
}

/**
 * Allows the drop of an app anywhere in the dock.
 *
 * @param {DragEvent} event Drag event
 */
function onDockDragOver(event) {
	if (dragging.value) {
		event.preventDefault()
		event.dataTransfer.dropEffect = 'move'
	}
}

/**
 * @param {DragEvent} event Drop event
 */
function onDrop(event) {
	if (dragging.value) {
		event.preventDefault()
		dragging.value.dropped = true
	}
}

/**
 * Saves the order of the apps, or restores it when the drop was cancelled.
 */
async function onDragEnd() {
	const drag = dragging.value

	dragging.value = null
	scheduleHide()

	if (!drag || drag.apps === apps.value) {
		return
	}

	// Dropped outside of the dock, or cancelled with Escape.
	if (!drag.dropped) {
		apps.value = drag.apps

		return
	}

	try {
		await saveUserConfig({ 'apps-order': getAppsOrder() })
	} catch (error) {
		apps.value = drag.apps
		logger.error('The order of the apps could not be saved', { error })
	}
}

/**
 * Shows the dock when it is hidden automatically.
 */
function reveal() {
	if (autoHide.value) {
		clearTimeout(hideTimer)
		revealed.value = true
	}
}

/**
 * The dock stays visible while it is used, including from the apps menu popover.
 */
function isInUse() {
	return bar.value?.matches(':hover')
		|| revealAreas.some((area) => area.matches(':hover'))
		|| bar.value?.contains(document.activeElement)
		|| dragging.value
		|| contextMenu.value
		|| appMenu.value?.querySelector('.app-menu__trigger--open')
}

/**
 * Hides the dock after a delay, unless it is in use.
 *
 * @param {Event} event Event that left the dock
 */
function scheduleHide(event) {
	if (!autoHide.value) {
		return
	}

	const leftWindow = event instanceof MouseEvent && !event.relatedTarget

	clearTimeout(hideTimer)
	hideTimer = setTimeout(() => {
		if (isInUse()) {
			scheduleHide()

			return
		}

		revealed.value = false
		resetMagnification()
	}, leftWindow ? WINDOW_LEAVE_HIDE_DELAY : HIDE_DELAY)
}

/**
 * Opens the dialog that bookmarks the current page.
 */
function openCreateDialog() {
	const app = getActiveApp()
	const url = getCurrentPageUrl()

	closeContextMenu()

	dialog.title = t('app_dock', 'Add this page to bookmarks')
	dialog.name = getDefaultBookmarkName(document.title, {
		instanceName: window.OC?.theme?.name,
		appName: app?.name,
	})
	dialog.save = async (name) => {
		bookmarks.value = [...bookmarks.value, await createBookmark(name, url, app?.id ?? null)]

		if (app?.id === SETTINGS_ID && sortable.value && !settingsInDock.value) {
			setSettingsInDock(true)
		}
	}
	dialog.open = true
}

/**
 * @param {object} bookmark Bookmark to rename
 */
function openRenameDialog(bookmark) {
	closeContextMenu()

	dialog.title = t('app_dock', 'Rename the bookmark')
	dialog.name = bookmark.name
	dialog.save = async (name) => {
		const renamed = await renameBookmark(bookmark.id, name)

		bookmarks.value = bookmarks.value.map((item) => (item.id === renamed.id ? renamed : item))
	}
	dialog.open = true
}

/**
 * @param {object} bookmark Bookmark to delete
 */
async function removeBookmark(bookmark) {
	closeContextMenu()

	try {
		await deleteBookmark(bookmark.id)
		bookmarks.value = bookmarks.value.filter((item) => item.id !== bookmark.id)
	} catch (error) {
		logger.error('The bookmark could not be deleted', { error })
	}
}

/**
 * @param {string} url Address to open
 */
function getOpenInNewTabAction(url) {
	return {
		label: t('app_dock', 'Open in a new tab'),
		run: () => {
			closeContextMenu()
			window.open(url, '_blank', 'noopener')
		},
	}
}

/**
 * Actions of the context menu of a bookmark.
 *
 * @param {object} bookmark Bookmark
 */
function getBookmarkActions(bookmark) {
	return [
		getOpenInNewTabAction(bookmark.url),
		{ separator: true },
		{ label: t('app_dock', 'Rename'), run: () => openRenameDialog(bookmark) },
		{ label: t('app_dock', 'Delete'), run: () => removeBookmark(bookmark) },
	]
}

/**
 * @param {object} item Item of the app
 */
async function removeApp(item) {
	closeContextMenu()

	try {
		const { config } = await getUserConfig()

		await saveUserConfig({ 'hidden-apps': [...new Set([...config['hidden-apps'], item.id])] })
		apps.value = apps.value.filter((app) => app.id !== item.id)
	} catch (error) {
		logger.error('The app could not be removed from the dock', { error })
	}
}

/**
 * @param {boolean} shown Shows the settings among the apps
 */
async function setSettingsInDock(shown) {
	closeContextMenu()

	try {
		await saveUserConfig({ 'settings-in-dock': shown })
		settingsInDock.value = shown
	} catch (error) {
		logger.error('The settings could not be updated in the dock', { error })
	}
}

/**
 * The last app cannot be removed, as an empty dock would no longer be displayed.
 *
 * @param {MouseEvent} event Context menu event
 * @param {object} item Item of the app
 */
function openAppContextMenu(event, item) {
	const actions = [getOpenInNewTabAction(item.href)]

	if (item.kind === 'app' && sortable.value && apps.value.filter((app) => app.id !== SETTINGS_ID).length > 1) {
		actions.push({ separator: true }, { label: t('app_dock', 'Remove from the Dock'), run: () => removeApp(item) })
	} else if (item.kind === 'settings' && sortable.value) {
		actions.push({ separator: true }, { label: t('app_dock', 'Remove from the Dock'), run: () => setSettingsInDock(false) })
	}

	openContextMenu(event, actions)
}

/**
 * @param {MouseEvent} event Context menu event
 * @param {Array<{label?: string, run?: () => void, separator?: boolean}>} actions Entries of the menu
 */
async function openContextMenu(event, actions) {
	event.preventDefault()

	// The context menu key gives no pointer position: the menu is then opened next to the item.
	const rect = event.currentTarget.getBoundingClientRect()
	const fromKeyboard = event.clientX === 0 && event.clientY === 0

	contextMenu.value = {
		actions,
		trigger: event.currentTarget,
		x: fromKeyboard ? rect.right : event.clientX,
		y: fromKeyboard ? rect.top : event.clientY,
	}

	await nextTick()

	const menu = contextMenuElement.value.getBoundingClientRect()

	contextMenu.value.x = Math.max(0, Math.min(contextMenu.value.x, window.innerWidth - menu.width))
	contextMenu.value.y = Math.max(0, Math.min(contextMenu.value.y, window.innerHeight - menu.height))
	contextMenuElement.value.querySelector('button').focus()
}

/**
 * @param {boolean} restoreFocus Gives the focus back to the element that opened the menu
 */
function closeContextMenu(restoreFocus = false) {
	if (restoreFocus) {
		contextMenu.value?.trigger.focus()
	}

	contextMenu.value = null
}

/**
 * @param {KeyboardEvent} event Keyboard event
 */
function onContextMenuKeydown(event) {
	const buttons = [...contextMenuElement.value.querySelectorAll('button')]
	const index = buttons.indexOf(document.activeElement)

	if (event.key === 'Escape' || event.key === 'Tab') {
		event.preventDefault()
		closeContextMenu(true)
	} else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
		event.preventDefault()
		buttons[(index + (event.key === 'ArrowDown' ? 1 : -1) + buttons.length) % buttons.length].focus()
	}
}

/**
 * @param {KeyboardEvent} event Keyboard event
 * @param {object} bookmark Bookmark
 */
function onBookmarkKeydown(event, bookmark) {
	if (event.key === 'Delete') {
		event.preventDefault()
		removeBookmark(bookmark)
	} else if (event.key === 'F2') {
		event.preventDefault()
		openRenameDialog(bookmark)
	}
}

/**
 * Closes the context menu when clicking elsewhere.
 *
 * @param {PointerEvent} event Pointer event
 */
function onDocumentPointerDown(event) {
	if (contextMenu.value && !contextMenuElement.value?.contains(event.target)) {
		closeContextMenu()
	}
}

watch(
	() => items.value.length,
	() => nextTick(updateBaseSize),
)

/**
 * Fits the dock in the resized window.
 */
function onResize() {
	closeContextMenu()
	updateBaseSize()
}

/**
 * @param {boolean} active Reveals the dock from the sides of the header
 */
function setRevealAreas(active) {
	revealAreas.forEach((area) => {
		area.removeEventListener('mouseenter', reveal)
		area.removeEventListener('mouseleave', scheduleHide)
	})
	revealAreas = active ? [...document.querySelectorAll('#header > .header-start, #header > .header-end')] : []
	revealAreas.forEach((area) => {
		area.addEventListener('mouseenter', reveal)
		area.addEventListener('mouseleave', scheduleHide)
	})
}

/**
 * Moves the apps menu of the header into the dock, or puts it back in the header.
 * The class of the document shows it in the header, despite the stylesheet that hides it there.
 *
 * @param {boolean} inDock Shows the apps menu in the dock
 */
async function setAppMenuInDock(inDock) {
	appMenuWanted = inDock
	document.documentElement.classList.toggle('app-dock-header-menu-shown', !inDock)

	if (inDock && !appMenu.value) {
		const menu = await getHeaderAppMenu()

		if (menu && appMenuWanted && !appMenu.value) {
			appMenuHome = { parent: menu.parentNode, next: menu.nextSibling }
			appMenu.value = menu
		}
	} else if (!inDock && appMenu.value) {
		const { parent, next } = appMenuHome

		parent.insertBefore(appMenu.value, next?.parentNode === parent ? next : null)
		appMenu.value = null
	}
}

/**
 * Applies a configuration of the dock: the one of the server, or the one previewed by the settings.
 *
 * @param {object} config Configuration of the dock
 */
function applyConfig(config) {
	const html = document.documentElement
	const ordered = orderApps(navigationApps, config['apps-order'])

	enabled.value = config.enabled ?? true
	position.value = POSITIONS.includes(config.position) ? config.position : 'left'
	configuredSize.value = DOCK_SIZES[config['dock-size']] ?? DOCK_SIZES.normal
	magnification.value = config.magnification
	autoHide.value = config['auto-hide']
	settingsInDock.value = config['settings-in-dock']
	revealed.value = false
	resetMagnification()
	closeContextMenu()

	// The dock is not shown without any app, the settings apart.
	apps.value = ordered.filter((app) => !config['hidden-apps'].includes(app.id))
	apps.value = apps.value.some((app) => app.id !== SETTINGS_ID) ? apps.value : []
	allApps.value = apps.value.length ? ordered : []

	const shown = enabled.value && apps.value.length > 0

	html.classList.toggle('app-dock-enabled', shown)
	POSITIONS.forEach((side) => html.classList.toggle(`app-dock-enabled--${side}`, shown && side === position.value))
	html.classList.toggle('app-dock-enabled--autohide', shown && autoHide.value)
	html.style.setProperty('--app-dock-thickness', `${configuredSize.value + 2 * PADDING}px`)

	setRevealAreas(shown && autoHide.value && position.value === 'top')
	setAppMenuInDock(shown && config['hide-header-menu'])
	nextTick(updateBaseSize)
}

onMounted(async () => {
	const [config, items] = await Promise.all([getDockConfig(), getApps()])

	navigationApps = items
	sortable.value = config.sortable
	activeApp.value = getActiveApp()
	applyConfig(config)
	stopPreview = onDockPreview(applyConfig)

	try {
		bookmarks.value = await getBookmarks()
	} catch {
		bookmarks.value = null
	}

	window.addEventListener('resize', onResize)
	document.addEventListener('pointerdown', onDocumentPointerDown, true)
})

onBeforeUnmount(() => {
	clearTimeout(hideTimer)
	stopPreview?.()
	setRevealAreas(false)
	window.removeEventListener('resize', onResize)
	document.removeEventListener('pointerdown', onDocumentPointerDown, true)
})
</script>
