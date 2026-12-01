import { setTimeout as delay } from 'node:timers/promises';
import { appOrigin } from './support.mjs';

export default async function waitForApp() {
  const deadline = Date.now() + 45_000;
  let lastStatus = '';

  while (Date.now() < deadline) {
    try {
      const response = await fetch(appOrigin + '/health', { signal: AbortSignal.timeout(2_000) });
      if (response.ok && (await response.json()).status === 'ok') return;
      lastStatus = 'HTTP ' + response.status;
    } catch (error) {
      lastStatus = error.message;
    }

    await delay(500);
  }

  throw new Error('Le service Symfony ne répond pas sur ' + appOrigin + '/health (' + lastStatus + ').');
}
