<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\AppDock\Controller;

use OCA\AppDock\Service\DockSettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class PersonalSettingController extends Controller
{
    public function __construct(
        string $appName,
        IRequest $request,
        protected DockSettings $settings,
        protected IUserSession $userSession,
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    #[FrontpageRoute(verb: 'GET', url: '/user/config')]
    public function index(): JSONResponse
    {
        return new JSONResponse([
            'forced' => $this->settings->isForced(),
            'global' => array_diff_key($this->settings->getAdminConfig(), array_flip(['force'])),
            'config' => $this->settings->getUserConfig($this->userSession->getUser()),
        ]);
    }

    #[NoAdminRequired]
    #[FrontpageRoute(verb: 'POST', url: '/user/config')]
    public function save(array $config = []): JSONResponse
    {
        if ($this->settings->isForced()) {
            return new JSONResponse([], Http::STATUS_FORBIDDEN);
        }

        $user = $this->userSession->getUser();
        $rejected = $this->settings->saveUserConfig($user, $config);

        if (!empty($rejected)) {
            return new JSONResponse(['rejected' => $rejected], Http::STATUS_BAD_REQUEST);
        }

        return new JSONResponse($this->settings->getUserConfig($user));
    }
}
