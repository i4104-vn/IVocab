import { api, messageFrom } from './api-client.js';
import { navigateTo } from './page-loading.js';
import {
  asBoolean,
  escapeHtml,
  formatDate,
  normalizePackage,
  normalizeWord,
  number,
  packagePath,
  editPath,
  progressOf,
  requireLogin,
  showToast,
  studyPath
} from './ui.js';

export class BasePage {
  constructor({ account = null, onAccountChange = () => {}, packageId = '', pageMode = '' } = {}) {
    this.account = account;
    this.onAccountChange = onAccountChange;
    this.packageId = packageId;
    this.pageMode = pageMode;
  }

  $one = (selector, root = document) => root.querySelector(selector);
  $all = (selector, root = document) => Array.from(root.querySelectorAll(selector));
  api = api;
  messageFrom = messageFrom;
  showToast = showToast;
  escapeHtml = escapeHtml;
  asBoolean = asBoolean;
  number = number;
  normalizeWord = normalizeWord;
  normalizePackage = normalizePackage;
  packagePath = packagePath;
  editPath = editPath;
  studyPath = studyPath;
  progressOf = progressOf;
  formatDate = formatDate;
  requireLogin = requireLogin;
  navigateTo = navigateTo;
  safeNextPath = () => {
    const next = new URLSearchParams(location.search).get('next') || '/';
    return next.startsWith('/') && !next.startsWith('//') && !next.includes('\\') ? next : '/';
  };

  setAccount = (account) => {
    this.account = account || null;
    this.onAccountChange(this.account);
  };

  formatMonth = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;

  renderCalendar = (calendar, shownMonth, currentMonth) => {
    const grid = this.$one('[data-study-calendar]');
    if (!grid) return;
    const label = this.$one('[data-calendar-month]');
    const year = shownMonth.getFullYear();
    const month = shownMonth.getMonth();
    if (label) label.textContent = new Intl.DateTimeFormat('vi-VN', { month: 'long', year: 'numeric' }).format(shownMonth);
    const learnedDays = new Map((calendar || []).map((item) => [String(item.date).slice(0, 10), number(item.learned_count)]));
    const first = new Date(year, month, 1);
    const offset = (first.getDay() + 6) % 7;
    const count = new Date(year, month + 1, 0).getDate();
    const cellCount = Math.ceil((offset + count) / 7) * 7;
    const start = new Date(year, month, 1 - offset);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    grid.innerHTML = Array.from({ length: cellCount }, (_, index) => {
      const date = new Date(start);
      date.setDate(start.getDate() + index);
      const key = [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
      const active = learnedDays.has(key);
      const isToday = date.getTime() === today.getTime();
      const outside = date.getMonth() !== month;
      const labelText = `${date.getDate()} tháng ${date.getMonth() + 1}${active ? ', đã học' : ''}${isToday ? ', hôm nay' : ''}`;
      return `<span class="calendar-day${outside ? ' is-outside' : ''}${active ? ' is-active' : ''}${isToday ? ' is-today' : ''}" role="gridcell" aria-label="${escapeHtml(labelText)}"${isToday ? ' aria-current="date"' : ''}><span>${date.getDate()}</span>${active ? '<i aria-hidden="true">🔥</i>' : '<i class="calendar-empty" aria-hidden="true"></i>'}</span>`;
    }).join('');
    const next = new Date(year, month + 1, 1);
    const nextButton = this.$one('[data-calendar-next]');
    const previousButton = this.$one('[data-calendar-prev]');
    if (previousButton) previousButton.disabled = false;
    if (nextButton) nextButton.disabled = next > currentMonth || next > new Date(today.getFullYear(), today.getMonth(), 1);
  };
}
