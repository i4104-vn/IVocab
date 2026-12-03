import { api } from './api-client.js';
import { initLogout, initTheme, initUserMenu, setAccountView, showFailure } from './app-shell.js';
import { requireLogin } from './ui.js';

const privatePages = new Set(['dashboard', 'browse', 'library', 'package-form', 'words', 'session']);

function safeNextPath() {
  const next = new URLSearchParams(location.search).get('next') || '/';
  return next.startsWith('/') && !next.startsWith('//') && !next.includes('\\') ? next : '/';
}

async function initializePage(account) {
  const body = document.body;
  const page = body.dataset.page || 'dashboard';
  const { default: Page } = await import(`../pages/${page}.page.js`);
  const instance = new Page({
    account,
    packageId: body.dataset.packageId || '',
    pageMode: body.dataset.mode || '',
    onAccountChange: setAccountView
  });
  return instance.init();
}

export async function boot() {
  initTheme();
  initUserMenu();
  initLogout();
  const page = document.body.dataset.page || 'dashboard';

  try {
    const response = await api('GET', '/auth/me');
    const account = response.data?.user || null;
    setAccountView(account);
    if (page === 'login' || page === 'signup') {
      location.replace(safeNextPath());
      return;
    }
    await initializePage(account);
  } catch (xhr) {
    setAccountView(null);
    if (privatePages.has(page) && xhr.status === 401) {
      requireLogin();
      return;
    }
    if (privatePages.has(page)) {
      showFailure(xhr, 'Không kiểm tra được phiên đăng nhập.');
      return;
    }
    await initializePage(null);
  }
}
