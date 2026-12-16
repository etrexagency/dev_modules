<?php

/**
 * Verschieben-/Status-Button des Optionsmodus: leitet mit dem CSRF-Token des Cores auf dessen API weiter.
 * Braucht ein eigenes Token (von rex_api_dev_modules_csrf, von frontend.js an den Link gehängt) - sonst könnte
 * ein Link von einer fremden Seite im Namen eines eingeloggten Benutzers Blöcke verschieben oder offline schalten.
 * Ohne gültiges Token (Link kopiert, JS blockiert, Sitzung neu) erscheint eine Bestätigungsseite: erst der Klick
 * dort (mit im Backend erzeugtem Token) führt die Aktion aus.
 */
class rex_api_dev_modules_go extends rex_api_function
{
    protected $published = false; // nur im Backend

    public function execute(): never
    {
        if (!rex::getUser()) {
            rex_response::setStatus(rex_response::HTTP_FORBIDDEN);
            exit('Forbidden');
        }

        $do        = rex_request('do', 'string'); // 'move' | 'status'
        $articleId = rex_request('article_id', 'int');
        $sliceId   = rex_request('slice_id', 'int');
        $clang     = rex_request('clang', 'int', 1);
        $ctype     = rex_request('ctype', 'int', 1);
        $direction = rex_request('direction', 'string', 'moveup');
        $status    = rex_request('status', 'int') ? 1 : 0;

        if (!$articleId || !$sliceId || !in_array($do, ['move', 'status'], true) || !in_array($direction, ['moveup', 'movedown'], true)) {
            rex_response::setStatus(rex_response::HTTP_BAD_REQUEST);
            exit('Bad Request');
        }

        // Eigene Prüfung statt requiresCsrfProtection(): der Core würde ohne Token still auf page=structure landen
        if (!rex_csrf_token::factory(self::class)->isValid()) {
            self::sendConfirmPage($do, $direction, $status, $articleId, $sliceId, $clang, $ctype);
        }

        $params = [
            'page'       => 'content/edit',
            'article_id' => $articleId,
            'slice_id'   => $sliceId,
            'clang'      => $clang,
            'ctype'      => $ctype,
        ];

        if ($do === 'move') {
            $params += [
                'upd'          => time(),
                'direction'    => $direction,
                'rex-api-call' => 'content_move_slice',
            ];
            $params += rex_csrf_token::factory(rex_api_content_move_slice::class)->getUrlParams();
        } else {
            $params += [
                'status'       => $status,
                'rex-api-call' => 'content_slice_status',
            ];
            $params += rex_csrf_token::factory(rex_api_content_slice_status::class)->getUrlParams();
        }

        // Ziel-URL sauber vom Core bauen lassen
        $url = rex_url::backendController($params);
        // replace &ump; with &
        $url = str_replace('&amp;', '&', $url);
        $url .= '#slice' . $sliceId;

        rex_response::sendRedirect($url);
        exit;
    }

    /** Bestätigungsseite: POST an diese API mit Token aus dem Backend (kann von fremden Seiten nicht erzeugt werden) */
    private static function sendConfirmPage(string $do, string $direction, int $status, int $articleId, int $sliceId, int $clang, int $ctype): never
    {
        $label = 'move' === $do
            ? ('moveup' === $direction ? 'Block nach oben verschieben' : 'Block nach unten verschieben')
            : ($status ? 'Block online schalten' : 'Block offline schalten');
        $article = rex_article::get($articleId, $clang);
        $articleName = $article ? $article->getName() : '#' . $articleId;
        $editUrl = rex_url::backendPage('content/edit', ['article_id' => $articleId, 'clang' => $clang]) . '#slice' . $sliceId;

        $fields = [
            'rex-api-call' => 'dev_modules_go',
            'do' => $do,
            'direction' => $direction,
            'status' => $status,
            'article_id' => $articleId,
            'slice_id' => $sliceId,
            'clang' => $clang,
            'ctype' => $ctype,
        ];
        $hidden = '';
        foreach ($fields as $name => $value) {
            $hidden .= '<input type="hidden" name="' . rex_escape($name) . '" value="' . rex_escape((string) $value) . '">';
        }

        rex_response::cleanOutputBuffers();
        rex_response::setHeader('Cache-Control', 'no-store');
        // nicht in fremde Seiten einbettbar (Clickjacking auf den Bestätigen-Button)
        rex_response::setHeader('X-Frame-Options', 'DENY');
        rex_response::setHeader('Content-Security-Policy', "frame-ancestors 'none'");
        rex_response::sendContent('<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . rex_escape($label) . '</title></head>'
            . '<body style="font:15px/1.5 system-ui,sans-serif;max-width:480px;margin:15vh auto;padding:0 20px;color:#324050;">'
            . '<h1 style="font-size:20px;">' . rex_escape($label) . '?</h1>'
            . '<p>Artikel: <strong>' . rex_escape($articleName) . '</strong>, Block-ID ' . $sliceId . '</p>'
            . '<form method="post" action="' . rex_url::backendController() . '">' . $hidden
            . rex_csrf_token::factory(self::class)->getHiddenField()
            . '<button type="submit" autofocus style="padding:8px 16px;border:0;border-radius:5px;background:#4b9ad9;color:#fff;font:inherit;cursor:pointer;">Ja, ausführen</button> '
            . '<a href="' . $editUrl . '" style="margin-left:10px;color:#324050;">Im Backend öffnen</a>'
            . '</form></body></html>', 'text/html');
        exit;
    }
}

/** Liefert dem Frontend-JS das Token für rex_api_dev_modules_go (nur für eingeloggte Backend-Benutzer) */
class rex_api_dev_modules_csrf extends rex_api_function
{
    protected $published = false; // nur im Backend

    public function execute(): never
    {
        rex_response::cleanOutputBuffers();

        if (!rex::getUser()) {
            rex_response::setStatus(rex_response::HTTP_FORBIDDEN);
            rex_response::sendJson(['success' => false]);
            exit;
        }

        rex_response::setHeader('Cache-Control', 'no-store');
        rex_response::sendJson([
            'success' => true,
            'tokens' => [
                'dev_modules_go' => rex_csrf_token::factory(rex_api_dev_modules_go::class)->getValue(),
            ],
        ]);
        exit;
    }
}
