import { BasePage } from '../common/base-page.js';

export default class PackageFormPage extends BasePage {
  init() {
    const {
      $one, $all, api, messageFrom, showToast, escapeHtml, asBoolean,
      normalizeWord, normalizePackage, editPath, navigateTo, requireLogin, account,
      packageId, pageMode
    } = this;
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
    const topicCombobox = $one('[data-topic-combobox]');
    const topicOptions = $one('[data-topic-options]');
    const topicToggle = $one('[data-topic-toggle]');
    let categories = [];
    let filteredCategories = [];
    let activeCategoryIndex = -1;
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

    const closeCategoryOptions = () => {
      if (!topicOptions) return;
      topicOptions.hidden = true;
      activeCategoryIndex = -1;
      category.setAttribute('aria-expanded', 'false');
      topicToggle?.setAttribute('aria-expanded', 'false');
      category.removeAttribute('aria-activedescendant');
    };

    const addCategory = (value) => {
      const label = String(value || '').trim();
      if (!label || categories.some((item) => item.toLocaleLowerCase('vi-VN') === label.toLocaleLowerCase('vi-VN'))) return;
      categories.push(label);
      categories.sort((first, second) => first.localeCompare(second, 'vi', { sensitivity: 'base', numeric: true }));
    };

    const renderCategoryOptions = (query = '', showAll = false) => {
      if (!topicOptions) return;
      const needle = String(query).trim().toLocaleLowerCase('vi-VN');
      filteredCategories = categories.filter((item) => showAll || !needle || item.toLocaleLowerCase('vi-VN').includes(needle)).slice(0, 40);
      activeCategoryIndex = -1;
      topicOptions.innerHTML = filteredCategories.length
        ? filteredCategories.map((item, index) => `<button class="topic-option" id="topic-option-${index}" type="button" tabindex="-1" role="option" aria-selected="false" data-topic-value="${escapeHtml(item)}">${escapeHtml(item)}</button>`).join('')
        : `<div class="topic-options-empty">${needle ? 'Chủ đề mới sẽ được lưu khi bạn lưu bộ từ.' : 'Chưa có chủ đề đã lưu.'}</div>`;
      topicOptions.hidden = false;
      category.setAttribute('aria-expanded', 'true');
      topicToggle?.setAttribute('aria-expanded', 'true');
    };

    const chooseCategory = (value) => {
      category.value = value;
      pack.category = value.trim();
      setSavedState('Có thay đổi chưa lưu');
      closeCategoryOptions();
      category.focus();
    };

    const setActiveCategory = (index) => {
      if (!filteredCategories.length) return;
      activeCategoryIndex = (index + filteredCategories.length) % filteredCategories.length;
      $all('[role="option"]', topicOptions).forEach((option, optionIndex) => {
        const active = optionIndex === activeCategoryIndex;
        option.setAttribute('aria-selected', String(active));
        if (active) {
          category.setAttribute('aria-activedescendant', option.id);
          option.scrollIntoView({ block: 'nearest' });
        }
      });
    };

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
      pack.category = category.value.trim();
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
      category.value = pack.category || 'Cá nhân';
      setSelect(level, pack.level || 'Mọi trình độ');
      addCategory(category.value);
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
        document.body.dataset.packageId = id;
        pack = { ...pack, ...savedPackage, id, is_public: metadata.is_public };
        addCategory(pack.category);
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
          await navigateTo(editPath(id));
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
    category.addEventListener('focus', () => renderCategoryOptions(category.value));
    category.addEventListener('input', () => renderCategoryOptions(category.value));
    category.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        if (topicOptions.hidden) renderCategoryOptions(category.value);
        const nextIndex = activeCategoryIndex < 0
          ? (event.key === 'ArrowDown' ? 0 : filteredCategories.length - 1)
          : activeCategoryIndex + (event.key === 'ArrowDown' ? 1 : -1);
        setActiveCategory(nextIndex);
        return;
      }
      if (event.key === 'Enter' && !topicOptions.hidden && filteredCategories.length) {
        event.preventDefault();
        chooseCategory(filteredCategories[activeCategoryIndex < 0 ? 0 : activeCategoryIndex]);
        return;
      }
      if (event.key === 'Escape') closeCategoryOptions();
    });
    topicToggle?.addEventListener('click', () => {
      if (!topicOptions.hidden) {
        closeCategoryOptions();
        return;
      }
      category.focus();
      renderCategoryOptions('', true);
    });
    topicOptions?.addEventListener('mousedown', (event) => event.preventDefault());
    topicOptions?.addEventListener('click', (event) => {
      const option = event.target.closest('[data-topic-value]');
      if (option) chooseCategory(option.dataset.topicValue);
    });
    document.addEventListener('pointerdown', (event) => {
      if (topicCombobox && !topicCombobox.contains(event.target)) closeCategoryOptions();
    });
    category.addEventListener('blur', () => window.setTimeout(() => {
      if (!topicCombobox?.contains(document.activeElement)) closeCategoryOptions();
    }, 0));
    api('GET', '/packages/categories').done((response) => {
      categories = Array.isArray(response.data) ? response.data : [];
      addCategory(category.value);
      if (document.activeElement === category && !topicOptions.hidden) renderCategoryOptions(category.value);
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
        .done(() => navigateTo('/thu-vien'))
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
}
