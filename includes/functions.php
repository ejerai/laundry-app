<?php
/**
 * Fungsi bantu bersama — Alle Laundry Palapa
 */
require_once __DIR__ . '/../config/db.php';

/* ---------- Format ---------- */
function rupiah($n): string
{
    return 'Rp ' . number_format((int)$n, 0, ',', '.');
}

function fmt_dt($dt): string
{
    if (!$dt) return '-';
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($dt);
    return date('d', $t) . ' ' . $bulan[(int)date('n', $t) - 1] . ' ' . date('Y', $t) . ', ' . date('H.i', $t);
}

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/* ---------- Alur status (sinkron dengan timeline pelanggan) ---------- */
function flow_for(string $delivery): array
{
    if ($delivery === 'pickup') {
        return [
            ['Diterima', 'Pesanan Diterima'],
            ['Dijemput', 'Pakaian Dijemput'],
            ['Dicuci', 'Sedang Dicuci'],
            ['Siap Diantar', 'Siap Diantar'],
            ['Selesai', 'Telah Diantar Pelanggan'],
        ];
    }
    return [
        ['Diterima', 'Pesanan Diterima'],
        ['Dicuci', 'Sedang Dicuci'],
        ['Siap Diambil', 'Siap Diambil di Toko'],
        ['Selesai', 'Telah Diambil Pelanggan'],
    ];
}

function status_class(string $status): string
{
    return 'st-' . str_replace(' ', '', $status);
}

/* ---------- Tier loyalitas ---------- */
function tier_for(int $points): array
{
    if ($points >= 5000)  return ['Platinum', 99999, 'Tier tertinggi tercapai'];
    if ($points >= 1000)  return ['Gold', 5000, 'menuju Platinum'];
    if ($points >= 500)   return ['Silver', 1000, 'menuju Gold'];
    return ['New Member', 1000, 'menuju Gold'];
}

/* ---------- Reward point berbasis akumulasi belanja ----------
 * Aturan: 1 poin diberikan setiap total belanja PELANGGAN (akumulasi sepanjang
 * waktu, bukan per transaksi) menembus kelipatan Rp100.000 yang baru.
 * Contoh: belanja Rp40rb (total_spent jadi 40rb, 0 poin), lalu belanja Rp70rb lagi
 * (total_spent jadi 110rb, sudah lewat kelipatan 100rb pertama → +1 poin).
 */
const POINT_THRESHOLD = 100000; // Rp100.000 per 1 poin (akumulasi)

/**
 * Hitung berapa poin BARU yang harus diberikan untuk satu transaksi, berdasarkan
 * akumulasi total belanja SEBELUM dan SESUDAH transaksi ini ditambahkan.
 * Tidak menyentuh database — murni fungsi hitung, supaya gampang ditest & dipakai ulang.
 */
function points_for_payment(int $totalSpentBefore, int $paymentAmount): int
{
    $totalSpentAfter = $totalSpentBefore + $paymentAmount;
    return intdiv($totalSpentAfter, POINT_THRESHOLD) - intdiv($totalSpentBefore, POINT_THRESHOLD);
}

/**
 * Terapkan satu pembayaran ke akumulasi belanja seorang user, beri poin reward
 * jika berhak, dan catat ke point_history. Dipakai oleh SEMUA jalur pelunasan:
 * pembayaran online (Midtrans), tandai lunas cash oleh admin, dan order gratis voucher.
 * Mengembalikan jumlah poin baru yang diberikan (0 jika belum menembus kelipatan).
 */
function award_points_for_payment(int $userId, int $paymentAmount, string $description): int
{
    $stmt = db()->prepare("SELECT total_spent FROM users WHERE id=?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    $before = (int)($row['total_spent'] ?? 0);

    $pts = points_for_payment($before, $paymentAmount);

    db()->prepare("UPDATE users SET total_spent = total_spent + ? WHERE id=?")->execute([$paymentAmount, $userId]);

    if ($pts > 0) {
        db()->prepare("UPDATE users SET points = points + ? WHERE id=?")->execute([$pts, $userId]);
        db()->prepare("INSERT INTO point_history (user_id,description,amount) VALUES (?,?,?)")
            ->execute([$userId, $description, $pts]);
    }

    return $pts;
}

/* ---------- Hitung nominal diskon dari sebuah voucher ----------
 * $voucher harus berisi: discount_type ('percent'|'fixed'), discount_value, max_discount (boleh null)
 * Hasil dijamin tidak pernah melebihi subtotal (tidak akan membuat total minus).
 */
function calc_discount(array $voucher, int $subtotal): int
{
    if ($voucher['discount_type'] === 'percent') {
        $amount = (int) round($subtotal * ((int)$voucher['discount_value'] / 100));
        if (!empty($voucher['max_discount'])) {
            $amount = min($amount, (int)$voucher['max_discount']);
        }
    } else { // fixed
        $amount = (int)$voucher['discount_value'];
    }
    return min($amount, $subtotal); // diskon tidak boleh lebih besar dari subtotal
}

/* ---------- Buat nomor invoice ---------- */
function make_invoice(): string
{
    return 'INV-' . date('Ymd') . '-' . str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
}
