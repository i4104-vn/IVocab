<main class="auth-page">
  <div class="auth-card">
    <section class="auth-aside">
      <div>
        <a class="brand" href="/"
          ><span class="brand-mark" aria-hidden="true">IV</span
          ><span>IVocab</span></a
        >
        <h1>Học từ vựng, mở lối đi xa hơn.</h1>
        <p>
          Lưu bộ từ, tùy chỉnh theo cách của bạn và tiến bộ qua từng buổi học.
        </p>
      </div>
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
    </section>
    <section class="auth-form-area">
      <div class="auth-form-inner">
        <p class="eyebrow">Bắt đầu học</p>
        <h2>Tạo tài khoản</h2>
        <p>Tạo tài khoản để lưu bộ từ và tiến độ của bạn.</p>
        <form class="signup-form" data-signup-form>
          <div>
            <label class="field-label" for="signup-name">Tên của bạn</label
            ><input
              class="text-input"
              id="signup-name"
              name="name"
              required
              autocomplete="name"
            />
          </div>
          <div>
            <label class="field-label" for="signup-email">Địa chỉ email</label
            ><input
              class="text-input"
              id="signup-email"
              name="email"
              required
              type="email"
              autocomplete="email"
              placeholder="you@example.com"
            />
          </div>
          <div>
            <label class="field-label" for="signup-password">Mật khẩu</label
            ><input
              class="text-input"
              id="signup-password"
              name="password"
              required
              type="password"
              minlength="12"
              maxlength="72"
              autocomplete="new-password"
              placeholder="Ít nhất 12 ký tự"
            />
          </div>
          <button class="btn btn-primary" type="submit">Tạo tài khoản</button>
        </form>
        <p class="auth-switch">
          Đã có tài khoản? <a href="/dang-nhap">Đăng nhập</a>
        </p>
      </div>
    </section>
  </div>
</main>
<div class="toast" role="status" aria-live="polite" data-toast></div>
