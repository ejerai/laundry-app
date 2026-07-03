<?php
/**
 * Konfigurasi Midtrans Sandbox
 * Ganti ke Production keys saat go-live.
 */
define('MIDTRANS_IS_PRODUCTION', false);
define('MIDTRANS_MERCHANT_ID', 'your merchant id');
define('MIDTRANS_CLIENT_KEY', 'your client key');
define('MIDTRANS_SERVER_KEY', 'your server key');

# ini bisa menggunakan midtrans yang demo yaitu sandbox untuk test aj.

function midtrans_base_url(): string
{
    return MIDTRANS_IS_PRODUCTION
        ? 'https://app.midtrans.com/snap/v1'
        : 'https://app.sandbox.midtrans.com/snap/v1';
}

function midtrans_snap_js(): string
{
    return MIDTRANS_IS_PRODUCTION
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js';
}

/**
 * Buat Snap Token via Midtrans API
 */
function midtrans_create_token(string $orderId, int $grossAmount, array $customer): ?string
{
    $payload = [
        'transaction_details' => [
            'order_id'     => $orderId,
            'gross_amount' => $grossAmount,
        ],
        'customer_details' => [
            'first_name' => $customer['name'] ?? 'Pelanggan',
            'email'      => $customer['email'] ?? '',
            'phone'      => $customer['phone'] ?? '',
        ],
        'callbacks' => [
            'finish' => (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://'
                . $_SERVER['HTTP_HOST']
                . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/payment_finish.php',
        ],
    ];

    $ch = curl_init(midtrans_base_url() . '/transactions');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT    => 30,
    ]);

    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 201 || $code === 200) {
        $data = json_decode($resp, true);
        return $data['token'] ?? null;
    }

    error_log("Midtrans error ($code): $resp");
    return null;
}

/**
 * Cek status transaksi via Midtrans API
 */
function midtrans_check_status(string $orderId): ?array
{
    $url = MIDTRANS_IS_PRODUCTION
        ? "https://api.midtrans.com/v2/$orderId/status"
        : "https://api.sandbox.midtrans.com/v2/$orderId/status";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
        ],
        CURLOPT_TIMEOUT => 15,
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);

    return json_decode($resp, true);
}
