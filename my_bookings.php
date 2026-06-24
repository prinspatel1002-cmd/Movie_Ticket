<?php
session_start();
require_once __DIR__ . '/includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user's bookings
$sql = "SELECT b.*, m.title as movie_title, e.title as event_title, m.poster as movie_poster, e.poster as event_poster,
               s.show_datetime, t.name AS theater_name
        FROM bookings b
        LEFT JOIN movies m ON b.movie_id = m.id
        LEFT JOIN events e ON b.event_id = e.id
        LEFT JOIN shows s ON b.show_id = s.id
        LEFT JOIN theaters t ON s.theater_id = t.id
        WHERE b.user_id = $user_id
        ORDER BY b.booking_date DESC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Bookings - BookWithMe</title>
  <link rel="stylesheet" href="assets/css/index.css">
  <style>
    .bookings-container {
      max-width: 800px;
      margin: 40px auto;
      padding: 20px;
    }
    
    .booking-card {
      background: white;
      border-radius: 10px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      margin-bottom: 20px;
      padding: 20px;
      display: flex;
      gap: 20px;
    }
    
    .booking-poster {
      width: 120px;
      height: 160px;
      object-fit: cover;
      border-radius: 8px;
    }
    
    .booking-details h3 {
      margin: 0 0 10px 0;
      color: #333;
    }
    
    .booking-info {
      margin-bottom: 8px;
      color: #666;
    }
    
    .status-badge {
      display: inline-block;
      padding: 4px 8px;
      border-radius: 4px;
      font-size: 12px;
      font-weight: bold;
      text-transform: uppercase;
    }
    
    .status-confirmed {
      background: #d4edda;
      color: #155724;
    }
    
    .status-pending {
      background: #fff3cd;
      color: #856404;
    }
    
    .status-cancelled {
      background: #f8d7da;
      color: #721c24;
    }
    
    .no-bookings {
      text-align: center;
      padding: 40px;
      color: #666;
    }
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
        <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
        <a href="auth/logout.php">Logout</a>
        <a href="my_bookings.php">My Bookings</a>
      </div>
    </nav>
  </header>

  <main>
    <div class="bookings-container">
      <h1>My Bookings</h1>
      
      <?php if(mysqli_num_rows($result) > 0): ?>
        <?php while($booking = mysqli_fetch_assoc($result)): ?>
          <div class="booking-card">
            <img src="<?php echo htmlspecialchars(asset_image($booking['movie_poster'] ?: $booking['event_poster'])); ?>"
                 alt="<?php echo $booking['movie_title'] ?: $booking['event_title']; ?>" 
                 class="booking-poster">
            
            <div class="booking-details">
              <h3><?php echo $booking['movie_title'] ?: $booking['event_title']; ?></h3>
              
              <div class="booking-info">
                <strong>Booking ID:</strong> #<?php echo $booking['id']; ?>
              </div>
              
              <div class="booking-info">
                <strong>Tickets:</strong> <?php echo $booking['tickets']; ?>
              </div>
              
              <div class="booking-info">
                <strong>Total Amount:</strong> ₹<?php echo number_format($booking['total_amount'], 2); ?>
              </div>
              
              <div class="booking-info">
                <strong>Booking Date:</strong> <?php echo date('M d, Y H:i', strtotime($booking['booking_date'])); ?>
              </div>
              
              <div class="booking-info">
                <strong>Status:</strong> 
                <span class="status-badge status-<?php echo $booking['status']; ?>">
                  <?php echo ucfirst($booking['status']); ?>
                </span>
              </div>
              
              <div class="booking-info">
                <strong>Payment:</strong> 
                <span class="status-badge status-<?php echo $booking['payment_status']; ?>">
                  <?php echo ucfirst($booking['payment_status']); ?>
                </span>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="no-bookings">
          <h2>No bookings found</h2>
          <p>You haven't made any bookings yet.</p>
          <a href="movie.php" class="book-btn">Browse Movies</a>
          <a href="event.php" class="book-btn">Browse Events</a>
        </div>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>
