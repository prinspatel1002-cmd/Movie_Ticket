<?php
// Include database connection
require_once __DIR__ . '/includes/config.php';

// Fetch all events from database
$result = mysqli_query($conn, "SELECT * FROM events");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Events</title>
  <link rel="stylesheet" href="assets/css/index.css">
</head>
<body>

  <!-- ✅ Navbar (same as homepage) -->
  <header>
    <nav class="navbar">
      <div class="logo">BookWithMe</div>

      <ul class="nav-links">
        <li><a href="index.php">Home</a></li>
        <li><a href="movie.php">Movies</a></li>
        <li><a href="event.php">Events</a></li>
      </ul>

      <div class="auth-buttons">
        <a href="auth/login.html">Login</a>
        <a href="auth/signup.html">Sign Up</a>
      </div>
    </nav>
  </header>

  <h1 class="movies-title">Upcoming Events</h1>

  <!-- ✅ Event cards fetched dynamically from database -->
  <div class="events-container">
    <?php while($row = mysqli_fetch_assoc($result)) { ?>
      <div class="event-card">
        <img src="<?php echo htmlspecialchars(asset_image($row['poster'])); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
        <h3><?php echo htmlspecialchars($row['title']); ?></h3>
        <p>
          <?php if(!empty($row['category'])): ?>
            <strong>Category:</strong> <?php echo htmlspecialchars($row['category']); ?>
          <?php endif; ?>
          <?php if(!empty($row['venue'])): ?>
            &nbsp;•&nbsp;<strong>Venue:</strong> <?php echo htmlspecialchars($row['venue']); ?>
          <?php endif; ?>
        </p>
        <p>
          <?php if(!empty($row['event_date'])): ?>
            <strong>Date:</strong> <?php echo htmlspecialchars($row['event_date']); ?>
          <?php endif; ?>
          <?php if(!empty($row['event_time'])): ?>
            &nbsp;•&nbsp;<strong>Time:</strong> <?php echo date('h:i A', strtotime($row['event_time'])); ?>
          <?php endif; ?>
          <?php if(isset($row['price'])): ?>
            &nbsp;•&nbsp;<strong>Price:</strong> ₹<?php echo number_format((float)$row['price'], 2); ?>
          <?php endif; ?>
        </p>
        <?php if(!empty($row['description'])): ?>
          <p style="color:#666; font-size: 13px;">
            <?php 
              $desc = strip_tags($row['description']);
              if (strlen($desc) > 120) { $desc = substr($desc, 0, 117).'...'; }
              echo htmlspecialchars($desc);
            ?>
          </p>
        <?php endif; ?>
        <a href="booking.php?type=event&id=<?php echo (int)$row['id']; ?>" class="book-btn">Book Now</a>
      </div>
    <?php } ?>
  </div>

</body>
</html>
