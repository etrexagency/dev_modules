/*
dev_modules
Diese JavaScript-Datei könnte in der `boot.php` des AddOns `dev_modules` im Backend eingebunden werden (rex_view::addJsFile)
https://redaxo.org/doku/master/addon-assets
*/

// jQuery closure (»Funktionsabschluss«)
// Erzeugt einen Scope, also einen privaten Bereich
// http://molily.de/javascript-core/#closures
(function ($) {

    // rex:ready
    // Führt Code aus, sobald der DOM vollständig geladen wurde
    // https://redaxo.org/doku/master/addon-assets#rexready
    $(document).on('rex:ready', function (event, container) {
   

        // POST an den Controller (mit CSRF-Token)
        function callController(params) {
            const body = new URLSearchParams(Object.assign({ _csrf_token: devModulesCsrf }, params));
            return fetch(currentBasePath, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body
            }).then(res => res.json())
              .catch(() => ({ success: false, message: 'Netzwerkfehler oder ungültige Antwort. Bitte Seite neu laden.' }));
        }

        // Toast anzeigen: schwebt fixiert oben rechts über dem Inhalt (verschiebt nichts).
        // Nutzt die Bootstrap-Alert-Klassen des REDAXO-Backends, sieht also aus wie rex_view::success() & Co.
        function showMessage(type, msg) {
            let box = document.getElementById('dev-modules-toasts');
            if (!box) {
                box = document.createElement('div');
                box.id = 'dev-modules-toasts';
                box.setAttribute('aria-live', 'polite');
                document.body.appendChild(box);
            }

            const toast = document.createElement('div');
            toast.className = 'alert alert-' + ({ success: 'success', warning: 'warning', danger: 'danger' }[type] || 'info') + ' dev-modules-toast';
            toast.setAttribute('role', type === 'success' ? 'status' : 'alert');

            const close = document.createElement('button');
            close.type = 'button';
            close.className = 'close';
            close.setAttribute('aria-label', 'Schliessen');
            close.textContent = '\u00d7';

            const text = document.createElement('span');
            text.textContent = msg; // kein innerHTML -> sicher

            toast.append(close, text);
            box.appendChild(toast);

            const hide = () => {
                toast.classList.add('is-hiding');
                setTimeout(() => toast.remove(), 300);
            };
            close.addEventListener('click', hide);
            // Erfolg verschwindet von selbst, Warnungen/Fehler etwas länger
            setTimeout(hide, type === 'success' ? 4500 : 8000);
        }

        // Vor dem Neuladen die Message in die Session schreiben
        function messageAfterReload(type, msg) {
            sessionStorage.setItem('devmode_flash', JSON.stringify({
                type,
                msg,
                ts: Date.now()
            }));
            location.reload();
        }

            // Message anzeigen wenn vorhanden
            const raw = sessionStorage.getItem('devmode_flash');
            if (raw) {
                try {
                    const f = JSON.parse(raw);
                    if (f && f.msg) showMessage(f.type, f.msg);
                } catch (_) {}
                sessionStorage.removeItem('devmode_flash');
            }

            // Button Klick auf erstellen
            document.querySelectorAll('.js-create').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    let id = this.dataset.id;
                    callController({ func: 'createDevModule', module_id: id })
                        .then(data => {
                            if (data.success) {
                                messageAfterReload('success', data.message);
                            } else {
                                showMessage('warning', data.message);
                            }
                        });
                });
            });

            // Button Klick auf löschen
            document.querySelectorAll('.js-clear').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    let id = this.dataset.id;
                    let dev_id = this.dataset.dev;
                    if (window.confirm("DEV Modul ("+dev_id+") wirklich löschen?")) {
                        callController({ func: 'deleteDevModule', module_id: id, dev_module_id: dev_id })
                        .then(data => {
                            if (data.success) {
                                messageAfterReload('success', data.message);
                            } else {
                                showMessage('warning', data.message);
                            }
                        });
                    }
                });
            });

            // Button Klick auf überschreiben
            document.querySelectorAll('.js-overwrite').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    let id = this.dataset.id;
                    let dev_id = this.dataset.dev;
                    if (window.confirm("LIVE Modul ("+id+") wirklich mit DEV Modul ("+dev_id+") überschreiben?")) {
                        callController({ func: 'overwriteModule', module_id: id, dev_module_id: dev_id })
                        .then(data => {
                            if (data.success) {
                                messageAfterReload('success', data.message);
                            } else {
                                showMessage('warning', data.message);
                            }
                        });
                    }
                });
            });
    
    });
    
})(jQuery);
