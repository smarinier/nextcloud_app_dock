<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\AppDock\Controller;

use OCA\AppDock\Service\AppRepository;
use OCA\AppDock\Service\DockSettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class DockController extends Controller
{
    public function __construct(
        string $appName,
        IRequest $request,
        protected DockSettings $settings,
        protected AppRepository $appRepository,
        protected IUserSession $userSession,
    ) {
        parent::__construct($appName, $request);
    }

    /**
     * Settings applied to the dock of the current user.
     */
    #[NoAdminRequired]
    #[FrontpageRoute(verb: 'GET', url: '/dock/config')]
    public function config(): JSONResponse
    {
        $user = $this->userSession->getUser();
        $admin = $this->settings->getAdminConfig();

        return new JSONResponse([
            ...$this->settings->getDisplayOptions($user),
            ...array_intersect_key($this->settings->getUserDock($user), array_flip(['position', 'auto-hide'])),
            'hidden-apps' => $this->settings->getHiddenApps($user),
            'apps-order' => $this->settings->getAppsOrder($user),
            'settings-in-dock' => $this->settings->isSettingsInDock($user),
            'sortable' => !$admin['force'],
        ]);
    }

    /**
     * Apps of the navigation, in the order applied to the current user.
     */
    #[NoAdminRequired]
    #[FrontpageRoute(verb: 'GET', url: '/apps')]
    public function apps(): JSONResponse
    {
        return new JSONResponse($this->appRepository->getOrderedApps($this->userSession->getUser()));
    }
}
