import { randomUUID } from 'node:crypto';
import { expect } from '@playwright/test';

export const appOrigin = 'http://legal-module.test';
export const siteOrigin = 'http://site-legal.test:4173';
export const aliasOrigin = 'http://site-legal.test:4174';

export const identifier = label => label + '-' + randomUUID();

export function adminPassword() {
  const password = process.env.LEGAL_ADMIN_PASSWORD;
  if (!password) throw new Error('Démarre la suite via Compose et le fichier docker.env.testing.');
  return password;
}

export function connectorHeaders() {
  const token = process.env.LEGAL_CONNECTOR_TOKEN;
  if (!token) throw new Error('Le jeton fictif du connecteur doit être fourni par Compose.');
  return { Authorization: 'Bearer ' + token };
}

export async function httpStatus(response, status) {
  const actual = response.status();
  const details = actual === status ? '' : '\n' + (await response.text()).slice(0, 360);
  expect(actual, response.url() + details).toBe(status);
  return response;
}

export async function adminHeaders(request) {
  const page = await httpStatus(await request.get(appOrigin + '/admin/login'), 200);
  const inputs = (await page.text()).match(/<input\b[^>]*>/gi) ?? [];
  const csrfField = inputs.find(input => /\bname=["']_csrf_token["']/.test(input));
  const loginToken = csrfField?.match(/\bvalue=["']([^"']+)["']/)?.[1];
  expect(loginToken, 'Le formulaire de connexion contient son jeton CSRF').toBeTruthy();

  const login = await request.post(appOrigin + '/admin/login', {
    headers: { Origin: appOrigin, Referer: appOrigin + '/admin/login' },
    form: { _username: 'admin', _password: adminPassword(), _csrf_token: loginToken },
    maxRedirects: 0,
  });
  expect([302, 303]).toContain(login.status());

  const session = await httpStatus(await request.get(appOrigin + '/v1/admin/session'), 200);
  const { csrf } = await session.json();
  expect(csrf, 'La session fournit le jeton des écritures API').toBeTruthy();
  return { Origin: appOrigin, 'X-Legal-CSRF': csrf };
}

export async function configure(request, headers, config) {
  await httpStatus(await request.put(appOrigin + '/v1/admin/config', { headers, data: config }), 200);
}

export const consentCategories = [
  { id: 'measurement', label: 'Mesure d’audience', purpose: 'Mesurer les visites du site fictif' },
  { id: 'marketing', label: 'Publicité', purpose: 'Présenter des annonces fictives' },
];

export const consumerProfile = {
  france: true,
  consumerSales: true,
  withdrawal: true,
  hosting: true,
  platform: true,
  marketplace: true,
  dsaExempt: false,
};

export function sampleDocument(version, title = 'Conditions fictives') {
  return {
    version,
    title: { fr: title, en: 'Sample terms' },
    intro: { fr: 'Introduction fictive.', en: 'Sample introduction.' },
    sections: [
      {
        id: 'conditions',
        title: { fr: 'Conditions', en: 'Terms' },
        blocks: [{ kind: 'markdown', text: { fr: 'Conditions de {{legalName}}.', en: 'Terms for {{legalName}}.' } }],
      },
      {
        id: 'redaction',
        title: { fr: 'Note interne', en: 'Internal note' },
        blocks: [{ kind: 'draft', text: { fr: 'Annotation réservée à l’éditeur.', en: 'Editor-only annotation.' } }],
      },
    ],
  };
}
