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
          <div class="library-card-top"><div class="library-card-heading"><h3>${escapeHtml(pack.title)}</h3><p>${escapeHtml(pack.description || 'Bộ từ vựng cá nhân của bạn.')}</p></div><span class="status-pill">${escapeHtml(pack.category)}</span></div>
          <a class="progress-wrap" href="${packagePath(pack.id)}" aria-label="Xem tiến độ từ đã thuộc trong ${escapeHtml(pack.title)}">
            <span class="progress-track" role="progressbar" aria-label="Tiến độ ${escapeHtml(pack.title)}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${progress}"><span class="progress-fill" style="width:${progress}%"></span></span><span class="progress-label">${progress}%</span>
          </a>
          <p class="package-meta">${pack.learnedCount}/${pack.wordCount} từ đã thuộc · Chọn thanh tiến độ để xem danh sách</p>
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
