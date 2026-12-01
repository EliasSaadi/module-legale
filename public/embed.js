(() => {
  'use strict';
  const script = document.currentScript;
  if (!script || window.LegalModule) return;
  const moduleOrigin = new URL(script.src).origin;
  const language = script.dataset.legalLanguage || document.documentElement.lang || navigator.language;
  const locale = language.split('-')[0].toLowerCase() === 'en' ? 'en' : 'fr';
  const tr = (fr, en) => locale === 'en' ? en : fr;
  const storageKey = 'legal-module:' + moduleOrigin;
  const activated = new WeakSet();
  const executedCategories = new Set();
  let site;
  let receipt;
  let dialog;
  let status;
  let choices;
  let buttons = [];

  function node(tag, label) {
    const element = document.createElement(tag);
    if (label) element.textContent = label;
    return element;
  }

  function getReceiptId() {
    try { return localStorage.getItem(storageKey); } catch { return null; }
  }

  function storeReceiptId(id) {
    try {
      if (id) localStorage.setItem(storageKey, id);
      else localStorage.removeItem(storageKey);
    } catch {
      // The preference still applies in this page when browser storage is disabled.
    }
  }

  function hasConsent(category) {
    return Boolean(receipt && Date.parse(receipt.expiresAt) > Date.now() &&
      Object.hasOwn(receipt.choices, category) && receipt.choices[category] === true);
  }

  function activateScripts() {
    for (const placeholder of document.querySelectorAll('script[type="text/plain"][data-legal-category]')) {
      const { legalCategory, legalSrc } = placeholder.dataset;
      if (activated.has(placeholder) || !hasConsent(legalCategory)) continue;
      const executable = node('script');
      if (legalSrc) {
        let url;
        try { url = new URL(legalSrc, document.baseURI); } catch { continue; }
        if (!['https:', 'http:'].includes(url.protocol)) continue;
        executable.src = url.href;
        executable.async = false;
      } else {
        executable.text = placeholder.textContent;
      }
      if (placeholder.nonce) executable.nonce = placeholder.nonce;
      for (const name of ['integrity', 'crossorigin', 'referrerpolicy']) {
        if (placeholder.hasAttribute(name)) executable.setAttribute(name, placeholder.getAttribute(name));
      }
      activated.add(placeholder);
      executedCategories.add(legalCategory);
      placeholder.after(executable);
    }
  }

  async function api(path, body) {
    const response = await fetch(moduleOrigin + path, {
      credentials: 'omit',
      signal: AbortSignal.timeout(7000),
      ...(body && { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }),
    });
    if (!response.ok) throw new Error('Préférences indisponibles.');
    return response.json();
  }

  function applyReceipt(next) {
    receipt = next && next.revision === site.consent.revision ? next : null;
    window.dispatchEvent(new CustomEvent('legal:consent-change', { detail: { choices: { ...receipt?.choices } } }));
    if ([...executedCategories].some(category => !hasConsent(category))) {
      window.location.reload();
      return;
    }
    activateScripts();
  }

  async function restore() {
    const id = getReceiptId();
    let restored = null;
    if (id && site?.consent.categories.length) {
      try { restored = (await api('/v1/consents/restore', { id })).receipt; } catch { /* Deny until verification. */ }
    }
    // A concurrent tab may have recorded a different choice while this request was in flight.
    if (!site || getReceiptId() !== id) return;
    if (!restored) storeReceiptId(null);
    applyReceipt(restored);
  }

  async function save(values) {
    buttons.forEach(button => { button.disabled = true; });
    status.textContent = '';
    const before = receipt;
    const withdrawal = Object.keys(values).some(key => before?.choices[key] && !values[key]);
    if (withdrawal) {
      receipt = null;
      storeReceiptId(null);
    }
    try {
      const id = Array.from(crypto.getRandomValues(new Uint8Array(16)), value => value.toString(16).padStart(2, '0')).join('');
      const next = await api('/v1/consents', { id, revision: site.consent.revision, choices: values, previousId: before?.id, locale });
      storeReceiptId(next.id);
      dialog.close();
      applyReceipt(next);
    } catch {
      if (withdrawal) applyReceipt(null);
      status.textContent = tr('Le choix n’a pas pu être enregistré. Réessaie.', 'Your choices could not be saved. Try again.');
    } finally {
      buttons.forEach(button => { button.disabled = false; });
    }
  }

  function openPreferences() {
    if (!dialog || dialog.open) return;
    for (const [id, input] of choices) input.checked = hasConsent(id);
    status.textContent = '';
    dialog.showModal();
  }

  function link(text, path) {
    const anchor = node('a', text);
    const url = new URL(path, moduleOrigin);
    url.searchParams.set('lang', locale);
    anchor.href = url.href;
    return anchor;
  }

  function buildLinks() {
    const items = site.documents.map(doc => link(doc.label, doc.url));
    items.push(link(tr('Exercer mes droits sur mes données', 'Exercise my data rights'), '/rights'));
    for (const type of ['withdraw', 'report', 'appeal']) {
      if (!site.requestTypes[type]) continue;
      const label = type === 'withdraw' && locale === 'fr' ? 'Renoncer au contrat ici' : site.requestTypes[type];
      items.push(link(label, '/rights?type=' + type));
    }
    for (const target of document.querySelectorAll('[data-legal-links]')) {
      const list = node('ul');
      for (const anchor of items) {
        const item = node('li');
        item.append(anchor.cloneNode(true));
        list.append(item);
      }
      target.replaceChildren(list);
    }
  }

  function buildPreferences() {
    const host = node('div');
    host.lang = locale;
    const shadow = host.attachShadow({ mode: 'open' });
    const style = node('link');
    style.rel = 'stylesheet';
    style.href = moduleOrigin + '/assets/embed.css';
    shadow.append(style);

    dialog = node('dialog');
    const title = node('h2', tr('Préférences de confidentialité', 'Privacy choices'));
    title.id = 'legal-preferences-title';
    dialog.setAttribute('aria-labelledby', title.id);
    dialog.append(title, node('p', tr('Tu peux refuser les traceurs facultatifs ou choisir leurs finalités.',
      'You can reject optional trackers or choose their purposes.')));
    if (site.name) dialog.append(node('p', site.name));
    choices = new Map();
    for (const entry of site.consent.categories) {
      const group = node('div');
      group.className = 'purpose';
      const label = node('label');
      const input = node('input');
      input.type = 'checkbox';
      label.append(input, node('strong', entry.label));
      group.append(label, node('p', entry.purpose));
      if (entry.vendors.length) {
        const vendors = node('ul');
        for (const vendor of entry.vendors) {
          const item = node('li');
          const anchor = node('a', vendor.name);
          anchor.href = vendor.url;
          item.append(anchor);
          vendors.append(item);
        }
        group.append(vendors);
      }
      choices.set(entry.id, input);
      dialog.append(group);
    }
    if (site.documents.some(doc => doc.key === 'privacy')) dialog.append(link(tr('Politique de confidentialité', 'Privacy policy'), '/pages/privacy'));
    const actions = node('div');
    actions.className = 'actions';
    const controls = [
      [tr('Tout refuser', 'Reject all'), () => save(Object.fromEntries([...choices.keys()].map(id => [id, false])))],
      [tr('Tout accepter', 'Accept all'), () => save(Object.fromEntries([...choices.keys()].map(id => [id, true])))],
      [tr('Enregistrer mes choix', 'Save my choices'), () => save(Object.fromEntries([...choices].map(([id, input]) => [id, input.checked])))],
    ];
    buttons = controls.map(([label, action]) => {
      const button = node('button', label);
      button.type = 'button';
      button.addEventListener('click', action);
      return button;
    });
    actions.append(...buttons);
    status = node('p');
    status.setAttribute('role', 'status');
    dialog.append(actions, status);
    shadow.append(dialog);
    if (!script.hasAttribute('data-legal-hide-trigger')) {
      const trigger = node('button', tr('Préférences cookies', 'Cookie preferences'));
      trigger.className = 'trigger';
      trigger.type = 'button';
      trigger.addEventListener('click', openPreferences);
      shadow.append(trigger);
    }
    document.body.append(host);
  }

  async function init() {
    site = await api('/v1/site?lang=' + locale);
    if (document.readyState === 'loading') {
      await new Promise(resolve => document.addEventListener('DOMContentLoaded', resolve, { once: true }));
    }
    buildLinks();
    if (site.consent.categories.length) {
      buildPreferences();
      await restore();
      if (!receipt) openPreferences();
      window.addEventListener('storage', event => { if (event.key === storageKey || event.key === null) void restore(); });
    }
    return true;
  }

  const ready = init().catch(() => {
    window.dispatchEvent(new Event('legal:unavailable'));
    return false;
  });
  window.LegalModule = {
    ready,
    hasConsent,
    async openPreferences() { if (await ready) openPreferences(); },
    async refresh() { if (await ready) { buildLinks(); activateScripts(); } },
  };
})();
