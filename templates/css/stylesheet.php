<?php

/**
 * SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

$putVars = function (array $vars): void {
    foreach ($vars as $key => $value) {
        echo sprintf("--app-dock-%s: %s;\n", $key, $value);
    }
};
?>

:root {
  <?php $putVars($_['vars']['light']); ?>
}

@media (prefers-color-scheme: dark) {
  :root {
    <?php $putVars($_['vars']['dark']); ?>
  }
}

body[data-theme-dark], body[data-theme-dark-highcontrast] {
  <?php $putVars($_['vars']['dark']); ?>
}

body[data-theme-light], body[data-theme-light-highcontrast] {
  <?php $putVars($_['vars']['light']); ?>
}

<?php if ($_['hide-header-menu']) { ?>
html:not(.app-dock-header-menu-shown) #header .app-menu {
  display: none;
}
<?php } ?>
