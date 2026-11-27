# App Dock

App Dock displays the Nextcloud apps in a permanent dock, on the left, on the right or at the bottom of the screen. The dock takes place in the space left around the content, which is resized accordingly.

## Features

- Icons are magnified when the mouse moves over the dock (disabled when the system asks for reduced motion).
- The "+" button at the end of the dock bookmarks the current page. A bookmark is attached to the app it was created in: the app shows a small bookmark indicator, and its bookmarks are listed when hovering its icon. A right click on a bookmark renames or deletes it (F2 and Delete with the keyboard).
- Administrators define the default position, the icon size, the colors (light and dark mode), the hidden apps, the apps opened in a new tab and the order of the apps.
- Each user can choose another position or no dock at all, reorder the apps by dragging them in the dock and remove an app from the dock with a right click, unless the administrator forces the configuration.

## Build

```
make build
```

Package for the app store, in `build/artifacts/` (signed when `app_dock.key` and `app_dock.crt` are in `~/.nextcloud/certificates`, or in the directory given by `cert_dir`):

```
make appstore
```

Requirements: PHP >= 8.1, Nextcloud 34 or 35, Node.js >= 20.19.

## Credits

App Dock is based on [Custom menu](https://gitnet.fr/deblan/side_menu) by Simon Vieille, licensed under the AGPL-3.0-or-later.

## License

AGPL-3.0-or-later, see [LICENCE](LICENCE).
