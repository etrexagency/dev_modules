<?php

/**
 * Rendert Slices für den DEV- und Optionsmodus so, wie REDAXO sie rendert: die Modulausgabe läuft durch
 * rex_var::parse() (REX_VALUE etc. werden zu sauber escapten String-Literalen) - Slice-Werte landen nie
 * direkt im PHP-Code. Optional mit einem anderen Modul als dem des Slices (DEV-Kopie statt LIVE).
 */
class dev_modules_slice_renderer extends rex_article_content
{
    /** @var array<int, array{key: string, output: string}|null> */
    private array $modules = [];

    /**
     * @param array<int, int> $moduleMap LIVE-Modul-ID => stattdessen zu rendernde Modul-ID (DEV-Kopie)
     */
    public function __construct(int $articleId, int $clang, private readonly array $moduleMap = [])
    {
        // per SQL statt Artikel-Cache, damit DEV-Module und getSlice() funktionieren
        $this->getContentAsQuery();
        parent::__construct($articleId, $clang);
        $this->setEval(true);
    }

    /** Online-Slices eines ctype, wie die normale Ausgabe */
    public function renderCtype(int $ctype): string
    {
        $this->setMode('view');

        return $this->getArticle($ctype);
    }

    /**
     * Ein Slice. Online-Slices im Frontend-Kontext (wie die normale Ausgabe); offline-Slices brauchen
     * den edit-Modus, sonst filtert REDAXO sie weg (Optionsmodus zeigt sie als offline markiert).
     */
    public function renderSlice(int $sliceId, bool $online = true): string
    {
        $this->setMode($online ? 'view' : 'edit');

        try {
            return (string) $this->getSlice($sliceId);
        } finally {
            $this->setMode('view');
        }
    }

    protected function outputSlice(rex_sql $artDataSql, $moduleIdToAdd)
    {
        $moduleId = (int) $artDataSql->getValue(rex::getTablePrefix() . 'module.id');
        $targetId = (int) ($this->moduleMap[$moduleId] ?? 0);
        $target = $targetId > 0 && $targetId !== $moduleId ? $this->getModule($targetId) : null;

        if (null === $target) {
            return parent::outputSlice($artDataSql, $moduleIdToAdd);
        }

        $output = rex_extension::registerPoint(new rex_extension_point(
            'SLICE_OUTPUT',
            $target['output'],
            [
                'article_id' => $this->article_id,
                'clang' => $this->clang,
                'slice_data' => $artDataSql,
            ],
        ));

        // ID und Key des gerenderten Moduls, bevor replaceVars() die des Slice-Moduls einsetzt
        $output = str_replace(['REX_MODULE_ID', 'REX_MODULE_KEY'], [(string) $targetId, $target['key']], (string) $output);
        $output = $this->replaceVars($artDataSql, $output);

        return $this->getStreamOutput('module/' . $targetId . '/output', $output);
    }

    /** @return array{key: string, output: string}|null */
    private function getModule(int $moduleId): ?array
    {
        if (!array_key_exists($moduleId, $this->modules)) {
            $sql = rex_sql::factory();
            $sql->setQuery('SELECT `key`, output FROM ' . rex::getTable('module') . ' WHERE id = :id LIMIT 1', ['id' => $moduleId]);
            $this->modules[$moduleId] = 1 === $sql->getRows()
                ? ['key' => (string) $sql->getValue('key'), 'output' => (string) $sql->getValue('output')]
                : null;
        }

        return $this->modules[$moduleId];
    }
}
