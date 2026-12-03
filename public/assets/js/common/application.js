import { api } from './api-client.js';
import { initLogout, initTheme, initUserMenu, setAccountView, showFailure } from './app-shell.js';
import { initPageLoading, navigateTo } from './page-loading.js';
import { requireLogin } from './ui.js';

const privatePages = new Set(['dashboard', 'browse', 'library', 'package-form', 'words', 'session']);
let accountState = null;

function safeNextPath() {
  const next = new URLSearchParams(location.search).get('next') || '/';
  return next.startsWith('/') && !next.startsWith('//') && !next.includes('\\') ? next : '/';
}

function updateAccount(account) {
  accountState = account || null;
  setAccountView(accountState);
}

async function initializePage() {
  const body = document.body;
  const page = body.dataset.page || 'dashboard';
  const { default: Page } = await import(`../pages/${page}.page.js`);
  const instance = new Page({
    account: accountState,
    packageId: body.dataset.packageId || '',
    pageMode: body.dataset.mode || '',
    onAccountChange: updateAccount
  });
  return instance.init();
}

export async function boot() {
  initTheme();
  initUserMenu();
  initLogout(() => updateAccount(null));
  initPageLoading(async () => {
    const page = document.body.dataset.page || 'dashboard';
    if (page === 'login' || page === 'signup') updateAccount(null);
    else setAccountView(accountState);
    await initializePage();
  });
  const page = document.body.dataset.page || 'dashboard';

  try {
    const response = await api('GET', '/auth/me');
    updateAccount(response.data?.user || null);
    if (page === 'login' || page === 'signup') {
      await navigateTo(safeNextPath(), { replace: true });
      return;
    }
    await initializePage();
  } catch (xhr) {
    updateAccount(null);
    if (privatePages.has(page) && xhr.status === 401) {
      requireLogin();
      return;
    }
    if (privatePages.has(page)) {
      showFailure(xhr, 'Không kiểm tra được phiên đăng nhập.');
      return;
    }
    await initializePage();
  }
}
