let token: string | null = null;

export async function beginSession(): Promise<void> {
  const session = await api<{ csrf: string }>('session');
  token = session.csrf;
}

export async function api<T = unknown>(path: string, method = 'GET', body?: unknown, signal?: AbortSignal): Promise<T> {
  const headers = new Headers({ Accept: 'application/json' });
  if (method !== 'GET' && token) headers.set('X-Legal-CSRF', token);
  if (body !== undefined) headers.set('Content-Type', 'application/json');

  const response = await fetch('/v1/admin/' + path, {
    method, headers, credentials: 'same-origin', signal,
    body: body === undefined ? undefined : JSON.stringify(body),
  });
  const result = await response.json().catch(() => null);
  if (response.status === 401) {
    window.location.assign('/admin/login');
    throw new Error('Reconnecte-toi pour continuer.');
  }
  if (!response.ok) throw new Error(result?.error ?? 'Action impossible (' + response.status + ').');
  return result as T;
}

export type Run = (action: () => Promise<void>, success?: string) => Promise<void>;
export type Labels = Record<string, string>;
export type SettingMap = { [name: string]: SettingMap | string | boolean };

export interface SiteConfig {
  settings: SettingMap;
  categories: { id: string; label: string; purpose: string; vendors: { name: string; url: string }[] }[];
  profile: Record<string, boolean | null>;
  rememberDays: number;
  defaultLocale: string;
}

export interface VersionSummary {
  id: string;
  version: string;
  status: 'draft' | 'published' | 'archived';
  published_at: string | null;
}

type Localized = Record<string, string>;
export interface VersionData {
  version: string;
  title: Localized;
  intro: Localized;
  sections: {
    id: string;
    title: Localized;
    requires?: string;
    position?: number;
    blocks: { kind: 'markdown' | 'draft'; text: Localized }[];
  }[];
}

export interface DocumentSummary {
  key: string;
  label: string;
  active: number;
  published_id: string | null;
  versions: VersionSummary[];
}

export interface RuleSummary {
  id: string;
  title: string;
  scope: string;
  owner: string;
  action: string;
  source: string;
  effective?: string;
  applicability: 'applies' | 'review' | 'excluded';
  upcoming: boolean;
  evidence?: { status: string; reference: string } | null;
}

export interface RequestSummary {
  id: string;
  status: 'received' | 'reviewed' | 'resolved' | 'refused';
  type: string;
  received_at: string;
  due_at: string | null;
}

export interface AdminState {
  config: SiteConfig;
  connectorEnabled: boolean;
  profileFields: Labels;
  sellerChecks: Labels;
  rules: RuleSummary[];
  documents: DocumentSummary[];
  requests: RequestSummary[];
}

export const enc = (value: string) => encodeURIComponent(value);
