<main class="page-content">
  <section class="page-head">
    <div>
      <p class="eyebrow">
        <a class="text-link" href="/thu-vien">Bộ từ của tôi</a> / Danh sách từ
      </p>
      <h1 data-words-title>Danh sách từ</h1>
      <p class="page-subtitle" data-words-summary>
        Từ đã thuộc được đánh dấu. Chọn một từ để cập nhật trạng thái.
      </p>
    </div>
    <a class="btn btn-primary" data-start-package href="/hoc/<?= $escape($packageId) ?>"
      >▶ Bắt đầu học</a
    >
  </section>
  <div class="word-page-grid">
    <section class="section-panel">
      <div class="section-head">
        <div>
          <h2 class="section-title">Trạng thái từ</h2>
          <p class="section-subtitle">
            Đánh dấu từ đã thuộc hoặc đưa về ôn tập
          </p>
        </div>
        <span class="status-pill" data-words-progress>Đang tải…</span>
      </div>
      <div class="word-table-container" data-word-list aria-busy="true">
        <div class="word-table-loading" data-word-loading role="status">
          <span class="word-table-spinner" aria-hidden="true"></span
          ><span data-word-loading-text>Đang tải danh sách từ…</span>
        </div>
        <div class="word-table-scroll" data-word-table hidden>
          <table class="word-table">
            <thead>
              <tr>
                <th scope="col">Từ</th>
                <th scope="col">Nghĩa</th>
                <th scope="col">Loại từ</th>
                <th scope="col">Trạng thái</th>
              </tr>
            </thead>
            <tbody data-word-rows></tbody>
          </table>
        </div>
      </div>
    </section>
    <aside>
      <div class="word-side-note">
        <p class="eyebrow">Học bộ từ này</p>
        <h2 data-note-title>Bộ từ</h2>
        <p data-note-description>
          Thông tin và tiến độ sẽ được tải từ thư viện của bạn.
        </p>
        <div class="progress-wrap">
          <progress
            class="progress-track"
            aria-label="Tiến độ học bộ từ"
            data-word-progress
            value="0"
            max="100"
          >
            0%</progress
          ><span class="progress-label" data-word-percent>—</span>
        </div>
        <a
          class="btn btn-primary word-start-button"
          data-start-package
          href="/hoc/<?= $escape($packageId) ?>"
          >Bắt đầu buổi học</a
        >
      </div>
      <div class="word-shortcuts">
        <div class="shortcut-row">
          <kbd>Space</kbd><span>Xem ví dụ cách dùng</span>
        </div>
        <div class="shortcut-row">
          <kbd>→</kbd><span>Đánh dấu đã thuộc</span>
        </div>
        <div class="shortcut-row"><kbd>←</kbd><span>Đưa vào ôn tập</span></div>
      </div>
      <p class="word-community-note">
        Bộ từ cộng đồng sau khi lưu sẽ trở thành bản sao riêng. Chỉnh sửa từ tại
        đây không làm thay đổi bộ từ công khai.
      </p>
    </aside>
  </div>
</main>
<div class="toast" role="status" aria-live="polite" data-toast></div>
