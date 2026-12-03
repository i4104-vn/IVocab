import { BasePage } from '../common/base-page.js';

export default class SignupPage extends BasePage {
  init() {
    const { $one, api, messageFrom, showToast, setAccount, navigateTo } = this;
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
          window.setTimeout(() => navigateTo('/'), 350);
        })
        .fail((xhr) => showToast(messageFrom(xhr, 'Không tạo được tài khoản.')))
        .always(() => {
          if (submit) { submit.disabled = false; submit.removeAttribute('aria-busy'); }
        });
    });
  }
}
