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
use OCP\AppFramework\Http\Attribute\PasswordConfirmationRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Global settings. The routes require an administrator.
 */
class AdminSettingController extends Controller
{
    public function __construct(
        string $appName,
        IRequest $request,
        protected DockSettings $settings,
    ) {
        parent::__construct($appName, $request);
    }

    #[FrontpageRoute(verb: 'GET', url: '/admin/config')]
    public function index(): JSONResponse
    {
        return new JSONResponse([
            'config' => $this->settings->getAdminConfig(),
            'defaults' => $this->settings->getAdminDefaults(),
        ]);
    }

    #[PasswordConfirmationRequired]
    #[FrontpageRoute(verb: 'POST', url: '/admin/config')]
    public function save(array $config = []): JSONResponse
    {
        $rejected = $this->settings->saveAdminConfig($config);

        if (!empty($rejected)) {
            return new JSONResponse(['rejected' => $rejected], Http::STATUS_BAD_REQUEST);
        }

        return new JSONResponse($this->settings->getAdminConfig());
    }
}
