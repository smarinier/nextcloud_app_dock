<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\AppDock\Service;

use OCA\AppDock\AppInfo\Application;
use OCP\IConfig;
use OCP\IUser;

/**
 * Typed access to the app and user values of the app.
 */
class ConfigProxy
{
    public function __construct(protected IConfig $config)
    {
    }

    public function getAppValue(string $name, string $default): string
    {
        return (string) $this->config->getAppValue(Application::APP_ID, $name, $default);
    }

    public function setAppValue(string $name, string $value): void
    {
        $this->config->setAppValue(Application::APP_ID, $name, $value);
    }

    public function getUserValue(IUser $user, string $name, string $default): string
    {
        return (string) $this->config->getUserValue($user->getUID(), Application::APP_ID, $name, $default);
    }

    public function setUserValue(IUser $user, string $name, string $value): void
    {
        $this->config->setUserValue($user->getUID(), Application::APP_ID, $name, $value);
    }

    public static function decodeArray(string $value): array
    {
        $data = json_decode($value, true);

        return is_array($data) ? array_values(array_filter($data, 'is_string')) : [];
    }
}
