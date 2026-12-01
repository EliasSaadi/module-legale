import { useState } from 'react';
import { api, enc, type Labels, type RequestSummary, type Run } from './admin-api';

const requestNames: Labels = {
  access: 'Accès aux données', rectify: 'Rectification', erase: 'Effacement', restrict: 'Limitation du traitement',
  portability: 'Portabilité', object: 'Opposition au traitement', revoke_consent: 'Retrait de consentement',
  automated_decision: 'Décision automatisée', withdraw: 'Rétractation', report: 'Signalement', appeal: 'Réclamation',
};
const statusNames: Labels = { received: 'Reçue', reviewed: 'Examinée', resolved: 'Traitée', refused: 'Refusée' };
const taskNames: Labels = { queued: 'En attente', leased: 'Attribué', done: 'Terminé', failed: 'En échec' };

interface CaseDetails extends RequestSummary {
  body: {
    name: string; email: string; details: string; reference: string; resource: string;
    review?: { target: string; note: string }; decision?: { note: string }; extension?: { reason: string };
  };
  tasks: { id: string; action: string; status: string; result: string | null }[];
}

function CaseForm({ entry, connectorEnabled, run, refresh, finished, busy }: {
  entry: CaseDetails;
  connectorEnabled: boolean;
  run: Run;
  refresh: () => Promise<void>;
  finished: (id: string, purged: boolean) => Promise<void>;
  busy: boolean;
}) {
  const [action, setAction] = useState('');
  const [target, setTarget] = useState(entry.body.review?.target ?? '');
  const [note, setNote] = useState('');
  const [notified, setNotified] = useState(false);
  const closed = ['resolved', 'refused'].includes(entry.status);
  const actions: Labels = closed ? { purge: 'Purger la demande clôturée' } : {
    review: 'Consigner la vérification', resolve: 'Consigner le traitement et clôturer', refuse: 'Motiver et clôturer un refus',
  };
  if (!closed && entry.due_at && !entry.body.extension) actions.extend = 'Consigner une prolongation';
  if (!closed && entry.status === 'reviewed' && connectorEnabled) actions.queue = 'Transférer au connecteur';
  const acknowledgements = entry.tasks.filter(task => task.action === 'acknowledge');
  if (acknowledgements.some(task => ['queued', 'failed'].includes(task.status))) actions.manual_ack = 'Consigner la communication manuelle de l’accusé';
  if (connectorEnabled && acknowledgements.some(task => task.status === 'failed')) actions.retry_ack = 'Relancer le transfert de l’accusé';
  const requiresNote = ['review', 'resolve', 'refuse', 'extend', 'manual_ack'].includes(action);
  const fields: Labels = {
    Nom: entry.body.name, 'Adresse e-mail': entry.body.email, Référence: entry.body.reference, Contenu: entry.body.resource,
    Description: entry.body.details, Vérification: entry.body.review?.note ?? '',
    Prolongation: entry.body.extension?.reason ?? '', Décision: entry.body.decision?.note ?? '',
  };

  return <article className="legal-panel">
    <h2>{requestNames[entry.type] ?? entry.type} · {statusNames[entry.status]}</h2>
    <p>Demande {entry.id}</p>
    <dl>{Object.entries(fields).filter(([, value]) => value).map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}</dl>
    {entry.tasks.length > 0 && <ul>
      {entry.tasks.map(task => <li key={task.id}>
        {task.action === 'acknowledge' ? 'Accusé de réception' : requestNames[task.action] ?? task.action}
        {' · ' + (taskNames[task.status] ?? task.status)}
        {task.result && ' · ' + task.result}
      </li>)}
    </ul>}
    <form className="legal-form" onSubmit={event => {
      event.preventDefault();
      if (action === 'purge' && !window.confirm('Purger cette demande clôturée ?')) return;
      void run(async () => {
        await api('requests/' + enc(entry.id), 'POST', { action, target, note, notified });
        await refresh();
        await finished(entry.id, action === 'purge');
        setAction('');
        setNote('');
        setNotified(false);
      }, 'Demande mise à jour.');
    }}>
      <label className="legal-field">Action
        <select value={action} onChange={event => setAction(event.target.value)} required>
          <option value="">Choisir une action</option>
          {Object.entries(actions).map(([value, label]) => <option value={value} key={value}>{label}</option>)}
        </select>
      </label>
      {action === 'review' && <label className="legal-field">Référence interne vérifiée
        <input value={target} onChange={event => setTarget(event.target.value)} maxLength={160} />
      </label>}
      {requiresNote && <label className="legal-field">Note de suivi
        <textarea value={note} onChange={event => setNote(event.target.value)} maxLength={2000} required />
      </label>}
      {action === 'extend' && <label className="legal-check">
        <input type="checkbox" required checked={notified} onChange={event => setNotified(event.target.checked)} />
        La prolongation a été communiquée.
      </label>}
      <button type="submit" className="legal-button legal-button--primary" disabled={busy || !action}>Appliquer l’action</button>
    </form>
  </article>;
}

export function RequestsPanel({ requests, connectorEnabled, run, refresh, busy }: {
  requests: RequestSummary[]; connectorEnabled: boolean; run: Run; refresh: () => Promise<void>; busy: boolean;
}) {
  const [entry, setEntry] = useState<CaseDetails | null>(null);
  const open = async (id: string, purge = false) => setEntry(purge ? null : await api<CaseDetails>('requests/' + enc(id)));

  return <>
    <header className="legal-page-heading">
      <h1>Demandes</h1>
      <p>{connectorEnabled ? 'Le connecteur peut récupérer les actions attribuées.' : 'Les demandes sont traitées manuellement.'}</p>
    </header>
    {!requests.length ? <p>Aucune demande reçue.</p> : <div className="legal-table-wrap">
      <table className="legal-table">
        <thead><tr><th scope="col">Objet</th><th scope="col">État</th><th scope="col">Reçue le</th><th scope="col">Échéance</th><th scope="col">Dossier</th></tr></thead>
        <tbody>{requests.map(request => <tr key={request.id}>
          <td>{requestNames[request.type] ?? request.type}</td><td>{statusNames[request.status]}</td>
          <td>{request.received_at.slice(0, 10)}</td><td>{request.due_at?.slice(0, 10) ?? '—'}</td>
          <td><button type="button" className="legal-button" disabled={busy} onClick={() => void run(() => open(request.id))}>
            Ouvrir <span className="legal-sr-only">{request.id}</span>
          </button></td>
        </tr>)}</tbody>
      </table>
    </div>}
    {entry && <CaseForm key={entry.id} entry={entry} connectorEnabled={connectorEnabled} run={run}
      refresh={refresh} finished={open} busy={busy} />}
  </>;
}

interface SellerRecord { verified: number; body: { checks: Labels; suspended: boolean; evidence: string } }

export function SellersPanel({ checks, marketplace, run, busy }: {
  checks: Labels; marketplace: boolean; run: Run; busy: boolean;
}) {
  const [reference, setReference] = useState('');
  const [current, setCurrent] = useState('');
  const [file, setFile] = useState<SellerRecord | null>(null);
  const open = async (ref: string) => {
    const seller = await api<SellerRecord | null>('sellers/' + enc(ref));
    setCurrent(ref);
    setFile(seller ?? { verified: 0, body: { checks: {}, suspended: false, evidence: '' } });
  };
  return <>
    <header className="legal-page-heading"><h1>Vendeurs</h1><p>Consigne les vérifications de la place de marché.</p></header>
    {!marketplace && <p className="legal-status">Active le profil marketplace dans la configuration pour enregistrer des vérifications.</p>}
    <form className="legal-form" onSubmit={event => { event.preventDefault(); void run(() => open(reference)); }}>
      <label className="legal-field">Identifiant vendeur
        <input value={reference} onChange={event => setReference(event.target.value)} required pattern="[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}" />
      </label>
      <button type="submit" className="legal-button" disabled={busy}>Ouvrir le dossier</button>
    </form>
    {file && <article className="legal-panel">
      <h2>{current} · {Number(file.verified) === 1 ? 'Vérifié' : 'À vérifier'}</h2>
      <form className="legal-form" onSubmit={event => {
        event.preventDefault();
        void run(async () => { await api('sellers/' + enc(current), 'PUT', file.body); await open(current); }, 'Vérification enregistrée.');
      }}>
        {Object.entries(checks).map(([key, label]) => <label key={key} className="legal-field">{label}
          <select value={file.body.checks[key] ?? 'pending'} onChange={event => setFile({
            ...file, body: { ...file.body, checks: { ...file.body.checks, [key]: event.target.value } },
          })}>
            <option value="pending">À vérifier</option><option value="confirmed">Vérifié</option>
            {['payment', 'register'].includes(key) && <option value="not_applicable">Sans objet</option>}
          </select>
        </label>)}
        <label className="legal-field">Référence du dossier
          <input value={file.body.evidence} maxLength={2000} onChange={event => setFile({ ...file, body: { ...file.body, evidence: event.target.value } })} />
        </label>
        <label className="legal-check">
          <input type="checkbox" checked={file.body.suspended} onChange={event => setFile({ ...file, body: { ...file.body, suspended: event.target.checked } })} />
          Dossier suspendu
        </label>
        <div className="legal-actions">
          <button type="submit" className="legal-button legal-button--primary" disabled={busy || !marketplace}>Enregistrer la vérification</button>
          <button type="button" className="legal-button" disabled={busy} onClick={() => {
            if (window.confirm('Purger ce dossier vendeur ?')) void run(async () => {
              await api('sellers/' + enc(current), 'DELETE'); setFile(null);
            }, 'Dossier purgé.');
          }}>Purger le dossier</button>
        </div>
      </form>
    </article>}
  </>;
}

interface Audit { seq: number; action: string; ref: string; actor: string; recorded_at: string }

export function ProofsPanel({ run, busy }: { run: Run; busy: boolean }) {
  const [kind, setKind] = useState('consent');
  const [id, setId] = useState('');
  const [loaded, setLoaded] = useState<{ kind: string; id: string; data: unknown } | null>(null);
  const [audit, setAudit] = useState<Audit[] | null>(null);

  return <>
    <header className="legal-page-heading"><h1>Preuves et journal</h1><p>Retrouve une preuve de consentement ou d’acceptation d’une publication.</p></header>
    <form className="legal-form legal-panel" onSubmit={event => {
      event.preventDefault();
      void run(async () => {
        const data = await api('proofs?kind=' + enc(kind) + '&id=' + enc(id));
        setLoaded({ kind, id, data });
      });
    }}>
      <label className="legal-field">Type de preuve
        <select value={kind} onChange={event => setKind(event.target.value)}>
          <option value="consent">Consentement</option><option value="acceptance">Acceptation de conditions</option>
        </select>
      </label>
      <label className="legal-field">Identifiant de la preuve
        <input value={id} onChange={event => setId(event.target.value)} required pattern="[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}" />
      </label>
      <button type="submit" className="legal-button legal-button--primary" disabled={busy}>Rechercher la preuve</button>
    </form>
    {loaded && <section className="legal-panel">
      <h2>Preuve enregistrée</h2>
      <pre>{JSON.stringify(loaded.data, null, 2)}</pre>
      <button type="button" className="legal-button" disabled={busy} onClick={() => {
        if (window.confirm('Purger cette preuve ?')) void run(async () => {
          await api('proofs/purge', 'POST', { kind: loaded.kind, id: loaded.id }); setLoaded(null);
        }, 'Preuve purgée.');
      }}>Purger la preuve</button>
    </section>}
    <section className="legal-panel">
      <h2>Journal d’activité</h2>
      <button type="button" className="legal-button" disabled={busy}
        onClick={() => void run(async () => setAudit(await api<Audit[]>('audit')))}>
        {audit ? 'Actualiser le journal' : 'Afficher le journal'}
      </button>
      {audit && (!audit.length ? <p>Aucune action enregistrée.</p> : <div className="legal-table-wrap">
        <table className="legal-table">
          <thead><tr><th scope="col">Action</th><th scope="col">Référence</th><th scope="col">Acteur</th><th scope="col">Date</th></tr></thead>
          <tbody>{audit.map(event => <tr key={event.seq}>
            <td>{event.action}</td><td>{event.ref}</td><td>{event.actor}</td><td>{event.recorded_at}</td>
          </tr>)}</tbody>
        </table>
      </div>)}
    </section>
  </>;
}
