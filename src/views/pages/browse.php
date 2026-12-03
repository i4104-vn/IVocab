<main class="page-content">
  <section class="page-head">
    <div>
      <p class="eyebrow">THƯ VIỆN CỘNG ĐỒNG</p>
      <h1>Khám phá bộ từ mới</h1>
      <p class="page-subtitle">
        Tìm bộ từ phù hợp, lưu bản sao riêng và học theo nhịp của bạn.
      </p>
    </div>
    <a class="btn btn-soft" href="/thu-vien">Bộ từ của tôi</a>
  </section>
  <section class="section-panel explore-panel">
    <div class="section-head">
      <div>
        <h2 class="section-title">Khám phá bộ từ</h2>
        <p class="section-subtitle">Tìm kiếm và so sánh thông tin từng bộ</p>
      </div>
      <span class="status-pill" data-public-total>Đang tải…</span>
    </div>
    <div class="explore-grid">
      <div class="explore-results">
        <div class="explore-tools">
          <label class="search-control">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <circle cx="10.8" cy="10.8" r="6.8"></circle>
              <path d="m16 16 5 5"></path>
            </svg>
            <input
              type="search"
              data-public-search
              placeholder="Tìm tên bộ từ, tác giả hoặc chủ đề"
              autocomplete="off"
              aria-label="Tìm tên bộ từ, tác giả hoặc chủ đề"
            />
          </label>
          <span class="results-count" data-package-count>Đang tải…</span>
        </div>
        <div class="explore-table-scroll">
          <table class="explore-table">
            <thead>
              <tr>
                <th scope="col">Bộ từ</th>
                <th scope="col">Tác giả</th>
                <th scope="col">Chủ đề</th>
                <th scope="col">Trình độ</th>
                <th scope="col">Số từ</th>
                <th scope="col">Cập nhật</th>
              </tr>
            </thead>
            <tbody data-public-packages>
              <tr>
                <td colspan="6" class="empty-state">Đang tải bộ từ…</td>
              </tr>
            </tbody>
          </table>
          <div class="empty-state" data-package-empty hidden>
            Không tìm thấy bộ từ phù hợp. Hãy thử tên khác, tác giả hoặc chủ đề.
          </div>
        </div>
      </div>
      <aside class="browse-detail" aria-live="polite">
        <p class="eyebrow" data-detail-category>THƯ VIỆN CỘNG ĐỒNG</p>
        <h2 data-detail-title>Chọn một bộ từ</h2>
        <p data-detail-description>Thông tin bộ từ sẽ hiển thị tại đây.</p>
        <p class="detail-byline">
          <span>Tác giả:</span> <strong data-detail-author>—</strong
          ><span class="detail-updated" data-detail-updated></span>
        </p>
        <div class="browse-facts">
          <span class="fact-pill" data-detail-count>—</span
          ><span class="fact-pill" data-detail-level>—</span
          ><span class="fact-pill">Bộ từ cộng đồng</span>
        </div>
        <p>
          Khi lưu, bạn sẽ có một bản sao riêng trong thư viện. Mọi chỉnh sửa chỉ
          áp dụng cho bản sao này.
        </p>
        <div class="browse-detail-actions">
          <button
            class="btn btn-primary"
            type="button"
            data-save-public-package
          >
            Lưu bộ từ</button
          ><button
            class="btn btn-soft"
            type="button"
            data-open-preview
            aria-haspopup="dialog"
          >
            Xem trước
          </button>
        </div>
      </aside>
    </div>
  </section>
</main>
<dialog
  class="preview-dialog"
  data-preview-modal
  aria-labelledby="preview-title"
>
  <div class="preview-dialog-layout">
    <header class="preview-dialog-header">
      <div>
        <p class="eyebrow">XEM TRƯỚC BỘ TỪ</p>
        <h2 id="preview-title" data-preview-title></h2>
        <p data-preview-summary></p>
      </div>
      <button
        class="icon-button"
        type="button"
        data-close-preview
        aria-label="Đóng cửa sổ xem trước"
      >
        ×
      </button>
    </header>
    <div class="preview-table-scroll">
      <table class="preview-table">
        <thead>
          <tr>
            <th scope="col">#</th>
            <th scope="col">Từ tiếng Anh</th>
            <th scope="col">Nghĩa tiếng Việt</th>
          </tr>
        </thead>
        <tbody data-preview-words></tbody>
      </table>
    </div>
    <footer class="preview-dialog-footer">
      <span data-preview-count></span
      ><button class="btn btn-soft" type="button" data-close-preview>
        Đóng
      </button>
    </footer>
  </div>
</dialog>
<div class="toast" role="status" aria-live="polite" data-toast></div>
