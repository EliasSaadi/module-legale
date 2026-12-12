import { useEffect, useState } from 'react';
import { api, enc, type DocumentSummary, type Run, type VersionData, type VersionSummary } from './admin-api';

interface Edit {
  document: DocumentSummary;
  id?: string;
  status: VersionSummary['status'];
  value: VersionData;
}

const statuses = { draft: 'Brouillon', published: 'Publiée', archived: 'Archivée' };
const conditions = {
  commerce: 'Commerce activé',
  consumerFacing: 'Vente aux consommateurs',
  nonEssentialCookies: 'Traceurs facultatifs déclarés',
  essentialCookiesOnly: 'Traceurs facultatifs absents',
};

function newSection(id: string, locale: string, name = ''): VersionData['sections'][number] {
  return { id, title: { [locale]: name }, blocks: [{ kind: 'markdown', text: { [locale]: '' } }] };
}

function nextVersion(document: DocumentSummary): string {
  const recent = document.versions[0]?.version ?? '1.0';
  if (!document.versions.length) return '1.0';
  const base = recent.split('.');
  let number = BigInt(base.pop() ?? '0') + 1n;
  const taken = new Set(document.versions.map(row => row.version));
  while (taken.has([...base, String(number)].join('.'))) number += 1n;
  return [...base, String(number)].join('.');
}

function DocumentPreview({ documentKey, language, value }: { documentKey: string; language: string; value: VersionData }) {
  const [result, setResult] = useState<{ html: string } | { error: string } | null>(null);

  useEffect(() => {
    const controller = new AbortController();
    const url = 'documents/' + enc(documentKey) + '/preview?lang=' + enc(language);
    setResult(null);
    void api<{ html: string }>(url, 'POST', value, controller.signal).then(preview => {
      if (!controller.signal.aborted) setResult(preview);
    }).catch(error => {
      if (!controller.signal.aborted) {
        setResult({ error: error instanceof Error ? error.message : 'L’aperçu est indisponible.' });
      }
    });
    return () => controller.abort();
  }, [documentKey, language, value]);

  return <section className="legal-document-preview" aria-labelledby="legal-document-preview-heading">
    <h3 id="legal-document-preview-heading">Aperçu public</h3>
    <div className="legal-panel" aria-busy={result === null}>
      {result === null ? <p role="status">Chargement de l’aperçu…</p>
        : 'error' in result ? <p role="alert">{result.error}</p>
        : <div dangerouslySetInnerHTML={{ __html: result.html }} />}
    </div>
  </section>;
}

export function DocumentsPanel({ documents, locale, run, refresh, busy }: {
  documents: DocumentSummary[]; locale: string; run: Run; refresh: () => Promise<void>; busy: boolean;
}) {
  const [editor, setEditor] = useState<Edit | null>(null);
  const [language, setLanguage] = useState(locale);
  const [extraLocale, setExtraLocale] = useState('');
  const [previewVisible, setPreviewVisible] = useState(false);

  async function open(document: DocumentSummary, id?: string) {
    const source = id ?? document.published_id;
    const row = source ? await api<{ status: Edit['status']; body: VersionData }>(
      'documents/' + enc(document.key) + '/versions/' + enc(source),
    ) : null;
    const value = row?.body ?? {
      version: nextVersion(document),
      title: { [locale]: document.label },
      intro: { [locale]: '' },
      sections: [newSection('contenu', locale, document.label)],
    };
    if (!id) value.version = nextVersion(document);
    setLanguage(locale);
    setExtraLocale('');
    setPreviewVisible(false);
    setEditor({ document, id, status: id && row ? row.status : 'draft', value });
  }

  function edit(update: (value: VersionData) => void) {
    setEditor(current => {
      if (!current) return current;
      const value = structuredClone(current.value);
      update(value);
      return { ...current, value };
    });
  }

  async function save(publish = false) {
    if (!editor) return;
    const prefix = 'documents/' + enc(editor.document.key) + '/versions';
    const result = editor.id
      ? await api<{ id: string }>(prefix + '/' + enc(editor.id), 'PUT', editor.value)
      : await api<{ id: string }>(prefix, 'POST', editor.value);
    const saved = { ...editor, id: result.id };
    setEditor(saved);
    if (publish) {
      await api(prefix + '/' + enc(result.id) + '/publish', 'POST');
      setEditor({ ...saved, status: 'published' });
    }
    await refresh();
  }

  function changeSection(from: number, to: number) {
    edit(value => {
      const [moved] = value.sections.splice(from, 1);
      value.sections.splice(to, 0, moved);
    });
  }

  const languages = editor ? [...new Set([locale, ...Object.keys(editor.value.title), ...Object.keys(editor.value.intro)])] : [];
  return <>
    <header className="legal-page-heading">
      <h1>Documents légaux</h1>
      <p>Rédige, publie et consulte les versions de chaque document.</p>
    </header>
    <div className="legal-grid">
      {documents.map(document => <article className="legal-panel" key={document.key}>
        <h2>{document.label}</h2>
        <p>{Number(document.active) === 1 ? 'Visible sur les pages publiques' : 'Masqué au public'}</p>
        <div className="legal-actions">
          <button type="button" className="legal-button legal-button--primary" disabled={busy}
            onClick={() => void run(() => open(document))}>Créer un brouillon</button>
          {document.published_id && <button type="button" className="legal-button" disabled={busy} onClick={() => void run(async () => {
            await api('documents/' + enc(document.key), 'PATCH', { active: Number(document.active) !== 1 });
            await refresh();
          }, 'Visibilité mise à jour.')}>{Number(document.active) === 1 ? 'Masquer' : 'Rendre visible'}</button>}
        </div>
        {Number(document.active) === 1 && <p><a href={'/pages/' + enc(document.key)}>Voir la page publique</a></p>}
        {document.versions.length > 0 && <ul className="legal-link-list">
          {document.versions.map(version => <li key={version.id}>
            <button type="button" className="legal-button" disabled={busy} onClick={() => void run(() => open(document, version.id))}>
              {version.version} · {statuses[version.status]}
            </button>
          </li>)}
        </ul>}
      </article>)}
    </div>

    {editor && <section className="legal-panel">
      <header className="legal-page-heading">
        <h2>{editor.status === 'draft' ? 'Rédaction du document' : 'Consultation de la version'}</h2>
        <p>{editor.document.label} · {statuses[editor.status]}</p>
      </header>
      <form className="legal-form" aria-label="Éditeur de document" onSubmit={event => {
        event.preventDefault();
        void run(() => save(), 'Brouillon enregistré.');
      }}>
        <div className="legal-actions">
          <label className="legal-field">Langue du texte
            <select value={language} onChange={event => setLanguage(event.target.value)}>
              {languages.map(entry => <option key={entry} value={entry}>{entry}</option>)}
            </select>
          </label>
          {!previewVisible && editor.status === 'draft' && <>
            <label className="legal-field">Nouvelle langue
              <input value={extraLocale} onChange={event => setExtraLocale(event.target.value)} placeholder="en" />
            </label>
            <button type="button" className="legal-button" disabled={!/^[a-z]{2,3}(?:-[a-zA-Z0-9]{2,8}){0,6}$/.test(extraLocale)}
              onClick={() => {
                edit(value => { value.title[extraLocale] ??= ''; value.intro[extraLocale] ??= ''; });
                setLanguage(extraLocale);
                setExtraLocale('');
              }}>Ajouter la langue</button>
          </>}
        </div>
        <div className="legal-editor-views" role="group" aria-label="Vue de l’éditeur">
          <button type="button" className={'legal-button' + (!previewVisible ? ' legal-button--primary' : '')}
            aria-pressed={!previewVisible} onClick={() => setPreviewVisible(false)}>Source</button>
          <button type="button" className={'legal-button' + (previewVisible ? ' legal-button--primary' : '')}
            aria-pressed={previewVisible} onClick={() => setPreviewVisible(true)}>Aperçu</button>
        </div>
        <fieldset hidden={previewVisible} disabled={busy || editor.status !== 'draft' || previewVisible}>
          <legend>Version et contenu</legend>
          <label className="legal-field">Numéro de version
            <input value={editor.value.version} onChange={event => edit(value => { value.version = event.target.value; })} required maxLength={32} />
          </label>
          <label className="legal-field">Titre
            <input value={editor.value.title[language] ?? ''} onChange={event => edit(value => { value.title[language] = event.target.value; })} />
          </label>
          <label className="legal-field">Introduction
            <textarea rows={3} value={editor.value.intro[language] ?? ''} onChange={event => edit(value => { value.intro[language] = event.target.value; })} />
          </label>
          {editor.value.sections.map((section, index) => <fieldset key={index}>
            <legend>Section {index + 1}</legend>
            <label className="legal-field">Identifiant de section
              <input value={section.id} onChange={event => edit(value => { value.sections[index].id = event.target.value; })} required />
            </label>
            <label className="legal-field">Titre
              <input value={section.title[language] ?? ''} onChange={event => edit(value => { value.sections[index].title[language] = event.target.value; })} />
            </label>
            <label className="legal-field">Condition de visibilité
              <select value={section.requires ?? ''} onChange={event => edit(value => {
                if (event.target.value) value.sections[index].requires = event.target.value;
                else delete value.sections[index].requires;
              })}>
                <option value="">Toujours</option>
                {Object.entries(conditions).map(([id, label]) => <option key={id} value={id}>{label}</option>)}
              </select>
            </label>
            {section.blocks.map((block, blockIndex) => <fieldset key={blockIndex}>
              <legend>Bloc {blockIndex + 1}</legend>
              <label className="legal-field">Type de bloc
                <select value={block.kind} onChange={event => edit(value => {
                  value.sections[index].blocks[blockIndex].kind = event.target.value === 'draft' ? 'draft' : 'markdown';
                })}>
                  <option value="markdown">Texte public</option><option value="draft">Note interne</option>
                </select>
              </label>
              <label className="legal-field">Texte (Markdown)
                <textarea rows={5} value={block.text[language] ?? ''} onChange={event => edit(value => {
                  value.sections[index].blocks[blockIndex].text[language] = event.target.value;
                })} />
              </label>
              <button type="button" className="legal-button" onClick={() => edit(value => { value.sections[index].blocks.splice(blockIndex, 1); })}>
                Retirer le bloc
              </button>
            </fieldset>)}
            <div className="legal-actions">
              <button type="button" className="legal-button" onClick={() => edit(value => {
                value.sections[index].blocks.push({ kind: 'markdown', text: { [language]: '' } });
              })}>Ajouter un bloc</button>
              <button type="button" className="legal-button" disabled={index === 0} onClick={() => changeSection(index, index - 1)}>Monter</button>
              <button type="button" className="legal-button" disabled={index === editor.value.sections.length - 1} onClick={() => changeSection(index, index + 1)}>Descendre</button>
              <button type="button" className="legal-button" onClick={() => edit(value => { value.sections.splice(index, 1); })}>Retirer la section</button>
            </div>
          </fieldset>)}
          <button type="button" className="legal-button" onClick={() => edit(value => {
            let number = value.sections.length + 1;
            while (value.sections.some(section => section.id === 'section-' + number)) number++;
            value.sections.push(newSection('section-' + number, language));
          })}>Ajouter une section</button>
        </fieldset>
        {previewVisible && <DocumentPreview documentKey={editor.document.key} language={language} value={editor.value} />}
        <div className="legal-actions">
          {editor.status === 'draft' && <>
            <button type="submit" className="legal-button" disabled={busy}>Enregistrer le brouillon</button>
            <button type="button" className="legal-button legal-button--primary" disabled={busy} onClick={() => {
              if (window.confirm('Publier cette version et archiver la publication précédente ?')) {
                void run(() => save(true), 'Version publiée.');
              }
            }}>Publier la version</button>
            {editor.id && <button type="button" className="legal-button" disabled={busy} onClick={() => {
              if (window.confirm('Supprimer ce brouillon ?')) void run(async () => {
                await api('documents/' + enc(editor.document.key) + '/versions/' + enc(editor.id!), 'DELETE');
                setEditor(null);
                await refresh();
              }, 'Brouillon supprimé.');
            }}>Supprimer le brouillon</button>}
          </>}
          <button type="button" className="legal-button" onClick={() => setEditor(null)}>Fermer l’éditeur</button>
        </div>
      </form>
    </section>}
  </>;
}
