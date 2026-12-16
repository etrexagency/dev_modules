
<?php

/**
 * Gespeicherte Einstellung (Seite "Frontend Optionen").
 * "dev-mode" war vor dieser Einstellung immer aktiv -> Default 1, damit bestehende Installationen gleich bleiben.
 */
if (!function_exists('devModulesConfigValue')) {
    function devModulesConfigValue(string $key): bool
    {
        return (bool) rex_config::get('dev_modules', $key, 'dev-mode' === $key ? 1 : 0);
    }
}

/**
 * Eigene SVG-Icons für die Frontend-Buttons - unabhängig davon, ob die Website Font Awesome lädt.
 * Inline-SVG mit currentColor: übernimmt die Textfarbe des Buttons (auch :hover / .active).
 * Pfade basieren auf Lucide (https://lucide.dev, ISC-Lizenz), 24x24, Strich 2px.
 */
if (!function_exists('devModulesIcon')) {
    function devModulesIcon(string $name): string
    {
        static $icons = [
            'file-pen' => '<path d="M12.5 22H18a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v9.5"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M13.378 15.626a1 1 0 1 0-3.004-3.004l-5.01 5.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z"/>',
            'brush' => '<path d="m14.622 17.897-10.68-2.913"/><path d="M18.376 2.622a1 1 0 1 1 3.002 3.002L17.36 9.643a.5.5 0 0 0 0 .707l.944.944a2.41 2.41 0 0 1 0 3.408l-.944.944a.5.5 0 0 1-.707 0L8.354 7.348a.5.5 0 0 1 0-.707l.944-.944a2.41 2.41 0 0 1 3.408 0l.944.944a.5.5 0 0 0 .707 0z"/><path d="M9 8c-1.804 2.71-3.97 3.46-6.583 3.948a.507.507 0 0 0-.302.819l7.32 8.883a1 1 0 0 0 1.185.204C12.735 20.405 16 16.792 16 15"/>',
            'wrench' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
            'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
            'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
            'pencil' => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
            'trash' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
            'copy' => '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
            'cut' => '<circle cx="6" cy="6" r="3"/><path d="M8.12 8.12 12 12"/><path d="M20 4 8.12 15.88"/><circle cx="6" cy="18" r="3"/><path d="M14.8 14.8 20 20"/>',
            'arrow-up' => '<path d="m5 12 7-7 7 7"/><path d="M12 19V5"/>',
            'arrow-down' => '<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>',
        ];

        if (!isset($icons[$name])) {
            return '';
        }

        // width/height direkt am SVG: bleibt klein, auch wenn frontend.css (noch) nicht geladen ist
        return '<svg class="dev-modules-icon dev-modules-icon-' . $name . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20"'
            . ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            . $icons[$name] . '</svg>';
    }
}

/** Flag der Session - false ohne Session (Besucher) */
if (!function_exists('devModulesSessionFlag')) {
    function devModulesSessionFlag(string $key): bool
    {
        return PHP_SESSION_ACTIVE === session_status() && rex_session($key, 'bool', false);
    }
}

/**
 * Backend-Benutzer des aktuellen Requests. rex::getUser() ist nur im Backend gesetzt;
 * createUser() lädt den Backend-Benutzer im Frontend (null ohne gültigen Backend-Login).
 */
if (!function_exists('devModulesBackendUser')) {
    function devModulesBackendUser(): ?rex_user
    {
        static $loaded = false;
        static $user = null;

        if (rex::isBackend()) {
            return rex::getUser();
        }

        if (!$loaded && PHP_SESSION_ACTIVE === session_status()) {
            $loaded = true;
            $user = rex_backend_login::createUser();
        }

        return $user;
    }
}

/** DEV-Modus: nur Admins (DEV-Kopien sind unveröffentlichte Arbeit) */
if (!function_exists('devModulesMayUseDevMode')) {
    function devModulesMayUseDevMode(): bool
    {
        return $GLOBALS['frontend_config']['devMode'] && (bool) devModulesBackendUser()?->isAdmin();
    }
}

/** Optionsmodus: aktiviert und gültiger Backend-Benutzer (nicht nur eine Session) */
if (!function_exists('devModulesMayUseOptionsMode')) {
    function devModulesMayUseOptionsMode(): bool
    {
        return $GLOBALS['frontend_config']['activateAddOn'] && null !== devModulesBackendUser();
    }
}

/**
 * Kopieren / Ausschneiden über bloecks möglich: bloecks >= 5.2.0 installiert und dort "Kopieren & Einfügen"
 * aktiviert (sonst gibt es im Backend keinen Einfügen-Button für den ausgeschnittenen Block).
 */
if (!function_exists('devModulesBloecksCopyPasteAvailable')) {
    function devModulesBloecksCopyPasteAvailable(): bool
    {
        $bloecks = rex_addon::get('bloecks');

        return $bloecks->isAvailable()
            && rex_version::compare((string) $bloecks->getVersion(), '5.2.0', '>=')
            && (bool) $bloecks->getConfig('enable_copy_paste', false);
    }
}

/** Einfaches Recht wie publishSlice[] / moveSlice[] / bloecks[] - Admins haben alle */
if (!function_exists('devModulesUserHasPerm')) {
    function devModulesUserHasPerm(string $perm): bool
    {
        return (bool) devModulesBackendUser()?->hasPerm($perm);
    }
}

/** Inhalt des Artikels darf bearbeitet werden: Kategorie-Recht und bei mehreren Sprachen das Sprach-Recht */
if (!function_exists('devModulesCanEditArticle')) {
    function devModulesCanEditArticle(int $articleId, int $clang): bool
    {
        $user = devModulesBackendUser();

        if (!$user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $article = rex_article::get($articleId, $clang);

        if (!$article || !$user->getComplexPerm('structure')?->hasCategoryPerm($article->getCategoryId())) {
            return false;
        }

        return rex_clang::count() <= 1 || (bool) $user->getComplexPerm('clang')?->hasPerm($clang);
    }
}

/** Modul-Recht der Rolle (Rolle > Module), Admins haben alle Module */
if (!function_exists('devModulesCanUseModule')) {
    function devModulesCanUseModule(int $moduleId): bool
    {
        $user = devModulesBackendUser();

        return $user && ($user->isAdmin() || (bool) $user->getComplexPerm('modules')?->hasPerm($moduleId));
    }
}

/** ?dev_mode=0/1 und ?options_mode=0/1 verarbeiten: einschalten nur für Berechtigte, ausschalten immer */
if (!function_exists('devModulesHandleModeParams')) {
    function devModulesHandleModeParams(): void
    {
        if (PHP_SESSION_ACTIVE !== session_status()) {
            return;
        }

        $devKey = 'dev_modules.devMode';
        $optKey = 'dev_modules.optionsMode';
        $devMode = rex_session($devKey, 'bool', false);
        $optionsMode = rex_session($optKey, 'bool', false);
        $devParam = rex_request('dev_mode', 'int', null);
        $optParam = rex_request('options_mode', 'int', null);

        if ($optParam && !devModulesMayUseOptionsMode()) {
            $optParam = null;
        }

        if ($devParam && !devModulesMayUseDevMode()) {
            $devParam = null;
        }

        if (null !== $optParam) {
            $optionsMode = (bool) $optParam;
            $devMode = $optionsMode ? false : $devMode;
            rex_set_session($optKey, $optionsMode);
            rex_set_session($devKey, $devMode);
        }

        if (null !== $devParam) {
            $devMode = (bool) $devParam;
            $optionsMode = $devMode ? false : $optionsMode;
            rex_set_session($devKey, $devMode);
            rex_set_session($optKey, $optionsMode);
        }
    }
}

/**
 * Function to delete entry in mapping table and the DEV module
 */
if (!function_exists('deleteEntryInMappingTable')) {

    function deleteEntryInMappingTable($moduleId, $devModuleId)
    {
        // Eintrag in rex_dev_modules löschen
        $sql = rex_sql::factory();
        $sql->setTable(rex::getTable('dev_modules'));
        $sql->setWhere(['module_id' => $moduleId]);
        $sql->delete();

        // DEV-Modul in rex_module löschen
        $sql2 = rex_sql::factory();
        $sql2->setTable(rex::getTable('module'));
        $sql2->setWhere(['id' => $devModuleId]);
        $sql2->delete();

        return true;
    }
}

/**
 * Checks if module somewhere on a page.
 */
if (!function_exists('checkIfModuleInUsage')) {
    function checkIfModuleInUsage(int $id): bool
    {
        $sql = rex_sql::factory();
        $sql->setQuery(
            'SELECT 1 FROM ' . rex::getTable('article_slice') . ' WHERE module_id = ? LIMIT 1',
            [$id]
        );
        return $sql->getRows() > 0;
    }
}

/**
 * Returns path to module editor based on ID.
 */
if (!function_exists('moduleEditUrl')) {
    function moduleEditUrl(int $id): string
    {
        return rex_url::backendPage('modules/modules', [
            'start'     => 0,
            'function'  => 'edit',
            'module_id' => $id,
        ]);
    }
}


/**
 * DEV-Zuordnung [LIVE-Modul-ID => DEV-Modul-ID]
 */
if (!function_exists('devModulesGetMapping')) {
    function devModulesGetMapping(): array
    {
        return array_map('intval', array_column(
            rex_sql::factory()->getArray('SELECT module_id, dev_module_id FROM ' . rex::getTable('dev_modules')),
            'dev_module_id',
            'module_id'
        ));
    }
}

/**
 * Rendert einen Slice mit einem bestimmten Modul (Original oder Ersatz) - über den REDAXO-Renderer
 * (dev_modules_slice_renderer), damit REX_VARs wie im Core escaped werden.
 */
if (!function_exists('render_slice_with_module')) {
    function render_slice_with_module(rex_article_slice $slice, int $moduleId, bool $useSimpleParser = true): string
    {
        $originId = (int) $slice->getModuleId();
        $renderer = new dev_modules_slice_renderer(
            (int) $slice->getArticleId(),
            (int) $slice->getClangId(),
            $moduleId !== $originId ? [$originId => $moduleId] : []
        );

        return $renderer->renderSlice((int) $slice->getId(), 1 === (int) $slice->getValue('status'));
    }
}

/**
 * Returns content of article with replaced dev modules (nur Online-Slices, ctype 1 wie die normale Ausgabe).
 */
if (!function_exists('getChangedArticleContent')) {
    function getChangedArticleContent($articleId, int $ctype = 1)
    {
        $renderer = new dev_modules_slice_renderer((int) $articleId, rex_clang::getCurrentId(), devModulesGetMapping());

        return $renderer->renderCtype($ctype);
    }
}

/**
 * Returns content of article with Frontend options for modules.
 * Die Buttons werden pro Artikel/Modul/Recht geprüft (nur Anzeige - die Aktionen selbst prüfen
 * REDAXO-Inhaltsseite, Core-APIs und bloecks nochmals).
 */
if (!function_exists('getArticleContentWithFrontendOptions')) {
    function getArticleContentWithFrontendOptions($articleId)
    {
        $addon = rex_addon::get('dev_modules');
        $config = $GLOBALS['frontend_config'];
        $articleId = (int) $articleId;
        $clang = rex_clang::getCurrentId();
        $ctype = 1;

        $canEditArticle = devModulesCanEditArticle($articleId, $clang);
        $canPublish = $canEditArticle && devModulesUserHasPerm('publishSlice[]');
        $canMove = $canEditArticle && devModulesUserHasPerm('moveSlice[]');
        // bloecks ist optional (nur Kopieren / Ausschneiden)
        $canBloecks = $canEditArticle && devModulesBloecksCopyPasteAvailable()
            && (devModulesUserHasPerm('bloecks[]') || devModulesUserHasPerm('bloecks[copy]'));

        // Module für "Block hinzufügen": nur Module, die der Benutzer verwenden darf, ohne DEV-Kopien
        $modules = [];
        if ($config['addingModules'] && $canEditArticle) {
            $devModuleIds = array_flip(devModulesGetMapping());
            foreach (rex_sql::factory()->getArray('SELECT id, name FROM ' . rex::getTable('module') . ' ORDER BY name ASC') as $m) {
                $id = (int) $m['id'];
                if (!isset($devModuleIds[$id]) && devModulesCanUseModule($id)) {
                    $modules[] = $m;
                }
            }
        }
        $canAddModule = [] !== $modules;
        $addLabel = rex_escape($addon->i18n('config_adding_modules'));

        $html = '';
        $index = 1;

        // Offline-Slices nur für Benutzer, die den Artikel bearbeiten dürfen
        /** @var rex_article_slice[] $slices */
        $slices = rex_article_slice::getSlicesForArticle($articleId, $clang, 0, !$canEditArticle);

        $renderer = new dev_modules_slice_renderer($articleId, $clang);
        $moduleNames = array_column(rex_sql::factory()->getArray('SELECT id, name FROM ' . rex::getTable('module')), 'name', 'id');

        foreach ($slices as $slice) {
            if ((int) $slice->getCtype() !== $ctype) {
                continue;
            }

            $sliceId = (int) $slice->getId();
            $moduleId = (int) $slice->getModuleId();
            $status = (int) $slice->getValue('status');
            $statusCl = 1 === $status ? 'rex-online' : 'rex-offline';
            $canModule = $canEditArticle && devModulesCanUseModule($moduleId);
            $base = 'article_id=' . $articleId . '&slice_id=' . $sliceId . '&clang=' . $clang . '&ctype=' . $ctype;
            $buttons = '';

            // "Block hinzufügen" in der Leiste (Mitte): fügt oberhalb dieses Blocks ein
            $addButton = $canAddModule
                ? '<button type="button" class="rex-add-module-inline" title="' . rex_escape($addon->i18n('config_add_above')) . '" popovertarget="rex-add-module-popup" onclick="addModuleToCurrentPosition(' . $index . ', ' . $sliceId . ', ' . $clang . ', ' . $articleId . ')">' . devModulesIcon('plus') . '<span>' . $addLabel . '</span></button>'
                : '';

            if ($canEditArticle) {
                $buttons .= '<a target="_blank" title="' . rex_escape($addon->i18n('config_show')) . '" href="' . rex_escape('/redaxo/index.php?page=content/edit&article_id=' . $articleId . '&clang=' . $clang . '#slice' . $sliceId) . '" class="btn btn-open">' . devModulesIcon('external') . '</a>';
            }

            if ($config['edit'] && $canModule) {
                $buttons .= '<a target="_blank" title="' . rex_escape($addon->i18n('config_edit')) . '" href="' . rex_escape('/redaxo/index.php?page=content/edit&' . $base . '&function=edit#slice' . $sliceId) . '" class="btn btn-edit">' . devModulesIcon('pencil') . '</a>';
            }

            if ($config['delete'] && $canModule) {
                $buttons .= '<a target="_blank" title="' . rex_escape($addon->i18n('config_delete')) . '" onclick="return confirm(' . rex_escape(json_encode($addon->i18n('config_confirm_delete'))) . ');" href="' . rex_escape('/redaxo/index.php?page=content/edit&' . $base . '&function=delete&save=1#slice' . $sliceId) . '" class="btn btn-delete">' . devModulesIcon('trash') . '</a>';
            }

            if ($config['status'] && $canPublish) {
                $buttons .= '<a target="_blank" title="' . rex_escape($addon->i18n('config_status')) . '" data-dev-action="status" href="' . rex_escape('/redaxo/index.php?rex-api-call=dev_modules_go&do=status&status=' . ($status ? 0 : 1) . '&' . $base) . '" class="btn btn-default ' . $statusCl . '"><div class="status ' . ($status ? 'online' : 'offline') . '"></div></a>';
            }

            foreach (['copy', 'cut'] as $action) {
                if ($config[$action] && $canBloecks && $canModule) {
                    $buttons .= '<a title="' . rex_escape($addon->i18n('config_' . $action)) . '" href="#" class="btn btn-' . $action . ' btn-bloecks-' . $action . '"'
                        . ' data-link="' . rex_escape('/redaxo/index.php?page=content/edit&article_id=' . $articleId . '&clang=' . $clang . '&ctype=' . $ctype . '&mode=edit#slice' . $sliceId) . '"'
                        . ' data-slice-id="' . $sliceId . '" data-article-id="' . $articleId . '" data-clang-id="' . $clang . '" data-ctype-id="' . $ctype . '">'
                        . devModulesIcon($action) . '</a>';
                }
            }

            foreach (['moveUp' => ['moveup', 'arrow-up', 'config_move_up'], 'moveDown' => ['movedown', 'arrow-down', 'config_move_down']] as $key => [$direction, $icon, $label]) {
                if ($config[$key] && $canMove && $canModule) {
                    $buttons .= '<a target="_blank" title="' . rex_escape($addon->i18n($label)) . '" data-dev-action="move" href="' . rex_escape('/redaxo/index.php?rex-api-call=dev_modules_go&do=move&direction=' . $direction . '&' . $base) . '" class="btn btn-move">' . devModulesIcon($icon) . '</a>';
                }
            }

            $html .= '<div class="rex-slice-wrapper ' . $statusCl . '" data-id="' . $sliceId . '">';
            // Leiste oben: Modulname links, Buttons rechts
            $moduleName = isset($moduleNames[$moduleId]) ? rex_i18n::translate((string) $moduleNames[$moduleId]) : '#' . $moduleId;
            // Leiste: Modulname links | Block hinzufügen Mitte | Aktionen rechts
            $html .= '<div class="rex-slice-bar">'
                . '<span class="rex-slice-name" title="' . rex_escape($moduleName . ' (ID ' . $moduleId . ')') . '">' . rex_escape($moduleName) . '</span>'
                . '<div class="rex-slice-add">' . $addButton . '</div>'
                . '<div class="rex-slice-actions">' . $buttons . '</div>'
                . '</div>';
            $html .= $renderer->renderSlice($sliceId, 1 === $status);
            $html .= '</div>';
            ++$index;
        }

        // Letzter "Block hinzufügen"-Button + Auswahl
        if ($canAddModule) {
            // Am Ende der Seite: eigener Button im Seitenfluss (nicht schwebend)
            $html .= '<button type="button" class="rex-add-module" title="' . rex_escape($addon->i18n('config_add_end')) . '" popovertarget="rex-add-module-popup" onclick="addModuleToCurrentPosition(' . $index . ', -1, ' . $clang . ', ' . $articleId . ')">' . devModulesIcon('plus') . '<span>' . $addLabel . '</span></button>';
            $html .= '<div popover id="rex-add-module-popup"><select name="module_id" id="moduleDropdown">'
                . '<option value="">' . rex_escape($addon->i18n('config_choose_module')) . '</option>';
            foreach ($modules as $module) {
                $html .= '<option value="' . (int) $module['id'] . '">' . rex_escape($module['name']) . '</option>';
            }
            $html .= '</select></div>';
        }

        return $html;
    }
}

if (!function_exists('showDevModulesButtons')) {
    function showDevModulesButtons($articleId, $html = '')
    {
        $articleId = (int) $articleId;
        $devMode = devModulesSessionFlag('dev_modules.devMode');
        $optionsMode = devModulesSessionFlag('dev_modules.optionsMode');
        // nur der Pfad der aktuellen Seite (kein Host-Header), escaped: landet in href-Attributen
        $baseUrl = rex_escape((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));

        $html .= '<div class="rex-page-actions">';

        if ($GLOBALS['frontend_config']['editPage'] && devModulesCanEditArticle($articleId, rex_clang::getCurrentId())) {
            $editUrl = rex_url::backendPage('content/edit', ['article_id' => $articleId, 'clang' => rex_clang::getCurrentId()]);
            $html .= '<a title="Editiermodus öffnen" href="' . $editUrl . '" target="_blank">' . devModulesIcon('file-pen') . '</a>';
        }

        $html .= '<div>';
        $html .= '<a class="optionsMode ' . ($optionsMode ? 'active' : '') . '" title="Modul Optionen umschalten" href="' . $baseUrl . '?options_mode=' . ($optionsMode ? 0 : 1) . '">' . devModulesIcon('brush') . '</a>';

        if (devModulesMayUseDevMode()) {
            $html .= '<a class="devMode ' . ($devMode ? 'active' : '') . '" title="DEV Modus umschalten" href="' . $baseUrl . '?dev_mode=' . ($devMode ? 0 : 1) . '">' . devModulesIcon('wrench') . '</a>';
        }

        $html .= '</div></div>';

        return $html;
    }
}

if (!function_exists('getArticleContent')) {
    function getArticleContent()
    {
        $articleId = rex_article::getCurrentId();
        $ctype = 1;

        if (rex::isFrontend()) {
            // DEV-Modus -> Module mit DEV-Versionen ausgeben (nur Admins)
            if (devModulesSessionFlag('dev_modules.devMode') && devModulesMayUseDevMode()) {
                return getChangedArticleContent($articleId);
            }

            // Optionsmodus -> Module mit Optionen ausgeben (nur gültige Backend-Benutzer)
            if (devModulesSessionFlag('dev_modules.optionsMode') && devModulesMayUseOptionsMode()) {
                return getArticleContentWithFrontendOptions($articleId);
            }
        }

        return rex_tmpl::getArticle($ctype, $articleId);
    }
}
