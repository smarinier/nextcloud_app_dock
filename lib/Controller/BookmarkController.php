<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\AppDock\Controller;

use OCA\AppDock\Service\BookmarkRepository;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class BookmarkController extends Controller
{
    public function __construct(
        string $appName,
        IRequest $request,
        protected BookmarkRepository $bookmarkRepository,
        protected IUserSession $userSession,
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    #[FrontpageRoute(verb: 'GET', url: '/user/bookmarks')]
    public function index(): JSONResponse
    {
        return new JSONResponse($this->bookmarkRepository->findAll($this->userSession->getUser()));
    }

    #[NoAdminRequired]
    #[FrontpageRoute(verb: 'POST', url: '/user/bookmarks')]
    public function create(string $name = '', string $url = '', ?string $appId = null): JSONResponse
    {
        $bookmark = $this->bookmarkRepository->create($this->userSession->getUser(), $name, $url, $appId);

        if (null === $bookmark) {
            return new JSONResponse([], Http::STATUS_BAD_REQUEST);
        }

        return new JSONResponse($bookmark, Http::STATUS_CREATED);
    }

    #[NoAdminRequired]
    #[FrontpageRoute(verb: 'PUT', url: '/user/bookmarks/{id}')]
    public function rename(string $id, string $name = ''): JSONResponse
    {
        $bookmark = $this->bookmarkRepository->rename($this->userSession->getUser(), $id, $name);

        if (null === $bookmark) {
            return new JSONResponse([], Http::STATUS_BAD_REQUEST);
        }

        return new JSONResponse($bookmark);
    }

    #[NoAdminRequired]
    #[FrontpageRoute(verb: 'DELETE', url: '/user/bookmarks/{id}')]
    public function delete(string $id): JSONResponse
    {
        if (!$this->bookmarkRepository->delete($this->userSession->getUser(), $id)) {
            return new JSONResponse([], Http::STATUS_NOT_FOUND);
        }

        return new JSONResponse([]);
    }
}
