import { BasePage } from '../common/base-page.js';

export default class BrowsePage extends BasePage {
  init() {
    const {
      $one, $all, api, messageFrom, showToast, escapeHtml, asBoolean,
      number, normalizePackage, formatDate, requireLogin, account
    } = this;
    const table = $one('[data-public-packages]');
    if (!table) return;
    const search = $one('[data-public-search]');
    const countLabel = $one('[data-package-count]');
    const totalLabel = $one('[data-public-total]');
    const empty = $one('[data-package-empty]');
    const saveButton = $one('[data-save-public-package]');
    const previewButton = $one('[data-open-preview]');
    const dialog = $one('[data-preview-modal]');
    const cache = new Map();
    let items = [];
    let pagination = { total: 0 };
    let selected = null;
    let exploreRequest = null;
    let timer = 0;

    const renderDetail = (pack) => {
      if (!pack) {
        const placeholders = {
          '[data-detail-title]': 'Chưa có bộ từ phù hợp',
          '[data-detail-category]': 'THƯ VIỆN CỘNG ĐỒNG',
          '[data-detail-description]': 'Hãy đổi từ khóa để xem các bộ từ.',
          '[data-detail-count]': '0 từ',
          '[data-detail-level]': '—',
          '[data-detail-author]': '—',
          '[data-detail-updated]': ''
        };
        Object.entries(placeholders).forEach(([selector, value]) => {
          const node = $one(selector);
          if (node) node.textContent = value;
        });
        if (saveButton) { saveButton.disabled = true; saveButton.textContent = 'Lưu bộ từ'; }
        if (previewButton) previewButton.disabled = true;
        return;
      }
      const date = formatDate(pack.updated_at || pack.updated);
      const details = {
        '[data-detail-title]': pack.title,
        '[data-detail-category]': `Cộng đồng · ${pack.category || 'Cá nhân'}`,
        '[data-detail-description]': pack.description || 'Bộ từ được chia sẻ với cộng đồng.',
        '[data-detail-count]': `${number(pack.word_count ?? pack.wordCount).toLocaleString('vi-VN')} từ`,
        '[data-detail-level]': pack.level || 'Mọi trình độ',
        '[data-detail-author]': pack.author || 'Người học IVocab',
        '[data-detail-updated]': date ? `Cập nhật ${date}` : ''
      };
      Object.entries(details).forEach(([selector, value]) => {
        const node = $one(selector);
        if (node) node.textContent = value;
      });
      if (saveButton) {
        const isSaved = asBoolean(pack.is_saved ?? pack.isSaved);
        saveButton.textContent = isSaved ? 'Đã lưu' : 'Lưu bộ từ';
        saveButton.disabled = isSaved;
        saveButton.setAttribute('aria-label', `${isSaved ? 'Bộ từ đã có trong thư viện: ' : 'Lưu bộ từ vào thư viện: '}${pack.title}`);
      }
      if (previewButton) previewButton.disabled = !cache.has(String(pack.id)) || !Array.isArray(pack.words);
    };

    const renderRows = () => {
      table.innerHTML = items.map((item) => {
        const id = String(item.id);
        const selectedRow = selected && String(selected.id) === id;
        return `<tr data-package-id="${escapeHtml(id)}" tabindex="0" aria-selected="${Boolean(selectedRow)}">
          <td><div class="table-package"><span class="package-art" aria-hidden="true">✦</span><span class="table-package-copy"><strong>${escapeHtml(item.title)}</strong><small>${escapeHtml(item.description || '')}</small></span></div></td>
          <td class="table-author">${escapeHtml(item.author || 'Người học IVocab')}</td>
          <td><span class="category-tag">${escapeHtml(item.category || 'Cá nhân')}</span></td>
          <td class="table-muted">${escapeHtml(item.level || 'Mọi trình độ')}</td>
          <td class="table-number">${number(item.word_count ?? item.wordCount).toLocaleString('vi-VN')}</td>
          <td class="table-muted table-updated">${escapeHtml(formatDate(item.updated_at || item.updated))}</td>
        </tr>`;
      }).join('');
      if (countLabel) countLabel.textContent = `Hiển thị ${items.length}/${pagination.total} bộ từ`;
      if (totalLabel) totalLabel.textContent = `${pagination.total} bộ từ công khai`;
      if (empty) empty.hidden = items.length > 0;
    };

    const selectPackage = (item) => {
      if (!item) return;
      selected = item;
      renderRows();
      renderDetail(item);
      const id = String(item.id);
      if (cache.has(id)) {
        selected = cache.get(id);
        renderDetail(selected);
        return;
      }
      if (previewButton) previewButton.disabled = true;
      api('GET', '/explore/' + encodeURIComponent(id)).done((response) => {
        const full = normalizePackage(response.data || {});
        cache.set(id, full);
        if (selected && String(selected.id) === id) {
          selected = full;
          renderDetail(full);
        }
      }).fail((xhr) => {
        if (xhr.status === 401) { requireLogin(); return; }
        showToast(messageFrom(xhr, 'Không tải được thông tin bộ từ.'));
      });
    };

    const load = () => {
      const params = new URLSearchParams({ q: (search?.value || '').trim(), page: '1', limit: '100' });
      if (exploreRequest?.readyState !== 4) exploreRequest?.abort();
      exploreRequest = api('GET', '/explore?' + params.toString());
      exploreRequest.done((response) => {
        const result = response.data || {};
        items = Array.isArray(result.items) ? result.items.map(normalizePackage) : [];
        pagination = result.pagination || { total: items.length };
        const selectedId = selected?.id == null ? null : String(selected.id);
        selected = items.find((item) => item.id === selectedId) || items[0] || null;
        renderRows();
        if (selected) selectPackage(selected);
        else renderDetail(null);
      }).fail((xhr, status) => {
        if (status === 'abort') return;
        if (xhr.status === 401) { requireLogin(); return; }
        items = [];
        pagination = { total: 0 };
        selected = null;
        renderRows();
        renderDetail(null);
        if (empty) { empty.hidden = false; empty.textContent = 'Không tải được bộ từ. Hãy thử lại sau.'; }
        showToast(messageFrom(xhr, 'Không tải được mục Khám phá.'));
      });
    };

    table.addEventListener('click', (event) => {
      const row = event.target.closest('tr[data-package-id]');
      if (row) selectPackage(items.find((item) => String(item.id) === row.dataset.packageId));
    });
    table.addEventListener('keydown', (event) => {
      const row = event.target.closest('tr[data-package-id]');
      if (!row || !['Enter', ' '].includes(event.key)) return;
      event.preventDefault();
      selectPackage(items.find((item) => String(item.id) === row.dataset.packageId));
    });
    search?.addEventListener('input', () => {
      window.clearTimeout(timer);
      timer = window.setTimeout(load, 250);
    });
    saveButton?.addEventListener('click', () => {
      if (!selected) return;
      if (!account) { requireLogin(); return; }
      saveButton.disabled = true;
      api('POST', '/packages/' + encodeURIComponent(selected.id) + '/save').done((response) => {
        const saved = response.data?.package || {};
        selected.is_saved = true;
        if (saved.id) selected = { ...selected, ...saved, is_saved: true };
        cache.set(String(selected.id), selected);
        renderDetail(selected);
        showToast(response.data?.created === false ? 'Bộ từ đã có trong thư viện.' : 'Đã lưu bộ từ vào thư viện.');
      }).fail((xhr) => {
        saveButton.disabled = false;
        if (xhr.status === 401) { requireLogin(); return; }
        showToast(messageFrom(xhr, 'Không lưu được bộ từ.'));
      });
    });
    previewButton?.addEventListener('click', () => {
      if (!selected?.words) return;
      const words = selected.words.slice(0, 100);
      const rows = $one('[data-preview-words]');
      if (rows) rows.innerHTML = words.map((word, index) => `<tr><td>${index + 1}</td><td><strong>${escapeHtml(word.word)}</strong></td><td>${escapeHtml(word.meaning)}</td></tr>`).join('');
      const title = $one('[data-preview-title]');
      const summary = $one('[data-preview-summary]');
      const count = $one('[data-preview-count]');
      if (title) title.textContent = selected.title;
      if (summary) summary.textContent = `Hiển thị ${words.length} từ · Tối đa 100 từ`;
      if (count) count.textContent = `${words.length} từ`;
      if (dialog?.showModal) dialog.showModal();
      else if (dialog) dialog.setAttribute('open', '');
      $one('[data-close-preview]')?.focus();
    });
    $all('[data-close-preview]').forEach((button) => button.addEventListener('click', () => dialog?.close()));
    dialog?.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    load();
  }
}
