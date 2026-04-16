<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$db = getDB();
$filename = 'guest_records_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');

$out = fopen('php://output', 'w');
fputcsv($out, ['Booking Ref','Guest Name','Email','Phone','Resort','Room','Check-in','Check-out','Nights','Guests','Subtotal','Tax','Total','Payment Method','Payment Status','Booking Status','Booked On','Special Requests']);

$rows = $db->query("SELECT b.booking_ref, u.full_name, u.email, u.phone,
    r.name AS resort, rm.room_type,
    b.check_in, b.check_out,
    DATEDIFF(b.check_out, b.check_in) AS nights,
    b.guests, b.subtotal, b.tax_amount, b.total_amount,
    b.payment_method, b.payment_status, b.status,
    b.created_at, b.special_req
    FROM bookings b
    JOIN users u ON u.id=b.user_id
    JOIN resorts r ON r.id=b.resort_id
    JOIN rooms rm ON rm.id=b.room_id
    ORDER BY b.created_at DESC")->fetchAll();

foreach ($rows as $row) {
    fputcsv($out, [
        $row['booking_ref'], $row['full_name'], $row['email'], $row['phone'],
        $row['resort'], $row['room_type'],
        $row['check_in'], $row['check_out'], $row['nights'], $row['guests'],
        $row['subtotal'], $row['tax_amount'], $row['total_amount'],
        $row['payment_method'], $row['payment_status'], $row['status'],
        $row['created_at'], $row['special_req']
    ]);
}
fclose($out);
exit;
