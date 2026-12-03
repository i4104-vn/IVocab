import { api } from './api-client.js';
import { navigateTo } from './page-loading.js';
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
  const applyTheme = (theme) => {
    document.documentElement.dataset.theme = theme;
    const color = document.querySelector('meta[name="theme-color"]');
    if (color) color.content = theme === 'dark' ? '#10111a' : '#f4f5fa';
  };

  try {
    const saved = localStorage.getItem('ivocab.theme.v1');
    applyTheme(saved === 'dark' || saved === 'light'
      ? saved
      : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));
  } catch (_) {
    applyTheme('light');
  }

  document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-theme-toggle]');
    if (!button) return;
    const current = document.documentElement.dataset.theme || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    const next = current === 'dark' ? 'light' : 'dark';
    applyTheme(next);
    button.setAttribute('aria-label', next === 'dark' ? 'Chuyển sang giao diện tối' : 'Chuyển sang giao diện sáng');
    try { localStorage.setItem('ivocab.theme.v1', next); } catch (_) {}
  });
}

export function initLogout(onLogout = () => {}) {
  document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-logout]');
    if (!button) return;
    event.preventDefault();
    button.disabled = true;
    api('POST', '/auth/logout').always(() => {
      onLogout();
      navigateTo('/dang-nhap', { replace: true });
    });
  });
}

export function initUserMenu() {
  const close = (menu, restoreFocus = false) => {
    const trigger = menu.querySelector('[data-user-menu-trigger]');
    const panel = menu.querySelector('[data-user-menu-panel]');
    if (!trigger || !panel) return;
    panel.hidden = true;
    trigger.setAttribute('aria-expanded', 'false');
    if (restoreFocus) trigger.focus();
  };

  const open = (menu) => {
    const trigger = menu.querySelector('[data-user-menu-trigger]');
    const panel = menu.querySelector('[data-user-menu-panel]');
    if (!trigger || !panel) return;
    panel.hidden = false;
    trigger.setAttribute('aria-expanded', 'true');
    menu.querySelector('[data-logout]')?.focus();
  };

  document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-user-menu-trigger]');
    if (!trigger) return;
    const menu = trigger.closest('[data-account-menu]');
    const panel = menu?.querySelector('[data-user-menu-panel]');
    if (!menu || !panel) return;
    if (panel.hidden) open(menu);
    else close(menu);
  });
  document.addEventListener('keydown', (event) => {
    const trigger = event.target.closest('[data-user-menu-trigger]');
    if (trigger && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
      event.preventDefault();
      const menu = trigger.closest('[data-account-menu]');
      if (menu) open(menu);
      return;
    }
    if (event.key === 'Escape') {
      document.querySelectorAll('[data-account-menu]').forEach((menu) => {
        if (!menu.querySelector('[data-user-menu-panel]')?.hidden) close(menu, true);
      });
    }
  });
  document.addEventListener('pointerdown', (event) => {
    document.querySelectorAll('[data-account-menu]').forEach((menu) => {
      if (!menu.contains(event.target) && !menu.querySelector('[data-user-menu-panel]')?.hidden) close(menu);
    });
  });
}

export function showFailure(xhr, fallback) {
  showToast(xhr?.responseJSON?.error?.message || fallback || 'Đã xảy ra lỗi. Vui lòng thử lại.');
}
