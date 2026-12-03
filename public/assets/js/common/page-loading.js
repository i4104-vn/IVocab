class PageLoading {
  constructor(onPageLoaded) {
    this.onPageLoaded = onPageLoaded;
    this.request = null;
    this.navigationId = 0;
    this.hideTimer = 0;
    this.loader = document.createElement('div');
    this.loader.className = 'page-loading';
    this.loader.hidden = true;
    this.loader.setAttribute('data-page-loading', '');
    this.loader.setAttribute('role', 'status');
    this.loader.setAttribute('aria-live', 'polite');
    this.loader.innerHTML = '<span class="page-loading-spinner" aria-hidden="true"></span><span>Đang tải trang…</span>';
  }

  start() {
    document.addEventListener('click', (event) => this.handleClick(event));
    window.addEventListener('popstate', () => this.navigate(location.href, { replace: true }));
    if (!this.loader.isConnected) document.body.append(this.loader);
  }

  handleClick(event) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]');
    if (!link || link.hasAttribute('download') || link.dataset.noSpa !== undefined) return;
    if (link.target && link.target !== '_self') return;

    const target = new URL(link.href, location.href);
    if (!['http:', 'https:'].includes(target.protocol) || target.origin !== location.origin) return;
    if (target.pathname === location.pathname && target.search === location.search && target.hash) return;
    if (target.href === location.href) return;

    event.preventDefault();
    this.navigate(target.href);
  }

  setLoading(visible) {
    window.clearTimeout(this.hideTimer);
    if (visible) {
      if (!this.loader.isConnected) document.body.append(this.loader);
      document.body.setAttribute('aria-busy', 'true');
      this.loader.hidden = false;
      requestAnimationFrame(() => this.loader.classList.add('is-visible'));
      return;
    }

    document.body.removeAttribute('aria-busy');
    this.loader.classList.remove('is-visible');
    this.hideTimer = window.setTimeout(() => { this.loader.hidden = true; }, 160);
  }

  async navigate(target, { replace = false, browserHistory = true } = {}) {
    const requestId = ++this.navigationId;
    this.request?.abort();
    this.request = new AbortController();
    this.setLoading(true);

    try {
      const response = await fetch(target, {
        method: 'GET',
        credentials: 'same-origin',
        headers: { Accept: 'text/html', 'X-Requested-With': 'IVocab-Page' },
        signal: this.request.signal
      });
      const contentType = response.headers.get('content-type') || '';
      if (!contentType.includes('text/html')) {
        location.assign(target);
        return;
      }

      const markup = await response.text();
      const nextDocument = new DOMParser().parseFromString(markup, 'text/html');
      const nextBody = nextDocument.body;
      if (!nextBody?.dataset.page) {
        location.assign(target);
        return;
      }

      const finalUrl = new URL(response.url || target, location.href);
      if (finalUrl.origin !== location.origin) {
        location.assign(finalUrl.href);
        return;
      }
      if (browserHistory) {
        const method = replace ? 'replaceState' : 'pushState';
        history[method]({}, '', finalUrl.pathname + finalUrl.search + finalUrl.hash);
      } else if (finalUrl.href !== location.href) {
        history.replaceState({}, '', finalUrl.pathname + finalUrl.search + finalUrl.hash);
      }

      this.replaceDocument(nextDocument, nextBody);
      window.scrollTo({ top: 0, behavior: 'instant' });
      await this.onPageLoaded();
    } catch (error) {
      if (error.name !== 'AbortError') location.assign(target);
    } finally {
      if (requestId === this.navigationId) {
        this.request = null;
        this.setLoading(false);
      }
    }
  }

  replaceDocument(nextDocument, nextBody) {
    const root = document.documentElement;
    const theme = root.dataset.theme || 'light';
    const nextLang = nextDocument.documentElement.lang;
    if (nextLang) root.lang = nextLang;
    root.dataset.theme = theme;
    document.title = nextDocument.title;

    const nextThemeColor = nextDocument.querySelector('meta[name="theme-color"]')?.content;
    const themeColor = document.querySelector('meta[name="theme-color"]');
    if (themeColor) themeColor.content = theme === 'dark' ? '#10111a' : (nextThemeColor || '#f4f5fa');

    Array.from(document.body.attributes).forEach((attribute) => document.body.removeAttribute(attribute.name));
    Array.from(nextBody.attributes).forEach((attribute) => document.body.setAttribute(attribute.name, attribute.value));
    nextBody.querySelectorAll('script').forEach((script) => script.remove());
    document.body.replaceChildren(...Array.from(nextBody.childNodes));
    document.body.setAttribute('aria-busy', 'true');
    document.body.append(this.loader);
  }
}

let pageLoading = null;

export function initPageLoading(onPageLoaded) {
  pageLoading?.request?.abort();
  pageLoading = new PageLoading(onPageLoaded);
  pageLoading.start();
}

export function navigateTo(target, options = {}) {
  if (!pageLoading) {
    if (options.replace) location.replace(target);
    else location.assign(target);
    return Promise.resolve();
  }
  return pageLoading.navigate(target, options);
}
