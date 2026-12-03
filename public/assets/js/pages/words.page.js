import { BasePage } from '../common/base-page.js';

export default class WordsPage extends BasePage {
  init() {
    const { $one, api, messageFrom, showToast, escapeHtml, normalizePackage, requireLogin, packageId } = this;
    const component = $one('.u014');
    if (!component || !packageId) return;
    api('GET', '/packages/' + encodeURIComponent(packageId)).done((response) => {
      const pack = normalizePackage(response.data || {});
      const words = pack.words;
      const list = $one('.u014-list', component);
      const title = $one('[data-words-title]');
      const noteTitle = $one('[data-note-title]');
      const noteDescription = $one('[data-note-description]');
      if (title) title.textContent = pack.title;
      if (noteTitle) noteTitle.textContent = pack.title;
      if (noteDescription) noteDescription.textContent = pack.description || 'Luyện tập bộ từ này hoặc đánh dấu những từ bạn đã biết. Tiến độ được lưu riêng trong bản sao này.';
      $all('[data-start-package]').forEach((link) => { link.href = studyPath(pack.id); });
      const tagClasses = ['u014-tag-accent', 'u014-tag-warning', 'u014-tag-mint', 'u014-tag-danger'];
      const listElement = list;
      listElement.innerHTML = words.length ? words.map((word, index) => `<li><label class="u014-row"><input class="u014-in" type="checkbox" data-word-index="${index}"${word.learned ? ' checked' : ''}><span class="u014-box" aria-hidden="true"><svg viewBox="0 0 26 26"><path d="M7.5 13.5l3.8 3.8 7.4-8"/></svg></span><span class="u014-copy"><span class="u014-t">${escapeHtml(word.word)}</span><small class="u014-meaning">${escapeHtml(word.meaning)}</small></span><span class="u014-tag ${tagClasses[index % tagClasses.length]}">${escapeHtml(word.type)}</span></label></li>`).join('') : '<li class="u014-empty">Bộ từ đang trống. Thêm từ mới trong phần chỉnh sửa.</li>';
      const inputs = $all('.u014-in', component);
      const tags = $all('.u014-tag', component);
      const progressTrack = $one('[data-word-progress]');
      const progressText = $one('[data-word-percent]');
      const summary = $one('[data-words-summary]');
      const progressLabel = $one('[data-words-progress]');

      const refresh = () => {
        const learned = words.filter((word) => word.learned).length;
        const total = words.length;
        const percent = total ? Math.round(learned / total * 100) : 0;
        if (progressTrack) {
          progressTrack.setAttribute('aria-valuenow', String(percent));
          const fill = $one('.progress-fill', progressTrack);
          if (fill) fill.style.width = `${percent}%`;
        }
        if (progressText) progressText.textContent = `${percent}%`;
        if (progressLabel) progressLabel.textContent = `${learned}/${total} từ đã thuộc`;
        if (summary) summary.textContent = `${learned}/${total} từ đã thuộc · Chọn một từ để cập nhật trạng thái.`;
        component.style.setProperty('--p', total ? (learned / total).toFixed(3) : 0);
        const num = $one('.u014-num', component);
        if (num) num.textContent = `${learned}/${total}`;
        component.classList.toggle('is-all', total > 0 && learned === total);
        tags.forEach((tag, index) => {
          if (words[index]) tag.textContent = words[index].learned ? 'Đã thuộc' : words[index].type;
        });
      };

      inputs.forEach((input, index) => {
        const word = words[index];
        input.setAttribute('aria-label', `${word.word}, ${word.learned ? 'đã thuộc' : 'cần học'}: ${word.meaning}`);
        input.addEventListener('change', () => {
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
      const list = $one('.u014-list', component);
      const progressLabel = $one('[data-words-progress]');
      const progressText = $one('[data-word-percent]');
      if (progressLabel) progressLabel.textContent = '—';
      if (progressText) progressText.textContent = '—';
      if (list) list.innerHTML = '<li class="u014-empty">Không tải được danh sách từ.</li>';
      showToast(messageFrom(xhr, 'Không tải được danh sách từ.'));
    });
  }
}
