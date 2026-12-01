import { useEffect, useState } from 'react';
import { api, enc, type Labels, type RuleSummary, type Run, type SettingMap, type SiteConfig } from './admin-api';

const labels: Labels = {
  publisher: 'Éditeur', host: 'Hébergeur', privacy: 'Confidentialité', accessibility: 'Accessibilité',
  commerce: 'Commerce', mediator: 'Médiation', kind: 'Type d’éditeur', legal_name: 'Nom ou raison sociale',
  legal_form: 'Forme juridique', capital: 'Capital social', address: 'Adresse', rcs: 'Immatriculation',
  siret: 'SIRET', vat: 'Numéro de TVA', phone: 'Téléphone', email: 'E-mail',
  publication_director: 'Direction de la publication', name: 'Nom', dpo_email: 'Contact RGPD',
  uses_non_essential_cookies: 'Traceurs facultatifs déclarés', level: 'Niveau déclaré',
  audited_at: 'Date de l’audit', enabled: 'Activité commerciale', consumer_facing: 'Vente aux consommateurs',
  url: 'Lien vers le médiateur', cancel_url: 'Lien de résiliation',
};

function updateSetting(settings: SettingMap, path: string[], value: string | boolean): void {
  const parent = path.slice(0, -1).reduce((group, key) => group[key] as SettingMap, settings);
  parent[path[path.length - 1]] = value;
}

function SettingFields({ entries, onChange, path = [] }: {
  entries: SettingMap; onChange: (path: string[], value: string | boolean) => void; path?: string[];
}) {
  return <>{Object.entries(entries).map(([key, value]) => {
    const current = [...path, key];
    if (typeof value === 'object') {
      return <fieldset key={key} className={path.length === 0 ? 'legal-panel' : undefined}>
        <legend>{labels[key] ?? key}</legend>
        <SettingFields entries={value} onChange={onChange} path={current} />
      </fieldset>;
    }
    if (typeof value === 'boolean') {
      return <label className="legal-check" key={key}>
        <input type="checkbox" checked={value} onChange={event => onChange(current, event.target.checked)} />
        {labels[key] ?? key}
      </label>;
    }
    return <label className="legal-field" key={key}>{labels[key] ?? key}
      <input value={value} type={key === 'audited_at' ? 'date' : 'text'} maxLength={1000}
        onChange={event => onChange(current, event.target.value)} />
    </label>;
  })}</>;
}

export function ConfigurationPanel({ config, profileFields, run, refresh, busy }: {
  config: SiteConfig; profileFields: Labels; run: Run; refresh: () => Promise<void>; busy: boolean;
}) {
  const [values, setValues] = useState(config);
  useEffect(() => setValues(config), [config]);
  const edit = (update: (draft: SiteConfig) => void) => setValues(previous => {
    const next = structuredClone(previous);
    update(next);
    return next;
  });

  return <>
    <header className="legal-page-heading">
      <h1>Configuration</h1>
      <p>Identité du site, profil d’activité et finalités des traceurs.</p>
    </header>
    <form className="legal-form" onSubmit={event => {
      event.preventDefault();
      void run(async () => { await api('config', 'PUT', values); await refresh(); }, 'Configuration enregistrée.');
    }}>
      <fieldset disabled={busy}>
        <legend>Langue de publication</legend>
        <label className="legal-field">Langue par défaut
          <input value={values.defaultLocale} required onChange={event => edit(draft => { draft.defaultLocale = event.target.value; })} />
        </label>
      </fieldset>
      <fieldset disabled={busy}>
        <legend>Informations légales</legend>
        <div className="legal-grid">
          <SettingFields entries={values.settings} onChange={(path, value) => edit(draft => updateSetting(draft.settings, path, value))} />
        </div>
      </fieldset>
      <fieldset className="legal-panel" disabled={busy}>
        <legend>Profil légal</legend>
        {Object.entries(profileFields).map(([key, label]) => <label key={key} className="legal-field">{label}
          <select value={values.profile[key] === null ? '' : values.profile[key] ? 'yes' : 'no'}
            onChange={event => edit(draft => { draft.profile[key] = event.target.value === '' ? null : event.target.value === 'yes'; })}>
            <option value="">À qualifier</option><option value="yes">Oui</option><option value="no">Non</option>
          </select>
        </label>)}
      </fieldset>
      <fieldset className="legal-panel" disabled={busy}>
        <legend>Consentement</legend>
        <label className="legal-field">Durée de mémorisation en jours
          <input type="number" min={1} max={365} value={values.rememberDays} required
            onChange={event => edit(draft => { draft.rememberDays = event.target.valueAsNumber; })} />
        </label>
        {values.categories.map((category, index) => <fieldset key={index}>
          <legend>Finalité {index + 1}</legend>
          <label className="legal-field">Identifiant de finalité
            <input value={category.id} required pattern="[a-z][a-z0-9-]{0,31}"
              onChange={event => edit(draft => { draft.categories[index].id = event.target.value; })} />
          </label>
          <label className="legal-field">Libellé
            <input value={category.label} required maxLength={100}
              onChange={event => edit(draft => { draft.categories[index].label = event.target.value; })} />
          </label>
          <label className="legal-field">Finalité
            <textarea value={category.purpose} required maxLength={500}
              onChange={event => edit(draft => { draft.categories[index].purpose = event.target.value; })} />
          </label>
          {category.vendors.map((vendor, vendorIndex) => <fieldset key={vendorIndex}>
            <legend>Prestataire {vendorIndex + 1}</legend>
            <label className="legal-field">Nom du prestataire
              <input value={vendor.name} required maxLength={100}
                onChange={event => edit(draft => { draft.categories[index].vendors[vendorIndex].name = event.target.value; })} />
            </label>
            <label className="legal-field">URL de confidentialité
              <input type="url" value={vendor.url} required
                onChange={event => edit(draft => { draft.categories[index].vendors[vendorIndex].url = event.target.value; })} />
            </label>
            <button type="button" className="legal-button" onClick={() => edit(draft => {
              draft.categories[index].vendors.splice(vendorIndex, 1);
            })}>Retirer le prestataire</button>
          </fieldset>)}
          <div className="legal-actions">
            <button type="button" className="legal-button" onClick={() => edit(draft => {
              draft.categories[index].vendors.push({ name: '', url: '' });
            })}>Ajouter un prestataire</button>
            <button type="button" className="legal-button" onClick={() => edit(draft => {
              draft.categories.splice(index, 1);
            })}>Retirer la finalité</button>
          </div>
        </fieldset>)}
        <button type="button" className="legal-button" disabled={values.categories.length >= 12} onClick={() => edit(draft => {
          draft.categories.push({ id: '', label: '', purpose: '', vendors: [] });
        })}>Ajouter une finalité</button>
      </fieldset>
      <button type="submit" className="legal-button legal-button--primary" disabled={busy}>Enregistrer la configuration</button>
    </form>
  </>;
}

const applicabilityLabels = { applies: 'Applicable', review: 'À qualifier', excluded: 'Hors périmètre' };
const progressLabels: Labels = { planned: 'À planifier', in_progress: 'En cours', documented: 'Documentée' };

function RuleCard({ rule, run, refresh, busy }: {
  rule: RuleSummary; run: Run; refresh: () => Promise<void>; busy: boolean;
}) {
  const [status, setStatus] = useState(rule.evidence?.status ?? 'planned');
  const [reference, setReference] = useState(rule.evidence?.reference ?? '');
  return <article className="legal-panel">
    <h2>{rule.title}</h2>
    <p>{applicabilityLabels[rule.applicability]} · {rule.scope}{rule.effective ? ' · ' + rule.effective : ''}</p>
    <p>{rule.action}</p>
    <p><a href={rule.source}>Source officielle</a></p>
    <form className="legal-form" onSubmit={event => {
      event.preventDefault();
      void run(async () => { await api('rules/' + enc(rule.id), 'PUT', { status, reference }); await refresh(); }, 'Suivi enregistré.');
    }}>
      <label className="legal-field">État du suivi
        <select value={status} onChange={event => setStatus(event.target.value)}>
          {Object.entries(progressLabels).map(([value, name]) => <option key={value} value={value}>{name}</option>)}
        </select>
      </label>
      <label className="legal-field">Référence de la preuve
        <input maxLength={2000} value={reference} required={status === 'documented'} onChange={event => setReference(event.target.value)} />
      </label>
      <button type="submit" className="legal-button" disabled={busy}>Enregistrer le suivi</button>
    </form>
  </article>;
}

export function RulesPanel({ rules, run, refresh, busy }: {
  rules: RuleSummary[]; run: Run; refresh: () => Promise<void>; busy: boolean;
}) {
  const [filter, setFilter] = useState('all');
  const visible = rules.filter(rule => filter === 'all' || rule.applicability === filter);
  return <>
    <header className="legal-page-heading">
      <h1>Obligations</h1>
      <p>Le catalogue qualifie les obligations à partir du profil légal.</p>
    </header>
    <label className="legal-field">Périmètre
      <select value={filter} onChange={event => setFilter(event.target.value)}>
        <option value="all">Toutes les obligations</option>
        {Object.entries(applicabilityLabels).map(([state, name]) => <option key={state} value={state}>{name}</option>)}
      </select>
    </label>
    {!visible.length && <p>Aucune obligation dans ce périmètre.</p>}
    <div className="legal-grid">
      {visible.map(rule => <RuleCard key={rule.id} rule={rule} run={run} refresh={refresh} busy={busy} />)}
    </div>
  </>;
}
