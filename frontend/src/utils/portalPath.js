import { useLocation } from 'react-router-dom';

/**
 * Resolve route prefix based on the active portal (`/admin` or `/teacher`).
 */
export function resolvePortalPrefix(pathname) {
  return String(pathname || '').startsWith('/admin') ? '/admin' : '/teacher';
}

/**
 * Return `/admin` when accessed inside AdminPortal, otherwise `/teacher`.
 */
export function usePortalPrefix() {
  const { pathname } = useLocation();
  return resolvePortalPrefix(pathname);
}
