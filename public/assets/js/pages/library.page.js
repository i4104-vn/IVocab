import { BasePage } from '../common/base-page.js';

export default class LibraryPage extends BasePage {
  init() {
    const {
      $one, api, messageFrom, showToast, escapeHtml, normalizePackage,
      packagePath, editPath, studyPath, progressOf, requireLogin
    } = this;
    const list = $one('[data-library-list]');
    if (!list) return;
    const count = $one('[data-library-count]');
    api('GET', '/packages').done((response) => {
      const packages = Array.isArray(response.data) ? response.data.map(normalizePackage) : [];
      if (count) count.textContent = `${packages.length} bộ từ`;
      if (!packages.length) {
        list.innerHTML = '<div class="empty-state">Bạn chưa có bộ từ nào. Hãy khám phá thư viện cộng đồng để lưu bộ đầu tiên.</div>';
        return;
      }
      list.innerHTML = packages.map((pack) => {
        const progress = progressOf(pack);
        return `<article class="library-card">
          <div class="library-card-top"><div class="library-card-heading"><div class="library-card-title"><h3>${escapeHtml(pack.title)}</h3><span class="library-card-count" aria-label="${pack.learnedCount} trên ${pack.wordCount} từ đã thuộc">${pack.learnedCount}/${pack.wordCount} từ</span></div><p>${escapeHtml(pack.description || 'Bộ từ vựng cá nhân của bạn.')}</p></div><span class="status-pill">${escapeHtml(pack.category)}</span></div>
          <a class="progress-wrap" href="${packagePath(pack.id)}" aria-label="Xem tiến độ từ đã thuộc trong ${escapeHtml(pack.title)}">
            <progress class="progress-track" aria-label="Tiến độ ${escapeHtml(pack.title)}" value="${progress}" max="100">${progress}%</progress><span class="progress-label">${progress}%</span>
          </a>
          <div class="card-actions"><a class="btn btn-primary" href="${studyPath(pack.id)}">Học</a><a class="btn btn-quiet" href="${editPath(pack.id)}">Sửa bộ từ</a></div>
        </article>`;
      }).join('');
    }).fail((xhr) => {
      if (xhr.status === 401) { requireLogin(); return; }
      if (count) count.textContent = '—';
      list.innerHTML = '<div class="empty-state">Không tải được thư viện của bạn.</div>';
      showToast(messageFrom(xhr, 'Không tải được thư viện của bạn.'));
    });
  }
}
