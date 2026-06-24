<?php
session_start();
require_once __DIR__ . '/includes/config.php';
if (!isset($_SESSION['user_id'])) { header('Location: auth/login.html'); exit(); }
$user_id = (int)$_SESSION['user_id'];

$user = ['name'=>$_SESSION['user_name'] ?? 'User'];

$bookings = mysqli_query($conn, "SELECT b.id, b.booking_date, b.total_amount, b.status, m.title AS movie_title, e.title AS event_title, s.show_datetime
                                  FROM bookings b
                                  LEFT JOIN movies m ON b.movie_id=m.id
                                  LEFT JOIN events e ON b.event_id=e.id
                                  LEFT JOIN shows s ON b.show_id=s.id
                                  WHERE b.user_id=$user_id ORDER BY b.booking_date DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - BookWithMe</title>
  <link rel="stylesheet" href="assets/css/index.css">
  <style>
    .dash { max-width: 1000px; margin: 30px auto; padding: 10px; }
    .cards { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px,1fr)); gap:15px; }
    .card { background:#fff; border-radius:12px; box-shadow:0 8px 25px rgba(0,0,0,.08); padding:18px; }
    .card h3{ margin:0 0 8px; }
    table { width:100%; border-collapse: collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 8px 25px rgba(0,0,0,.08);} 
    th, td { padding:12px; border-bottom:1px solid #eee; text-align:left; }
    th { background:#fafafa; }
    .status { padding:4px 8px; border-radius:6px; font-size:12px; }
    .status.confirmed{ background:#d4edda; color:#155724; }
    .status.pending{ background:#fff3cd; color:#856404; }
    .status.cancelled{ background:#f8d7da; color:#721c24; }
  </style>
</head>
<body>
  <header>
    <nav class="navbar">
      <div class="logo">BookWithMe</div>
      <ul class="nav-links">
        <li><a href="index.php">Home</a></li>
        <li><a href="movie.php">Movies</a></li>
        <li><a href="event.php">Events</a></li>
      </ul>
      <div class="auth-buttons">
        <span>Welcome, <?php echo htmlspecialchars($user['name']); ?>!</span>
        <a href="auth/logout.php">Logout</a>
        <a href="my_bookings.php">My Bookings</a>
      </div>
    </nav>
  </header>

  <main class="dash">
    <div class="cards">
      <div class="card">
        <h3>Profile</h3>
        <div><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></div>
        <div><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?></div>
      </div>
      <div class="card">
        <h3>Quick Links</h3>
        <div><a class="book-btn" href="movie.php">Browse Movies</a></div>
        <div><a class="book-btn" href="event.php">Browse Events</a></div>
      </div>
    </div>

    <h2 style="margin:20px 0 10px;">Recent Bookings</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Title</th>
          <th>Show Time</th>
          <th>Total</th>
          <th>Status</th>
          <th>Ticket</th>
        </tr>
      </thead>
      <tbody>
        <?php if($bookings && mysqli_num_rows($bookings)>0): while($b = mysqli_fetch_assoc($bookings)): ?>
          <tr>
            <td>#<?php echo $b['id']; ?></td>
            <td><?php echo htmlspecialchars($b['movie_title'] ?: $b['event_title']); ?></td>
            <td><?php echo $b['show_datetime'] ? date('M d, Y h:i A', strtotime($b['show_datetime'])) : '-'; ?></td>
            <td>₹<?php echo number_format($b['total_amount'],2); ?></td>
            <td><span class="status <?php echo $b['status']; ?>"><?php echo ucfirst($b['status']); ?></span></td>
            <td><a class="btn" href="booking_success.php?id=<?php echo $b['id']; ?>">View</a></td>
          </tr>
        <?php endwhile; else: ?>
          <tr><td colspan="6" style="text-align:center; color:#666;">No bookings yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </main>
</body>
</html>
