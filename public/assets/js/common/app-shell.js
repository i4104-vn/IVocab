import { api } from './api-client.js';
import { showToast } from './ui.js';

export function setAccountView(account) {
  const name = account?.name || '';
  document.querySelectorAll('[data-avatar]').forEach((node) => {
    node.textContent = name.trim().split(/\s+/).slice(0, 2).map((part) => part[0] || '').join('').toLocaleUpperCase('vi-VN') || 'IV';
    node.setAttribute('aria-label', name ? `Tài khoản ${name}, mở menu` : 'Mở menu tài khoản');
  });
  document.querySelectorAll('[data-menu-user-name]').forEach((node) => { node.textContent = name || 'Tài khoản IVocab'; });
  document.querySelectorAll('[data-menu-user-email]').forEach((node) => { node.textContent = account?.email || ''; });
  document.querySelectorAll('[data-user-name], [data-user-name-label]').forEach((node) => { node.textContent = name || 'bạn'; });
  document.querySelectorAll('[data-logout]').forEach((button) => { button.hidden = !account; });
}

export function initTheme() {
  try {
    const saved = localStorage.getItem('ivocab.theme.v1');
    if (saved === 'light' || saved === 'dark') document.documentElement.dataset.theme = saved;
  } catch (_) {
    document.documentElement.dataset.theme = 'light';
  }

  document.querySelectorAll('[data-theme-toggle]').forEach((button) => button.addEventListener('click', () => {
    const current = document.documentElement.dataset.theme || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    button.setAttribute('aria-label', next === 'dark' ? 'Chuyển sang giao diện tối' : 'Chuyển sang giao diện sáng');
    try { localStorage.setItem('ivocab.theme.v1', next); } catch (_) {}
  }));
}

export function initLogout() {
  document.querySelectorAll('[data-logout]').forEach((button) => button.addEventListener('click', () => {
    button.disabled = true;
    api('POST', '/auth/logout').always(() => location.assign('/dang-nhap'));
  }));
}

export function initUserMenu() {
  const menu = document.querySelector('[data-account-menu]');
  const trigger = menu?.querySelector('[data-user-menu-trigger]');
  const panel = menu?.querySelector('[data-user-menu-panel]');
  const logout = menu?.querySelector('[data-logout]');
  if (!menu || !trigger || !panel) return;

  const close = (restoreFocus = false) => {
    panel.hidden = true;
    trigger.setAttribute('aria-expanded', 'false');
    if (restoreFocus) trigger.focus();
  };
  const open = () => {
    panel.hidden = false;
    trigger.setAttribute('aria-expanded', 'true');
    logout?.focus();
  };

  trigger.addEventListener('click', () => panel.hidden ? open() : close());
  trigger.addEventListener('keydown', (event) => {
    if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
    event.preventDefault();
    open();
  });
  document.addEventListener('pointerdown', (event) => { if (!menu.contains(event.target)) close(); });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !panel.hidden) close(true); });
}

export function showFailure(xhr, fallback) {
  showToast(xhr?.responseJSON?.error?.message || fallback || 'Đã xảy ra lỗi. Vui lòng thử lại.');
}
