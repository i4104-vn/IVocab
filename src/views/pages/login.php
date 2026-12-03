<main class="auth-page">
  <div class="auth-card">
    <section class="auth-aside">
      <div>
        <a class="brand" href="/"
          ><span class="brand-mark" aria-hidden="true">IV</span
          ><span>IVocab</span></a
        >
        <h1>Mỗi ngày thêm vài từ mới.</h1>
        <p>
          Tạo thói quen học từ vựng phù hợp với lịch trình của bạn. Bộ từ và
          tiến độ luôn được lưu cùng nhau.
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
        <p class="eyebrow">Chào mừng bạn trở lại</p>
        <h2>Đăng nhập IVocab</h2>
        <p>Tiếp tục từ nơi bạn đã dừng.</p>

        <div class="ux u403">
          <form class="u403-form" data-login-form novalidate>
            <div class="u403-f">
              <input
                class="u403-in"
                data-login-email
                name="email"
                type="email"
                autocomplete="username"
                spellcheck="false"
                required
              /><label>Email</label>
            </div>
            <div class="u403-f u403-pw">
              <input
                class="u403-in"
                data-login-password
                name="password"
                type="password"
                autocomplete="current-password"
                required
              /><label>Mật khẩu</label>
              <button
                type="button"
                class="u403-eye"
                aria-label="Hiện mật khẩu"
                aria-pressed="false"
              >
                <svg viewBox="0 0 20 20" aria-hidden="true">
                  <g class="lid">
                    <path
                      d="M2 10s3-5.2 8-5.2S18 10 18 10s-3 5.2-8 5.2S2 10 2 10z"
                    />
                    <circle cx="10" cy="10" r="2.4" />
                  </g>
                  <g class="lash">
                    <path
                      d="M3 10.4c2 2.4 4.4 3.4 7 3.4s5-1 7-3.4M6 13l-1 1.6M10 14v1.8M14 13l1 1.6"
                    />
                  </g>
                </svg>
              </button>
            </div>
            <p class="u403-msg" data-login-message aria-live="polite"></p>
            <button type="submit" class="u403-go">
              <span>Đăng nhập</span><i aria-hidden="true"></i
              ><svg viewBox="0 0 22 22" aria-hidden="true">
                <path d="M5.5 11.5l4 4L17 7.5" />
              </svg>
            </button>
          </form>
          <p
            class="u403-live"
            data-login-status
            role="status"
            aria-live="polite"
          ></p>
        </div>

        <p class="auth-switch">
          Chưa có tài khoản? <a href="/dang-ky">Tạo tài khoản</a>
        </p>
      </div>
    </section>
  </div>
</main>
<div class="toast" role="status" aria-live="polite" data-toast></div>
