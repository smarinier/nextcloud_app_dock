/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

const url = (id) => generateUrl(id ? `/apps/app_dock/user/bookmarks/${encodeURIComponent(id)}` : '/apps/app_dock/user/bookmarks')

const getBookmarks = async () => (await axios.get(url())).data

const createBookmark = async (name, bookmarkUrl, appId) => (await axios.post(url(), { name, url: bookmarkUrl, appId })).data

const renameBookmark = async (id, name) => (await axios.put(url(id), { name })).data

const deleteBookmark = async (id) => axios.delete(url(id))

const getCurrentPageUrl = () => window.location.pathname + window.location.search + window.location.hash

/**
 * Tells whether a bookmark leads to the current page.
 *
 * @param {string} bookmarkUrl URL of the bookmark
 */
function isCurrentPage(bookmarkUrl) {
	const current = window.location.pathname + window.location.search

	return bookmarkUrl === current || bookmarkUrl === getCurrentPageUrl()
}

// Unread markers added by apps such as Talk or Mail: "(3) ", "(99+) ", "* ", "• ".
const COUNTER_PREFIX = /^\s*(?:\(\d+\+?\)|[*•●])\s*/
const TITLE_SEPARATOR = /\s+[-–—|·]\s+/

/**
 * Builds a bookmark name from a page title such as "(2) Photos - Files - MyCloud":
 * counters and the instance name are removed, and so is the app name unless
 * nothing else would remain.
 *
 * @param {string} title Title of the page
 * @param {object} root0 Names to remove from the title
 * @param {string} root0.instanceName Name of the instance
 * @param {string} root0.appName Name of the current app
 */
function getDefaultBookmarkName(title, { instanceName, appName } = {}) {
	let value = title ?? ''

	while (COUNTER_PREFIX.test(value)) {
		value = value.replace(COUNTER_PREFIX, '')
	}

	const parts = value
		.split(TITLE_SEPARATOR)
		.map((part) => part.trim())
		.filter((part) => part.length)
	const isNot = (name) => (part) => !name || part.toLowerCase() !== name.trim().toLowerCase()
	const withoutInstance = parts.filter(isNot(instanceName))
	const withoutApp = withoutInstance.filter(isNot(appName))

	if (withoutApp.length) {
		return withoutApp.join(' - ')
	}

	if (withoutInstance.length) {
		return withoutInstance.join(' - ')
	}

	return parts.join(' - ') || appName || ''
}

export { createBookmark, deleteBookmark, getBookmarks, getCurrentPageUrl, getDefaultBookmarkName, isCurrentPage, renameBookmark }
