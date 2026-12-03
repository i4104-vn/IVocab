(function ($) {
  'use strict';

  const body = document.body;
  const page = body.dataset.page || 'dashboard';
  const packageId = body.dataset.packageId || '';
  const pageMode = body.dataset.mode || '';
  const privatePages = new Set(['dashboard', 'browse', 'library', 'package-form', 'words', 'session']);
  const $one = (selector, root = document) => root.querySelector(selector);
  const $all = (selector, root = document) => Array.from(root.querySelectorAll(selector));
  let account = null;

  function api(method, path, data) {
    return $.ajax({
      method,
      url: path.startsWith('/api/v2/') ? path : '/api/v2/' + path.replace(/^\//, ''),
      data: data === undefined ? undefined : JSON.stringify(data),
      contentType: data === undefined ? false : 'application/json; charset=utf-8',
      dataType: 'json',
      headers: { Accept: 'application/json' }
    });
  }

  function messageFrom(xhr, fallback) {
    return xhr?.responseJSON?.error?.message || fallback || 'Đã xảy ra lỗi. Vui lòng thử lại.';
  }

  function showToast(message) {
    const toast = $one('[data-toast]');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('is-visible');
    window.clearTimeout(showToast.timer);
    showToast.timer = window.setTimeout(() => toast.classList.remove('is-visible'), 2800);
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, (character) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[character]);
  }

  function asBoolean(value) {
    return value === true || value === 1 || value === '1' || value === 't' || value === 'true';
  }

  function number(value) {
    const result = Number(value);
    return Number.isFinite(result) ? result : 0;
  }

  function normalizeWord(word) {
    return {
      id: word.id == null ? null : String(word.id),
      word: word.term || word.word || '',
      type: word.part_of_speech || word.word_type || word.type || 'Từ vựng',
      level: word.level || 'Mới',
      pronunciation: word.pronunciation || '',
      meaning: word.meaning || '',
      example: word.example || '',
      exampleVi: word.example_translation || word.example_vi || word.exampleVi || '',
      learned: asBoolean(word.is_learned ?? word.learned),
      position: number(word.position)
    };
  }

  function normalizePackage(pack) {
    const wordCount = number(pack.word_count ?? pack.wordCount);
    const learnedCount = number(pack.learned_count ?? pack.learnedCount);
    return {
      ...pack,
      id: String(pack.id ?? ''),
      title: pack.title || '',
      description: pack.description || '',
      category: pack.category || 'Cá nhân',
      level: pack.level || 'Mọi trình độ',
      author: pack.author || '',
      wordCount,
      learnedCount,
      progress: pack.progress == null ? (wordCount ? Math.round(learnedCount / wordCount * 100) : 0) : number(pack.progress),
      isPublic: asBoolean(pack.is_public ?? pack.isPublic),
      isSaved: asBoolean(pack.is_saved ?? pack.isSaved),
      words: Array.isArray(pack.words) ? pack.words.map(normalizeWord) : []
    };
  }

  function packagePath(id) {
    return '/bo-tu/' + encodeURIComponent(String(id));
  }

  function editPath(id) {
    return packagePath(id) + '/sua';
  }

  function studyPath(id) {
    return '/hoc/' + encodeURIComponent(String(id));
  }

  function progressOf(pack) {
    if (pack.progress != null) return number(pack.progress);
    return pack.wordCount ? Math.round(pack.learnedCount / pack.wordCount * 100) : 0;
  }

  function initials(name) {
    return String(name || 'IVocab').trim().split(/\s+/).slice(0, 2)
      .map((part) => part[0] || '').join('').toLocaleUpperCase('vi-VN') || 'LX';
  }

  function setAccount(value) {
    account = value || null;
    const name = account?.name || '';
    $all('[data-avatar]').forEach((node) => {
      node.textContent = initials(name);
      node.setAttribute('aria-label', name ? `Tài khoản ${name}, mở menu` : 'Mở menu tài khoản');
    });
    $all('[data-menu-user-name]').forEach((node) => { node.textContent = name || 'Tài khoản IVocab'; });
    $all('[data-menu-user-email]').forEach((node) => { node.textContent = account?.email || ''; });
    $all('[data-user-name]').forEach((node) => { node.textContent = name || 'bạn'; });
    $all('[data-user-name-label]').forEach((node) => { node.textContent = name || 'bạn'; });
    $all('[data-logout]').forEach((button) => { button.hidden = !account; });
  }

  function loginPath() {
    return '/dang-nhap?next=' + encodeURIComponent(location.pathname + location.search);
  }

  function requireLogin() {
    location.assign(loginPath());
  }

  function safeNextPath() {
    const next = new URLSearchParams(location.search).get('next') || '/';
    return next.startsWith('/') && !next.startsWith('//') && !next.includes('\\') ? next : '/';
  }

  function initTheme() {
    try {
      const saved = localStorage.getItem('ivocab.theme.v1');
      if (saved === 'light' || saved === 'dark') document.documentElement.dataset.theme = saved;
    } catch (_) {
      document.documentElement.dataset.theme = 'light';
    }

    $all('[data-theme-toggle]').forEach((button) => button.addEventListener('click', () => {
      const current = document.documentElement.dataset.theme || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      const next = current === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.theme = next;
      button.setAttribute('aria-label', next === 'dark' ? 'Chuyển sang giao diện tối' : 'Chuyển sang giao diện sáng');
      try { localStorage.setItem('ivocab.theme.v1', next); } catch (_) {}
    }));
  }

  function initLogout() {
    $all('[data-logout]').forEach((button) => button.addEventListener('click', () => {
      button.disabled = true;
      api('POST', '/auth/logout').always(() => location.assign('/dang-nhap'));
    }));
  }

  function initUserMenu() {
    const menu = $one('[data-account-menu]');
    const trigger = $one('[data-user-menu-trigger]', menu || document);
    const panel = $one('[data-user-menu-panel]', menu || document);
    const logout = $one('[data-logout]', menu || document);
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

    trigger.addEventListener('click', () => {
      if (panel.hidden) open();
      else close();
    });
    trigger.addEventListener('keydown', (event) => {
      if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
      event.preventDefault();
      open();
    });
    document.addEventListener('pointerdown', (event) => {
      if (!menu.contains(event.target)) close();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !panel.hidden) close(true);
    });
  }

  function formatDate(value) {
    if (!value) return '';
    const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
    const date = match ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])) : new Date(value);
    return Number.isNaN(date.getTime()) ? String(value) : new Intl.DateTimeFormat('vi-VN').format(date);
  }

  function formatMonth(date) {
    return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0');
  }

  function renderCalendar(calendar, shownMonth, currentMonth) {
    const grid = $one('[data-study-calendar]');
    if (!grid) return;
    const label = $one('[data-calendar-month]');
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
    const previous = new Date(year, month - 1, 1);
    const next = new Date(year, month + 1, 1);
    const prevButton = $one('[data-calendar-prev]');
    const nextButton = $one('[data-calendar-next]');
    if (prevButton) prevButton.disabled = false;
    if (nextButton) nextButton.disabled = next > currentMonth || next > new Date(today.getFullYear(), today.getMonth(), 1);
  }

  function renderDashboardPackages(packages) {
    const list = $one('[data-dashboard-list]');
    if (!list) return;
    if (!packages.length) {
      list.innerHTML = '<tr><td colspan="5" class="empty-state">Bạn chưa có bộ từ nào. Hãy khám phá cộng đồng hoặc tạo bộ từ đầu tiên.</td></tr>';
      return;
    }
    list.innerHTML = packages.slice(0, 3).map((item) => {
      const pack = normalizePackage(item);
      const progress = progressOf(pack);
      return `<tr>
        <td><div class="dashboard-package"><span class="package-art" aria-hidden="true">✦</span><div class="dashboard-package-copy"><strong>${escapeHtml(pack.title)}</strong><small>${escapeHtml(pack.description || 'Bộ từ đã lưu trong thư viện của bạn.')}</small></div></div></td>
        <td><span class="category-tag">${escapeHtml(pack.category)}</span></td>
        <td class="dashboard-word-count">${pack.wordCount.toLocaleString('vi-VN')} từ</td>
        <td><a class="dashboard-progress" href="${packagePath(pack.id)}" aria-label="Xem trạng thái từ vựng của ${escapeHtml(pack.title)}"><span class="dashboard-progress-track" role="progressbar" aria-label="Tiến độ ${escapeHtml(pack.title)}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${progress}"><span style="width:${progress}%"></span></span><span class="progress-label">${progress}%</span></a></td>
        <td><div class="dashboard-actions"><a class="btn btn-primary" href="${studyPath(pack.id)}">Học</a><a class="btn btn-quiet" href="${editPath(pack.id)}">Sửa</a></div></td>
      </tr>`;
    }).join('');
  }

  function initDashboard() {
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
        renderDashboardPackages(packages);
        const first = packages[0];
        if (first) $one('#continue-link')?.setAttribute('href', studyPath(first.id));
        renderCalendar(data.calendar, shownMonth, monthStart);
      }).fail((xhr, status) => {
        if (status === 'abort') return;
        if (xhr.status === 401) { requireLogin(); return; }
        $all('[data-stat]').forEach((node) => { node.textContent = '—'; });
        $all('[data-streak-chip]').forEach((node) => { node.textContent = '—'; });
        const summary = $one('[data-dashboard-summary]');
        if (summary) summary.textContent = 'Không tải được dữ liệu học tập.';
        const list = $one('[data-dashboard-list]');
        if (list) list.innerHTML = '<tr><td colspan="5" class="empty-state">Không tải được danh sách bộ từ.</td></tr>';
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

  function initBrowse() {
    const table = $one('[data-public-packages]');
    if (!table) return;
    const search = $one('[data-public-search]');
    const category = $one('[data-public-category]');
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
          '[data-detail-description]': 'Hãy đổi từ khóa hoặc chủ đề để xem các bộ từ.',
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
      const params = new URLSearchParams({ q: (search?.value || '').trim(), category: category?.value || '', page: '1', limit: '100' });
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
    category?.addEventListener('change', load);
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

  function initLibrary() {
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

  function initWords() {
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

  function initPackageForm() {
    const form = $one('[data-package-form]');
    if (!form) return;
    let id = packageId;
    let creating = pageMode === 'create' || !id;
    let pack = { title: '', description: '', category: 'Cá nhân', level: 'Mọi trình độ', is_public: false };
    let words = [];
    const removedIds = new Set();
    const rows = $one('[data-package-words]');
    const title = $one('[data-package-name]');
    const category = $one('[data-package-category]');
    const level = $one('[data-package-level]');
    const description = $one('[data-package-description]');
    const count = $one('[data-package-count]');
    const countCopy = $one('[data-package-count-copy]');
    const visibility = $one('[data-package-visibility]');
    const saveStatus = $one('[data-package-save-status]');
    const author = $one('[data-package-author]');
    const heading = $one('[data-form-title]');
    const eyebrow = $one('[data-form-eyebrow]');
    const subtitle = $one('[data-form-subtitle]');
    const publishButton = $one('[data-toggle-package-public]');
    const saveButton = $one('[data-save-package]');
    const deleteButton = $one('[data-delete-package]');
    let busy = false;

    if (author) author.textContent = account?.name || 'Người học IVocab';

    const readWords = () => {
      words = $all('[data-package-word-row]', rows).map((row, index) => {
        const existingId = row.dataset.wordId || null;
        const previous = words.find((word) => word.id && word.id === existingId) || words[index] || {};
        return {
          ...previous,
          id: existingId,
          word: $one('[data-word-field="word"]', row)?.value.trim() || '',
          meaning: $one('[data-word-field="meaning"]', row)?.value.trim() || ''
        };
      });
    };

    const readMetadata = () => {
      pack.title = title.value.trim();
      pack.category = category.value;
      pack.level = level.value;
      pack.description = description.value.trim();
    };

    const updateCount = () => {
      const complete = words.filter((word) => word.word && word.meaning).length;
      const label = `${complete} từ`;
      if (count) count.textContent = label;
      if (countCopy) countCopy.textContent = label;
    };

    const setSavedState = (value) => { if (saveStatus) saveStatus.textContent = value; };

    const refreshVisibility = () => {
      const isPublic = asBoolean(pack.is_public);
      if (visibility) {
        visibility.textContent = isPublic ? 'Đang công khai' : 'Riêng tư';
        visibility.classList.toggle('is-public', isPublic);
      }
      if (publishButton) {
        publishButton.textContent = isPublic ? 'Gỡ khỏi Khám phá' : 'Công khai bộ từ';
        publishButton.setAttribute('aria-pressed', String(isPublic));
        publishButton.classList.toggle('btn-primary', isPublic);
        publishButton.classList.toggle('btn-soft', !isPublic);
      }
    };

    const setMode = () => {
      if (heading) heading.textContent = creating ? 'Tạo bộ từ mới' : 'Chỉnh sửa bộ từ';
      if (eyebrow) eyebrow.textContent = creating ? 'BỘ TỪ CÁ NHÂN' : 'BỘ TỪ CỦA BẠN';
      if (subtitle) subtitle.textContent = creating ? 'Thêm từ ở bảng bên trái và quản lý thông tin bộ ở bên phải.' : 'Chỉnh sửa danh sách từ và thông tin bộ trong cùng một biểu mẫu.';
      if (deleteButton) deleteButton.hidden = creating;
      document.title = (creating ? 'Tạo bộ từ' : 'Chỉnh sửa bộ từ') + ' · IVocab';
    };

    const renderWords = () => {
      const entries = words.length ? words : [{ word: '', meaning: '' }];
      rows.innerHTML = entries.map((word, index) => `<tr data-package-word-row="${index}"${word.id ? ` data-word-id="${escapeHtml(word.id)}"` : ''}>
        <td class="package-word-index">${index + 1}</td>
        <td><input class="text-input" data-word-field="word" value="${escapeHtml(word.word)}" maxlength="180" aria-label="Từ tiếng Anh, hàng ${index + 1}" placeholder="Ví dụ: take part"></td>
        <td><input class="text-input" data-word-field="meaning" value="${escapeHtml(word.meaning)}" maxlength="1000" aria-label="Nghĩa tiếng Việt, hàng ${index + 1}" placeholder="Ví dụ: tham gia"></td>
        <td><button class="btn btn-quiet package-word-remove" type="button" data-remove-package-word="${index}" aria-label="Xóa hàng ${index + 1}">×</button></td>
      </tr>`).join('');
      updateCount();
    };

    const loadData = (value) => {
      pack = normalizePackage(value);
      words = pack.words;
      title.value = pack.title;
      description.value = pack.description;
      const setSelect = (select, selected) => {
        if (![...select.options].some((option) => option.value === selected)) {
          const option = document.createElement('option');
          option.value = selected;
          option.textContent = selected;
          select.appendChild(option);
        }
        select.value = selected;
      };
      setSelect(category, pack.category || 'Cá nhân');
      setSelect(level, pack.level || 'Mọi trình độ');
      renderWords();
      setMode();
      refreshVisibility();
      setSavedState(creating ? 'Chưa lưu' : 'Đã lưu');
    };

    const setBusy = (value) => {
      busy = value;
      if (saveButton) { saveButton.disabled = value; saveButton.setAttribute('aria-busy', String(value)); }
      if (publishButton) publishButton.disabled = value;
      if (deleteButton) deleteButton.disabled = value;
      if (value) setSavedState('Đang lưu…');
    };

    const wordPayload = (word, position, packageLevel) => ({
      term: word.word,
      meaning: word.meaning,
      example: word.example || null,
      part_of_speech: word.type || 'Từ vựng',
      level: word.level || packageLevel || 'Mới',
      pronunciation: word.pronunciation || '',
      example_translation: word.exampleVi || '',
      is_learned: Boolean(word.learned),
      position
    });

    const savePackage = async (togglePublic = false) => {
      if (busy) return false;
      readMetadata();
      readWords();
      const entries = words.filter((word) => word.word || word.meaning);
      if (!pack.title) {
        showToast('Hãy nhập tên cho bộ từ.');
        title.focus();
        return false;
      }
      if (!entries.length) {
        showToast('Hãy thêm ít nhất một từ và nghĩa tiếng Việt.');
        $one('[data-word-field="word"]', rows)?.focus();
        return false;
      }
      const incomplete = entries.find((word) => !word.word || !word.meaning);
      if (incomplete) {
        showToast('Hãy điền đủ từ tiếng Anh và nghĩa tiếng Việt cho mỗi hàng.');
        $all('[data-package-word-row]', rows).find((row) => !($one('[data-word-field="word"]', row).value.trim()) || !($one('[data-word-field="meaning"]', row).value.trim()))?.querySelector('[data-word-field="word"]')?.focus();
        return false;
      }

      const previousVisibility = asBoolean(pack.is_public);
      if (togglePublic) pack.is_public = !previousVisibility;
      setBusy(true);

      try {
        const metadata = {
          title: pack.title,
          description: pack.description,
          category: pack.category,
          level: pack.level,
          is_public: asBoolean(pack.is_public)
        };
        const response = creating
          ? await api('POST', '/packages', metadata)
          : await api('PATCH', '/packages/' + encodeURIComponent(id), metadata);
        const savedPackage = response.data?.package || response.data || {};
        if (savedPackage.id) id = String(savedPackage.id);
        body.dataset.packageId = id;
        pack = { ...pack, ...savedPackage, id, is_public: metadata.is_public };
        creating = false;

        for (const deletedId of Array.from(removedIds)) {
          try {
            await api('DELETE', `/packages/${encodeURIComponent(id)}/words/${encodeURIComponent(deletedId)}`);
            removedIds.delete(deletedId);
          } catch (xhr) {
            if (xhr.status === 404) { removedIds.delete(deletedId); continue; }
            throw xhr;
          }
        }

        for (let index = 0; index < entries.length; index += 1) {
          const entry = entries[index];
          const payload = wordPayload(entry, index, pack.level);
          const savedWord = entry.id
            ? await api('PATCH', `/packages/${encodeURIComponent(id)}/words/${encodeURIComponent(entry.id)}`, payload)
            : await api('POST', `/packages/${encodeURIComponent(id)}/words`, payload);
          const wordData = savedWord.data || {};
          entries[index] = normalizeWord(wordData);
          words = entries;
        }

        pack.words = words;
        refreshVisibility();
        setSavedState('Đã lưu');
        renderWords();
        if (pageMode === 'create') {
          location.assign(editPath(id));
          return true;
        }
        showToast(togglePublic
          ? (asBoolean(pack.is_public) ? 'Đã công khai bộ từ trong mục Khám phá.' : 'Đã gỡ bộ từ khỏi mục Khám phá.')
          : 'Đã lưu bộ từ vào thư viện của bạn.');
        return true;
      } catch (xhr) {
        if (togglePublic) pack.is_public = previousVisibility;
        refreshVisibility();
        setSavedState('Chưa lưu hết thay đổi');
        if (xhr.status === 401) { requireLogin(); return false; }
        showToast(messageFrom(xhr, 'Không lưu được bộ từ. Hãy thử lại.'));
        return false;
      } finally {
        setBusy(false);
      }
    };

    rows.addEventListener('input', () => {
      readWords();
      updateCount();
      setSavedState('Có thay đổi chưa lưu');
    });
    form.addEventListener('input', (event) => {
      if (event.target.closest('[data-package-word-row]')) return;
      readMetadata();
      setSavedState('Có thay đổi chưa lưu');
    });
    form.addEventListener('change', (event) => {
      if (event.target.matches('select')) {
        readMetadata();
        setSavedState('Có thay đổi chưa lưu');
      }
    });
    rows.addEventListener('click', (event) => {
      const remove = event.target.closest('[data-remove-package-word]');
      if (!remove) return;
      readWords();
      const index = Number(remove.dataset.removePackageWord);
      if (words[index]?.id) removedIds.add(words[index].id);
      words.splice(index, 1);
      renderWords();
      setSavedState('Có thay đổi chưa lưu');
    });
    $one('[data-add-package-word]')?.addEventListener('click', () => {
      readWords();
      if (words.length === 1 && !words[0].word && !words[0].meaning) words = [];
      words.push({ word: '', meaning: '', type: 'Từ vựng', level: pack.level || 'Mới', learned: false });
      renderWords();
      setSavedState('Có thay đổi chưa lưu');
      $one('tr:last-child [data-word-field="word"]', rows)?.focus();
    });
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      savePackage();
    });
    publishButton?.addEventListener('click', () => savePackage(true));
    deleteButton?.addEventListener('click', () => {
      if (!id || !window.confirm('Xóa bộ từ này cùng toàn bộ từ bên trong?')) return;
      deleteButton.disabled = true;
      api('DELETE', '/packages/' + encodeURIComponent(id))
        .done(() => location.assign('/thu-vien'))
        .fail((xhr) => {
          deleteButton.disabled = false;
          if (xhr.status === 401) { requireLogin(); return; }
          showToast(messageFrom(xhr, 'Không xóa được bộ từ.'));
        });
    });

    if (creating) {
      loadData(pack);
      renderWords();
      return;
    }
    form.setAttribute('aria-busy', 'true');
    $all('input, select, textarea, button', form).forEach((control) => { control.disabled = true; });
    api('GET', '/packages/' + encodeURIComponent(id)).done((response) => {
      loadData(response.data || {});
      form.removeAttribute('aria-busy');
      $all('input, select, textarea, button', form).forEach((control) => { control.disabled = false; });
      if (deleteButton) deleteButton.hidden = false;
    })
      .fail((xhr) => {
        if (xhr.status === 401) { requireLogin(); return; }
        showToast(messageFrom(xhr, 'Không tải được bộ từ cần chỉnh sửa.'));
      });
  }

  function initSession() {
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

  function initLogin() {
    const form = $one('[data-login-form]');
    if (!form) return;
    const email = $one('[data-login-email]', form);
    const password = $one('[data-login-password]', form);
    const fields = $all('.u403-f', form);
    const button = $one('.u403-go', form);
    const message = $one('[data-login-message]');
    const live = $one('[data-login-status]');
    const eye = $one('.u403-eye', form);

    fields.forEach((field, index) => {
      const input = index === 0 ? email : password;
      const label = $one('label', field);
      if (label && input) {
        const id = `login-${index}`;
        input.id = id;
        label.htmlFor = id;
      }
      const update = () => field.classList.toggle('is-up', field.classList.contains('is-f') || Boolean(input?.value));
      input?.addEventListener('focus', () => { field.classList.add('is-f'); update(); });
      input?.addEventListener('blur', () => { field.classList.remove('is-f'); update(); });
      input?.addEventListener('input', () => {
        field.classList.remove('is-err', 'is-shake');
        input.removeAttribute('aria-invalid');
        message?.classList.remove('is-on');
        update();
      });
    });
    eye?.addEventListener('click', () => {
      const shown = eye.getAttribute('aria-pressed') !== 'true';
      eye.setAttribute('aria-pressed', String(shown));
      password.type = shown ? 'text' : 'password';
      eye.setAttribute('aria-label', shown ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      if (button?.classList.contains('is-busy')) return;
      const validEmail = email.value.trim() !== '' && email.checkValidity();
      const validPassword = password.value !== '';
      if (!validEmail || !validPassword) {
        const index = validEmail ? 1 : 0;
        const field = fields[index];
        const input = index === 0 ? email : password;
        field?.classList.add('is-err', 'is-shake');
        input?.setAttribute('aria-invalid', 'true');
        if (message) {
          message.textContent = validEmail ? 'Vui lòng nhập mật khẩu.' : 'Kiểm tra địa chỉ email.';
          message.classList.add('is-on');
        }
        input?.focus({ preventScroll: true });
        return;
      }
      button?.classList.add('is-busy');
      button?.setAttribute('aria-busy', 'true');
      if (live) live.textContent = 'Đang đăng nhập…';
      api('POST', '/auth/login', { email: email.value.trim(), password: password.value })
        .done((response) => {
          setAccount(response.data?.user);
          button?.classList.remove('is-busy');
          button?.classList.add('is-ok');
          button?.removeAttribute('aria-busy');
          if (live) live.textContent = 'Đã đăng nhập';
          window.setTimeout(() => location.assign(safeNextPath()), 450);
        })
        .fail((xhr) => {
          button?.classList.remove('is-busy');
          button?.removeAttribute('aria-busy');
          const field = xhr.status === 401 ? fields[1] : fields[0];
          const input = xhr.status === 401 ? password : email;
          field?.classList.add('is-err', 'is-shake');
          input?.setAttribute('aria-invalid', 'true');
          if (message) { message.textContent = messageFrom(xhr, 'Không thể đăng nhập.'); message.classList.add('is-on'); }
          if (live) live.textContent = 'Không thể đăng nhập';
          input?.focus({ preventScroll: true });
        });
    });
  }

  function initSignup() {
    const form = $one('[data-signup-form]');
    if (!form) return;
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      if (!form.reportValidity()) return;
      const submit = $one('[type="submit"]', form);
      const payload = Object.fromEntries(new FormData(form).entries());
      if (submit) { submit.disabled = true; submit.setAttribute('aria-busy', 'true'); }
      api('POST', '/auth/register', payload)
        .done((response) => {
          setAccount(response.data?.user);
          showToast('Tài khoản đã được tạo.');
          window.setTimeout(() => location.assign('/'), 350);
        })
        .fail((xhr) => showToast(messageFrom(xhr, 'Không tạo được tài khoản.')))
        .always(() => {
          if (submit) { submit.disabled = false; submit.removeAttribute('aria-busy'); }
        });
    });
  }

  function startPage() {
    if (page === 'dashboard') return initDashboard();
    if (page === 'browse') return initBrowse();
    if (page === 'library') return initLibrary();
    if (page === 'package-form') return initPackageForm();
    if (page === 'words') return initWords();
    if (page === 'session') return initSession();
    if (page === 'login') return initLogin();
    if (page === 'signup') return initSignup();
  }

  function boot() {
    initTheme();
    initUserMenu();
    initLogout();
    api('GET', '/auth/me')
      .done((response) => {
        setAccount(response.data?.user);
        if (page === 'login' || page === 'signup') { location.replace(safeNextPath()); return; }
        startPage();
      })
      .fail((xhr) => {
        setAccount(null);
        if (privatePages.has(page) && xhr.status === 401) { requireLogin(); return; }
        if (privatePages.has(page)) { showToast(messageFrom(xhr, 'Không kiểm tra được phiên đăng nhập.')); return; }
        startPage();
      });
  }

  $(boot);
})(jQuery);
