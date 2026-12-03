import { BasePage } from '../common/base-page.js';

export default class SessionPage extends BasePage {
  init() {
    const { $one, $all, api, messageFrom, showToast, normalizePackage, packagePath, requireLogin, packageId } = this;
    const main = $one('[data-study-main]');
    if (!main || !packageId) return;
    api('GET', '/packages/' + encodeURIComponent(packageId)).done((response) => {
      const pack = normalizePackage(response.data || {});
      const words = pack.words.filter((word) => word.id);
      const unlearned = words.filter((word) => !word.learned);
      const queue = unlearned.length ? unlearned : words.slice();
      let position = 0;
      let completedCount = 0;
      let busy = false;
      const content = $one('[data-study-content]');
      const complete = $one('[data-study-complete]');
      const footer = $one('[data-study-footer]');
      const example = $one('[data-study-example]');
      const progress = $one('[data-session-progress]');
      const back = $one('[data-session-back]');
      if (back) {
        back.href = packagePath(pack.id);
        $one('[data-session-package]', back).textContent = pack.title;
      }
      $all('[data-complete-words]').forEach((link) => { link.href = packagePath(pack.id); });

      const render = () => {
        if (position >= queue.length) {
          if (content) content.hidden = true;
          complete?.classList.add('is-visible');
          if (footer) footer.hidden = true;
          const summary = $one('[data-complete-summary]');
          if (summary) summary.textContent = `Bạn đã ôn ${completedCount} từ trong bộ “${pack.title}”.`;
          if (progress) {
            progress.setAttribute('aria-valuenow', '100');
            $one('span', progress).style.width = '100%';
          }
          return;
        }
        const word = queue[position];
        $one('[data-study-type]').textContent = `${word.type} · ${word.level}`;
        $one('[data-study-word]').textContent = word.word;
        $one('[data-study-pronunciation]').textContent = word.pronunciation;
        $one('[data-study-meaning]').textContent = word.meaning;
        example.textContent = [word.example, word.exampleVi].filter(Boolean).join('\n');
        example.hidden = true;
        const percent = queue.length ? Math.round(position / queue.length * 100) : 0;
        if (progress) {
          progress.setAttribute('aria-valuenow', String(percent));
          $one('.study-progress-fill', progress).style.width = `${percent}%`;
        }
        main.setAttribute('aria-label', `Từ ${position + 1}/${queue.length}`);
      };

      const move = async (markKnown) => {
        if (busy || position >= queue.length) return;
        const word = queue[position];
        busy = true;
        const buttons = [$one('[data-mark-known]'), $one('[data-review-again]')].filter(Boolean);
        buttons.forEach((button) => { button.disabled = true; });
        if (markKnown && !word.learned) {
          try {
            const result = await api('PATCH', `/packages/${encodeURIComponent(pack.id)}/words/${encodeURIComponent(word.id)}`, { is_learned: true });
            Object.assign(word, normalizeWord(result.data || { ...word, is_learned: true }));
          } catch (xhr) {
            if (xhr.status === 401) { requireLogin(); return; }
            showToast(messageFrom(xhr, 'Không lưu được tiến độ học.'));
            busy = false;
            buttons.forEach((button) => { button.disabled = false; });
            return;
          }
        }
        completedCount += 1;
        position += 1;
        busy = false;
        buttons.forEach((button) => { button.disabled = false; });
        render();
      };

      $one('[data-mark-known]')?.addEventListener('click', () => move(true));
      $one('[data-review-again]')?.addEventListener('click', () => move(false));
      document.addEventListener('keydown', (event) => {
        if (event.altKey || event.ctrlKey || event.metaKey || /INPUT|TEXTAREA|SELECT/.test(event.target.tagName)) return;
        if (event.key === 'ArrowRight' || event.key === 'Enter') { event.preventDefault(); move(true); }
        else if (event.key === 'ArrowLeft') { event.preventDefault(); move(false); }
        else if (event.code === 'Space' && example) { event.preventDefault(); example.hidden = !example.hidden; }
      });
      render();
    }).fail((xhr) => {
      if (xhr.status === 401) { requireLogin(); return; }
      showToast(messageFrom(xhr, 'Không tải được buổi học.'));
    });
  }
}
