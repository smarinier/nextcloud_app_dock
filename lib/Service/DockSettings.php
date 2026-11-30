<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\AppDock\Service;

use OCP\IUser;

/**
 * Global and user settings of the dock: defaults, validation and the
 * resolution of the settings applied to a user.
 */
class DockSettings
{
    // Only the bottom dock can take place next to the content, the others are hidden and shown over it.
    public const POSITIONS = ['left', 'right', 'bottom', 'bottom-permanent', 'top'];
    public const DOCK_SIZES = ['big', 'normal', 'small'];

    // Keys of the colors of a theme, prefixed by 'dark-mode-' for the dark theme of the global configuration.
    public const COLOR_KEYS = [
        'background-color',
        'background-color-to',
        'background-color-opacity',
        'current-app-background-color',
        'text-color',
        'icon-invert-filter',
        'icon-opacity',
    ];

    protected const BOOLEANS = ['custom-display', 'default-enabled', 'enabled', 'force', 'hide-header-menu', 'magnification', 'settings-in-dock'];
    protected const ARRAYS = ['hidden-apps', 'apps-order'];
    protected const PERCENTS = [
        'background-color-opacity',
        'icon-invert-filter',
        'icon-opacity',
        'dark-mode-background-color-opacity',
        'dark-mode-icon-invert-filter',
        'dark-mode-icon-opacity',
    ];
    protected const COLORS = [
        'background-color',
        'background-color-to',
        'current-app-background-color',
        'text-color',
        'dark-mode-background-color',
        'dark-mode-background-color-to',
        'dark-mode-current-app-background-color',
        'dark-mode-text-color',
    ];
    protected const ENUMS = [
        'position' => self::POSITIONS,
        'dock-size' => self::DOCK_SIZES,
    ];

    public function __construct(
        protected ConfigProxy $config,
        protected Color $color,
    ) {
    }

    public function getAdminDefaults(): array
    {
        $darken = $this->color->getDarkenPrimaryColor();
        $darken2 = $this->color->getDarkenPrimaryColor2();
        $gradientTo = $this->color->adjustBrightness($darken, 0.2);
        $text = $this->color->getTextColorPrimary();

        return [
            'default-enabled' => true,
            'force' => false,
            'hide-header-menu' => true,
            'position' => 'left',
            'dock-size' => 'normal',
            'magnification' => true,
            'hidden-apps' => [],
            'apps-order' => [],
            'settings-in-dock' => false,
            'background-color' => $darken,
            'background-color-to' => $gradientTo,
            'background-color-opacity' => 100,
            'current-app-background-color' => $darken2,
            'text-color' => $text,
            'icon-invert-filter' => 0,
            'icon-opacity' => 100,
            'dark-mode-background-color' => $darken2,
            'dark-mode-background-color-to' => $darken,
            'dark-mode-background-color-opacity' => 100,
            'dark-mode-current-app-background-color' => $darken2,
            'dark-mode-text-color' => $text,
            'dark-mode-icon-invert-filter' => 0,
            'dark-mode-icon-opacity' => 100,
        ];
    }

    public function getAdminConfig(): array
    {
        $config = [];

        foreach ($this->getAdminDefaults() as $key => $default) {
            $raw = $this->config->getAppValue($key, $this->encode($default));
            $value = $this->normalizeValue($key, $this->decode($default, $raw));

            $config[$key] = $value ?? $default;
        }

        return $config;
    }

    /**
     * Saves the known keys when all of them are valid, and returns the keys
     * that were rejected otherwise.
     */
    public function saveAdminConfig(array $values): array
    {
        $values = $this->normalizeAll($values, $this->getAdminDefaults());

        if (!empty($values['rejected'])) {
            return $values['rejected'];
        }

        foreach ($values['valid'] as $key => $value) {
            $this->config->setAppValue($key, $this->encode($value));
        }

        return [];
    }

    /**
     * Changes with the content of the stylesheet of the user.
     */
    public function getStylesheetHash(IUser $user): string
    {
        return substr(md5(json_encode([$this->getThemeColors($user), $this->getDisplayOptions($user)['hide-header-menu']])), 0, 8);
    }

    public function isForced(): bool
    {
        return $this->getAdminConfig()['force'];
    }

    /**
     * The choices that a user shares with the global configuration default to it,
     * the colors to those of the light theme.
     */
    public function getUserDefaults(): array
    {
        $admin = $this->getAdminConfig();

        return [
            'enabled' => $admin['default-enabled'],
            'apps-order' => [],
            'settings-in-dock' => $admin['settings-in-dock'],
            'hidden-apps' => [],
            'custom-display' => false,
            'position' => $admin['position'],
            'magnification' => $admin['magnification'],
            'dock-size' => $admin['dock-size'],
            'hide-header-menu' => $admin['hide-header-menu'],
            ...$this->getColors($admin, ''),
        ];
    }

    public function getUserConfig(IUser $user): array
    {
        $config = [];

        foreach ($this->getUserDefaults() as $key => $default) {
            $raw = $this->config->getUserValue($user, $key, $this->encode($default));
            $value = $this->normalizeValue($key, $this->decode($default, $raw));

            $config[$key] = $value ?? $default;
        }

        return $config;
    }

    public function saveUserConfig(IUser $user, array $values): array
    {
        $values = $this->normalizeAll($values, $this->getUserDefaults());

        if (!empty($values['rejected'])) {
            return $values['rejected'];
        }

        foreach ($values['valid'] as $key => $value) {
            $this->config->setUserValue($user, $key, $this->encode($value));
        }

        return [];
    }

    /**
     * @return array{enabled: bool, position: string, auto-hide: bool}
     */
    public function getUserDock(IUser $user): array
    {
        $admin = $this->getAdminConfig();
        $enabled = $admin['force'] ? $admin['default-enabled'] : $this->getUserConfig($user)['enabled'];
        $position = $this->hasCustomDisplay($user) ? $this->getUserConfig($user)['position'] : $admin['position'];

        return [
            'enabled' => $enabled,
            'position' => 'bottom-permanent' === $position ? 'bottom' : $position,
            'auto-hide' => 'bottom-permanent' !== $position,
        ];
    }

    /**
     * The user replaces the global display: position, size, effects and colors.
     */
    public function hasCustomDisplay(IUser $user): bool
    {
        return !$this->isForced() && $this->getUserConfig($user)['custom-display'];
    }

    public function isSettingsInDock(IUser $user): bool
    {
        return $this->isForced() ? $this->getAdminConfig()['settings-in-dock'] : $this->getUserConfig($user)['settings-in-dock'];
    }

    public function getAppsOrder(IUser $user): array
    {
        $admin = $this->getAdminConfig();
        $userOrder = $this->getUserConfig($user)['apps-order'];

        return !$admin['force'] && !empty($userOrder) ? $userOrder : $admin['apps-order'];
    }

    /**
     * Apps hidden by the administrator, and those the user removed from the dock.
     */
    public function getHiddenApps(IUser $user): array
    {
        $admin = $this->getAdminConfig();

        if ($admin['force']) {
            return $admin['hidden-apps'];
        }

        return array_values(array_unique([...$admin['hidden-apps'], ...$this->getUserConfig($user)['hidden-apps']]));
    }

    /**
     * @return array{magnification: bool, dock-size: string, hide-header-menu: bool}
     */
    public function getDisplayOptions(IUser $user): array
    {
        $config = $this->hasCustomDisplay($user) ? $this->getUserConfig($user) : $this->getAdminConfig();

        return [
            'magnification' => $config['magnification'],
            'dock-size' => $config['dock-size'],
            'hide-header-menu' => $config['hide-header-menu'],
        ];
    }

    /**
     * Colors of the light and dark themes, the same for both when the user chose them.
     *
     * @return array{light: array, dark: array}
     */
    public function getThemeColors(IUser $user): array
    {
        if ($this->hasCustomDisplay($user)) {
            $colors = $this->getColors($this->getUserConfig($user), '');

            return ['light' => $colors, 'dark' => $colors];
        }

        $admin = $this->getAdminConfig();

        return ['light' => $this->getColors($admin, ''), 'dark' => $this->getColors($admin, 'dark-mode-')];
    }

    /**
     * @return array<string, mixed> Colors of a theme, keyed without the prefix
     */
    protected function getColors(array $config, string $prefix): array
    {
        return array_combine(self::COLOR_KEYS, array_map(fn (string $key) => $config[$prefix.$key], self::COLOR_KEYS));
    }

    /**
     * @return array{valid: array, rejected: string[]}
     */
    protected function normalizeAll(array $values, array $defaults): array
    {
        $result = ['valid' => [], 'rejected' => []];

        foreach ($values as $key => $value) {
            if (!array_key_exists($key, $defaults)) {
                continue;
            }

            $value = $this->normalizeValue($key, $value);

            if (null === $value) {
                $result['rejected'][] = $key;
            } else {
                $result['valid'][$key] = $value;
            }
        }

        return $result;
    }

    protected function normalizeValue(string $key, mixed $value): mixed
    {
        if (in_array($key, self::BOOLEANS)) {
            return $this->normalizeBool($value);
        }

        if (in_array($key, self::ARRAYS)) {
            return $this->normalizeArray($value);
        }

        if (in_array($key, self::PERCENTS)) {
            return is_numeric($value) && $value >= 0 && $value <= 100 ? (int) $value : null;
        }

        if (in_array($key, self::COLORS)) {
            return is_string($value) && preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $value) ? strtolower($value) : null;
        }

        if (isset(self::ENUMS[$key])) {
            return in_array($value, self::ENUMS[$key], true) ? $value : null;
        }

        return null;
    }

    protected function normalizeBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return match ($value) {
            '1', 1, 'true', 'yes' => true,
            '0', 0, 'false', 'no', '' => false,
            default => null,
        };
    }

    protected function normalizeArray(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        foreach ($value as $item) {
            if (!is_string($item)) {
                return null;
            }
        }

        return array_values($value);
    }

    protected function encode(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value)) {
            return json_encode($value);
        }

        return (string) $value;
    }

    protected function decode(mixed $default, string $raw): mixed
    {
        if (is_array($default)) {
            return json_decode($raw, true);
        }

        return $raw;
    }
}
