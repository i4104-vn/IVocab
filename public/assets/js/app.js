(function () {
  import('/assets/js/common/application.js')
    .then(({ boot }) => boot())
    .catch((error) => {
      console.error('Không khởi tạo được IVocab:', error);
      const toast = document.querySelector('[data-toast]');
      if (!toast) return;
      toast.textContent = 'Không tải được ứng dụng. Vui lòng tải lại trang.';
      toast.classList.add('is-visible');
    });
})();
