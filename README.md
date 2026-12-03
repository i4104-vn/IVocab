# IVocab PHP MVC

Ứng dụng PHP MVC gọn nhẹ, dùng PDO và ORM nội bộ, không cần framework bên ngoài.

## Yêu cầu

- PHP 8.1 trở lên
- PDO và driver SQLite, MySQL hoặc PostgreSQL tương ứng
- Apache với `mod_rewrite` nếu chạy qua Apache

## Khởi chạy

1. Sao chép `.env.example` thành `.env`.
2. Tạo `JWT_SECRET` ngẫu nhiên dài ít nhất 32 ký tự, ví dụ bằng `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`.
3. Chọn `DB_CONNECTION=sqlite`, `mysql` hoặc `pgsql` và điền thông tin kết nối.
4. Chạy `php bin/console.php migrate`.
5. Chạy `php -S localhost:8080 -t public public/router.php`.
6. Mở `http://localhost:8080`.

Để nạp dữ liệu minh họa, chạy `php bin/console.php seed`. Tài khoản mẫu: `demo@ivocab.app`, mật khẩu `IVocabDemo2026!`.

Trên môi trường thật, đặt `APP_ENV=production`, `APP_DEBUG=false`, dùng HTTPS và giữ `COOKIE_SECURE` mặc định để cookie chỉ được gửi qua HTTPS.

## Docker

1. Sao chép `.env.example` thành `.env` và đặt `JWT_SECRET`.
2. Chạy `docker compose --project-directory . -f docker/docker-compose.yml up --build -d --wait`.
3. Chạy `docker compose --project-directory . -f docker/docker-compose.yml exec web php bin/console.php migrate`.
4. Mở `http://localhost:8080`.

SQLite được dùng mặc định và lưu trong volume `ivocab-storage`. Để dùng MySQL, đặt `DB_CONNECTION=mysql`, `DB_HOST=mysql`, `DB_PORT=3306`, cùng tên database, user và password trong `.env`, sau đó khởi động bằng `docker compose --project-directory . -f docker/docker-compose.yml --profile mysql up --build -d --wait`. Để dùng PostgreSQL, đặt `DB_CONNECTION=pgsql`, `DB_HOST=postgres`, `DB_PORT=5432` và khởi động với `--profile postgres`. MySQL và PostgreSQL có healthcheck và volume dữ liệu riêng.

Khi triển khai Apache, đặt document root vào thư mục `public/`. Mã nguồn và dữ liệu nằm ngoài document root. Tài nguyên tĩnh nằm trong `public/assets/`. Nếu cần giữ document root ở thư mục dự án, `.htaccess` gốc sẽ chuyển tài nguyên và request ứng dụng vào `public/`.

## Cấu trúc

- `src/apps/core/`: ứng dụng, router, request, response và DI container
- `src/apps/engine/database/`: PDO, schema, query builder, ORM và migrations
- `src/apps/engine/views/`: bộ render view
- `src/apps/libs/`: JWT và thư viện nội bộ
- `src/controllers/`, `src/models/`, `src/services/`: các lớp MVC
- `src/routers/`: tuyến web và API `/api/v2`
- `src/views/layouts/` và `src/views/pages/`: layout và trang HTML được ghép qua view engine
- `public/assets/css/`, `public/assets/js/`: CSS và JavaScript phía trình duyệt
- `public/assets/vendor/`: thư viện phía trình duyệt được đóng gói cục bộ
- `storage/`: SQLite và dữ liệu runtime

## API

- `GET /api/v2/health`
- `POST /api/v2/auth/register`
- `POST /api/v2/auth/login`
- `POST /api/v2/auth/logout`
- `GET /api/v2/auth/me`
- `GET /api/v2/dashboard?month=YYYY-MM`
- `GET /api/v2/explore?q=&category=&page=&limit=`
- `GET /api/v2/explore/{id}` (tối đa 100 từ xem trước)
- `GET|POST /api/v2/packages`
- `GET /api/v2/packages/categories` (chủ đề của bộ riêng và bộ công khai)
- `GET|PATCH|DELETE /api/v2/packages/{id}`
- `POST /api/v2/packages/{id}/save`
- `POST /api/v2/packages/{id}/words`
- `PATCH|DELETE /api/v2/packages/{id}/words/{wordId}`

Các API trả JSON theo dạng `{ "data": ... }` hoặc `{ "error": { "message": ... } }`. Token JWT được lưu trong cookie HttpOnly, SameSite=Lax; JavaScript không đọc token. Các thao tác ghi kiểm tra Origin khi request có gửi Origin.

## ORM

Model kế thừa `App\Apps\Engine\Database\Model` để dùng `query()`, `create()`, `update()` và `delete()`. Lọc dữ liệu qua `query()->where(...)->get()`, `first()`, `find()`, `count()`, `update()` hoặc `delete()`. Giá trị điều kiện luôn truyền qua prepared statement; tên bảng và cột được kiểm tra trước khi truy vấn. Migrations khai báo schema bằng `TableDefinition`, không viết câu SQL trong migration.
