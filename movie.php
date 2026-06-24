<?php
// Include database connection
require_once __DIR__ . '/includes/config.php';

// Fetch all movies from database
$result = mysqli_query($conn, "SELECT * FROM movies");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Movies</title>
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

  <h1 class="movies-title">New Movies</h1>

  <!-- ✅ Movie cards fetched dynamically from database -->
  <div class="movie-container">
    <?php while($row = mysqli_fetch_assoc($result)) { ?>
      <div class="movie-card">
        <img src="<?php echo htmlspecialchars(asset_image($row['poster'])); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
        <h3><?php echo htmlspecialchars($row['title']); ?></h3>
        <p>
          <?php if(!empty($row['genre'])): ?>
            <strong>Genre:</strong> <?php echo htmlspecialchars($row['genre']); ?>
          <?php endif; ?>
          <?php if(!empty($row['rating'])): ?>
            &nbsp;•&nbsp;<strong>Rating:</strong> <?php echo htmlspecialchars($row['rating']); ?>/10
          <?php endif; ?>
          <?php if(!empty($row['duration'])): ?>
            &nbsp;•&nbsp;<strong>Duration:</strong> <?php echo (int)$row['duration']; ?> min
          <?php endif; ?>
        </p>
        <p>
          <?php if(!empty($row['release_date'])): ?>
            <strong>Release:</strong> <?php echo htmlspecialchars($row['release_date']); ?>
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
        <a href="booking.php?type=movie&id=<?php echo (int)$row['id']; ?>" class="book-btn">Book Now</a>
      </div>
    <?php } ?>
  </div>

</body>
</html>
