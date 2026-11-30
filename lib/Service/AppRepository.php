<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\AppDock\Service;

use OCA\AppDock\AppInfo\Application;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\INavigationManager;
use OCP\IUser;

class AppRepository
{
    protected bool $navigationLoaded = false;

    public function __construct(
        protected INavigationManager $navigationManager,
        protected IEventDispatcher $dispatcher,
        protected DockSettings $settings,
    ) {
    }

    /**
     * Returns the apps of the navigation, sorted with the order of the user
     * (or the global one), then with the order of Nextcloud.
     */
    public function getOrderedApps(IUser $user): array
    {
        $order = array_flip($this->settings->getAppsOrder($user));
        $apps = array_values(array_map(fn ($entry) => [
            'id' => $entry['id'],
            'name' => $entry['name'],
            'href' => $entry['href'],
            'icon' => $entry['icon'],
        ], $this->getNavigation()));

        usort($apps, fn ($a, $b) => ($order[$a['id']] ?? PHP_INT_MAX) <=> ($order[$b['id']] ?? PHP_INT_MAX));

        return $apps;
    }

    protected function getNavigation(): array
    {
        // Some apps only register their navigation entry when a page is rendered.
        if (!$this->navigationLoaded) {
            $this->dispatcher->dispatchTyped(new BeforeTemplateRenderedEvent(true, new TemplateResponse(Application::APP_ID, '')));
            $this->navigationLoaded = true;
        }

        return $this->navigationManager->getAll(INavigationManager::TYPE_APPS);
    }
}
