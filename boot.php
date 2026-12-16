<?php

// Die `boot.php` wird bei jeder Aktion in REDAXO ausgeführt (Frontend und Backend).
// Dokumentation AddOn Aufbau und Struktur https://redaxo.org/doku/master/addon-struktur

$addon = rex_addon::get('dev_modules');

// Eigene PHP-Funktionen im Backend und Frontend einbinden
$addon->includeFile('functions/dev_modules_functions.php');
$addon->includeFile('functions/dev_modules_csrf.php');

// Session nur für Requests, die bereits ein Session-Cookie mitbringen (Backend-Login in diesem Browser):
// Besucher bekommen kein Session-Cookie. Ohne Session gibt es keinen Backend-Benutzer -> DEV- und Optionsmodus bleiben aus.
if (rex::isBackend() || (isset($_COOKIE[session_name()]) && !headers_sent())) {
    rex_login::startSession();
}

$GLOBALS['frontend_config'] = [
    'activateAddOn' => devModulesConfigValue('activate'),
    'editPage' => devModulesConfigValue('edit-page'),
    'addingModules' => devModulesConfigValue('adding-modules'),
    'devMode' => devModulesConfigValue('dev-mode'),
    'edit' => devModulesConfigValue('edit'),
    'status' => devModulesConfigValue('status'),
    'moveUp' => devModulesConfigValue('move-up'),
    'moveDown' => devModulesConfigValue('move-down'),
    'cut' => devModulesConfigValue('cut'),
    'copy' => devModulesConfigValue('copy'),
    'delete' => devModulesConfigValue('delete'),
];

devModulesHandleModeParams();

// AddOn-Rechte (permissions) registieren
if (rex::isBackend() && is_object(rex::getUser())) {
    rex_perm::register('dev_modules[]');
    rex_perm::register('dev_modules[config]');
}

if (rex::isBackend() && 'dev_modules' == rex_be_controller::getCurrentPagePart(1)) {
    rex_view::addCssFile($addon->getAssetsUrl('css/backend.css'));
    rex_view::addJsFile($addon->getAssetsUrl('js/backend.js'));
}

// Frontend-Optionen: Assets und Buttons nur für gültige Backend-Benutzer (nicht nur bei vorhandener Session)
if (rex::isFrontend() && devModulesMayUseOptionsMode()) {
    rex_extension::register('OUTPUT_FILTER', static function (rex_extension_point $ep) use ($addon) {
        $html = $ep->getSubject();

        if (str_contains($html, '</head>') && !str_contains($html, $addon->getAssetsUrl('css/frontend.css'))) {
            // ?v=<Änderungszeit>: Browser laden nach einem Update sicher die neue Version
            $asset = static fn (string $file): string => rex_escape($addon->getAssetsUrl($file) . '?v=' . (int) @filemtime($addon->getAssetsPath($file)));
            $html = str_replace('</head>', PHP_EOL
                . '<link rel="stylesheet" href="' . $asset('css/frontend.css') . '">' . PHP_EOL
                . '<script src="' . $asset('js/frontend.js') . '"></script>' . PHP_EOL
                . '</head>', $html);
        }

        if (str_contains($html, '</body>')) {
            $html = str_replace('</body>', showDevModulesButtons(rex_article::getCurrentId()) . '</body>', $html);
        }

        if (str_contains($html, '<html')) {
            $attrs = 'data-dev';
            if (devModulesSessionFlag('dev_modules.optionsMode')) {
                $attrs .= ' data-options-mode';
            }
            $html = str_replace('<html', '<html ' . $attrs, $html);
        }

        $ep->setSubject($html);
    });
}
