<main class="page-content package-form-page">
  <section class="page-head">
    <div>
      <p class="eyebrow" data-form-eyebrow>BỘ TỪ CÁ NHÂN</p>
      <h1 data-form-title>Tạo bộ từ mới</h1>
      <p class="page-subtitle" data-form-subtitle>
        Thêm từ ở bảng bên trái và quản lý thông tin bộ ở bên phải.
      </p>
    </div>
    <a class="btn btn-soft" href="/thu-vien">Quay lại thư viện</a>
  </section>
  <form class="package-form-layout" data-package-form novalidate>
    <section
      class="section-panel package-words-panel"
      aria-labelledby="package-words-title"
    >
      <div class="section-head package-words-head">
        <div>
          <h2 class="section-title" id="package-words-title">Danh sách từ</h2>
          <p class="section-subtitle">
            Nhập từ và nghĩa tiếng Việt theo từng hàng.
          </p>
        </div>
        <span class="status-pill" data-package-count>0 từ</span>
      </div>
      <div class="package-words-scroll">
        <table class="package-words-table">
          <thead>
            <tr>
              <th scope="col">#</th>
              <th scope="col">Từ tiếng Anh</th>
              <th scope="col">Nghĩa tiếng Việt</th>
              <th scope="col"><span class="sr-only">Thao tác</span></th>
            </tr>
          </thead>
          <tbody data-package-words></tbody>
        </table>
      </div>
      <button
        class="btn btn-soft package-add-row"
        type="button"
        data-add-package-word
      >
        ＋ Thêm hàng
      </button>
    </section>
    <aside class="package-info-card" aria-labelledby="package-info-title">
      <div class="package-info-top">
        <span class="package-art" aria-hidden="true">✦</span
        ><span class="status-pill" data-package-visibility>Riêng tư</span>
      </div>
      <h2 class="section-title" id="package-info-title">Thông tin bộ từ</h2>
      <p class="section-subtitle package-info-note">
        Thông tin sẽ hiển thị trong Khám phá khi bạn công khai bộ từ.
      </p>
      <div class="package-meta-fields">
        <div>
          <label class="field-label" for="package-name">Tên bộ từ</label
          ><input
            class="text-input"
            id="package-name"
            data-package-name
            maxlength="60"
            placeholder="Ví dụ: Tiếng Anh khi đi du lịch"
          />
        </div>
        <div class="package-meta-split">
          <div>
            <label class="field-label" for="package-category">Chủ đề</label>
            <div class="topic-combobox" data-topic-combobox>
              <input
                class="text-input"
                id="package-category"
                data-package-category
                type="text"
                maxlength="100"
                autocomplete="off"
                role="combobox"
                aria-autocomplete="list"
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-controls="package-category-options"
                placeholder="Nhập hoặc chọn chủ đề"
              /><button
                class="topic-combobox-toggle"
                type="button"
                data-topic-toggle
                aria-label="Hiện chủ đề đã lưu"
                aria-expanded="false"
                tabindex="0"
              >
                <svg viewBox="0 0 16 16" aria-hidden="true">
                  <path d="m4 6 4 4 4-4" />
                </svg>
              </button>
              <div
                class="topic-options"
                id="package-category-options"
                data-topic-options
                role="listbox"
                aria-label="Chủ đề đã lưu"
                hidden
              ></div>
            </div>
          </div>
          <div>
            <label class="field-label" for="package-level">Trình độ</label
            ><select class="text-input" id="package-level" data-package-level>
              <option>Mọi trình độ</option>
              <option>Sơ cấp</option>
              <option>Trung cấp</option>
              <option>Nâng cao</option>
            </select>
          </div>
        </div>
        <div>
          <label class="field-label" for="package-description">Mô tả</label
          ><textarea
            class="text-input text-area"
            id="package-description"
            data-package-description
            rows="3"
            maxlength="240"
            placeholder="Mô tả ngắn về bộ từ"
          ></textarea>
        </div>
      </div>
      <div class="package-form-summary">
        <div>
          <span>Trạng thái lưu</span
          ><strong data-package-save-status>Chưa lưu</strong>
        </div>
        <div><span>Tác giả</span><strong data-package-author>—</strong></div>
        <div>
          <span>Số từ</span><strong data-package-count-copy>0 từ</strong>
        </div>
      </div>
      <div class="package-form-actions">
        <button class="btn btn-primary" type="submit" data-save-package>
          Lưu bộ từ</button
        ><button
          class="btn btn-soft"
          type="button"
          data-toggle-package-public
          aria-pressed="false"
        >
          Công khai bộ từ
        </button>
      </div>
      <p class="package-local-note">
        Các thay đổi được lưu vào thư viện riêng của bạn.
      </p>
    </aside>
  </form>
</main>
<div class="toast" role="status" aria-live="polite" data-toast></div>
