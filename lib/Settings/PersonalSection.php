<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\AppDock\Settings;

use OCA\AppDock\AppInfo\Application;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Settings\IIconSection;

class PersonalSection implements IIconSection
{
    public function __construct(
        protected IURLGenerator $url,
        protected IL10N $l,
    ) {
    }

    public function getID(): string
    {
        return Application::APP_ID;
    }

    public function getName(): string
    {
        return $this->l->t(Application::APP_NAME);
    }

    public function getPriority(): int
    {
        return 70;
    }

    public function getIcon(): string
    {
        return $this->url->imagePath(Application::APP_ID, 'app-dark.svg');
    }
}
