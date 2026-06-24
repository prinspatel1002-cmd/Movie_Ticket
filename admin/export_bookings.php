<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=bookings_export.csv');

$out = fopen('php://output', 'w');
fputcsv($out, ['Booking ID','Type','Title','Show Time','Theater','Tickets','Total','Status','Payment','User Name','User Email','Booked At']);

$sql = "SELECT b.*, COALESCE(m.title,e.title) AS item_title,
               CASE WHEN b.movie_id IS NOT NULL THEN 'movie' ELSE 'event' END AS item_type,
               s.show_datetime, t.name AS theater_name
        FROM bookings b
        LEFT JOIN movies m ON b.movie_id=m.id
        LEFT JOIN events e ON b.event_id=e.id
        LEFT JOIN shows s ON b.show_id=s.id
        LEFT JOIN theaters t ON s.theater_id=t.id
        ORDER BY b.booking_date DESC";
$rs = mysqli_query($conn, $sql);
while($rs && ($r = mysqli_fetch_assoc($rs))) {
  fputcsv($out, [
    $r['id'],
    $r['item_type'],
    $r['item_title'],
    $r['show_datetime'],
    $r['theater_name'],
    $r['tickets'],
    $r['total_amount'],
    $r['status'],
    $r['payment_status'],
    $r['user_name'],
    $r['user_email'],
    $r['booking_date'],
  ]);
}
fclose($out);
exit;
