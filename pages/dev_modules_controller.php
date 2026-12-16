<?php

/**
 * AJAX-Controller der Seite "LIVE / DEV Module".
 * Nur POST mit gültigem CSRF-Token (sonst könnte ein fremder Link im Namen eines eingeloggten
 * Admins Module überschreiben oder löschen). Die IDs werden gegen die Mapping-Tabelle geprüft.
 */

$addon = rex_addon::get('dev_modules');
$func = rex_post('func', 'string');

$sendJson = static function (bool $success, string $message, int $status = 200): never {
    rex_response::cleanOutputBuffers();
    if (200 !== $status) {
        rex_response::setStatus(400 === $status ? rex_response::HTTP_BAD_REQUEST : rex_response::HTTP_FORBIDDEN);
    }
    rex_response::sendJson(['success' => $success, 'message' => $message]);
    exit;
};

if ('post' !== rex_request_method() || !in_array($func, ['createDevModule', 'deleteDevModule', 'overwriteModule'], true)) {
    $sendJson(false, $addon->i18n('controller_invalid'), 400);
}

if (!rex_csrf_token::factory('dev_modules_controller')->isValid()) {
    $sendJson(false, $addon->i18n('controller_invalid'), 403);
}

$user = rex::requireUser();
$moduleId = rex_post('module_id', 'int');
$mapping = array_map('intval', array_column(
    rex_sql::factory()->getArray('SELECT module_id, dev_module_id FROM ' . rex::getTable('dev_modules')),
    'dev_module_id',
    'module_id'
)); // [live => dev]

// Dev Modul in Mapping Tabelle erstellen und Modul duplizieren mit [DEV] Suffix
if ('createDevModule' === $func) {
    if (isset($mapping[$moduleId]) || in_array($moduleId, $mapping, true)) {
        $sendJson(false, "Für Modul $moduleId existiert bereits eine DEV-Kopie (oder es ist selbst eine DEV-Kopie).");
    }

    $origin = rex_sql::factory()->getArray('SELECT * FROM ' . rex::getTable('module') . ' WHERE id = ?', [$moduleId]);

    if (empty($origin)) {
        $sendJson(false, "Modul $moduleId nicht gefunden.");
    }

    $origin = $origin[0];
    unset($origin['id']);
    $origin['name'] .= ' [DEV]';
    // key ist eindeutig -> DEV-Kopie ohne Key
    if (array_key_exists('key', $origin)) {
        $origin['key'] = null;
    }

    try {
        $sqlInsert = rex_sql::factory();
        $sqlInsert->setTable(rex::getTable('module'));
        $sqlInsert->setValues($origin);
        $sqlInsert->insert();
        $newId = (int) $sqlInsert->getLastId();

        $now = date('Y-m-d H:i:s');
        $sql = rex_sql::factory();
        $sql->setTable(rex::getTable('dev_modules'));
        $sql->setValues([
            'module_id' => $moduleId,
            'dev_module_id' => $newId,
            'createdate' => $now,
            'createuser' => $user->getLogin(),
            'updatedate' => $now,
            'updateuser' => $user->getLogin(),
        ]);
        $sql->insert();
    } catch (rex_sql_exception $e) {
        $sendJson(false, $e->getMessage());
    }

    $sendJson(true, "DEV-Kopie für Modul $moduleId erstellt!");
}

// Ab hier: die DEV-ID muss genau zur LIVE-ID gehören (sonst könnte jedes beliebige Modul gelöscht/überschrieben werden)
$devModuleId = rex_post('dev_module_id', 'int');

if (!$devModuleId || ($mapping[$moduleId] ?? null) !== $devModuleId) {
    $sendJson(false, "DEV-Modul $devModuleId gehört nicht zu Modul $moduleId.");
}

if ('deleteDevModule' === $func) {
    if (checkIfModuleInUsage($devModuleId)) {
        $sendJson(false, "DEV-Modul {$devModuleId} wird noch verwendet und kann nicht gelöscht werden.");
    }

    try {
        deleteEntryInMappingTable($moduleId, $devModuleId);
    } catch (Exception $e) {
        $sendJson(false, $e->getMessage());
    }

    $sendJson(true, "DEV-Kopie (ID $devModuleId) von Modul $moduleId gelöscht.");
}

// overwriteModule: DEV Modul -> LIVE Modul und ID in allen Slices aktualisieren
try {
    $devModule = rex_sql::factory()->getArray(
        'SELECT input, output FROM ' . rex::getTable('module') . ' WHERE id = ?',
        [$devModuleId]
    );

    if (empty($devModule)) {
        $sendJson(false, "DEV-Modul mit ID $devModuleId nicht gefunden.");
    }

    $sqlUpdate = rex_sql::factory();
    $sqlUpdate->setTable(rex::getTable('module'));
    $sqlUpdate->setWhere(['id' => $moduleId]);
    $sqlUpdate->setValue('input', $devModule[0]['input']);
    $sqlUpdate->setValue('output', $devModule[0]['output']);
    $sqlUpdate->addGlobalUpdateFields();
    $sqlUpdate->update();

    // Alle Slices, die auf das DEV-Modul zeigen, zurück auf das Original mappen
    $sqlSlice = rex_sql::factory();
    $sqlSlice->setTable(rex::getTable('article_slice'));
    $sqlSlice->setWhere(['module_id' => $devModuleId]);
    $sqlSlice->setValue('module_id', $moduleId);
    $sqlSlice->update();

    deleteEntryInMappingTable($moduleId, $devModuleId);

    // Modul- und Artikel-Cache leeren, damit LIVE die neue Ausgabe zeigt
    rex_delete_cache();
} catch (Exception $e) {
    $sendJson(false, $e->getMessage());
}

$sendJson(true, "Modul $moduleId wurde mit DEV ($devModuleId) überschrieben. Alle Slices wurden aktualisiert und das DEV-Modul entfernt.");
