<main class="page-content">
  <section class="page-head">
    <div>
      <p class="eyebrow">KHÔNG GIAN HỌC TẬP</p>
      <h1>Chào mừng trở lại, <span data-user-name>bạn</span></h1>
      <p class="page-subtitle" data-dashboard-summary>
        Đang tải dữ liệu học tập…
      </p>
    </div>
    <a class="btn" id="continue-link" href="/thu-vien"
      ><span aria-hidden="true">▶</span> Học tiếp</a
    >
  </section>
  <section class="metric-grid" aria-label="Tóm tắt học tập">
    <article class="metric-card">
      <div class="metric-top">
        <span>Chuỗi ngày học</span
        ><span class="metric-icon" aria-hidden="true">✦</span>
      </div>
      <p class="metric-value" data-stat="streak">—</p>
      <span class="metric-note">Giữ nhịp học đều đặn</span>
    </article>
    <article class="metric-card">
      <div class="metric-top">
        <span>Từ đã thuộc</span
        ><span class="metric-icon" aria-hidden="true">Aa</span>
      </div>
      <p class="metric-value" data-stat="learned">—</p>
      <span class="metric-note">Trong tất cả bộ từ</span>
    </article>
    <article class="metric-card">
      <div class="metric-top">
        <span>Chuỗi hôm nay</span
        ><span class="metric-icon" aria-hidden="true">↗</span>
      </div>
      <p class="metric-value" data-stat="today">—</p>
      <span class="metric-note">Từ liên tiếp</span>
    </article>
    <article class="metric-card">
      <div class="metric-top">
        <span>Chuỗi dài nhất</span
        ><span class="metric-icon" aria-hidden="true">⌁</span>
      </div>
      <p class="metric-value" data-stat="best">—</p>
      <span class="metric-note">Kỷ lục của bạn</span>
    </article>
  </section>
  <div class="content-grid">
    <section class="section-panel" aria-labelledby="active-title">
      <div class="section-head">
        <div>
          <h2 class="section-title" id="active-title">
            Học tiếp từ nơi bạn dừng
          </h2>
          <p class="section-subtitle">Các bộ từ đã lưu của bạn</p>
        </div>
        <a class="text-link" href="/thu-vien">Xem tất cả ↗</a>
      </div>
      <div class="dashboard-table-scroll">
        <table class="dashboard-table">
          <thead>
            <tr>
              <th scope="col">Bộ từ</th>
              <th scope="col">Chủ đề</th>
              <th scope="col">Số từ</th>
              <th scope="col">Tiến độ</th>
              <th scope="col">Thao tác</th>
            </tr>
          </thead>
          <tbody data-dashboard-list></tbody>
        </table>
      </div>
    </section>
    <aside class="section-panel" aria-labelledby="today-title">
      <div class="section-head">
        <div>
          <h2 class="section-title" id="today-title">Lịch học</h2>
          <p class="section-subtitle">Ngày bạn duy trì thói quen học</p>
        </div>
        <span class="status-pill" data-streak-chip>Đang tải…</span>
      </div>
      <section class="study-calendar" aria-label="Lịch học theo tháng">
        <div class="calendar-toolbar">
          <strong data-calendar-month>Đang tải lịch…</strong>
          <div class="calendar-nav">
            <button type="button" data-calendar-prev aria-label="Tháng trước">
              ‹</button
            ><button type="button" data-calendar-next aria-label="Tháng sau">
              ›
            </button>
          </div>
        </div>
        <div class="calendar-weekdays" aria-hidden="true">
          <span>T2</span><span>T3</span><span>T4</span><span>T5</span
          ><span>T6</span><span>T7</span><span>CN</span>
        </div>
        <div
          class="calendar-grid"
          data-study-calendar
          role="grid"
          aria-label="Ngày trong tháng"
        ></div>
        <div class="calendar-legend">
          <span
            ><i class="legend-flame" aria-hidden="true">🔥</i>Ngày đã học</span
          ><span><i class="legend-today" aria-hidden="true"></i>Hôm nay</span>
        </div>
      </section>
    </aside>
  </div>
</main>
<div class="toast" role="status" aria-live="polite" data-toast></div>
