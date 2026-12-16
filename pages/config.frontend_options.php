<?php

/**
 * Frontend-Optionen: eine Zeile pro Option (Bezeichnung + Erklärung links, Checkbox rechts).
 * Aufbau analog etx_builder > Frontend Editor. Gespeichert wird in rex_config('dev_modules', <key>).
 */

$addon = rex_addon::get('dev_modules');

$groups = [
    $addon->i18n('general') => [
        'activate' => [$addon->i18n('config_activate'), $addon->i18n('config_activate_note')],
        'edit-page' => [$addon->i18n('config_edit_page'), $addon->i18n('config_edit_page_note')],
        'adding-modules' => [$addon->i18n('config_adding_modules'), $addon->i18n('config_adding_modules_note')],
        'dev-mode' => [$addon->i18n('config_dev_mode'), $addon->i18n('config_dev_mode_note')],
    ],
    $addon->i18n('general_buttons_per_block') => [
        'edit' => [$addon->i18n('config_edit'), $addon->i18n('config_edit_note')],
        'move-up' => [$addon->i18n('config_move_up'), $addon->i18n('config_move_up_note')],
        'move-down' => [$addon->i18n('config_move_down'), $addon->i18n('config_move_down_note')],
        'cut' => [$addon->i18n('config_cut'), $addon->i18n('config_cut_note')],
        'copy' => [$addon->i18n('config_copy'), $addon->i18n('config_copy_note')],
        'status' => [$addon->i18n('config_status'), $addon->i18n('config_status_note')],
        'delete' => [$addon->i18n('config_delete'), $addon->i18n('config_delete_note')],
    ],
];

// Hinweis bei Kopieren / Ausschneiden, wenn bloecks fehlt oder Kopieren & Einfügen dort aus ist
if (!devModulesBloecksCopyPasteAvailable()) {
    $bloecksHint = ' <span class="text-warning">' . rex_escape($addon->i18n('config_bloecks_missing')) . '</span>';
    foreach (['cut', 'copy'] as $key) {
        $groups[$addon->i18n('general_buttons_per_block')][$key][1] .= $bloecksHint;
    }
}

$csrfToken = rex_csrf_token::factory('dev_modules_frontend_options');
$message = '';

if (rex_post('dev_modules_frontend_save', 'boolean')) {
    if (!$csrfToken->isValid()) {
        $message = rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } else {
        $checked = rex_post('dev_modules_frontend', 'array', []);

        foreach ($groups as $options) {
            foreach (array_keys($options) as $key) {
                rex_config::set('dev_modules', $key, empty($checked[$key]) ? 0 : 1);
            }
        }

        $message = rex_view::success($addon->i18n('config_saved'));
    }
}

echo $message;

$renderRows = static function (array $options): string {
    $rows = '';

    foreach ($options as $key => [$label, $note]) {
        $id = 'dev-modules-frontend-' . $key;
        $checked = devModulesConfigValue($key) ? ' checked' : '';

        $rows .= '<tr>'
            . '<td style="vertical-align: middle; padding-left: 15px;">'
            . '<label for="' . rex_escape($id) . '" style="margin: 0;">' . rex_escape($label) . '</label>'
            . '<div class="text-muted">' . $note . '</div>'
            . '</td>'
            . '<td class="text-right" style="width: 1%; vertical-align: middle; white-space: nowrap; padding-right: 15px;">'
            . '<input type="checkbox" id="' . rex_escape($id) . '" name="dev_modules_frontend[' . rex_escape($key) . ']" value="1"' . $checked . ' style="width: 18px; height: 18px; margin: 0; cursor: pointer;">'
            . '</td>'
            . '</tr>';
    }

    return '<table class="table table-hover" style="margin-bottom: 0;"><tbody>' . $rows . '</tbody></table>';
};

$permissionNote = '<p class="text-muted" style="margin: 0;">' . rex_escape($addon->i18n('config_permission_note')) . '</p>';

$sections = '';
$groupNames = array_keys($groups);
$firstGroup = reset($groupNames);
$lastGroup = end($groupNames);

foreach ($groups as $title => $options) {
    $fragment = new rex_fragment();
    $fragment->setVar('class', 'default', false);
    $fragment->setVar('title', rex_escape($title), false);
    $fragment->setVar('body', $title !== $firstGroup ? $permissionNote : '', false);
    $fragment->setVar('content', $renderRows($options), false);

    if ($title === $lastGroup) {
        $fragment->setVar('buttons', '<button class="btn btn-save" type="submit" name="dev_modules_frontend_save" value="1">' . rex_i18n::msg('form_save') . '</button>', false);
    }

    $sections .= $fragment->parse('core/page/section.php');
}

echo '<form action="' . rex_url::currentBackendPage() . '" method="post">'
    . $csrfToken->getHiddenField()
    . $sections
    . '</form>';
