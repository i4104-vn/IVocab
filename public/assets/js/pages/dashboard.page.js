import { BasePage } from '../common/base-page.js';

export default class DashboardPage extends BasePage {
  init() {
    const {
      $one, $all, api, messageFrom, showToast, number,
      packagePath, setAccount, requireLogin,
      formatMonth, renderCalendar, account
    } = this;
    const monthStart = new Date();
    monthStart.setDate(1);
    monthStart.setHours(0, 0, 0, 0);
    let shownMonth = new Date(monthStart);
    let pendingRequest = null;

    const load = () => {
      const month = formatMonth(shownMonth);
      if (pendingRequest?.readyState !== 4) pendingRequest?.abort();
      pendingRequest = api('GET', '/dashboard?month=' + encodeURIComponent(month));
      pendingRequest.done((response) => {
        const data = response.data || {};
        const stats = data.stats || {};
        const packages = Array.isArray(data.packages) ? data.packages : [];
        setAccount(data.user || account);
        const statValues = {
          streak: `${number(stats.streak)} ngày`,
          learned: number(stats.learned_count).toLocaleString('vi-VN'),
          today: number(stats.learned_today),
          best: number(stats.best_streak)
        };
        Object.entries(statValues).forEach(([key, value]) => {
          $all(`[data-stat="${key}"]`).forEach((node) => { node.textContent = value; });
        });
        $all('[data-streak-chip]').forEach((node) => { node.textContent = `${number(stats.streak)} ngày liên tiếp`; });
        const summary = $one('[data-dashboard-summary]');
        if (summary) summary.textContent = `Bạn có ${packages.length} bộ từ sẵn sàng để tiếp tục học.`;
        this.renderDashboardPackages(packages);
        const first = packages[0];
        if (first) $one('#continue-link')?.setAttribute('href', packagePath(first.id));
        renderCalendar(data.calendar, shownMonth, monthStart);
      }).fail((xhr, status) => {
        if (status === 'abort') return;
        if (xhr.status === 401) { requireLogin(); return; }
        $all('[data-stat]').forEach((node) => { node.textContent = '—'; });
        $all('[data-streak-chip]').forEach((node) => { node.textContent = '—'; });
        const summary = $one('[data-dashboard-summary]');
        if (summary) summary.textContent = 'Không tải được tổng quan học tập.';
        const list = $one('[data-dashboard-list]');
        if (list) list.innerHTML = '<tr><td colspan="3" class="empty-state">Không tải được danh sách bộ từ.</td></tr>';
        showToast(messageFrom(xhr, 'Không tải được tổng quan học tập.'));
      });
    };

    $one('[data-calendar-prev]')?.addEventListener('click', () => {
      shownMonth = new Date(shownMonth.getFullYear(), shownMonth.getMonth() - 1, 1);
      load();
    });
    $one('[data-calendar-next]')?.addEventListener('click', () => {
      const next = new Date(shownMonth.getFullYear(), shownMonth.getMonth() + 1, 1);
      if (next <= monthStart) { shownMonth = next; load(); }
    });
    load();
  }

  renderDashboardPackages(packages) {
    const { $one, $all, escapeHtml, normalizePackage, packagePath, progressOf, navigateTo } = this;
    const list = $one('[data-dashboard-list]');
    if (!list) return;
    if (!packages.length) {
      list.innerHTML = '<tr><td colspan="3" class="empty-state">Bạn chưa có bộ từ nào. Hãy khám phá cộng đồng hoặc tạo bộ từ đầu tiên.</td></tr>';
      return;
    }
    list.innerHTML = packages.slice(0, 3).map((item) => {
      const pack = normalizePackage(item);
      const progress = progressOf(pack);
      return `<tr class="dashboard-package-row" data-dashboard-package-row data-href="${packagePath(pack.id)}" tabindex="0" role="link" aria-label="Mở bộ từ ${escapeHtml(pack.title)}">
        <td><div class="dashboard-package"><div class="dashboard-package-copy"><strong>${escapeHtml(pack.title)}</strong><div class="dashboard-package-progress"><progress class="dashboard-progress-track" aria-label="Tiến độ ${escapeHtml(pack.title)}" value="${progress}" max="100">${progress}%</progress><span class="progress-label">${progress}%</span></div></div></div></td>
        <td><span class="category-tag">${escapeHtml(pack.category)}</span></td>
        <td class="dashboard-word-count">${pack.wordCount.toLocaleString('vi-VN')} từ</td>
      </tr>`;
    }).join('');
    $all('[data-dashboard-package-row]', list).forEach((row) => {
      const openPackage = () => navigateTo(row.dataset.href);
      row.addEventListener('click', (event) => {
        if (event.target.closest('a,button,input,select,textarea')) return;
        openPackage();
      });
      row.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        openPackage();
      });
    });
  }
}
