<!doctype html>
<html lang="vi" data-theme="light">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#f4f5fa" />
    <script src="/assets/js/common/theme-init.js"></script>
    <title><?= $escape($title) ?></title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <link rel="stylesheet" href="/assets/css/tokens.css" />
    <link rel="stylesheet" href="/assets/css/site.css" />
  </head>
  <body
    class="app-page"
    data-page="<?= $escape($page) ?>"
    data-package-id="<?= $escape($packageId) ?>"
    data-mode="<?= $escape($pageMode) ?>"
  >
    <div class="app-shell">
      <header class="site-header">
        <a class="brand" href="/" aria-label="Trang tổng quan IVocab">
          <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24">
              <path
                d="M5 5.5h5.7a3.3 3.3 0 0 1 3.3 3.3v9.7H8.2A3.2 3.2 0 0 0 5 21V5.5Z"
              />
              <path
                d="M19 5.5h-2a3 3 0 0 0-3 3v10h3.2A3.8 3.8 0 0 1 21 21V7.5a2 2 0 0 0-2-2Z"
              /></svg>
            </span>
          <span>IVocab</span>
        </a>
        <nav class="primary-nav" aria-label="Điều hướng chính">
          <a class="nav-link" <?= $activeNav === 'dashboard' ? 'aria-current="page"' : '' ?> href="/">Tổng quan</a>
          <a class="nav-link" <?= $activeNav === 'browse' ? 'aria-current="page"' : '' ?> href="/kham-pha">Khám phá</a>
          <a class="nav-link" <?= $activeNav === 'library' ? 'aria-current="page"' : '' ?> href="/thu-vien">Bộ từ của tôi</a>
        </nav>
        <div class="header-actions">
          <button
            class="icon-button"
            type="button"
            data-theme-toggle
            aria-label="Đổi giao diện sáng/tối"
            title="Đổi giao diện sáng/tối"
          >
            <svg viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="4" />
              <path
                d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"
              />
            </svg>
          </button>
          <div class="account-menu" data-account-menu>
            <button
              class="avatar avatar-trigger"
              type="button"
              data-avatar
              data-user-menu-trigger
              aria-label="Mở menu tài khoản"
              aria-haspopup="menu"
              aria-expanded="false"
              aria-controls="account-menu-panel"
            >
              MA
            </button>
            <div
              class="account-menu-panel"
              id="account-menu-panel"
              data-user-menu-panel
              role="menu"
              aria-label="Tùy chọn tài khoản"
              hidden
            >
              <div class="account-menu-profile">
                <strong data-menu-user-name>Tài khoản IVocab</strong>
                <span data-menu-user-email></span>
              </div>
              <div class="account-menu-divider" aria-hidden="true"></div>
              <button
                class="account-menu-logout"
                type="button"
                data-logout
                role="menuitem"
                hidden
              >
                Đăng xuất
              </button>
            </div>
          </div>
        </div>
      </header>
      <?= $content ?>
    </div>
    <script src="/assets/vendor/jquery-3.7.1.min.js" defer></script>
    <script src="/assets/js/app.js?v=1.0" defer></script>
  </body>
</html>
