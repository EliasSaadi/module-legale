import { expect, test } from '@playwright/test';
import {
  adminHeaders, aliasOrigin, appOrigin, configure, connectorHeaders, consentCategories, consumerProfile, httpStatus,
  identifier, sampleDocument, siteOrigin,
} from '../support.mjs';

test('l’API d’administration exige la session et son jeton CSRF', async ({ request }) => {
  const health = await httpStatus(await request.get('/health'), 200);
  expect(await health.json()).toEqual({ status: 'ok' });

  const adminPage = await request.get('/admin', { maxRedirects: 0 });
  expect([302, 303]).toContain(adminPage.status());
  expect(adminPage.headers().location).toMatch(/\/admin\/login(?:\?|$)/);
  await httpStatus(await request.get('/v1/admin/state', { maxRedirects: 0 }), 401);
  await httpStatus(await request.post('/rights', {
    form: {
      type: 'erase', name: 'Contact fictif', email: 'demandeur@example.test', details: 'Dépôt fictif à vérifier.',
    },
  }), 403);

  const headers = await adminHeaders(request);
  await httpStatus(await request.put('/v1/admin/config', { headers: { Origin: appOrigin }, data: {} }), 403);
  await httpStatus(await request.put('/v1/admin/config', {
    headers: { ...headers, 'X-Legal-CSRF': 'jeton-fictif-incorrect' },
    data: {},
  }), 403);
  await configure(request, headers, { settings: { publisher: { legal_name: 'Exploitant fictif' } } });

  const settings = await httpStatus(await request.get('/v1/legal/settings'), 200);
  expect(await settings.json()).toMatchObject({ publisher: { legal_name: 'Exploitant fictif' } });
});

test('le document publié est multilingue et sa preuve conserve un instantané', async ({ request }) => {
  const headers = await adminHeaders(request);
  const publisher = 'Éditeur fictif avant modification';
  await configure(request, headers, { settings: { publisher: { legal_name: publisher } } });

  const version = '1.' + Date.now();
  const draft = sampleDocument(version, identifier('Brouillon privé'));
  const old = await request.get('/v1/legal/documents/terms');
  const oldVersion = old.ok() ? (await old.json()).version : null;
  const draftResponse = await httpStatus(await request.post('/v1/admin/documents/terms/versions', {
    headers, data: draft,
  }), 201);
  const { id } = await draftResponse.json();
  expect(id).toBeTruthy();

  const draftPath = '/v1/admin/documents/terms/versions/' + id;
  const publicBefore = await httpStatus(await request.get('/v1/legal/documents/terms'), oldVersion ? 200 : 404);
  if (oldVersion) expect((await publicBefore.json()).version).toBe(oldVersion);

  await httpStatus(await request.post(draftPath + '/publish', { headers }), 200);
  await httpStatus(await request.put(draftPath, { headers, data: { ...draft, title: { fr: 'Titre modifié' } } }), 409);

  const english = await httpStatus(await request.get('/pages/terms?lang=en'), 200);
  expect(await english.text()).toContain('Sample terms');
  expect(await english.text()).not.toContain('Editor-only annotation.');

  const publicResponse = await httpStatus(await request.get('/v1/legal/documents/terms'), 200);
  const published = await publicResponse.json();
  expect(published.version).toBe(version);
  expect(published.available_locales).toEqual(expect.arrayContaining(['fr', 'en']));
  expect(published.digest).toBeTruthy();

  const acceptance = { id: identifier('preuve'), subject: identifier('compte'), digest: published.digest, locale: 'fr' };
  await httpStatus(await request.post('/v1/connector/acceptances', { data: acceptance }), 401);
  const record = data => request.post('/v1/connector/acceptances', { headers: connectorHeaders(), data });
  const first = await httpStatus(await record(acceptance), 201);
  await configure(request, headers, { settings: { publisher: { legal_name: 'Éditeur fictif modifié' } } });

  const retry = await httpStatus(await record(acceptance), 201);
  expect(await retry.json()).toEqual(await first.json());
  await httpStatus(await record({ ...acceptance, id: identifier('nouvelle-preuve') }), 409);

  const proof = await httpStatus(await request.get('/v1/admin/proofs', {
    params: { kind: 'acceptance', id: acceptance.id },
  }), 200);
  expect((await proof.json()).document.sections[0].blocks[0].text.fr).toContain(publisher);

  const next = await httpStatus(await request.post('/v1/admin/documents/terms/versions', {
    headers, data: sampleDocument(version + '.1'),
  }), 201);
  await httpStatus(await request.post('/v1/admin/documents/terms/versions/' + (await next.json()).id + '/publish', { headers }), 200);
  const archived = await httpStatus(await request.get(draftPath), 200);
  expect((await archived.json()).status).toBe('archived');
});

test('un consentement dépend de l’origine, des finalités et de la révision proposée', async ({ request }) => {
  const headers = await adminHeaders(request);
  await configure(request, headers, { categories: consentCategories });

  const preflight = await httpStatus(await request.fetch('/v1/consents', {
    method: 'OPTIONS',
    headers: { Origin: siteOrigin, 'Access-Control-Request-Method': 'POST', 'Access-Control-Request-Headers': 'content-type' },
  }), 204);
  expect(preflight.headers()['access-control-allow-origin']).toBe(siteOrigin);

  const site = await httpStatus(await request.get('/v1/site', { headers: { Origin: siteOrigin } }), 200);
  const { consent } = await site.json();
  const event = { id: identifier('consentement'), revision: consent.revision, choices: { measurement: true, marketing: false } };
  const submit = (data, origin = siteOrigin) => request.post('/v1/consents', { headers: { Origin: origin }, data });
  const denied = await httpStatus(await submit(event, 'https://origine-interdite.example.test'), 403);
  expect(denied.headers()['access-control-allow-origin']).toBeUndefined();
  await httpStatus(await submit({ ...event, choices: { measurement: true } }), 400);

  const receiptResponse = await httpStatus(await submit(event), 201);
  const receipt = await receiptResponse.json();
  expect(receipt.choices).toEqual(event.choices);
  expect(await (await httpStatus(await submit(event), 201)).json()).toEqual(receipt);
  await httpStatus(await submit({ ...event, choices: { measurement: false, marketing: true } }), 409);

  async function restore(id, origin) {
    const response = await httpStatus(await request.post('/v1/consents/restore', {
      headers: { Origin: origin }, data: { id },
    }), 200);
    return (await response.json()).receipt;
  }

  expect(await restore(event.id, aliasOrigin)).toBeNull();
  expect(await restore(event.id, siteOrigin)).toEqual(receipt);

  const refusal = {
    id: identifier('retrait'), revision: consent.revision, previousId: event.id,
    choices: { measurement: false, marketing: false },
  };
  await httpStatus(await submit(refusal), 201);
  await httpStatus(await submit(event), 409);
  expect(await restore(event.id, siteOrigin)).toBeNull();
  expect((await restore(refusal.id, siteOrigin)).choices).toEqual(refusal.choices);

  await configure(request, headers, {
    categories: consentCategories.map(entry => ({ ...entry, purpose: entry.purpose + ' (révision suivante)' })),
  });
  expect(await restore(refusal.id, siteOrigin)).toBeNull();
  await httpStatus(await submit({ ...event, id: identifier('ancien-consentement') }), 409);

  const proof = await httpStatus(await request.get('/v1/admin/proofs', {
    params: { kind: 'consent', id: event.id },
  }), 200);
  const { policy } = await proof.json();
  expect(policy.categories.find(category => category.id === 'measurement').purpose).toBe(consentCategories[0].purpose);
});

test('une demande RGPD vérifiée ne peut être confiée qu’à un connecteur à la fois', async ({ request, playwright }) => {
  const headers = await adminHeaders(request);
  await configure(request, headers, { profile: { personalData: true } });
  const identifierRequest = identifier('demande-effacement');
  const payload = {
    id: identifierRequest, type: 'erase', email: 'demandeur@example.test', details: 'Demande fictive d’effacement.',
  };
  const create = data => request.post('/v1/requests', { headers: { Origin: siteOrigin }, data });
  const adminPath = '/v1/admin/requests/' + identifierRequest;
  const update = data => request.post(adminPath, { headers, data });

  const first = await httpStatus(await create(payload), 201);
  const receipt = await first.json();
  expect(receipt).toMatchObject({ id: identifierRequest, type: 'erase' });
  await httpStatus(await update({ action: 'queue' }), 409);

  const received = await httpStatus(await request.get(adminPath), 200);
  const { received_at: receivedAt, due_at: dueAt } = await received.json();
  expect(new Date(dueAt).getTime()).toBeGreaterThan(new Date(receivedAt).getTime());
  await httpStatus(await update({ action: 'review', target: 'compte-fictif-42', note: 'Identité vérifiée dans le site fictif.' }), 200);
  await httpStatus(await update({ action: 'queue' }), 200);

  const repeat = await httpStatus(await create(payload), 201);
  expect(await repeat.json()).toEqual(receipt);
  await httpStatus(await create({ ...payload, details: 'Contenu différent.' }), 409);
  await httpStatus(await request.post('/v1/connector/claim'), 401);

  const peers = await Promise.all([1, 2].map(() => playwright.request.newContext({ baseURL: appOrigin })));
  let claimed;
  try {
    const lease = async peer => {
      const response = await httpStatus(await peer.post('/v1/connector/claim', { headers: connectorHeaders() }), 200);
      return (await response.json()).task;
    };
    claimed = (await Promise.all(peers.map(lease))).filter(Boolean);
  } finally {
    await Promise.all(peers.map(peer => peer.dispose()));
  }
  expect(claimed).toHaveLength(1);
  const [task] = claimed;
  expect(task).toMatchObject({ requestId: identifierRequest, action: 'erase' });
  expect(task.payload).toEqual({ target: 'compte-fictif-42' });
  await httpStatus(await update({ action: 'resolve', note: 'Réponse fictive.' }), 409);

  const resultPath = '/v1/connector/tasks/' + task.id + '/result';
  const complete = data => request.post(resultPath, { headers: connectorHeaders(), data });
  const result = { leaseId: task.leaseId, status: 'done', result: 'preuve-fictive' };
  await httpStatus(await complete({ ...result, leaseId: identifier('bail-incorrect') }), 409);
  await httpStatus(await complete(result), 200);
  await httpStatus(await complete(result), 200);
  await httpStatus(await update({ action: 'resolve', note: 'Réponse fictive communiquée.' }), 200);

  const resolved = await httpStatus(await request.get(adminPath), 200);
  expect((await resolved.json()).status).toBe('resolved');
});

test('la marketplace présente ses parcours et fournit les décisions vendeur au connecteur', async ({ request }) => {
  const headers = await adminHeaders(request);
  await configure(request, headers, { profile: consumerProfile });
  const site = await httpStatus(await request.get('/v1/site'), 200);
  expect((await site.json()).requestTypes).toMatchObject({
    report: expect.any(String), appeal: expect.any(String), withdraw: expect.any(String),
  });

  const notice = {
    id: identifier('signalement'), type: 'report', email: 'signalement@example.test',
    name: 'Contact fictif', resource: 'https://marketplace.example.test/annonce/1',
    details: 'Motifs fictifs du signalement.', goodFaith: true,
  };
  const create = data => request.post('/v1/requests', { headers: { Origin: siteOrigin }, data });
  await httpStatus(await create({ ...notice, goodFaith: false }), 400);
  const receipt = await httpStatus(await create(notice), 201);
  expect(await (await httpStatus(await create(notice), 201)).json()).toEqual(await receipt.json());
  const claim = await httpStatus(await request.post('/v1/connector/claim', { headers: connectorHeaders() }), 200);
  const { task } = await claim.json();
  expect(task).toMatchObject({ requestId: notice.id, action: 'acknowledge', payload: { email: notice.email } });
  await httpStatus(await request.post('/v1/connector/tasks/' + task.id + '/result', {
    headers: connectorHeaders(),
    data: { leaseId: task.leaseId, status: 'done', result: 'accuse-fictif' },
  }), 200);

  const seller = identifier('vendeur');
  const publicSellerPath = '/v1/connector/sellers/' + seller;
  await httpStatus(await request.get(publicSellerPath), 401);
  const checkSeller = async () => {
    const response = await httpStatus(await request.get(publicSellerPath, { headers: connectorHeaders() }), 200);
    return (await response.json()).verified;
  };
  expect(await checkSeller()).toBe(false);

  const file = {
    checks: {
      contact: 'confirmed', identity: 'confirmed', payment: 'confirmed',
      register: 'not_applicable', commitment: 'confirmed',
    },
    evidence: 'référence-fictive-de-vérification',
  };
  const adminSellerPath = '/v1/admin/sellers/' + seller;
  await httpStatus(await request.put(adminSellerPath, { headers, data: file }), 200);
  expect(await checkSeller()).toBe(true);
  await httpStatus(await request.put(adminSellerPath, { headers, data: { ...file, suspended: true } }), 200);
  expect(await checkSeller()).toBe(false);
});

test('le catalogue restitue les échéances 2027 selon les informations déclarées', async ({ request }) => {
  const headers = await adminHeaders(request);
  await configure(request, headers, {
    profile: { france: true, frenchSmeTax: true, highRiskAi: true, commercialSoftware: false },
  });
  const admin = await httpStatus(await request.get('/v1/admin/state'), 200);
  const { rules } = await admin.json();
  const byId = Object.fromEntries(rules.map(rule => [rule.id, rule]));
  expect(byId['eu-ai-high-risk']).toMatchObject({ effective: '2027-12-02', applicability: 'applies' });
  expect(byId['fr-invoicing']).toMatchObject({ effective: '2027-09-01', applicability: 'applies' });
  expect(byId['eu-cra']).toMatchObject({ effective: '2027-12-11', applicability: 'excluded' });
  expect(byId['eu-cloud-switching']).toMatchObject({ applicability: 'review' });
});
