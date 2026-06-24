<?php
session_start();
require_once __DIR__ . '/includes/config.php';

$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($booking_id <= 0) { die('Invalid booking'); }

$sql = "SELECT b.*, m.title AS movie_title, e.title AS event_title, s.show_datetime, s.price AS unit_price,
               t.name AS theater_name, t.city, t.address, sc.name AS screen_name
        FROM bookings b
        LEFT JOIN movies m ON b.movie_id = m.id
        LEFT JOIN events e ON b.event_id = e.id
        LEFT JOIN shows s ON b.show_id = s.id
        LEFT JOIN theaters t ON s.theater_id = t.id
        LEFT JOIn screens sc ON s.screen_id = sc.id
        WHERE b.id = $booking_id";
$res = mysqli_query($conn, $sql);
$booking = mysqli_fetch_assoc($res);
if (!$booking) { die('Booking not found'); }

$seats = [];
$seat_res = mysqli_query($conn, "SELECT seat_label FROM booking_seats WHERE booking_id=$booking_id ORDER BY seat_label");
while($r = mysqli_fetch_assoc($seat_res)) { $seats[] = $r['seat_label']; }

$title = $booking['movie_title'] ?: $booking['event_title'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking Bill #<?php echo $booking_id; ?></title>
  <link rel="stylesheet" href="assets/css/index.css">
  <style>
    .bill-container { max-width: 800px; margin: 30px auto; background:#fff; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,0.08); padding:30px; }
    .bill-header { display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #eee; padding-bottom:15px; }
    .bill-title { font-size:22px; font-weight:700; color:#333; }
    .bill-meta { color:#666; font-size:14px; }
    .bill-section { margin-top:20px; }
    .bill-section h3 { margin:0 0 10px; color:#333; }
    .bill-grid { display:grid; grid-template-columns: 1fr 1fr; gap:10px 30px; }
    .bill-row { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px dashed #eee; }
    .total { font-size:20px; font-weight:800; color:#c0392b; }
    .actions { margin-top:20px; display:flex; gap:10px; }
    .btn { background: linear-gradient(45deg, #e74c3c, #c0392b); color:#fff; border:none; border-radius:8px; padding:10px 18px; cursor:pointer; }
  </style>
</head>
<body>
  <div class="bill-container">
    <div class="bill-header">
      <div>
        <div class="bill-title">BookWithMe - E Ticket</div>
        <div class="bill-meta">Booking ID: #<?php echo $booking_id; ?> · Date: <?php echo date('M d, Y h:i A', strtotime($booking['booking_date'])); ?></div>
      </div>
      <div class="bill-meta">Status: <?php echo ucfirst($booking['status']); ?> · Payment: <?php echo ucfirst($booking['payment_status']); ?></div>
    </div>

    <div class="bill-section bill-grid">
      <div>
        <h3>Show Details</h3>
        <div class="bill-row"><span>Title</span><span><?php echo htmlspecialchars($title); ?></span></div>
        <div class="bill-row"><span>Theater</span><span><?php echo htmlspecialchars($booking['theater_name']); ?>, <?php echo htmlspecialchars($booking['city']); ?></span></div>
        <div class="bill-row"><span>Address</span><span><?php echo htmlspecialchars($booking['address']); ?></span></div>
        <div class="bill-row"><span>Screen</span><span><?php echo htmlspecialchars($booking['screen_name'] ?: 'Main Stage'); ?></span></div>
        <div class="bill-row"><span>Show Time</span><span><?php echo date('M d, Y h:i A', strtotime($booking['show_datetime'])); ?></span></div>
      </div>
      <div>
        <h3>Booking Details</h3>
        <div class="bill-row"><span>Name</span><span><?php echo htmlspecialchars($booking['user_name']); ?></span></div>
        <div class="bill-row"><span>Email</span><span><?php echo htmlspecialchars($booking['user_email']); ?></span></div>
        <div class="bill-row"><span>Seats</span><span><?php echo htmlspecialchars(implode(', ', $seats)); ?></span></div>
        <div class="bill-row"><span>Tickets</span><span><?php echo (int)$booking['tickets']; ?></span></div>
        <div class="bill-row"><span>Price / Seat</span><span>₹<?php echo number_format((float)$booking['unit_price'], 2); ?></span></div>
        <div class="bill-row total"><span>Total Amount</span><span>₹<?php echo number_format((float)$booking['total_amount'], 2); ?></span></div>
      </div>
    </div>

    <div class="actions">
      <button class="btn" onclick="window.print()">Print Ticket</button>
      <a class="btn" href="index.php" style="text-decoration:none; display:inline-block;">Back to Home</a>
    </div>
  </div>
</body>
</html>
