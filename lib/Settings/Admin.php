<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\AppDock\Settings;

use OCA\AppDock\AppInfo\Application;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\Settings\ISettings;

class Admin implements ISettings
{
    public function getForm(): TemplateResponse
    {
        return new TemplateResponse(Application::APP_ID, 'settings/admin-form', [], '');
    }

    public function getSection(): string
    {
        return Application::APP_ID;
    }

    public function getPriority(): int
    {
        return 70;
    }
}
