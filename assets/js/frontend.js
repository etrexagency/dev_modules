
function addModuleToCurrentPosition (slice_add_pos, sliceId, clang, articleId) {
    const dropdown = document.getElementById("moduleDropdown");
    const ctype = 1;

    if (!dropdown) return;

    // onchange statt addEventListener: sonst sammelt jeder Klick einen weiteren Listener (alte Position)
    dropdown.onchange = function() {
        const moduleId = parseInt(this.value, 10);
        if (!moduleId) return;
        const params = new URLSearchParams({
            page: 'content/edit',
            article_id: String(parseInt(articleId, 10)),
            clang: String(parseInt(clang, 10)),
            ctype: String(ctype),
            slice_id: String(parseInt(sliceId, 10)),
            function: 'add',
            module_id: String(moduleId)
        });
        window.open('/redaxo/index.php?' + params.toString() + '#slice-add-pos-' + parseInt(slice_add_pos, 10), '_self');
    };
 }

// nur aktivieren, wenn <html data-dev> vorhanden ist
if (document.documentElement.hasAttribute('data-dev') && !window.__visReloadBound) {
  window.__visReloadBound = true;

  let leftAt = 0;              // Zeit merken, wann Tab verlassen wurde
  const THRESHOLD = 0;         // Sek.; 0 = immer reloaden

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      leftAt = Date.now();     // Tab verlassen
    } else {
      const awaySec = (Date.now() - leftAt) / 1000;
      if (leftAt && awaySec >= THRESHOLD && document.documentElement.hasAttribute('data-options-mode')) {
        location.reload();
      }
      leftAt = 0;
    }
  });

  // Zurück aus bfcache -> reload
  window.addEventListener('pageshow', (e) => {
    if (e.persisted && document.documentElement.hasAttribute('data-options-mode')) {
      location.reload();
    }
  });
}

(() => {
  const API_URL = '/redaxo/index.php';

  if (window.__devModulesBloecksBound) return;
  window.__devModulesBloecksBound = true;

  const post = (params) => {
    const body = new URLSearchParams(params).toString();
    return fetch(API_URL, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
      body
    }).then(r => r.json()); // Bloecks API liefert JSON
  };

  document.addEventListener('click', (e) => {
    const a = e.target.closest('.btn-bloecks-copy, .btn-bloecks-cut, .btn-bloecks-paste');
    if (!a) return;

    e.preventDefault();
    e.stopPropagation();

    const action =
      a.classList.contains('btn-bloecks-copy') ? 'copy' :
      a.classList.contains('btn-bloecks-cut')  ? 'cut'  :
      'paste';

    const params = {
      'rex-api-call': 'bloecks',
      'function': action,
      slice_id:       a.dataset.sliceId   || '',
      article_id:     a.dataset.articleId || '',
      clang:          a.dataset.clangId   || '',
      ctype:          a.dataset.ctypeId   || '1',
      bloecks_target: a.dataset.targetSlice || '',
      paste_position: a.dataset.pastePosition || 'after'
    };

    // Neues Tab für CUT vorbereiten (Popup-Blocker umgehen)
    const link = a.dataset.link || '';
    let pendingWin = null;
  if (action && link) {
      pendingWin = window.open('about:blank', '_blank');
      if (pendingWin) pendingWin.opener = null;
    }

    const oldHTML = a.innerHTML;
    a.innerHTML = '<span class="rex-loader"></span>';
    a.classList.add('is-loading');

    post(params).then(res => {
      a.classList.remove('is-loading');
      a.innerHTML = oldHTML;

      if (!res || res.success === false) {
        if (pendingWin && !pendingWin.closed) pendingWin.close();
        alert(res?.message || 'Aktion fehlgeschlagen.');
        return;
      }

      if (res.new_slice_id) {
        sessionStorage.setItem('bloecks_scroll_target', String(res.new_slice_id));
      } else if (action) {
        sessionStorage.setItem('bloecks_scroll_position', String(window.pageYOffset || 0));
      }

      // Nach erfolgreichem CUT: neues Tab navigieren
      if (action && link) {
        if (pendingWin) pendingWin.location.href = link;
        else window.open(link, '_blank'); // Fallback
      }

      // Reload damit der Backend-State sichtbar wird
      location.reload();
    }).catch(() => {
      a.classList.remove('is-loading');
      a.innerHTML = oldHTML;
      if (pendingWin && !pendingWin.closed) pendingWin.close();
      alert('Netzwerkfehler bei der Aktion.');
    });
  });
})();

(() => {
  if (window.__devMoveStatusBound) return;
  window.__devMoveStatusBound = true;

  const API = '/redaxo/index.php?rex-api-call=dev_modules_csrf';
  let TOKENS = null;

  function getTokens() {
    if (TOKENS) return Promise.resolve(TOKENS);
    return fetch(API, { credentials: 'same-origin' })
      .then(r => r.ok ? r.json() : Promise.reject())
      .then(j => {
        if (!j || !j.success) throw new Error('csrf fetch failed');
        TOKENS = j.tokens;
        return TOKENS;
      });
  }

  function withToken(href, token) {
    const url = new URL(href, location.origin);
    url.searchParams.set('_csrf_token', token);
    return url.toString();
  }

  // Token direkt nach dem Laden an alle Verschieben-/Status-Links hängen: dann funktionieren sie
  // wie normale Links (auch Mittelklick / "In neuem Tab öffnen"), ohne Popup-Blocker-Probleme.
  function applyTokens() {
    const links = document.querySelectorAll('a[data-dev-action]');
    if (!links.length) return;
    getTokens().then(t => {
      links.forEach(a => a.setAttribute('href', withToken(a.getAttribute('href'), t.dev_modules_go)));
    }).catch(() => {});
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', applyTokens);
  } else {
    applyTokens();
  }

  // Fallback, falls das Token beim Klick noch nicht im Link ist. Capture-Phase, damit Scripts der
  // Website den Klick nicht vorher abfangen.
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[data-dev-action]');
    if (!a || a.getAttribute('href').includes('_csrf_token=')) return;

    e.preventDefault();
    e.stopPropagation();

    // Tab synchron (noch im Klick) öffnen, sonst blockiert der Popup-Blocker nach dem await
    const win = window.open('about:blank', '_blank');
    if (win) win.opener = null;

    getTokens().then(t => {
      const url = withToken(a.getAttribute('href'), t.dev_modules_go);
      a.setAttribute('href', url);
      if (win) win.location.href = url;
      else location.href = url;
    }).catch(() => {
      // ohne Token zeigt das Backend eine Bestätigungsseite (rex_api_dev_modules_go)
      if (win) win.location.href = a.href;
      else location.href = a.href;
    });
  }, true);
})();

// Aktiven Block bestimmen: nach den Abmessungen der .rex-slice-wrapper selbst, nicht per :hover.
// :hover würde auch greifen, wenn Inhalte eines Moduls (negative Margins, Overlays, Anker) über
// den Nachbarblock ragen - dann wären zwei Leisten sichtbar bzw. die falsche.
(() => {
  if (window.__devModulesActiveSliceBound) return;
  window.__devModulesActiveSliceBound = true;
  document.documentElement.classList.add('dev-modules-js');

  let active = null;
  let x = -1;
  let y = -1;
  let frame = 0;

  function setActive(el) {
    if (el === active) return;
    if (active) active.classList.remove('is-active');
    if (el) el.classList.add('is-active');
    active = el;
  }

  function update() {
    frame = 0;
    let best = null;
    let bestArea = Infinity;

    document.querySelectorAll('.rex-slice-wrapper').forEach((el) => {
      const r = el.getBoundingClientRect();
      if (x >= r.left && x <= r.right && y >= r.top && y <= r.bottom) {
        // bei Überschneidung (verschachtelt) der kleinste = innerste Block
        const area = r.width * r.height;
        if (area < bestArea) {
          best = el;
          bestArea = area;
        }
      }
    });

    setActive(best);
  }

  const schedule = () => {
    if (!frame) frame = requestAnimationFrame(update);
  };

  document.addEventListener('mousemove', (e) => {
    x = e.clientX;
    y = e.clientY;
    schedule();
  }, { passive: true });

  // beim Scrollen wandert der Block unter der stehenden Maus
  window.addEventListener('scroll', schedule, { passive: true });

  // Maus verlässt das Fenster -> keine Leiste
  document.documentElement.addEventListener('mouseleave', () => {
    x = y = -1;
    setActive(null);
  });
})();

// Seiten-Buttons (Seite bearbeiten / Optionsmodus / DEV-Modus) genau einmal, direkt im <body>:
// landet die Leiste durch nachgeladenes HTML (Ajax, Seitenübergänge) ein zweites Mal im Inhalt, oder
// liegt sie in einem Element mit transform (dann wirkt position: fixed nicht), wird das korrigiert.
(() => {
  function fixPageActions() {
    const bars = [...document.querySelectorAll('.rex-page-actions')];
    if (!bars.length) return;
    const keep = bars.find((el) => el.parentElement === document.body) || bars[bars.length - 1];
    bars.forEach((el) => { if (el !== keep) el.remove(); });
    if (keep.parentElement !== document.body) document.body.appendChild(keep);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', fixPageActions);
  } else {
    fixPageActions();
  }

  // später eingefügtes HTML (z. B. per Ajax nachgeladene Inhalte)
  new MutationObserver((mutations) => {
    if (mutations.some((m) => [...m.addedNodes].some((n) => n.nodeType === 1 && (n.matches('.rex-page-actions') || n.querySelector('.rex-page-actions'))))) {
      fixPageActions();
    }
  }).observe(document.documentElement, { childList: true, subtree: true });
})();
