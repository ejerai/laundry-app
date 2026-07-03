<?php
$active = 'prices';
$page_title = 'Daftar Harga';
require_once __DIR__ . '/../includes/admin_top.php';

// Update harga
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['code'])) {
    $code  = $_POST['code'];
    $price = (int)($_POST['price'] ?? 0);
    if ($price > 0) {
        db()->prepare("UPDATE services SET price=? WHERE code=?")->execute([$price, $code]);
        $_SESSION['flash'] = ['title' => 'Harga diperbarui', 'desc' => "Harga layanan $code diubah ke " . rupiah($price)];
        header('Location: prices.php');
        exit;
    }
}

$services = db()->query("SELECT * FROM services ORDER BY label")->fetchAll();
?>

<div class="page-head">
  <div>
    <h1 class="font-display">Daftar Harga Layanan</h1>
    <p>Kelola harga untuk setiap jenis layanan laundry.</p>
  </div>
</div>

<div class="card">
  <table class="tbl">
    <thead><tr><th>Kode</th><th>Layanan</th><th>Harga</th><th>Satuan</th><th>Ubah Harga</th></tr></thead>
    <tbody>
    <?php foreach ($services as $s): ?>
    <tr>
      <td style="font-weight:600"><?= e($s['code']) ?></td>
      <td><?= e($s['label']) ?></td>
      <td style="font-weight:700;color:var(--primary)"><?= rupiah($s['price']) ?></td>
      <td><?= e($s['unit']) ?></td>
      <td>
        <form method="post" style="display:flex;gap:6px;margin:0">
          <input type="hidden" name="code" value="<?= e($s['code']) ?>">
          <input class="input" type="number" name="price" value="<?= $s['price'] ?>" style="width:120px;height:34px">
          <button type="submit" class="btn btn-hero" style="font-size:11px;padding:6px 10px">Simpan</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../includes/admin_bottom.php'; ?>
