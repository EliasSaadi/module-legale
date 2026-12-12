import { readFile } from 'node:fs/promises';
import { expect, test } from '@playwright/test';
import {
  adminHeaders, adminPassword, appOrigin, configure, consentCategories, consumerProfile, httpStatus, identifier, siteOrigin,
} from '../support.mjs';

test('le back-office React crée et publie un document lisible sans JavaScript', async ({ browser, page }) => {
  await page.goto('/admin');
  await expect(page).toHaveURL(/\/admin\/login/);
  await page.getByLabel('Mot de passe administrateur', { exact: true }).fill(adminPassword());
  await page.getByRole('button', { name: 'Se connecter', exact: true }).click();
  await expect(page).toHaveURL(/\/admin\/?$/);
  await page.getByRole('button', { name: 'Documents', exact: true })
    .or(page.getByRole('link', { name: 'Documents', exact: true })).click();

  const notice = page.locator('article').filter({
    has: page.getByRole('heading', { name: 'Mentions légales', exact: true }),
  });
  await notice.getByRole('button', { name: 'Créer un brouillon', exact: true }).click();

  const title = identifier('Mentions fictives');
  const version = '1.' + Date.now();
  const documentEditor = page.getByRole('form', { name: 'Éditeur de document', exact: true });
  const language = documentEditor.getByRole('combobox', { name: 'Langue du texte', exact: true });
  const defaultLanguage = await language.inputValue();
  await documentEditor.getByLabel('Numéro de version', { exact: true }).fill(version);
  const titles = documentEditor.getByLabel('Titre', { exact: true });
  await titles.first().fill(title);
  for (const sectionTitle of (await titles.all()).slice(1)) await sectionTitle.fill('Site fictif');
  await documentEditor.getByLabel('Introduction', { exact: true }).fill('Informations de {{legalName}}.');
  await documentEditor.getByLabel('Texte (Markdown)', { exact: true }).first().fill([
    'Contenu fictif publié via le back-office.',
    '',
    '| Service | Tarif |',
    '| --- | --- |',
    '| Livraison | **Gratuite** |',
    '',
    '<mark>Balise d’exemple</mark>',
  ].join('\n'));

  const firstSection = documentEditor.getByRole('group', { name: 'Section 1', exact: true });
  await firstSection.getByRole('button', { name: 'Ajouter un bloc', exact: true }).click();
  await firstSection.getByRole('combobox', { name: 'Type de bloc', exact: true }).last().selectOption('draft');
  await firstSection.getByLabel('Texte (Markdown)', { exact: true }).last().fill('Note interne réservée à l’éditeur.');

  const translation = 'Unpublished translation';
  const otherLanguage = defaultLanguage === 'en' ? 'fr' : 'en';
  await documentEditor.getByLabel('Nouvelle langue', { exact: true }).fill(otherLanguage);
  await documentEditor.getByRole('button', { name: 'Ajouter la langue', exact: true }).click();
  await titles.first().fill(translation);
  await documentEditor.getByRole('button', { name: 'Aperçu', exact: true }).click();
  const preview = documentEditor.getByRole('region', { name: 'Aperçu public', exact: true });
  await expect(preview.getByRole('heading', { name: translation, exact: true })).toBeVisible();
  await expect(preview.locator('article.legal-document')).toHaveAttribute('lang', otherLanguage);

  await language.selectOption(defaultLanguage);
  await expect(preview.getByRole('heading', { name: title, exact: true })).toBeVisible();
  const state = await httpStatus(await page.request.get('/v1/admin/state'), 200);
  const { config, documents } = await state.json();
  expect(documents.find(document => document.key === 'notice').versions.some(entry => entry.version === version)).toBe(false);
  const legalName = config.settings.publisher.legal_name;
  await expect(preview.getByText('Informations de ' + legalName + '.', { exact: true })).toBeVisible();
  await expect(preview.getByRole('table').getByRole('cell')).toHaveText(['Livraison', 'Gratuite']);
  await expect(preview.getByText('Note interne réservée à l’éditeur.', { exact: true })).toHaveCount(0);
  await expect(preview.getByText('<mark>Balise d’exemple</mark>', { exact: true })).toBeVisible();
  const previewContent = await preview.locator('.legal-prose').evaluateAll(blocks => blocks.map(block => block.innerHTML));

  await documentEditor.getByRole('button', { name: 'Source', exact: true }).click();
  await expect(titles.first()).toHaveValue(title);
  await documentEditor.getByRole('button', { name: 'Enregistrer le brouillon', exact: true }).click();

  await expect.poll(async () => {
    const response = await page.request.get('/v1/admin/state');
    const { documents } = await response.json();
    return documents.find(document => document.key === 'notice')?.versions.find(entry => entry.version === version)?.status;
  }).toBe('draft');

  const visitor = await browser.newContext({ javaScriptEnabled: false, baseURL: appOrigin });
  try {
    const draftResponse = await visitor.request.get('/pages/notice');
    if (draftResponse.ok()) expect(await draftResponse.text()).not.toContain(title);
    else await httpStatus(draftResponse, 404);

    page.once('dialog', dialog => dialog.accept());
    await documentEditor.getByRole('button', { name: 'Publier la version', exact: true }).click();
    await expect.poll(async () => {
      const current = await visitor.request.get('/v1/legal/documents/notice');
      return current.ok() ? (await current.json()).version : null;
    }).toBe(version);

    const rendered = await visitor.newPage();
    await rendered.goto('/pages/notice');
    await expect(rendered.getByRole('heading', { name: title, exact: true })).toBeVisible();
    await expect(rendered.getByText('Contenu fictif publié via le back-office.', { exact: true })).toBeVisible();
    const table = rendered.locator('article.legal-document').getByRole('table');
    await expect(table.getByRole('columnheader')).toHaveText(['Service', 'Tarif']);
    await expect(table.getByRole('cell')).toHaveText(['Livraison', 'Gratuite']);
    const publicContent = await rendered.locator('article.legal-document .legal-prose')
      .evaluateAll(blocks => blocks.map(block => block.innerHTML));
    expect(publicContent).toEqual(previewContent);
  } finally {
    await visitor.close();
  }
});

test('le parcours Twig permet de modifier une rétractation puis de télécharger son reçu sans JavaScript', async ({ browser, request }) => {
  const admin = await adminHeaders(request);
  await configure(request, admin, { profile: consumerProfile });
  const stateBefore = await httpStatus(await request.get('/v1/admin/state'), 200);
  const known = new Set((await stateBefore.json()).requests.map(entry => entry.id));
  const name = 'Cliente fictive';
  const reference = identifier('contrat-fictif');
  const details = 'Exercice fictif du droit de rétractation.';

  const visitor = await browser.newContext({ javaScriptEnabled: false, baseURL: appOrigin, acceptDownloads: true });
  try {
    const page = await visitor.newPage();
    await page.goto('/rights?type=withdraw');
    await expect(page.locator('[name="type"]')).toHaveValue('withdraw');
    await page.locator('[name="name"]').fill(name);
    await page.locator('[name="email"]').fill('client@example.test');
    await page.locator('[name="reference"]').fill(reference);
    const initialDetails = 'Précisions avant relecture.';
    await page.locator('[name="details"]').fill(initialDetails);
    await page.getByRole('button', { name: 'Renoncer au contrat ici', exact: true }).click();
    await expect(page.getByText(reference, { exact: false })).toBeVisible();
    const [editResponse] = await Promise.all([
      page.waitForResponse(response => response.request().isNavigationRequest() && new URL(response.url()).pathname === '/rights'),
      page.getByRole('button', { name: 'Modifier', exact: true }).click(),
    ]);
    expect(editResponse.request().method()).toBe('POST');
    expect(editResponse.status()).toBe(200);
    await expect(page.locator('[name="type"]')).toHaveValue('withdraw');
    await expect(page.locator('[name="name"]')).toHaveValue(name);
    await expect(page.locator('[name="email"]')).toHaveValue('client@example.test');
    await expect(page.locator('[name="reference"]')).toHaveValue(reference);
    await expect(page.locator('[name="details"]')).toHaveValue(initialDetails);
    await page.locator('[name="details"]').fill(details);
    await page.getByRole('button', { name: 'Renoncer au contrat ici', exact: true }).click();
    await expect(page.getByText(details, { exact: true })).toBeVisible();
    await page.getByRole('button', { name: 'Confirmer la rétractation', exact: true }).click();

    const receiptLink = page.getByRole('link', { name: 'Télécharger l’accusé de réception', exact: true });
    await expect(receiptLink).toBeVisible();
    const [download] = await Promise.all([page.waitForEvent('download'), receiptLink.click()]);
    expect(await download.failure()).toBeNull();
    const receipt = await readFile(await download.path(), 'utf8');
    expect(receipt).toContain(name);
    expect(receipt).toContain(reference);
    expect(receipt).toContain(details);

    const stateAfter = await httpStatus(await request.get('/v1/admin/state'), 200);
    const newWithdrawals = (await stateAfter.json()).requests.filter(entry => entry.type === 'withdraw' && !known.has(entry.id));
    expect(newWithdrawals).toHaveLength(1);
    const [withdrawn] = newWithdrawals;
    const filed = await httpStatus(await request.get('/v1/admin/requests/' + withdrawn.id), 200);
    const { body, received_at: receivedAt } = await filed.json();
    expect(body).toMatchObject({ name, reference, details, email: 'client@example.test' });
    expect(receivedAt).toMatch(/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|\+00:00)$/);
    expect(receipt).toContain(receivedAt);
    await httpStatus(await request.post('/v1/admin/requests/' + withdrawn.id, {
      headers: admin,
      data: { action: 'manual_ack', note: 'Accusé fictif téléchargé pendant le test.' },
    }), 200);
  } finally {
    await visitor.close();
  }
});

test('le bandeau bloque les scripts jusqu’au choix, active seulement la finalité choisie et applique le retrait', async ({ page, request }) => {
  const admin = await adminHeaders(request);
  await configure(request, admin, { categories: consentCategories });

  const trackerRequests = [];
  page.on('request', browserRequest => {
    const url = new URL(browserRequest.url());
    if (url.origin === siteOrigin && url.pathname.startsWith('/assets/')) trackerRequests.push(url.pathname);
  });

  const dialog = page.getByRole('dialog', { name: 'Préférences de confidentialité' });
  const preferences = page.getByRole('button', { name: 'Préférences cookies', exact: true });
  const measurement = page.locator('#measurement');
  const marketing = page.locator('#marketing');

  async function restore(id) {
    const response = await httpStatus(await request.post('/v1/consents/restore', {
      headers: { Origin: siteOrigin }, data: { id },
    }), 200);
    return (await response.json()).receipt;
  }

  async function save(button, choices) {
    const response = page.waitForResponse(item =>
      item.url() === appOrigin + '/v1/consents' && item.request().method() === 'POST');
    await dialog.getByRole('button', { name: button, exact: true }).click();
    const stored = await response;
    expect(stored.status()).toBe(201);
    // Le retrait recharge la page. L’API de restauration fournit le reçu indépendamment de cette navigation.
    const { id } = stored.request().postDataJSON();
    const receipt = await restore(id);
    expect(receipt).toMatchObject({ id });
    expect(receipt.choices).toEqual(choices);
    await expect(dialog).toBeHidden();
    return receipt;
  }

  await page.goto(siteOrigin);
  await expect(dialog).toBeVisible();
  await expect(measurement).toHaveText('Mesure inactive');
  await expect(marketing).toHaveText('Marketing inactif');
  expect(trackerRequests).toEqual([]);
  await save('Tout refuser', { measurement: false, marketing: false });

  await page.reload();
  await expect(preferences).toBeVisible();
  expect(await page.evaluate(() => window.LegalModule.ready)).toBe(true);
  await expect(dialog).toBeHidden();
  expect(trackerRequests).toEqual([]);

  await preferences.click();
  await dialog.getByRole('checkbox', { name: 'Mesure d’audience' }).check();
  const accepted = await save('Enregistrer mes choix', { measurement: true, marketing: false });
  await expect(measurement).toHaveText('Mesure active');
  await expect(marketing).toHaveText('Marketing inactif');
  expect(trackerRequests).toEqual(['/assets/measurement.js']);

  await preferences.click();
  const [refused] = await Promise.all([
    save('Tout refuser', { measurement: false, marketing: false }),
    page.waitForEvent('framenavigated', frame => frame === page.mainFrame()),
  ]);
  await expect(measurement).toHaveText('Mesure inactive');
  await expect(preferences).toBeVisible();
  expect(await page.evaluate(() => window.LegalModule.ready)).toBe(true);
  await expect(dialog).toBeHidden();
  expect(trackerRequests).toEqual(['/assets/measurement.js']);

  expect(await restore(accepted.id)).toBeNull();
  const proof = await httpStatus(await request.get('/v1/admin/proofs', {
    params: { kind: 'consent', id: refused.id },
  }), 200);
  expect((await proof.json()).body.choices).toEqual({ measurement: false, marketing: false });
});
