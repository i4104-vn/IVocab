import { BasePage } from '../common/base-page.js';

export default class WordsPage extends BasePage {
  init() {
    const {
      $one, $all, api, messageFrom, showToast, escapeHtml, normalizePackage,
      normalizeWord, formatDate, requireLogin, studyPath, packageId
    } = this;
    const container = $one('[data-word-list]');
    if (!container || !packageId) return;
    const rows = $one('[data-word-rows]', container);
    const table = $one('[data-word-table]', container);
    const loading = $one('[data-word-loading]', container);
    if (!rows || !table || !loading) return;
    const progressLabel = $one('[data-words-progress]');
    $all('[data-start-package]').forEach((link) => { link.href = studyPath(packageId); });

    api('GET', '/packages/' + encodeURIComponent(packageId)).done((response) => {
      const pack = normalizePackage(response.data || {});
      const words = pack.words;
      const title = $one('[data-words-title]');
      const noteTitle = $one('[data-note-title]');
      const noteDescription = $one('[data-note-description]');
      const noteCategory = $one('[data-note-category]');
      const noteLevel = $one('[data-note-level]');
      const noteWordCount = $one('[data-note-word-count]');
      const noteLearnedCount = $one('[data-note-learned-count]');
      const noteRemainingCount = $one('[data-note-remaining-count]');
      const noteAuthor = $one('[data-note-author]');
      const noteUpdated = $one('[data-note-updated]');
      const noteStatus = $one('[data-note-status]');
      if (title) title.textContent = pack.title;
      if (noteTitle) noteTitle.textContent = pack.title;
      if (noteDescription) noteDescription.textContent = pack.description || 'Luyện tập bộ từ này hoặc đánh dấu những từ bạn đã biết. Tiến độ được lưu riêng trong bản sao này.';
      if (noteCategory) noteCategory.textContent = pack.category;
      if (noteLevel) noteLevel.textContent = pack.level;
      if (noteWordCount) noteWordCount.textContent = `${pack.wordCount.toLocaleString('vi-VN')} từ`;
      if (noteLearnedCount) noteLearnedCount.textContent = `${pack.learnedCount.toLocaleString('vi-VN')}/${pack.wordCount.toLocaleString('vi-VN')} từ`;
      if (noteRemainingCount) noteRemainingCount.textContent = Math.max(0, pack.wordCount - pack.learnedCount).toLocaleString('vi-VN');
      if (noteAuthor) noteAuthor.textContent = pack.author || 'Người học IVocab';
      if (noteUpdated) noteUpdated.textContent = formatDate(pack.updated_at || pack.updatedAt) || 'Chưa cập nhật';
      if (noteStatus) {
        noteStatus.textContent = pack.isPublic ? 'Công khai' : 'Riêng tư';
        noteStatus.classList.toggle('is-public', pack.isPublic);
        noteStatus.classList.toggle('is-private', !pack.isPublic);
      }
      $all('[data-start-package]').forEach((link) => { link.href = studyPath(pack.id); });
      rows.innerHTML = words.length ? words.map((word, index) => `<tr>
        <td class="word-table-term">${escapeHtml(word.word)}</td>
        <td class="word-table-meaning">${escapeHtml(word.meaning)}</td>
        <td><span class="category-tag">${escapeHtml(word.type)}</span></td>
        <td><label class="word-status"><input type="checkbox" data-word-index="${index}"${word.learned ? ' checked' : ''}><span data-word-state>${word.learned ? 'Đã thuộc' : 'Đang học'}</span></label></td>
      </tr>`).join('') : '<tr><td colspan="4" class="word-table-empty">Bộ từ đang trống. Thêm từ mới trong phần chỉnh sửa.</td></tr>';
      table.hidden = false;
      loading.hidden = true;
      container.setAttribute('aria-busy', 'false');
      const inputs = $all('[data-word-index]', rows);
      const states = $all('[data-word-state]', rows);

      const refresh = () => {
        const learned = words.filter((word) => word.learned).length;
        const total = words.length;
        if (progressLabel) progressLabel.textContent = `${learned}/${total} từ đã thuộc`;
        if (noteLearnedCount) noteLearnedCount.textContent = `${learned.toLocaleString('vi-VN')}/${total.toLocaleString('vi-VN')} từ`;
        if (noteRemainingCount) noteRemainingCount.textContent = Math.max(0, total - learned).toLocaleString('vi-VN');
        inputs.forEach((input, index) => {
          const word = words[index];
          if (!word) return;
          input.setAttribute('aria-label', `${word.word}, ${word.learned ? 'đã thuộc' : 'cần học'}: ${word.meaning}`);
          if (states[index]) states[index].textContent = word.learned ? 'Đã thuộc' : 'Đang học';
        });
      };

      inputs.forEach((input, index) => {
        input.addEventListener('change', () => {
          const word = words[index];
          const previous = word.learned;
          const next = input.checked;
          input.disabled = true;
          api('PATCH', `/packages/${encodeURIComponent(pack.id)}/words/${encodeURIComponent(word.id)}`, { is_learned: next })
            .done((result) => {
              words[index] = normalizeWord(result.data || { ...word, is_learned: next });
              refresh();
            })
            .fail((xhr) => {
              input.checked = previous;
              if (xhr.status === 401) { requireLogin(); return; }
              showToast(messageFrom(xhr, 'Không cập nhật được trạng thái từ.'));
            })
            .always(() => { input.disabled = false; });
        });
      });
      refresh();
    }).fail((xhr) => {
      if (xhr.status === 401) { requireLogin(); return; }
      if (progressLabel) progressLabel.textContent = '—';
      loading.classList.add('is-error');
      const loadingText = $one('[data-word-loading-text]', loading);
      if (loadingText) loadingText.textContent = 'Không tải được danh sách từ.';
      container.setAttribute('aria-busy', 'false');
      showToast(messageFrom(xhr, 'Không tải được danh sách từ.'));
    });
  }
}
