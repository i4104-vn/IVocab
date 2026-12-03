import { BasePage } from '../common/base-page.js';

export default class LoginPage extends BasePage {
  init() {
    const { $one, $all, api, messageFrom, setAccount, safeNextPath, navigateTo } = this;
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
          window.setTimeout(() => navigateTo(safeNextPath()), 450);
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
}
