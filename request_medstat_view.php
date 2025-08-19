<?php
// request_medstat_view.php
session_start();
require_once __DIR__ . '/db_con/db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { die('ไม่พบข้อมูล'); }

$stmt = $pdo->prepare("SELECT * FROM medstat_requests WHERE id = ?");
$stmt->execute([$id]);
$req = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$req) { die('ไม่พบข้อมูล'); }

$files = $pdo->prepare("SELECT * FROM medstat_request_files WHERE request_id = ? ORDER BY id");
$files->execute([$id]);
$files = $files->fetchAll(PDO::FETCH_ASSOC);

function chk($csv, $label) {
    $arr = array_map('trim', explode(',', (string)$csv));
    return in_array($label, $arr) ? '☑' : '☐';
}
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>คำขอข้อมูลสถิติทางการแพทย์ #<?= htmlspecialchars($id) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
  body{background:#fff}
  .sheet{max-width:900px;margin:24px auto;border:1px solid #dee2e6;padding:28px}
  .line{border-bottom:1px dotted #999;margin:4px 0 10px 0}
  .pdpa{border:2px solid #6c757d;padding:12px;border-radius:10px;background:#f8f9fa}
  @media print{.no-print{display:none!important}.sheet{border:0;margin:0;padding:0}}
</style>
</head>
<body>
<div class="sheet">
  <div class="d-flex justify-content-between">
    <div><strong>โรงพยาบาลแม่สอด</strong><br><small>FR – MIC – 009, R – 0 (30 พ.ค. 2568)</small></div>
    <div class="text-end">เลขที่คำขอ: <strong>#<?= htmlspecialchars($req['id']) ?></strong></div>
  </div>

  <h5 class="text-center my-3">แบบฟอร์มการขอข้อมูลสถิติทางการแพทย์ งานข้อมูลทางการแพทย์ โรงพยาบาลแม่สอด</h5>

  <div class="row g-2">
    <div class="col-md-4">วันที่: <span class="line"> <?= htmlspecialchars($req['request_date']) ?> </span></div>
    <div class="col-md-8">เรื่องที่ขอความ: <span class="line"> <?= htmlspecialchars($req['subject']) ?> </span></div>
    <div class="col-md-6">ผู้ขอข้อมูล/แผนก: <span class="line"> <?= htmlspecialchars($req['requester']) ?> </span></div>
    <div class="col-md-6">เบอร์โทรศัพท์: <span class="line"> <?= htmlspecialchars($req['phone']) ?> </span></div>
  </div>

  <div class="mt-2">รายละเอียดของข้อมูลที่ต้องการ:</div>
  <div class="line"></div>
  <div class="mb-2" style="white-space:pre-wrap;"><?= htmlspecialchars($req['detail']) ?></div>

  <div class="mt-2">วัตถุประสงค์การใช้ข้อมูล:</div>
  <ul>
    <li><?= chk($req['purpose_csv'],'การรักษา') ?> การรักษา</li>
    <li><?= chk($req['purpose_csv'],'การพัฒนา') ?> การพัฒนา</li>
    <li><?= chk($req['purpose_csv'],'การศึกษา') ?> การศึกษา</li>
    <li><?= chk($req['purpose_csv'],'การวิจัย') ?> การวิจัย</li>
    <li><?= chk($req['purpose_csv'],'อื่นๆ') ?> อื่น ๆ <?= $req['purpose_other']? ' - '.htmlspecialchars($req['purpose_other']):'' ?></li>
  </ul>

  <div class="mt-2">ช่องทางการจัดส่งข้อมูล:</div>
  <ul>
    <li><?= chk($req['send_method_csv'],'เอกสาร') ?> เอกสาร</li>
    <li><?= chk($req['send_method_csv'],'Email') ?> Email</li>
    <li><?= chk($req['send_method_csv'],'Line') ?> Line</li>
    <li><?= chk($req['send_method_csv'],'อื่นๆ') ?> อื่น ๆ <?= $req['send_other']? ' - '.htmlspecialchars($req['send_other']):'' ?></li>
  </ul>

  <div class="pdpa my-3">
    <strong>การคุ้มครองข้อมูลส่วนบุคคล (PDPA):</strong>
    <div class="small mt-1">ข้อมูลสถิติ/รายงานที่จะจัดทำจะไม่เปิดเผยตัวบุคคล เว้นแต่ได้รับความยินยอมจากเจ้าของข้อมูล และจะใช้ตามวัตถุประสงค์ที่ขอไว้เท่านั้น ตาม พ.ร.บ.คุ้มครองข้อมูลส่วนบุคคล พ.ศ.2562</div>
  </div>

  <div class="row g-2">
    <div class="col-md-4">ผู้ขอข้อมูล (ลงชื่อ): <span class="line"> <?= htmlspecialchars($req['sign_requester'] ?: '-') ?> </span></div>
    <div class="col-md-4">ผู้รับเรื่อง (ลงชื่อ): <span class="line"> <?= htmlspecialchars($req['sign_receiver'] ?: '-') ?> </span></div>
    <div class="col-md-4">ผู้ให้ข้อมูล (ลงชื่อ): <span class="line"> <?= htmlspecialchars($req['sign_provider'] ?: '-') ?> </span></div>
    <div class="col-md-6">เวลาที่ได้รับคำขอ/เวลา/วัน: <span class="line"> <?= htmlspecialchars($req['receive_datetime'] ?: '-') ?> </span></div>
  </div>

  <div class="mt-3">
    <div>แบบประเมินความพึงพอใจ</div>
    <div class="row g-2">
      <div class="col-md-4">ความครบถ้วนของข้อมูล: <span class="line"> <?= htmlspecialchars($req['sat_complete'] ?: '-') ?> </span></div>
      <div class="col-md-4">ความตรงตามความต้องการ: <span class="line"> <?= htmlspecialchars($req['sat_fit'] ?: '-') ?> </span></div>
      <div class="col-md-4">การให้บริการ: <span class="line"> <?= htmlspecialchars($req['service_score'] ?: '-') ?> </span></div>
    </div>
    <div class="mt-2">ข้อเสนอแนะเพิ่มเติม: <div class="line"></div><div style="white-space:pre-wrap;"><?= htmlspecialchars($req['suggestions'] ?: '-') ?></div></div>
  </div>

  <?php if ($files): ?>
  <div class="mt-3">
    <div>ไฟล์แนบ:</div>
    <ul>
      <?php foreach($files as $f): ?>
        <li><a href="<?= htmlspecialchars($f['file_path']) ?>" target="_blank"><?= htmlspecialchars($f['file_name']) ?></a> (<?= number_format($f['file_size']/1024,1) ?> KB)</li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <div class="mt-4 d-flex gap-2 no-print">
    <a class="btn btn-secondary" href="request_medstat_form.php">ย้อนกลับ</a>
    <button class="btn btn-danger" onclick="window.print()">พิมพ์</button>
  </div>
</div>

<?php if (!empty($_GET['saved'])): ?>
<script>Swal.fire({icon:'success',title:'บันทึกสำเร็จ',text:'บันทึกคำขอ #<?= (int)$id ?> เรียบร้อยแล้ว'});</script>
<?php endif; ?>
</body>
</html>