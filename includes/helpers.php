<?php
/* ───────── output / urls ───────── */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** URL path of the project folder, e.g. "" or "/floral-delights" (works in any sub-folder). */
function base_url(): string
{
    static $b = null;
    if ($b !== null) return $b;
    $doc  = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $root = realpath(ROOT);
    $b = ($doc && $root && strpos($root, $doc) === 0)
        ? rtrim(str_replace('\\', '/', substr($root, strlen($doc))), '/')
        : '';
    return $b;
}
function url(string $path = ''): string { return base_url() . '/' . ltrim($path, '/'); }
function redirect(string $path)          { header('Location: ' . url($path)); exit; }
function money($n): string               { return '₹' . number_format((float)$n); }
function is_post(): bool                 { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function post(string $k, string $default = ''): string
{
    $v = $_POST[$k] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/* ───────── CSRF ───────── */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        exit('Your session expired or the form was invalid. Please go back, refresh the page and try again.');
    }
}

/* ───────── flash messages ───────── */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flash_pull(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ───────── order vocabulary ───────── */
const STATUS_LABELS = [
    'pending'          => 'Pending',
    'confirmed'        => 'Confirmed',
    'out_for_delivery' => 'Out for delivery',
    'delivered'        => 'Delivered',
    'cancelled'        => 'Cancelled',
];
const DELIVERY_LABELS = ['standard' => 'Standard (3-5 days)', 'express' => 'Express (next day)', 'sameday' => 'Same-day'];
const PAYMENT_LABELS  = ['cod' => 'Cash on Delivery', 'upi' => 'UPI', 'card' => 'Credit / Debit Card'];
const PAYSTATUS_LABELS = ['unpaid' => 'Unpaid', 'paid' => 'Paid', 'refund_due' => 'Refund due'];

function status_badge(string $s): string
{
    return '<span class="badge st-' . e($s) . '">' . e(STATUS_LABELS[$s] ?? $s) . '</span>';
}
function fmt_date(?string $d): string { return $d ? date('d M Y, h:i A', strtotime($d)) : ''; }

function indian_states(): array
{
    return ['Andaman and Nicobar Islands','Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chandigarh',
        'Chhattisgarh','Dadra and Nagar Haveli and Daman and Diu','Delhi','Goa','Gujarat','Haryana','Himachal Pradesh',
        'Jammu and Kashmir','Jharkhand','Karnataka','Kerala','Ladakh','Lakshadweep','Madhya Pradesh','Maharashtra',
        'Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Puducherry','Punjab','Rajasthan','Sikkim','Tamil Nadu',
        'Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal'];
}
