import { navigateTo } from './page-loading.js';

export function showToast(message) {
  const toast = document.querySelector('[data-toast]');
  if (!toast) return;
  toast.textContent = message;
  toast.classList.add('is-visible');
  window.clearTimeout(showToast.timer);
  showToast.timer = window.setTimeout(() => toast.classList.remove('is-visible'), 2800);
}

export function escapeHtml(value) {
  return String(value == null ? '' : value).replace(/[&<>"']/g, (character) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  })[character]);
}

export function asBoolean(value) {
  return value === true || value === 1 || value === '1' || value === 't' || value === 'true';
}

export function number(value) {
  const result = Number(value);
  return Number.isFinite(result) ? result : 0;
}

export function normalizeWord(word) {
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

export function normalizePackage(pack) {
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

export function packagePath(id) {
  return '/bo-tu/' + encodeURIComponent(String(id));
}

export function editPath(id) {
  return packagePath(id) + '/sua';
}

export function studyPath(id) {
  return '/hoc/' + encodeURIComponent(String(id));
}

export function progressOf(pack) {
  if (pack.progress != null) return number(pack.progress);
  return pack.wordCount ? Math.round(pack.learnedCount / pack.wordCount * 100) : 0;
}

export function formatDate(value) {
  if (!value) return '';
  const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
  const date = match ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])) : new Date(value);
  return Number.isNaN(date.getTime()) ? String(value) : new Intl.DateTimeFormat('vi-VN').format(date);
}

export function requireLogin() {
  navigateTo('/dang-nhap?next=' + encodeURIComponent(location.pathname + location.search));
}
