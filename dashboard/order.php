<?php
$active = '';
$page_title = 'Buat Pesanan Baru';
require_once __DIR__ . '/../includes/cust_top.php';
require_once __DIR__ . '/../config/midtrans.php';

$uid = (int)$user['id'];
$services = db()->query("SELECT * FROM services ORDER BY label")->fetchAll();

// Voucher aktif milik customer (hasil tukar poin, belum dipakai)
$myVouchersStmt = db()->prepare("SELECT * FROM user_vouchers WHERE user_id=? AND used=0 ORDER BY redeemed_at DESC");
$myVouchersStmt->execute([$uid]);
$myActiveVouchers = $myVouchersStmt->fetchAll();

$err = '';
$snapToken = null;
$pendingOrder = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $svcCode    = $_POST['service'] ?? '';
    $qty        = (float)($_POST['qty'] ?? 0);
    $delivery   = $_POST['delivery'] ?? 'toko';
    $address    = trim($_POST['address'] ?? '');
    $userVoucherId = (int)($_POST['user_voucher_id'] ?? 0); // 0 = tanpa voucher

    $svc = db()->prepare("SELECT * FROM services WHERE code=?");
    $svc->execute([$svcCode]);
    $svc = $svc->fetch();

    // Validasi voucher: harus benar-benar milik user ini & belum dipakai
    $chosenVoucher = null;
    if ($userVoucherId > 0) {
        $vStmt = db()->prepare("SELECT * FROM user_vouchers WHERE id=? AND user_id=? AND used=0");
        $vStmt->execute([$userVoucherId, $uid]);
        $chosenVoucher = $vStmt->fetch();
    }

    if (!$svc || $qty <= 0) {
        $err = 'Pilih layanan dan isi jumlah yang valid.';
    } elseif ($delivery === 'pickup' && !$address) {
        $err = 'Alamat penjemputan wajib diisi untuk layanan antar-jemput.';
    } elseif ($userVoucherId > 0 && !$chosenVoucher) {
        $err = 'Voucher yang dipilih tidak valid atau sudah digunakan.';
    } else {
        $subtotal = (int)($svc['price'] * $qty);
        $discountAmount = 0;
        $discountLabel  = null;
        if ($chosenVoucher) {
            $discountAmount = calc_discount($chosenVoucher, $subtotal);
            $discountLabel  = $chosenVoucher['title'];
        }
        $total   = $subtotal - $discountAmount;
        $invoice = make_invoice();
        $flow    = flow_for($delivery);
        $eta     = new DateTime('+1 day');

        // Simpan pesanan dengan status payment_status='pending'
        $ins = db()->prepare("INSERT INTO orders (invoice,user_id,service_code,service_label,qty,unit_price,subtotal_price,user_voucher_id,discount_label,discount_amount,total_price,delivery,address,status,payment_status,estimated_ready_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $ins->execute([
            $invoice, $uid, $svcCode, $svc['label'], $qty, $svc['price'],
            $subtotal, $chosenVoucher ? $chosenVoucher['id'] : null, $discountLabel, $discountAmount,
            $total, $delivery, $address ?: null, $flow[0][0], 'pending', $eta->format('Y-m-d H:i:s')
        ]);
        $orderId = (int)db()->lastInsertId();

        // Buat timeline steps
        $stepIns = db()->prepare("INSERT INTO order_steps (order_id,step_order,status_key,label,completed,completed_at,eta) VALUES (?,?,?,?,?,?,?)");
        foreach ($flow as $i => [$statusKey, $label]) {
            $isFirst = ($i === 0);
            $stepEta = (new DateTime('+' . ($i * 8) . ' hours'))->format('Y-m-d H:i:s');
            $stepIns->execute([$orderId, $i, $statusKey, $label, $isFirst ? 1 : 0, $isFirst ? date('Y-m-d H:i:s') : null, $stepEta]);
        }

        $pendingOrder = [
            'id' => $orderId,
            'invoice' => $invoice,
            'subtotal' => $subtotal,
            'discount_label' => $discountLabel,
            'discount_amount' => $discountAmount,
            'total' => $total,
            'service' => $svc['label'],
            'qty' => $qty,
            'unit' => $svc['unit'],
            'delivery' => $delivery,
        ];

        if ($total <= 0) {
            // Diskon menutupi seluruh biaya — tidak perlu ke Midtrans, langsung lunas
            db()->prepare("UPDATE orders SET payment_status='paid', paid_at=NOW() WHERE id=?")->execute([$orderId]);
            if ($chosenVoucher) {
                db()->prepare("UPDATE user_vouchers SET used=1, used_order_id=?, used_at=NOW() WHERE id=?")->execute([$orderId, $chosenVoucher['id']]);
            }
            header('Location: payment_finish.php?order_id=' . urlencode($invoice) . '&status=free');
            exit;
        }

        // Buat Snap token Midtrans untuk sisa total setelah diskon
        $token = midtrans_create_token($invoice, $total, [
            'name'  => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? '',
        ]);

        if ($token) {
            db()->prepare("UPDATE orders SET snap_token=? WHERE id=?")->execute([$token, $orderId]);
            $snapToken = $token;
        } else {
            $err = 'Gagal membuat token pembayaran. Pesanan tetap tersimpan, silakan bayar nanti dari halaman Riwayat Transaksi.';
        }
    }
}
?>

<?php if ($snapToken && $pendingOrder): ?>
<!-- ===================== HALAMAN PEMBAYARAN ===================== -->
<div style="max-width:500px;margin:0 auto;text-align:center">
  <div class="card" style="padding:32px">
    <div style="width:64px;height:64px;border-radius:16px;background-image:var(--gradient-brand);display:grid;place-items:center;color:#fff;margin:0 auto 18px">
      <i data-lucide="credit-card" style="width:28px;height:28px"></i>
    </div>
    <h2 class="font-display" style="font-size:22px">Pembayaran Pesanan</h2>
    <p style="color:var(--muted-foreground);margin:8px 0 20px">Selesaikan pembayaran untuk memproses pesanan Anda.</p>

    <div style="background:var(--muted);border-radius:12px;padding:18px;text-align:left;margin-bottom:20px">
      <div style="display:flex;justify-content:space-between;margin-bottom:8px">
        <span style="font-size:13px;color:var(--muted-foreground)">Invoice</span>
        <span style="font-weight:700"><?= e($pendingOrder['invoice']) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;margin-bottom:8px">
        <span style="font-size:13px;color:var(--muted-foreground)">Layanan</span>
        <span><?= e($pendingOrder['service']) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;margin-bottom:8px">
        <span style="font-size:13px;color:var(--muted-foreground)">Jumlah</span>
        <span><?= $pendingOrder['qty'] ?> <?= $pendingOrder['unit'] ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;margin-bottom:8px">
        <span style="font-size:13px;color:var(--muted-foreground)">Pengiriman</span>
        <span><?= $pendingOrder['delivery'] === 'pickup' ? 'Antar-Jemput' : 'Datang ke Toko' ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;margin-bottom:8px">
        <span style="font-size:13px;color:var(--muted-foreground)">Subtotal</span>
        <span><?= rupiah($pendingOrder['subtotal']) ?></span>
      </div>
      <?php if ($pendingOrder['discount_amount'] > 0): ?>
      <div style="display:flex;justify-content:space-between;margin-bottom:8px">
        <span style="font-size:13px;color:var(--success)">Voucher: <?= e($pendingOrder['discount_label']) ?></span>
        <span style="color:var(--success);font-weight:700">− <?= rupiah($pendingOrder['discount_amount']) ?></span>
      </div>
      <?php endif; ?>
      <div style="border-top:1px dashed var(--border);padding-top:10px;margin-top:10px;display:flex;justify-content:space-between">
        <span style="font-weight:700">Total Dibayar</span>
        <span style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:800;font-size:18px;color:var(--primary)"><?= rupiah($pendingOrder['total']) ?></span>
      </div>
    </div>

    <button id="payBtn" class="btn btn-hero btn-block btn-lg" onclick="payNow()">
      <i data-lucide="wallet"></i> Bayar Sekarang
    </button>
    <a href="transactions.php" class="btn btn-ghost btn-block" style="margin-top:10px">Bayar Nanti</a>
  </div>
</div>

<script src="<?= midtrans_snap_js() ?>" data-client-key="<?= MIDTRANS_CLIENT_KEY ?>"></script>
<script>
function payNow() {
  window.snap.pay('<?= $snapToken ?>', {
    onSuccess: function(result) {
      window.location.href = 'payment_finish.php?order_id=<?= $pendingOrder['invoice'] ?>&status=success';
    },
    onPending: function(result) {
      window.location.href = 'payment_finish.php?order_id=<?= $pendingOrder['invoice'] ?>&status=pending';
    },
    onError: function(result) {
      window.location.href = 'payment_finish.php?order_id=<?= $pendingOrder['invoice'] ?>&status=error';
    },
    onClose: function() {
      // User menutup popup tanpa bayar
    }
  });
}
</script>

<?php else: ?>
<!-- ===================== FORM BUAT PESANAN ===================== -->
<h1 class="font-display" style="font-size:24px">Buat Pesanan Baru</h1>
<p style="color:var(--muted-foreground);margin-top:2px">Lengkapi detail di bawah. Tim kami akan memproses pesanan Anda secepatnya.</p>

<?php if ($err): ?><div class="alert alert-error" style="margin-top:14px"><?= e($err) ?></div><?php endif; ?>

<div class="card" style="max-width:540px;padding:28px;margin-top:8px">
  <form method="post" id="orderForm">
    <div class="field">
      <label>Jenis Layanan</label>
      <select class="input" name="service" required id="svcSelect">
        <option value="">— Pilih Layanan —</option>
        <?php foreach ($services as $s): ?>
          <option value="<?= e($s['code']) ?>" data-unit="<?= e($s['unit']) ?>" data-price="<?= $s['price'] ?>" <?= (($_POST['service'] ?? '') === $s['code']) ? 'selected' : '' ?>>
            <?= e($s['label']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label id="qtyLabel">Estimasi Berat (kg)</label>
      <input class="input" type="number" name="qty" id="qtyInput" step="0.1" min="0.1" value="<?= e($_POST['qty'] ?? '') ?>" placeholder="Mis. 5" required>
    </div>
    <div class="field">
      <label>Layanan Pengiriman</label>
      <div style="display:flex;gap:12px;margin-top:4px">
        <label style="display:flex;align-items:center;gap:8px;padding:10px 16px;border:1px solid var(--border);border-radius:10px;cursor:pointer;flex:1">
          <input type="radio" name="delivery" value="pickup" <?= (($_POST['delivery'] ?? '') === 'pickup') ? 'checked' : '' ?>> Antar-Jemput
        </label>
        <label style="display:flex;align-items:center;gap:8px;padding:10px 16px;border:1px solid var(--border);border-radius:10px;cursor:pointer;flex:1">
          <input type="radio" name="delivery" value="toko" <?= (($_POST['delivery'] ?? 'toko') === 'toko') ? 'checked' : '' ?> checked> Datang ke Toko
        </label>
      </div>
    </div>
    <div class="field" id="addrField" style="display:none">
      <label>Alamat Penjemputan</label>
      <textarea class="input" name="address" placeholder="Masukkan alamat lengkap untuk penjemputan…"><?= e($_POST['address'] ?? '') ?></textarea>
    </div>

    <!-- Pilihan diskon / reward voucher -->
    <div class="field">
      <label>Gunakan Voucher Reward Point <span style="font-weight:400;color:var(--muted-foreground)">(opsional)</span></label>
      <?php if (empty($myActiveVouchers)): ?>
        <div style="font-size:13px;color:var(--muted-foreground);padding:10px 0">
          Anda belum punya voucher aktif. <a href="vouchers.php" style="color:var(--primary);font-weight:600">Tukar poin Anda di sini →</a>
        </div>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:8px;margin-top:4px">
          <label style="display:flex;align-items:center;gap:8px;padding:10px 16px;border:1px solid var(--border);border-radius:10px;cursor:pointer">
            <input type="radio" name="user_voucher_id" value="0" class="voucherRadio" checked>
            <span>Tanpa voucher (bayar penuh)</span>
          </label>
          <?php foreach ($myActiveVouchers as $v):
            $tag = $v['discount_type'] === 'percent'
                ? $v['discount_value'] . '%' . (!empty($v['max_discount']) ? ' (maks ' . rupiah($v['max_discount']) . ')' : '')
                : rupiah($v['discount_value']);
          ?>
          <label style="display:flex;align-items:center;gap:8px;padding:10px 16px;border:1px solid var(--border);border-radius:10px;cursor:pointer">
            <input type="radio" name="user_voucher_id" value="<?= $v['id'] ?>" class="voucherRadio"
                   data-type="<?= e($v['discount_type']) ?>" data-value="<?= (int)$v['discount_value'] ?>"
                   data-max="<?= $v['max_discount'] !== null ? (int)$v['max_discount'] : '' ?>"
                   <?= (($_POST['user_voucher_id'] ?? '') == $v['id']) ? 'checked' : '' ?>>
            <span style="flex:1"><?= e($v['title']) ?> <span style="color:var(--muted-foreground);font-size:12px">(− <?= $tag ?>)</span></span>
          </label>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Ringkasan harga live -->
    <div id="priceSummary" style="background:var(--muted);border-radius:12px;padding:16px;margin-top:10px;display:none">
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px">
        <span style="color:var(--muted-foreground)">Subtotal</span>
        <span id="sumSubtotal">Rp 0</span>
      </div>
      <div id="sumDiscountRow" style="display:none;justify-content:space-between;font-size:13px;margin-bottom:6px">
        <span style="color:var(--success)">Diskon Voucher</span>
        <span id="sumDiscount" style="color:var(--success);font-weight:700">− Rp 0</span>
      </div>
      <div style="border-top:1px dashed var(--border);padding-top:8px;margin-top:6px;display:flex;justify-content:space-between">
        <span style="font-weight:700">Total Dibayar</span>
        <span id="sumTotal" style="font-weight:800;color:var(--primary)">Rp 0</span>
      </div>
    </div>

    <div style="display:flex;gap:12px;margin-top:8px">
      <a href="index.php" class="btn btn-outline" style="flex:1">Batal</a>
      <button type="submit" class="btn btn-hero" style="flex:1"><i data-lucide="credit-card"></i> Pesan & Bayar</button>
    </div>
  </form>
</div>
<?php endif; ?>

<?php
$extra_scripts = <<<'JS'
<script>
document.addEventListener('DOMContentLoaded',function(){
  var radios=document.querySelectorAll('[name=delivery]');
  var af=document.getElementById('addrField');
  if(radios.length && af){
    radios.forEach(function(r){r.addEventListener('change',function(){af.style.display=r.value==='pickup'?'':'none';});});
    if(document.querySelector('[name=delivery]:checked')?.value==='pickup') af.style.display='';
  }
  var sel=document.getElementById('svcSelect');
  var ql=document.getElementById('qtyLabel');
  if(sel && ql){
    sel.addEventListener('change',function(){
      var opt=sel.options[sel.selectedIndex];
      var u=opt.dataset?.unit;
      ql.textContent=u==='kg'?'Estimasi Berat (kg)':'Jumlah (pcs)';
    });
    sel.dispatchEvent(new Event('change'));
  }

  // ---- Ringkasan harga live (subtotal, diskon voucher, total) ----
  function formatRupiah(n){
    n = Math.max(0, Math.round(n));
    return 'Rp ' + n.toLocaleString('id-ID');
  }
  var qtyInput = document.getElementById('qtyInput');
  var summary = document.getElementById('priceSummary');
  var sumSubtotal = document.getElementById('sumSubtotal');
  var sumDiscountRow = document.getElementById('sumDiscountRow');
  var sumDiscount = document.getElementById('sumDiscount');
  var sumTotal = document.getElementById('sumTotal');
  var voucherRadios = document.querySelectorAll('.voucherRadio');

  function recalc(){
    var opt = sel.options[sel.selectedIndex];
    var price = parseFloat(opt?.dataset?.price || '0');
    var qty = parseFloat(qtyInput?.value || '0');
    if(!price || !qty || qty <= 0){
      summary.style.display = 'none';
      return;
    }
    var subtotal = price * qty;
    var discount = 0;
    var checked = document.querySelector('.voucherRadio:checked');
    if(checked && checked.value !== '0'){
      var type = checked.dataset.type;
      var value = parseFloat(checked.dataset.value || '0');
      var max = checked.dataset.max ? parseFloat(checked.dataset.max) : null;
      if(type === 'percent'){
        discount = subtotal * (value / 100);
        if(max !== null) discount = Math.min(discount, max);
      } else {
        discount = value;
      }
      discount = Math.min(discount, subtotal);
    }
    var total = subtotal - discount;

    summary.style.display = 'block';
    sumSubtotal.textContent = formatRupiah(subtotal);
    if(discount > 0){
      sumDiscountRow.style.display = 'flex';
      sumDiscount.textContent = '− ' + formatRupiah(discount);
    } else {
      sumDiscountRow.style.display = 'none';
    }
    sumTotal.textContent = formatRupiah(total);
  }

  if(sel) sel.addEventListener('change', recalc);
  if(qtyInput) qtyInput.addEventListener('input', recalc);
  voucherRadios.forEach(function(r){ r.addEventListener('change', recalc); });
  recalc();
});
</script>
JS;
require_once __DIR__ . '/../includes/cust_bottom.php';
?>
