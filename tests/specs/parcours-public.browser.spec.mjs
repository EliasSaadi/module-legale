import { readFile } from 'node:fs/promises';
import { expect, test } from '@playwright/test';
import { adminHeaders, httpStatus, sampleDocument } from '../support.mjs';

test.use({ javaScriptEnabled: false });

test('du centre légal au reçu après modification, sans JavaScript', async ({ request, page }) => {
  const headers = await adminHeaders(request);
  const sales = sampleDocument('1.' + Date.now(), 'Conditions générales de vente');
  sales.title.en = 'Terms of sale';
  const versions = '/v1/admin/documents/sales/versions';
  const draft = await httpStatus(await request.post(versions, { headers, data: sales }), 201);
  const { id } = await draft.json();
  await httpStatus(await request.post(versions + '/' + id + '/publish', { headers }), 200);

  await page.goto('/');
  await page.getByRole('link', { name: sales.title.fr, exact: true }).click();
  await expect(page.getByRole('heading', { level: 1 })).toHaveText(sales.title.fr);
  await page.getByRole('navigation').getByRole('link', { name: 'en', exact: true }).click();
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');
  await expect(page.getByRole('heading', { level: 1 })).toHaveText(sales.title.en);
  await expect(page.getByText(sales.intro.en, { exact: true })).toBeVisible();

  await page.getByRole('link', { name: 'Legal information', exact: true }).click();
  await page.getByRole('link', { name: 'Exercise my data rights', exact: true }).click();
  await expect(page).toHaveURL(/\/rights\?lang=en$/);
  await page.getByLabel('Request type').selectOption('rectify');
  await page.getByRole('button', { name: 'Choose request type' }).click();
  const name = 'Camille Exemple';
  const email = 'camille@example.test';
  const initial = 'Please correct my account information.';
  const revised = 'Please correct the spelling of my name.';
  await page.getByLabel('Name', { exact: true }).fill(name);
  await page.getByLabel('Email address').fill(email);
  await page.getByLabel('Description').fill(initial);
  await page.getByRole('button', { name: 'Review the request' }).click();
  await expect(page.getByText(initial, { exact: true })).toBeVisible();
  await page.getByRole('button', { name: 'Edit', exact: true }).click();
  await expect(page.getByLabel('Request type')).toHaveValue('rectify');
  await expect(page.getByLabel('Name', { exact: true })).toHaveValue(name);
  await expect(page.getByLabel('Email address')).toHaveValue(email);
  await expect(page.getByLabel('Description')).toHaveValue(initial);
  await page.getByLabel('Description').fill(revised);
  await page.getByRole('button', { name: 'Review the request' }).click();
  await expect(page.getByText(revised, { exact: true })).toBeVisible();
  await page.getByRole('button', { name: 'Submit request', exact: true }).click();

  await expect(page.getByRole('heading', { level: 1 })).toHaveText('Request received');
  await expect(page).toHaveURL(/\/rights\/received\/[a-f0-9]{32}\?lang=en$/);
  const submissionId = new URL(page.url()).pathname.split('/').pop();
  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.getByRole('link', { name: 'Download the receipt' }).click(),
  ]);
  expect(await download.failure()).toBeNull();
  expect(await readFile(await download.path(), 'utf8')).toContain('Submission ID: ' + submissionId);
  const filed = await httpStatus(await request.get('/v1/admin/requests/' + submissionId), 200);
  expect(await filed.json()).toMatchObject({ type: 'rectify', body: { name, email, details: revised } });
});
