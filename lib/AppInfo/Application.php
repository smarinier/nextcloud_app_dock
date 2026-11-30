<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\AppDock\AppInfo;

use OCA\AppDock\Service\DockSettings;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Server;
use OCP\Util;

class Application extends App implements IBootstrap
{
    public const APP_ID = 'app_dock';
    public const APP_NAME = 'App Dock';

    public function __construct(array $urlParams = [])
    {
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void
    {
    }

    public function boot(IBootContext $context): void
    {
        $user = Server::get(IUserSession::class)->getUser();

        if (null === $user || $this->isNativeClient(Server::get(IRequest::class))) {
            return;
        }

        $settings = Server::get(DockSettings::class);

        if (!$settings->getUserDock($user)['enabled']) {
            return;
        }

        Util::addScript(self::APP_ID, 'app_dock-main');
        Util::addHeader('link', [
            'rel' => 'stylesheet',
            'href' => Server::get(IURLGenerator::class)->linkToRoute('app_dock.Css.stylesheet', [
                'v' => $settings->getStylesheetHash($user),
            ]),
        ], '');
    }

    /**
     * The Memories mobile app renders Nextcloud pages without the usual layout.
     */
    protected function isNativeClient(IRequest $request): bool
    {
        return (bool) preg_match('/MemoriesNative/', $request->getHeader('User-Agent'));
    }
}
