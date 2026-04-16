<?php
/**
 * ============================================================
 *  FoodRush — Database Setup Script
 * ============================================================
 *  KHÔNG require db-connect.php (tránh lỗi "con gà quả trứng")
 *  Tự khởi tạo kết nối mysqli mới hoàn toàn.
 * ============================================================
 */

// ── Cấu hình kết nối ──
$host     = 'localhost';
$user     = 'root';
$pass     = '';
$dbname   = 'food_delivery_db';

// ── Biến hiển thị ──
$message     = '';
$messageType = '';

// ── Xử lý khi nhấn nút "Chạy Setup" ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'install') {

    try {
        // ────────────────────────────────────────────
        // BƯỚC 1: Kết nối MySQL Server
        //         Chỉ truyền host, user, pass
        //         KHÔNG truyền tên database
        // ────────────────────────────────────────────
        $conn = new mysqli($host, $user, $pass);

        if ($conn->connect_error) {
            throw new Exception("Không thể kết nối MySQL Server: " . $conn->connect_error);
        }

        $conn->set_charset("utf8mb4");

        // ────────────────────────────────────────────
        // BƯỚC 2: Tạo Database (nếu chưa tồn tại)
        // ────────────────────────────────────────────
        $sqlCreateDB = "CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";

        if (!$conn->query($sqlCreateDB)) {
            throw new Exception("Lỗi tạo database: " . $conn->error);
        }

        // ────────────────────────────────────────────
        // BƯỚC 3: Chọn database vừa tạo
        // ────────────────────────────────────────────
        if (!$conn->select_db($dbname)) {
            throw new Exception("Không thể chọn database '$dbname': " . $conn->error);
        }

        // ────────────────────────────────────────────
        // BƯỚC 4: Đọc file schema.sql
        // ────────────────────────────────────────────
        $schemaPath = __DIR__ . '/includes/schema.sql';

        if (!file_exists($schemaPath)) {
            throw new Exception("Không tìm thấy file: includes/schema.sql");
        }

        $schemaSQL = file_get_contents($schemaPath);

        if ($schemaSQL === false || empty(trim($schemaSQL))) {
            throw new Exception("File schema.sql rỗng hoặc không đọc được.");
        }

        // ────────────────────────────────────────────
        // BƯỚC 5: Thực thi toàn bộ lệnh SQL
        //         bằng mysqli_multi_query()
        //         KHÔNG bỏ qua bất kỳ lệnh nào
        // ────────────────────────────────────────────
        if (!$conn->multi_query($schemaSQL)) {
            throw new Exception("Lỗi thực thi SQL (statement đầu tiên): " . $conn->error);
        }

        // Duyệt qua từng kết quả của multi_query
        $stmtCount = 1;
        do {
            // Lấy kết quả nếu có (SELECT trả về result set)
            if ($result = $conn->store_result()) {
                $result->free();
            }

            // Kiểm tra lỗi ở statement hiện tại
            if ($conn->errno) {
                throw new Exception("Lỗi SQL tại statement #$stmtCount: [" . $conn->errno . "] " . $conn->error);
            }

            $stmtCount++;

        } while ($conn->more_results() && $conn->next_result());

        // Kiểm tra lỗi sau statement cuối cùng
        if ($conn->errno) {
            throw new Exception("Lỗi SQL tại statement #$stmtCount: [" . $conn->errno . "] " . $conn->error);
        }

        // ────────────────────────────────────────────
        // ✅ THÀNH CÔNG — Tạo Database & Bảng OK
        // ────────────────────────────────────────────
        $message  = "<strong>✅ Khởi tạo Database và các Bảng thành công!</strong><br><br>";
        $message .= "• Database: <code>$dbname</code><br>";
        $message .= "• Đã thực thi: <strong>$stmtCount</strong> statements từ <code>schema.sql</code><br><br>";

        // ────────────────────────────────────────────
        // BƯỚC 6 (tuỳ chọn): Import sample-data.sql
        // ────────────────────────────────────────────
        $samplePath = __DIR__ . '/includes/sample-data.sql';

        if (file_exists($samplePath)) {
            $sampleSQL = file_get_contents($samplePath);

            if (!empty(trim($sampleSQL))) {
                if ($conn->multi_query($sampleSQL)) {
                    do {
                        if ($result = $conn->store_result()) {
                            $result->free();
                        }
                    } while ($conn->more_results() && $conn->next_result());

                    if ($conn->errno) {
                        $message .= "⚠️ Sample data gặp lỗi: " . $conn->error . "<br>";
                    } else {
                        $message .= "• 📦 Sample data đã import thành công!<br>";
                    }
                } else {
                    $message .= "⚠️ Lỗi import sample data: " . $conn->error . "<br>";
                }
            }
        }

        $message .= "<br><strong>Bước tiếp theo:</strong><br>";
        $message .= "→ <a href='seed-data.php' style='color:#FF4D24;font-weight:bold'>Chạy Seed Data</a> để tạo tài khoản test (password hash đúng chuẩn bcrypt)<br>";
        $message .= "→ <a href='index.php' style='color:#FF4D24;font-weight:bold'>Về Trang Chủ</a>";
        $messageType = "green";

        $conn->close();

    } catch (Exception $e) {
        // ────────────────────────────────────────────
        // ❌ BẮT LỖI — In chi tiết để dễ gỡ rối
        // ────────────────────────────────────────────
        $message  = "<strong>❌ Setup thất bại!</strong><br><br>";
        $message .= "<strong>Chi tiết lỗi SQL:</strong><br>";
        $message .= "<code style='display:block;background:#FFF5F5;padding:12px;border-radius:8px;margin-top:8px;word-break:break-all;font-size:13px;line-height:1.6'>";
        $message .= htmlspecialchars($e->getMessage());
        $message .= "</code><br>";
        $message .= "<strong>Gợi ý:</strong><br>";
        $message .= "• Kiểm tra file <code>includes/schema.sql</code> có đúng cú pháp SQL không.<br>";
        $message .= "• Đảm bảo MySQL Server đang chạy (XAMPP → Start MySQL).<br>";
        $message .= "• Nếu bảng đã tồn tại, hãy DROP database trong phpMyAdmin rồi chạy lại.";
        $messageType = "red";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FoodRush — Database Setup</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', sans-serif;
      background: linear-gradient(135deg, #FFF5F2 0%, #F8F9FA 50%, #FFF5F2 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 20px;
    }
    .card {
      background: #fff;
      padding: 40px;
      border-radius: 24px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.08);
      max-width: 580px;
      width: 100%;
      text-align: center;
    }
    .logo {
      width: 56px; height: 56px;
      background: #FF4D24;
      border-radius: 16px;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 24px;
    }
    h1 {
      font-family: 'Poppins', sans-serif;
      color: #1A1A1A;
      font-weight: 800;
      font-size: 24px;
      margin-bottom: 8px;
    }
    .subtitle { color: #6B7280; font-size: 14px; margin-bottom: 8px; line-height: 1.6; }
    .info-line { color: #9CA3AF; font-size: 13px; margin-bottom: 24px; }
    .info-line code { background: #F3F4F6; padding: 2px 6px; border-radius: 4px; font-size: 12px; }
    .btn {
      background: #FF4D24; color: #fff; border: none;
      padding: 14px 28px; border-radius: 14px;
      font-weight: 700; cursor: pointer; font-size: 16px;
      font-family: 'Inter', sans-serif;
      transition: all 0.2s;
      display: inline-flex; align-items: center; gap: 8px;
    }
    .btn:hover { background: #E03D18; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(255,77,36,.3); }
    .btn:active { transform: translateY(0); }
    .msg {
      padding: 20px;
      border-radius: 14px;
      margin-top: 24px;
      font-size: 14px;
      line-height: 1.8;
      text-align: left;
    }
    .msg a { text-decoration: none; }
    .msg a:hover { text-decoration: underline; }
    code { font-family: 'Courier New', monospace; }
  </style>
</head>
<body>
  <div class="card">

    <!-- Logo icon -->
    <div class="logo">
      <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
      </svg>
    </div>

    <h1>FoodRush — Database Setup</h1>
    <p class="subtitle">Nhấn nút bên dưới để tự động tạo database, tạo các bảng và import dữ liệu mẫu.</p>
    <p class="info-line">
      DB: <code><?php echo $dbname; ?></code> &nbsp;|&nbsp;
      Schema: <code>includes/schema.sql</code> &nbsp;|&nbsp;
      Server: <code><?php echo $host; ?></code>
    </p>

    <!-- Form submit -->
    <form method="POST">
      <input type="hidden" name="action" value="install">
      <button type="submit" class="btn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
        Chạy Setup
      </button>
    </form>

    <!-- Kết quả -->
    <?php if ($message): ?>
    <div class="msg" style="background: <?php echo $messageType === 'green' ? '#DEF7EC' : '#FDE8E8'; ?>; color: <?php echo $messageType === 'green' ? '#03543F' : '#9B1C1C'; ?>;">
      <?php echo $message; ?>
    </div>
    <?php endif; ?>

  </div>
</body>
</html>
