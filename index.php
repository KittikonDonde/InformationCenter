<?php
require_once 'header.php';
require_once __DIR__ . '/db_con/db.php';

// ดึงข้อมูลคำขอ
$stmt = $pdo->prepare("SELECT * FROM medstat_requests ORDER BY request_date DESC, id DESC");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// แยกชื่อกับหน่วยงาน
function parseRequester($raw) {
    $parts = array_map('trim', explode('/', $raw . '/'));
    return [
        'name' => $parts[0] ?? '',
        'dept' => $parts[1] ?? '',
    ];
}
?>

<div class="container bg-white border border-2 rounded-4 shadow-sm p-4 mb-5">
  <h4 class="text-center fw-bold mb-4">รายการคำขอข้อมูลสถิติทางการแพทย์</h4>

  <div class="table-responsive">
    <table class="table table-bordered align-middle table-hover shadow-sm">
      <thead class="text-white text-center" style="background: linear-gradient(to right, #4facfe, #00f2fe);">
        <tr>
          <th>#</th>
          <th>วันที่</th>
          <th>ชื่อผู้ขอ</th>
          <th>หน่วยงาน</th>
          <th>หัวข้อคำขอ</th>
          <th>เบอร์โทร</th>
          <th>วัตถุประสงค์</th>
          <th>ช่องทางส่ง</th>
          <th>สถานะ</th>
          <th>ปริ้น</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows): ?>
          <?php foreach ($rows as $i => $r): 
            $parsed = parseRequester($r['requester']);
            $status = $r['status'] ?? 'รอดำเนินการ'; // Default เป็น 'รอดำเนินการ'
            ?>
            <tr>
              <td class="text-center"><span ><?= $i + 1 ?></span></td>
              <td class="text-center"><?= htmlspecialchars($r['request_date']) ?></td>
              <td><?= htmlspecialchars($parsed['name']) ?></td>
              <td><?= htmlspecialchars($parsed['dept']) ?></td>
              <td><?= htmlspecialchars($r['subject']) ?></td>
              <td class="text-center"><?= htmlspecialchars($r['phone']) ?></td>
              <td><?= htmlspecialchars($r['purpose_csv']) ?></td>
              <td><?= htmlspecialchars($r['send_method_csv']) ?></td>
              <td class="text-center">
                <span class="badge <?= $status === 'เสร็จสิ้น' ? 'bg-success' : 'bg-warning text-dark' ?>">
                  <?= htmlspecialchars($status) ?>
                </span>
              </td>
              <td class="text-center">
                <a href="print_request.php?id=<?= $r['id'] ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                  🖨️
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="10" class="text-center text-muted">ไม่มีข้อมูลคำขอ</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'footer.php'; ?>
