<?php
require_once 'header.php';
// request_medstat_form.php
// ฟอร์มคำขอข้อมูลสถิติทางการแพทย์ + บันทึกลงฐานข้อมูล + อัปโหลดไฟล์ + Prefill จาก session

session_start();

// ===== เชื่อมระบบล็อกอิน/ส่วนหัว (ถ้ามี) =====
// ปรับให้เข้ากับโปรเจกต์ของคุณได้เลย
// require_once 'auth_counter.php';
// require_once 'header.php';
require_once __DIR__ . '/db_con/db.php'; // ควรเตรียมตัวแปร $pdo (PDO)

// ===== ดึงชื่อและแผนกจาก session เพื่อนำมา prefill =====
$sessionFullname  = $_SESSION['fullname']  ?? $_SESSION['user_fullname'] ?? '';
$sessionDept      = $_SESSION['department'] ?? $_SESSION['deptname'] ?? '';
$sessionPhone     = $_SESSION['phone']      ?? '';
$prefillName = $sessionFullname;
$prefillDept = $sessionDept;
// ===== CSRF แบบง่าย ๆ =====
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf_token = $_SESSION['csrf_token'];

// ===== ค่าคงที่ของไฟล์ =====
$UPLOAD_DIR       = __DIR__ . '/uploads/medstat';
$UPLOAD_DIR_URL   = 'uploads/medstat'; // ใช้ประกอบลิงก์แสดงไฟล์
$ALLOWED_EXT      = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png'];
$ALLOWED_MIME     = [
    'application/pdf',
    'application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'image/jpeg','image/png'
];
$MAX_FILE_SIZE_MB = 10; // ต่อไฟล์
$MAX_FILES        = 5;  // ต่อคำขอ

if (!is_dir($UPLOAD_DIR)) {
    @mkdir($UPLOAD_DIR, 0775, true);
}

// ===== Helper for old values =====
function old($name, $default='') { return isset($_POST[$name])? htmlspecialchars($_POST[$name]) : $default; }
function old_arr($name) { return isset($_POST[$name]) && is_array($_POST[$name]) ? $_POST[$name] : []; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ----- ตรวจ CSRF -----
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Security token ไม่ถูกต้อง';
    }

    // ----- รับค่า -----
    $request_date = trim($_POST['request_date'] ?? '');
    $subject      = trim($_POST['subject'] ?? '');
    $requester_name = trim($_POST['requester_name'] ?? '');
$requester_dept = trim($_POST['requester_dept'] ?? '');
$requester      = trim($requester_name . ($requester_dept ? ' / ' . $requester_dept : ''));
$phone        = trim($_POST['phone'] ?? '');
    $detail       = trim($_POST['detail'] ?? '');

    $purpose      = old_arr('purpose');
    $purpose_csv  = implode(',', $purpose);
    $purpose_other= trim($_POST['purpose_other_text'] ?? '');

    $send_method   = old_arr('send_method');
    $send_csv      = implode(',', $send_method);
    $send_other    = trim($_POST['send_other_text'] ?? '');

    $sign_requester   = trim($_POST['sign_requester'] ?? '');
    $sign_receiver    = trim($_POST['sign_receiver'] ?? '');
    $sign_provider    = trim($_POST['sign_provider'] ?? '');
    $receive_datetime = trim($_POST['receive_datetime'] ?? '');

    $sat_complete  = $_POST['sat_complete'] ?? null;
    $sat_fit       = $_POST['sat_fit'] ?? null;
    $service_score = $_POST['service_score'] ?? null;
    $suggestions   = trim($_POST['suggestions'] ?? '');

    // ----- ตรวจค่าว่างหลัก ๆ -----
    if ($request_date === '') $errors[] = 'กรุณากรอก "วันที่"';
    if ($subject === '')      $errors[] = 'กรุณากรอก "เรื่องที่ขอความ"';
    if ($requester_name === '') $errors[] = 'กรุณากรอก "ชื่อผู้ขอข้อมูล"';
if ($requester_dept === '') $errors[] = 'กรุณากรอก "หน่วยงาน/แผนก"';

    if ($phone === '')        $errors[] = 'กรุณากรอก "เบอร์โทรศัพท์"';
    if ($detail === '')       $errors[] = 'กรุณากรอก "รายละเอียดของข้อมูลที่ต้องการ"';
    if (!$purpose)            $errors[] = 'กรุณาเลือก "วัตถุประสงค์" อย่างน้อย 1 ข้อ';
    if (!$send_method)        $errors[] = 'กรุณาเลือก "ช่องทางการจัดส่งข้อมูล" อย่างน้อย 1 ช่องทาง';

    // ----- ตรวจไฟล์ -----
    $filesMeta = [];
    if (!empty($_FILES['attachments']['name'][0])) {
        $count = count($_FILES['attachments']['name']);
        if ($count > $MAX_FILES) {
            $errors[] = "อัปโหลดได้ไม่เกิน {$MAX_FILES} ไฟล์ต่อคำขอ";
        }
        for ($i=0; $i<$count; $i++) {
            $err  = $_FILES['attachments']['error'][$i];
            if ($err === UPLOAD_ERR_NO_FILE) continue;
            if ($err !== UPLOAD_ERR_OK) { $errors[] = 'อัปโหลดไฟล์ล้มเหลว (error code: '.$err.')'; continue; }

            $name = $_FILES['attachments']['name'][$i];
            $size = (int)$_FILES['attachments']['size'][$i];
            $tmp  = $_FILES['attachments']['tmp_name'][$i];
            $type = mime_content_type($tmp);
            $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if ($size > $MAX_FILE_SIZE_MB*1024*1024) {
                $errors[] = "$name เกินขนาด {$MAX_FILE_SIZE_MB}MB";
                continue;
            }
            if (!in_array($ext, $ALLOWED_EXT) || ($type && !in_array($type, $ALLOWED_MIME))) {
                $errors[] = "$name ประเภทไฟล์ไม่อนุญาต";
                continue;
            }
            $filesMeta[] = compact('name','size','tmp','type','ext');
        }
    }

    // ----- บันทึกฐานข้อมูลถ้าไม่มี error -----
    if (!$errors) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO medstat_requests
                (request_date, subject, requester, phone, detail, purpose_csv, purpose_other, send_method_csv, send_other,
                 sign_requester, sign_receiver, sign_provider, receive_datetime, sat_complete, sat_fit, service_score,
                 suggestions, created_by, created_ip)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $request_date,
                $subject,
                $requester,
                $phone,
                $detail,
                $purpose_csv,
                $purpose_other ?: null,
                $send_csv,
                $send_other ?: null,
                $sign_requester ?: null,
                $sign_receiver ?: null,
                $sign_provider ?: null,
                $receive_datetime ?: null,
                $sat_complete ?: null,
                $sat_fit ?: null,
                $service_score ?: null,
                $suggestions ?: null,
                $sessionFullname ?: null,
                $_SERVER['REMOTE_ADDR'] ?? null
            ]);

            $newId = (int)$pdo->lastInsertId();

            // บันทึกไฟล์ (ถ้ามี)
            if ($filesMeta) {
                $fs = $pdo->prepare("INSERT INTO medstat_request_files (request_id, file_name, file_path, file_size, mime_type)
                                     VALUES (?,?,?,?,?)");
                foreach ($filesMeta as $fm) {
                    $safeBase = date('Ymd_His') . '_' . bin2hex(random_bytes(4));
                    $newFile  = $safeBase . '.' . $fm['ext'];
                    $destPath = $UPLOAD_DIR . '/' . $newFile;
                    if (!move_uploaded_file($fm['tmp'], $destPath)) {
                        throw new RuntimeException('ย้ายไฟล์ไม่สำเร็จ: '.$fm['name']);
                    }
                    $publicPath = $UPLOAD_DIR_URL . '/' . $newFile;
                    $fs->execute([$newId, $fm['name'], $publicPath, $fm['size'], $fm['type']]);
                }
            }

            $pdo->commit();

            // สำเร็จ -> ไปหน้าแสดงผลเพื่อพิมพ์
            header('Location: request_medstat_view.php?id=' . $newId . '&saved=1');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'เกิดข้อผิดพลาดระหว่างบันทึก: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>แบบฟอร์มขอข้อมูลสถิติทางการแพทย์ - รพ.แม่สอด</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
  body{background:#f8f9fa}
  .card{box-shadow:0 6px 20px rgba(0,0,0,.06)}
  .required::after{content:" *";color:#dc3545}
  .pdpa-box{border:2px solid #6c757d;padding:14px;border-radius:10px;background:#fff}
  .btn-danger,.btn-outline-danger{border-radius:12px}
  @media print{.no-print{display:none!important}.card{box-shadow:none;border:0}}
</style>
</head>
<body>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h1 class="h4 m-0">แบบฟอร์มขอข้อมูลสถิติทางการแพทย์ - โรงพยาบาลแม่สอด</h1>
    <div class="text-muted small">FR – MIC – 009, R – 0 (30 พ.ค. 2568)</div>
  </div>

  <div class="card">
    <div class="card-body">
      <form method="post" enctype="multipart/form-data" id="reqForm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label required">วันที่</label>
            <input type="date" class="form-control" name="request_date" value="<?= old('request_date', date('Y-m-d')) ?>">
          </div>
          <div class="col-md-9">
            <label class="form-label required">เรื่องที่ขอความ</label>
            <input type="text" class="form-control" name="subject" value="<?= old('subject') ?>" placeholder="เช่น ขอข้อมูลสถิติผู้ป่วยนอก ปีงบประมาณ 2568">
          </div>
          <div class="col-md-4">
  <label class="form-label required">ชื่อ-สกุลผู้ขอข้อมูล</label>
  <input type="text" class="form-control" name="requester_name" value="<?= old('requester_name', $prefillName) ?>" placeholder="ชื่อ-สกุล">
</div>
<div class="col-md-4">
  <label class="form-label required">หน่วยงาน/แผนก</label>
  <input type="text" class="form-control" name="requester_dept" value="<?= old('requester_dept', $prefillDept) ?>" placeholder="เช่น กลุ่มงานข้อมูล/OPD">
</div>
<div class="col-md-4">
  <label class="form-label required">เบอร์โทรศัพท์</label>
  <input type="tel" class="form-control" name="phone" value="<?= old('phone', $sessionPhone) ?>" placeholder="เช่น 055-xxx-xxx หรือ 08x-xxx-xxxx">
</div>
          <div class="col-12">
            <label class="form-label required">รายละเอียดของข้อมูลที่ต้องการ</label>
            <textarea class="form-control" name="detail" rows="4" placeholder="ระบุประเภท, ช่วงเวลา, หน่วยนับ, เงื่อนไขคัดกรอง ฯลฯ"><?= old('detail') ?></textarea>
          </div>
        </div>

        <hr class="my-4">

        <div class="row g-3">
          <div class="col-12">
            <div class="fw-semibold mb-2 required">วัตถุประสงค์การนำข้อมูลไปใช้</div>
            <?php $purposeOld = old_arr('purpose'); $purposes=['การรักษา','การพัฒนา','การศึกษา','การวิจัย'];
              foreach ($purposes as $i=>$p): ?>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="p<?= $i ?>" name="purpose[]" value="<?= $p ?>" <?= in_array($p,$purposeOld)?'checked':'' ?>>
                <label class="form-check-label" for="p<?= $i ?>"><?= $p ?></label>
              </div>
            <?php endforeach; ?>
            <div class="mt-2">
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="pOther" name="purpose[]" value="อื่นๆ" <?= in_array('อื่นๆ',$purposeOld)?'checked':'' ?>>
                <label class="form-check-label" for="pOther">อื่น ๆ</label>
              </div>
              <input type="text" class="form-control d-inline-block ms-2" style="max-width:360px" name="purpose_other_text" value="<?= old('purpose_other_text') ?>" placeholder="ระบุวัตถุประสงค์เพิ่มเติม (ถ้ามี)">
            </div>
          </div>
        </div>

        <hr class="my-4">

        <div class="row g-3">
          <div class="col-12">
            <div class="fw-semibold mb-2 required">ช่องทางการจัดส่งข้อมูล</div>
            <?php $sendOld = old_arr('send_method'); $methods=['เอกสาร','Email','Line']; foreach ($methods as $i=>$m): ?>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="s<?= $i ?>" name="send_method[]" value="<?= $m ?>" <?= in_array($m,$sendOld)?'checked':'' ?>>
                <label class="form-check-label" for="s<?= $i ?>"><?= $m ?></label>
              </div>
            <?php endforeach; ?>
            <div class="mt-2">
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="sOther" name="send_method[]" value="อื่นๆ" <?= in_array('อื่นๆ',$sendOld)?'checked':'' ?>>
                <label class="form-check-label" for="sOther">อื่น ๆ</label>
              </div>
              <input type="text" class="form-control d-inline-block ms-2" style="max-width:360px" name="send_other_text" value="<?= old('send_other_text') ?>" placeholder="เช่น ส่งเป็นไฟล์ Excel ผ่านระบบภายใน">
            </div>
          </div>
        </div>

        <hr class="my-4">

        <!-- แนบไฟล์ -->
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">ไฟล์แนบ (สูงสุด <?= $MAX_FILES ?> ไฟล์, ไม่เกิน <?= $MAX_FILE_SIZE_MB ?>MB/ไฟล์)</label>
            <input type="file" class="form-control" name="attachments[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
            <div class="form-text">อนุญาต: PDF, Word, Excel, JPG, PNG</div>
          </div>
        </div>

        <hr class="my-4">

        <div class="mt-4 d-flex gap-2 no-print">
  <button type="submit" class="btn btn-danger px-4">บันทึกคำขอ</button>
  <button type="reset" class="btn btn-outline-danger px-4">ล้างค่า</button>
  <button type="button" class="btn btn-outline-secondary px-4" onclick="window.print()">พิมพ์</button>
</div>
</form>
    </div>
  </div>
</div>

<?php if ($errors): ?>
<script>
  Swal.fire({icon:'error',title:'กรอกข้อมูลไม่ครบหรือไม่ถูกต้อง',html:`<div class="text-start"><?php foreach($errors as $e){echo '• '.htmlspecialchars($e).'<br>'; } ?></div>`});
</script>
<?php endif; ?>
</body>
</html>