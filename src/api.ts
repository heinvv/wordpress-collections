import { __ } from '@wordpress/i18n';

interface AppConfig {
  root: string;
  api: string;
  nonce: string;
  nonceUrl: string;
  signOutUrl: string;
  editorCss: string;
  /** The plugin version. Before 1.0 the sidebar shows a Beta tag. */
  version?: string;
  /** HTML for each slot, added in PHP with wpcollections_add_to_slot(). */
  slots?: Record<string, string[]>;
}

declare global {
  interface Window {
    collectionsDashboard: AppConfig;
  }
}

export const config = window.collectionsDashboard;

export class ApiError extends Error {
  constructor(
    message: string,
    readonly code: string,
    readonly fields: Record<string, string> = {},
  ) {
    super(message);
  }
}

// Pages without the app, such as the sign-in page, load this module in a shared chunk but have no config.
let nonce = config?.nonce ?? '';

const refreshNonce = async (): Promise<boolean> => {
  const response = await fetch(config.nonceUrl, { credentials: 'same-origin' });
  const freshNonce = response.ok ? (await response.text()).trim() : '';
  if (!/^[a-z0-9]{8,}$/i.test(freshNonce)) {
    return false;
  }
  nonce = freshNonce;
  return true;
};

const buildUrl = (path: string): string => {
  const [route, query] = path.split('?');
  const separator = config.api.includes('?') ? '&' : '?';
  return `${config.api}${route}${query ? separator + query : ''}`;
};

export const request = async <Result>(method: string, path: string, body?: unknown, isRetry = false): Promise<Result> => {
  const isUpload = body instanceof FormData;
  let response: Response;
  try {
    response = await fetch(buildUrl(path), {
      method,
      credentials: 'same-origin',
      headers: { 'X-WP-Nonce': nonce, ...(body && !isUpload ? { 'Content-Type': 'application/json' } : {}) },
      body: isUpload ? body : body ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new ApiError(__('No connection to the website. Check your internet and try again.', 'collections-dashboard'), 'offline');
  }
  const answer = await response.json().catch(() => null);
  if (response.ok && answer !== null) {
    return answer as Result;
  }
  if (answer?.code === 'rest_cookie_invalid_nonce' && !isRetry && (await refreshNonce())) {
    return request<Result>(method, path, body, true);
  }
  if (response.status === 401 || answer?.code === 'rest_cookie_invalid_nonce') {
    throw new ApiError(__('You are signed out. Open a new tab, sign in there, and come back to save.', 'collections-dashboard'), 'signed-out');
  }
  throw new ApiError(answer?.message ?? __('The website gave no usable answer. Try again.', 'collections-dashboard'), answer?.code ?? 'unknown', answer?.data?.fields ?? {});
};
