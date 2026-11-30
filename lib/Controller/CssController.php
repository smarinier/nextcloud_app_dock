<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\AppDock\Controller;

use OCA\AppDock\AppInfo\Application;
use OCA\AppDock\Service\DockSettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IUserSession;

class CssController extends Controller
{
    public function __construct(
        string $appName,
        IRequest $request,
        protected DockSettings $settings,
        protected IUserSession $userSession,
    ) {
        parent::__construct($appName, $request);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[FrontpageRoute(verb: 'GET', url: '/css/stylesheet')]
    public function stylesheet(): TemplateResponse
    {
        $user = $this->userSession->getUser();
        $colors = $this->settings->getThemeColors($user);
        $response = new TemplateResponse(Application::APP_ID, 'css/stylesheet', [
            'vars' => [
                'light' => $this->getVars($colors['light']),
                'dark' => $this->getVars($colors['dark']),
            ],
            'hide-header-menu' => $this->settings->getDisplayOptions($user)['hide-header-menu'],
        ], 'blank');
        $response->addHeader('Content-Type', 'text/css');

        return $response;
    }

    protected function getVars(array $colors): array
    {
        $opacity = str_pad(dechex((int) round($colors['background-color-opacity'] * 255 / 100)), 2, '0', STR_PAD_LEFT);

        return [
            'background-color' => $this->toLongHex($colors['background-color']).$opacity,
            'background-color-to' => $this->toLongHex($colors['background-color-to']).$opacity,
            'current-app-background-color' => $colors['current-app-background-color'],
            'text-color' => $colors['text-color'],
            'icon-invert-filter' => $colors['icon-invert-filter'].'%',
            'icon-opacity' => $colors['icon-opacity'] / 100,
        ];
    }

    protected function toLongHex(string $color): string
    {
        if (4 === strlen($color)) {
            return '#'.$color[1].$color[1].$color[2].$color[2].$color[3].$color[3];
        }

        return $color;
    }
}
