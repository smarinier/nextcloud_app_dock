# App Dock

App Dock displays the Nextcloud apps in a dock, on a chosen side of the window. 

![](screenshots/app_dock.png)

## Features

- The dock is hidden and shown over the content when the pointer reaches the edge of the window. At the bottom, it can also be shown permanently, in the space left below the content, which is resized accordingly.
- The dock applications can be organized by drag and drop, removed by right click, and added by "+" icon.
- Icons are magnified when the mouse moves over the dock (disabled when the system asks for reduced motion).
- The "+" button at the end of the dock bookmarks the current page. A bookmark is attached to the app it was created in, shown with a small bookmark indicator. Its bookmarks are listed when hovering its icon. The bookmarks of the apps that are not in the dock are listed by a default bookmark icon placed before the "+" button. A right click on a bookmark renames or deletes it (F2 and Delete with the keyboard).
- Administrators define the default position, the icon size, the colors (light and dark mode), and the apps of the dock: a single dialog sets their order and which of them are shown, the settings included (hidden by default).
- Each user can hide the dock, organize the apps with the same dialog, or in the dock by dragging them and removing them with a right click, and replace the global display with their own: position, size, effects, and a set of colors used in the light and dark modes. The administrator can force the configuration instead.
- The settings pages preview the changes on the dock of the page until they are saved.

## Build

```
make build
```

Package for the app store, in `build/artifacts/` (signed when `app_dock.key` and `app_dock.crt` are in `~/.nextcloud/certificates`, or in the directory given by `cert_dir`):

```
make appstore
```

## Credits

App Dock was inspired by [Custom menu](https://gitnet.fr/deblan/side_menu) by Simon Vieille, licensed under the AGPL-3.0-or-later.

## License

AGPL-3.0-or-later, see [LICENCE](LICENCE).
