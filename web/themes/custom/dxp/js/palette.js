/**
 * @file
 * Palette switcher, ported from the prototype (assets/js/app.js).
 *
 * The default palette comes from the theme settings (data-palette on <html>).
 * A visitor's choice is stored in localStorage under "dhp-palette".
 */
((Drupal, drupalSettings, once) => {
  const PALETTES = [
    { id: 'steel', name: 'Сталь Gema', ral: 'RAL 5017', a: '#0A4D8C', b: '#008CC4' },
    { id: 'signal', name: 'Сигнал', ral: 'RAL 1023', a: '#383E42', b: '#F7B500' },
    { id: 'petrol', name: 'Фосфат і мідь', ral: 'RAL 5021', a: '#156570', b: '#B8622C' },
    { id: 'oxide', name: 'Оксидний ґрунт', ral: 'RAL 3009', a: '#802E26', b: '#364652' },
    { id: 'night', name: 'Нічна зміна', ral: 'RAL 2004', a: '#161A1E', b: '#F0641E' },
  ];
  const KEY = 'dhp-palette';
  const store = {
    get: () => { try { return localStorage.getItem(KEY); } catch (e) { return null; } },
    set: (v) => { try { localStorage.setItem(KEY, v); } catch (e) { /* private mode */ } },
  };
  const swatch = (p) => `linear-gradient(135deg,${p.a} 50%,${p.b} 50%)`;

  function setPalette(root, id, save) {
    const cur = PALETTES.find((p) => p.id === id);
    if (!cur) {
      return;
    }
    document.documentElement.setAttribute('data-palette', id);
    if (save) {
      store.set(id);
    }
    root.querySelectorAll('.pal-opt').forEach((o) => {
      o.setAttribute('aria-checked', String(o.dataset.pal === id));
    });
    const dot = root.querySelector('[data-pal-current]');
    if (dot) {
      dot.style.background = swatch(cur);
    }
  }

  function buildSwitcher() {
    const label = Drupal.t('Палітра сайту');
    const wrap = document.createElement('div');
    wrap.className = 'pal-fab flex flex-col items-end';
    wrap.innerHTML =
      `<div id="pal-panel" class="mb-3 w-64 rounded-card border border-line bg-surface p-3 shadow-xl" hidden>` +
        `<p class="eyebrow px-1 pb-2 text-muted">${label}</p>` +
        `<div role="radiogroup" aria-label="${label}" class="grid gap-1">${
          PALETTES.map((p) =>
            `<button type="button" role="radio" class="pal-opt flex items-center gap-3 rounded-card border border-transparent px-2 py-2 text-left text-sm hover:bg-surface2" data-pal="${p.id}">` +
              `<span class="h-6 w-6 shrink-0 rounded-full" style="background:${swatch(p)};box-shadow:inset 0 0 0 1px rgba(127,127,127,.35)"></span>` +
              `<span class="min-w-0 flex-1"><span class="block font-medium">${p.name}</span><span class="block font-mono text-[11px] text-muted">${p.ral}</span></span>` +
            `</button>`).join('')
        }</div>` +
      `</div>` +
      `<button type="button" id="pal-toggle" aria-expanded="false" aria-controls="pal-panel" class="ml-auto flex items-center gap-2 rounded-full border border-line bg-surface py-2 pl-2 pr-4 text-sm font-medium shadow-lg hover:border-ink">` +
        `<span data-pal-current class="h-7 w-7 rounded-full" style="box-shadow:inset 0 0 0 1px rgba(127,127,127,.35)"></span>${Drupal.t('Палітра')}` +
      `</button>`;
    document.body.appendChild(wrap);

    const panel = wrap.querySelector('#pal-panel');
    const toggle = wrap.querySelector('#pal-toggle');
    const close = () => {
      panel.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
    };
    toggle.addEventListener('click', () => {
      panel.hidden = !panel.hidden;
      toggle.setAttribute('aria-expanded', String(!panel.hidden));
    });
    wrap.querySelectorAll('.pal-opt').forEach((o) => {
      o.addEventListener('click', () => setPalette(wrap, o.dataset.pal, true));
    });
    document.addEventListener('click', (e) => {
      if (!wrap.contains(e.target)) {
        close();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        close();
      }
    });
    return wrap;
  }

  Drupal.behaviors.dxpPalette = {
    attach(context) {
      const settings = drupalSettings.dxp?.palette;
      if (!settings?.switcher || !once('dxp-palette', 'body', context).length) {
        return;
      }
      const wrap = buildSwitcher();
      setPalette(wrap, document.documentElement.getAttribute('data-palette') || settings.default, false);
    },
  };
})(Drupal, drupalSettings, once);
