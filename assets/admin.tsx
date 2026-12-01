import { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { api, beginSession, type AdminState, type Run } from './admin-api';
import { ConfigurationPanel, RulesPanel } from './configuration';
import { DocumentsPanel } from './documents';
import { ProofsPanel, RequestsPanel, SellersPanel } from './operations';

const views = {
  configuration: 'Configuration',
  documents: 'Documents',
  rules: 'Obligations',
  requests: 'Demandes',
  sellers: 'Vendeurs',
  proofs: 'Preuves et journal',
};
type View = keyof typeof views;

function Administration({ logoutToken }: { logoutToken: string }) {
  const [state, setState] = useState<AdminState | null>(null);
  const [view, setView] = useState<View>('configuration');
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<{ type: 'error' | 'success'; body: string } | null>(null);

  async function refresh() {
    setState(await api<AdminState>('state'));
  }

  const run: Run = async (action, success) => {
    setBusy(true);
    setMessage(null);
    try {
      await action();
      if (success) setMessage({ type: 'success', body: success });
    } catch (error) {
      setMessage({ type: 'error', body: error instanceof Error ? error.message : 'L’action a échoué.' });
    } finally {
      setBusy(false);
    }
  };

  useEffect(() => { void run(async () => { await beginSession(); await refresh(); }); }, []);

  const actionProps = { run, refresh, busy };
  return <div className="legal-shell">
    <a className="legal-skip-link" href="#legal-content">Aller au contenu</a>
    <aside className="legal-sidebar">
      <p className="legal-brand">Module légal</p>
      <nav className="legal-nav" aria-label="Administration">
        {Object.entries(views).map(([key, label]) => <button key={key} type="button"
          aria-current={view === key ? 'page' : undefined} disabled={!state || busy}
          onClick={() => { setView(key as View); setMessage(null); }}>{label}</button>)}
      </nav>
      <a href="/">Pages publiques</a>
      <form method="post" action="/admin/logout">
        <input type="hidden" name="_csrf_token" value={logoutToken} />
        <button className="legal-button" type="submit">Se déconnecter</button>
      </form>
    </aside>
    <main className="legal-content" id="legal-content" tabIndex={-1} aria-busy={busy}>
      {message && <p className="legal-status" data-state={message.type} role={message.type === 'error' ? 'alert' : 'status'}>{message.body}</p>}
      {!state && (busy || !message) && <p role="status">Chargement de l’administration…</p>}
      {!state && !busy && message && <button className="legal-button" type="button"
        onClick={() => void run(async () => { await beginSession(); await refresh(); })}>Réessayer</button>}
      {state && <>
        {view === 'configuration' && <ConfigurationPanel config={state.config} profileFields={state.profileFields} {...actionProps} />}
        {view === 'documents' && <DocumentsPanel documents={state.documents} locale={state.config.defaultLocale} {...actionProps} />}
        {view === 'rules' && <RulesPanel rules={state.rules} {...actionProps} />}
        {view === 'requests' && <RequestsPanel requests={state.requests} connectorEnabled={state.connectorEnabled} {...actionProps} />}
        {view === 'sellers' && <SellersPanel checks={state.sellerChecks} marketplace={state.config.profile.marketplace === true} run={run} busy={busy} />}
        {view === 'proofs' && <ProofsPanel run={run} busy={busy} />}
      </>}
    </main>
  </div>;
}

const mount = document.getElementById('legal-admin');
if (mount) createRoot(mount).render(<Administration logoutToken={mount.dataset.logoutToken ?? ''} />);
