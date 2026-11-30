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
 * Stores the dock bookmarks of a user in its preferences.
 */
class BookmarkRepository
{
    public const MAX_BOOKMARKS = 50;
    public const MAX_NAME_LENGTH = 255;
    public const MAX_URL_LENGTH = 2048;

    public function __construct(protected IConfig $config)
    {
    }

    public function findAll(IUser $user): array
    {
        $bookmarks = json_decode(
            $this->config->getUserValue($user->getUID(), Application::APP_ID, 'dock-bookmarks', '[]'),
            true
        );

        if (!is_array($bookmarks)) {
            return [];
        }

        return array_values(array_filter($bookmarks, fn ($bookmark) => is_array($bookmark)
            && is_string($bookmark['id'] ?? null)
            && null !== $this->normalizeName($bookmark['name'] ?? null)
            && $this->isValidUrl($bookmark['url'] ?? null)));
    }

    public function create(IUser $user, string $name, string $url, ?string $appId): ?array
    {
        $name = $this->normalizeName($name);
        $bookmarks = $this->findAll($user);

        if (null === $name || !$this->isValidUrl($url) || count($bookmarks) >= self::MAX_BOOKMARKS) {
            return null;
        }

        $bookmark = [
            'id' => bin2hex(random_bytes(8)),
            'name' => $name,
            'url' => $url,
            'appId' => null !== $appId && preg_match('/^[a-z0-9_-]{1,64}$/i', $appId) ? $appId : null,
        ];

        $bookmarks[] = $bookmark;
        $this->save($user, $bookmarks);

        return $bookmark;
    }

    public function rename(IUser $user, string $id, string $name): ?array
    {
        $name = $this->normalizeName($name);

        if (null === $name) {
            return null;
        }

        $bookmarks = $this->findAll($user);

        foreach ($bookmarks as $key => $bookmark) {
            if ($bookmark['id'] === $id) {
                $bookmarks[$key]['name'] = $name;
                $this->save($user, $bookmarks);

                return $bookmarks[$key];
            }
        }

        return null;
    }

    public function delete(IUser $user, string $id): bool
    {
        $bookmarks = $this->findAll($user);
        $filtered = array_values(array_filter($bookmarks, fn ($bookmark) => $bookmark['id'] !== $id));

        if (count($filtered) === count($bookmarks)) {
            return false;
        }

        $this->save($user, $filtered);

        return true;
    }

    /**
     * Only paths of the instance are accepted, so a bookmark can never point
     * to another host or to a "javascript:" URL.
     */
    public function isValidUrl(mixed $url): bool
    {
        return is_string($url)
            && strlen($url) <= self::MAX_URL_LENGTH
            && str_starts_with($url, '/')
            && !str_starts_with($url, '//')
            && !str_starts_with($url, '/\\')
            && !preg_match('/[\x00-\x1F\x7F]/', $url);
    }

    public function normalizeName(mixed $name): ?string
    {
        if (!is_string($name)) {
            return null;
        }

        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');

        if ('' === $name) {
            return null;
        }

        return mb_substr($name, 0, self::MAX_NAME_LENGTH);
    }

    protected function save(IUser $user, array $bookmarks): void
    {
        $this->config->setUserValue($user->getUID(), Application::APP_ID, 'dock-bookmarks', json_encode($bookmarks));
    }
}
