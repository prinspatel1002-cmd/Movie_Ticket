<?php
session_start();
require_once __DIR__ . '/includes/config.php';
// Hide notices/warnings from end-users; keep logging on server
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');
@error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
// Self-heal: ensure minimal tables exist so booking always works
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS theaters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    city VARCHAR(100) NOT NULL,
    address VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS shows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('movie','event') NOT NULL,
    ref_id INT NOT NULL,
    theater_id INT NOT NULL,
    screen_id INT NULL,
    show_datetime DATETIME NOT NULL,
    price DECIMAL(8,2) NOT NULL,
    INDEX (type, ref_id, show_datetime)
)");
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    user_name VARCHAR(100) NOT NULL,
    user_email VARCHAR(100) NOT NULL,
    user_phone VARCHAR(15) NULL,
    movie_id INT NULL,
    event_id INT NULL,
    show_id INT NULL,
    tickets INT NOT NULL,
    total_amount DECIMAL(10,2) DEFAULT 0,
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending','confirmed','cancelled') DEFAULT 'confirmed',
    payment_status ENUM('pending','paid','failed') DEFAULT 'paid'
)");
// Migrate legacy bookings table to include required columns
@mysqli_query($conn, "ALTER TABLE bookings ADD COLUMN IF NOT EXISTS user_id INT NULL");
@mysqli_query($conn, "ALTER TABLE bookings ADD COLUMN IF NOT EXISTS show_id INT NULL");
@mysqli_query($conn, "ALTER TABLE bookings ADD COLUMN IF NOT EXISTS total_amount DECIMAL(10,2) DEFAULT 0");
@mysqli_query($conn, "ALTER TABLE bookings ADD COLUMN IF NOT EXISTS status ENUM('pending','confirmed','cancelled') DEFAULT 'confirmed'");
@mysqli_query($conn, "ALTER TABLE bookings ADD COLUMN IF NOT EXISTS payment_status ENUM('pending','paid','failed') DEFAULT 'paid'");
// Friendly form feedback
$form_error = '';

// Check if type and ID are passed
$type = isset($_GET['type']) ? $_GET['type'] : null; // 'movie' or 'event'
$id = isset($_GET['id']) ? (int)$_GET['id'] : null; // movie_id or event_id
// optional show id from query when returning to page
$selected_show_id = isset($_GET['show_id']) ? (int)$_GET['show_id'] : null;

// Initialize variables
$name = "";
$email = "";
$tickets = "";
$title = "";
$shows = [];
$current_show = null;
$screen_rows = 0;
$screen_cols = 0;

// Fetch movie or event details
if ($type && $id) {
    if ($type === 'movie') {
        $sql = "SELECT * FROM movies WHERE id = $id";
    } elseif ($type === 'event') {
        $sql = "SELECT * FROM events WHERE id = $id";
    } else {
        die("Invalid type.");
    }

    $result = mysqli_query($conn, $sql);
    if ($result === false) {
        die('Database error loading item: '.mysqli_error($conn).". Ensure database_setup.sql has been imported.");
    }
    if ($row = mysqli_fetch_assoc($result)) {
        $title = $row['title'];
        $poster = isset($row['poster']) ? $row['poster'] : '';
        $description = isset($row['description']) ? $row['description'] : '';
        $duration = isset($row['duration']) ? (int)$row['duration'] : 0;
        $rating = isset($row['rating']) ? $row['rating'] : '';
        if ($type === 'movie') {
            $genre = isset($row['genre']) ? $row['genre'] : '';
            $release_date = isset($row['release_date']) ? $row['release_date'] : '';
            $price_txt = isset($row['price']) ? (' | Price: ₹'.$row['price']) : '';
            $extra_info = "Genre: " . $genre . " | Release Date: " . $release_date . $price_txt;
        } else {
            $category = isset($row['category']) ? $row['category'] : '';
            $venue = isset($row['venue']) ? $row['venue'] : '';
            $event_date = isset($row['event_date']) ? $row['event_date'] : '';
            $price_txt = isset($row['price']) ? (' | Price: ₹'.$row['price']) : '';
            $extra_info = "Category: " . $category . " | Venue: " . $venue . " | Date: " . $event_date . $price_txt;
        }
        // Fetch available shows for this title
        $ref_id = $id;
        $type_sql = mysqli_real_escape_string($conn, $type);
        $shows_sql = "SELECT s.id, s.show_datetime, s.price, t.name AS theater_name, t.city, t.address,
                              sc.name AS screen_name,
                              COALESCE(sc.seat_rows, sc.rows, 10) AS s_rows,
                              COALESCE(sc.seat_cols, sc.cols, 12) AS s_cols
                       FROM shows s
                       LEFT JOIN theaters t ON s.theater_id = t.id
                      LEFT JOIN screens sc ON s.screen_id = sc.id
                       WHERE s.type='$type_sql' AND s.ref_id=$ref_id
                      ORDER BY s.show_datetime ASC";
        $shows_res = mysqli_query($conn, $shows_sql);
        if ($shows_res) {
            while($s = mysqli_fetch_assoc($shows_res)){
                $shows[] = $s;
                if ($selected_show_id && (int)$s['id'] === $selected_show_id) {
                    $current_show = $s;
                }
            }
        } // if shows table missing, skip silently
        if (!$current_show && count($shows) > 0) {
            $current_show = $shows[0];
        }
    // Auto-create a default future show if none exist, so users can book
    if (!$current_show && count($shows) === 0) {
      // ensure a theater exists
      $theater_id = 0;
      $tr = mysqli_query($conn, "SELECT id FROM theaters ORDER BY id LIMIT 1");
      if ($tr && ($trow = mysqli_fetch_assoc($tr))) {
        $theater_id = (int)$trow['id'];
      } else {
        mysqli_query($conn, "INSERT INTO theaters (name, city, address) VALUES ('Default Theater','YourCity','Main Road')");
        $theater_id = (int)mysqli_insert_id($conn);
      }
      $base_price = isset($row['price']) ? (float)$row['price'] : 200.0;
      if ($base_price <= 0) { $base_price = 200.0; }
      $ins = "INSERT INTO shows (type, ref_id, theater_id, screen_id, show_datetime, price) VALUES ('$type_sql', $ref_id, $theater_id, NULL, DATE_ADD(NOW(), INTERVAL 1 DAY), $base_price)";
      mysqli_query($conn, $ins);
      // requery shows
      $shows_res = mysqli_query($conn, $shows_sql);
      if ($shows_res) {
        while($s = mysqli_fetch_assoc($shows_res)){
          $shows[] = $s;
        }
        if (count($shows) > 0) { $current_show = $shows[0]; }
      }
    }
        if ($current_show) {
            $screen_rows = (int)($current_show['s_rows'] ?: 10);
            $screen_cols = (int)($current_show['s_cols'] ?: 12);
        }
        // Absolute fallback: still no show, render default grid so user can book
        if (!$current_show) {
            $current_show = [ 'id' => 0, 'theater_name' => 'Default', 'city' => '', 'address' => '', 'screen_name' => '' ];
            $screen_rows = 10;
            $screen_cols = 12;
        }
    } else {
        die("Item not found.");
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $tickets = isset($_POST['tickets']) ? (int)$_POST['tickets'] : 0;
    $post_show_id = isset($_POST['show_id']) ? (int)$_POST['show_id'] : 0;
    $selected_seats = isset($_POST['seats']) && is_array($_POST['seats']) ? $_POST['seats'] : [];

    if ($post_show_id <= 0) {
        // Fallback: pick the first available show for this item
        $fallback_rs = mysqli_query($conn, "SELECT id FROM shows WHERE type='$type_sql' AND ref_id=$id ORDER BY show_datetime ASC LIMIT 1");
        if ($fallback_rs && ($fr = mysqli_fetch_assoc($fallback_rs))) {
            $post_show_id = (int)$fr['id'];
        } else {
            $form_error = 'Please select a show.';
        }
    }
    // If tickets not provided, infer from seats
    if ($tickets <= 0 && count($selected_seats) > 0) {
        $tickets = count($selected_seats);
    }
    if (!$form_error && ($tickets <= 0)) {
        $form_error = 'Please select number of tickets.';
    }
    if (!$form_error && count($selected_seats) !== $tickets) {
        // Auto-assign seats if user didn't select correctly
        $auto = [];
        // Determine screen size
        $scq = mysqli_query($conn, "SELECT COALESCE(sc.seat_rows, sc.rows, 10) AS r, COALESCE(sc.seat_cols, sc.cols, 12) AS c
                                     FROM shows s LEFT JOIN screens sc ON s.screen_id=sc.id WHERE s.id=$post_show_id");
        $r=10; $c=12; if ($scq && ($sc= mysqli_fetch_assoc($scq))) { $r=(int)$sc['r']; $c=(int)$sc['c']; }
        // Build sold map
        $sold = [];
        $sold_q = mysqli_query($conn, "SELECT seat_label FROM show_sold_seats WHERE show_id=$post_show_id");
        while($sold_q && ($sr = mysqli_fetch_assoc($sold_q))) { $sold[$sr['seat_label']] = true; }
        // Greedy assign from front rows
        for($ri=1;$ri<=$r && count($auto)<$tickets;$ri++){
          for($ci=1;$ci<=$c && count($auto)<$tickets;$ci++){
            $lab = chr(64+$ri).$ci;
            if (!isset($sold[$lab])) { $auto[] = $lab; }
          }
        }
        if (count($auto)===$tickets) {
          $selected_seats = $auto;
        } else {
          $form_error = 'Not enough seats available.';
        }
    }

    // Validate seats not sold
    if (!$form_error && count($selected_seats) > 0) {
        $safe_seats = array_map(function($s) use ($conn){ return "'" . mysqli_real_escape_string($conn, $s) . "'"; }, $selected_seats);
        $seat_list = implode(",", $safe_seats);
        $sold_sql = "SELECT COUNT(*) AS cnt FROM show_sold_seats WHERE show_id=$post_show_id AND seat_label IN ($seat_list)";
        $sold_res = mysqli_query($conn, $sold_sql);
        $sold_cnt = 0;
        if ($sold_res) { $sold_cnt = (int)mysqli_fetch_assoc($sold_res)['cnt']; }
        if ($sold_cnt > 0) {
            $form_error = 'One or more selected seats are no longer available.';
        }
    }

    // Get show price
    $price_res = $post_show_id ? mysqli_query($conn, "SELECT price FROM shows WHERE id=$post_show_id") : false;
    $unit_price = 0;
    if ($price_res && ($pr = mysqli_fetch_assoc($price_res))) { $unit_price = (float)$pr['price']; }
    if ($unit_price <= 0) { $unit_price = 200.0; }
    $total_amount = $unit_price * $tickets;

    if (!$form_error) {
        // Insert booking into database
        $movie_id = ($type === 'movie') ? $id : "NULL";
        $event_id = ($type === 'event') ? $id : "NULL";

        $u_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : "NULL";
        $sql = "INSERT INTO bookings (user_id, user_name, user_email, tickets, movie_id, event_id, show_id, total_amount, status, payment_status) 
                VALUES ($u_id, '$name', '$email', $tickets, $movie_id, $event_id, $post_show_id, $total_amount, 'confirmed', 'paid')";

        if (mysqli_query($conn, $sql)) {
            $booking_id = (int)mysqli_insert_id($conn);
            // persist seats
            foreach($selected_seats as $seat) {
                $seat_esc = mysqli_real_escape_string($conn, $seat);
                mysqli_query($conn, "INSERT INTO booking_seats (booking_id, seat_label) VALUES ($booking_id, '$seat_esc')");
                mysqli_query($conn, "INSERT INTO show_sold_seats (show_id, seat_label) VALUES ($post_show_id, '$seat_esc')");
            }
            // redirect to bill page
            header("Location: booking_success.php?id=".$booking_id);
            exit();
        } else {
            $form_error = "Database error while booking: ".mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking - <?php echo htmlspecialchars($title); ?></title>
  <link rel="stylesheet" href="assets/css/index.css">
</head>
<body>

  <!-- Navbar -->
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

  <main>
    <section class="booking-section">
      <div style="display:flex; gap:20px; align-items:flex-start; flex-wrap:wrap;">
        <?php if(!empty($poster)): ?>
          <div style="flex:0 0 180px;">
            <img src="<?php echo htmlspecialchars(asset_image($poster)); ?>" alt="<?php echo htmlspecialchars($title); ?>" style="width:100%; height:auto; border-radius:12px; box-shadow:0 8px 25px rgba(0,0,0,.15);">
          </div>
        <?php endif; ?>
        <div style="flex:1; min-width:260px;">
          <h1 style="margin-top:0;">Booking for: <?php echo htmlspecialchars($title); ?></h1>
          <div style="margin:8px 0; color:#444;">
            <?php if($type==='movie'): ?>
              <?php if(!empty($genre)): ?><span style="background:#ffecec;color:#c0392b;padding:6px 10px;border-radius:20px;margin-right:6px;display:inline-block;">Genre: <?php echo htmlspecialchars($genre); ?></span><?php endif; ?>
              <?php if($duration): ?><span style="background:#f0f0f0;padding:6px 10px;border-radius:20px;margin-right:6px;display:inline-block;">Duration: <?php echo (int)$duration; ?>m</span><?php endif; ?>
              <?php if(!empty($rating)): ?><span style="background:#f0f0f0;padding:6px 10px;border-radius:20px;margin-right:6px;display:inline-block;">Rating: <?php echo htmlspecialchars($rating); ?>/10</span><?php endif; ?>
            <?php else: ?>
              <?php if(!empty($venue)): ?><span style="background:#ffecec;color:#c0392b;padding:6px 10px;border-radius:20px;margin-right:6px;display:inline-block;">Venue: <?php echo htmlspecialchars($venue); ?></span><?php endif; ?>
              <?php if(!empty($event_date)): ?><span style="background:#f0f0f0;padding:6px 10px;border-radius:20px;margin-right:6px;display:inline-block;">Date: <?php echo htmlspecialchars($event_date); ?></span><?php endif; ?>
            <?php endif; ?>
          </div>
          <p style="color:#666; max-width:700px;">
            <?php $desc = strip_tags($description ?: ($extra_info ?? '')); if(strlen($desc)>220){ $desc = substr($desc,0,217).'...'; } echo htmlspecialchars($desc); ?>
          </p>
        </div>
      </div>
      <?php if($form_error): ?>
        <div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:8px;margin-bottom:10px;">
          <?php echo htmlspecialchars($form_error); ?>
        </div>
      <?php endif; ?>
      <?php if($current_show): ?>
        <div style="margin:10px 0;">
          <strong>Theater:</strong> <?php echo htmlspecialchars($current_show['theater_name']); ?><?php echo isset($current_show['city']) && $current_show['city']? ', '.htmlspecialchars($current_show['city']) : '' ; ?>
          <br>
          <strong>Address:</strong> <?php echo htmlspecialchars($current_show['address'] ?? ''); ?>
          <br>
          <strong>Screen:</strong> <?php echo htmlspecialchars(($current_show['screen_name'] ?? '') ?: 'Main Stage'); ?>
          <?php if(!empty($current_show['show_datetime'])): ?>
            <br>
            <strong>Show Time:</strong> <?php echo date('M d, Y h:i A', strtotime($current_show['show_datetime'])); ?>
          <?php endif; ?>
          <?php if(isset($current_show['price'])): ?>
            <br>
            <strong>Price:</strong> ₹<?php echo number_format((float)$current_show['price'],2); ?> per seat
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if(count($shows) > 0): ?>
        <form method="get" style="margin:15px 0;">
          <input type="hidden" name="type" value="<?php echo htmlspecialchars($type); ?>">
          <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
          <label><strong>Select Show:</strong></label>
          <select name="show_id" onchange="this.form.submit()">
            <?php foreach($shows as $s): ?>
              <option value="<?php echo (int)$s['id']; ?>" <?php echo ($current_show && (int)$s['id']===(int)$current_show['id'])?'selected':''; ?>>
                <?php echo htmlspecialchars($s['theater_name']." - ".date('M d, Y h:i A', strtotime($s['show_datetime']))); ?> (₹<?php echo number_format($s['price'],2); ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </form>
      <?php else: ?>
        <div style="color:#e74c3c; margin:10px 0;">No upcoming shows available.</div>
      <?php endif; ?>

      <form method="POST" class="booking-form">
        <input type="hidden" name="show_id" value="<?php echo $current_show ? (int)$current_show['id'] : 0; ?>">
        <label>Name:</label>
        <input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>" required>

        <label>Email:</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>

        <label>Tickets:</label>
        <input type="number" name="tickets" min="1" max="10" value="<?php echo htmlspecialchars($tickets); ?>" required>

        <?php if($current_show): ?>
        <div style="margin-top:10px;">
          <label style="display:block; margin-bottom:6px;"><strong>Select Seats</strong> <span style="color:#666; font-weight:400; font-size:12px;">(choose exactly the same number as tickets)</span></label>
          <div style="display:grid; grid-template-columns: repeat(<?php echo max(1,$screen_cols); ?>, 1fr); gap:6px; padding:12px; background:#fff; border:1px solid #eee; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,.03); max-height:420px; overflow:auto;">
            <?php
              // Fetch sold seats for show
              $sold = [];
              if ($current_show && (int)$current_show['id'] > 0) {
                $sold_q = mysqli_query($conn, "SELECT seat_label FROM show_sold_seats WHERE show_id=".(int)$current_show['id']);
                while($sold_q && ($r = mysqli_fetch_assoc($sold_q))) { $sold[$r['seat_label']] = true; }
              }
              $rows = $screen_rows; $cols = $screen_cols;
              for($r=1; $r<=$rows; $r++){
                for($c=1; $c<=$cols; $c++){
                  $label = chr(64+$r).$c; // A1, A2 ...
                  $is_sold = isset($sold[$label]);
                  echo '<label style="display:flex;align-items:center;justify-content:center;border:1px solid '.($is_sold?'#ddd':'#e74c3c').';padding:8px 6px;border-radius:8px;background:'.($is_sold?'#f5f5f5':'#fff').';color:'.($is_sold?'#999':'#333').'; font-size:12px;">';
                  echo '<input type="checkbox" name="seats[]" value="'.$label.'" '.($is_sold?'disabled':'').' style="margin-right:6px;">'.$label;
                  echo '</label>';
                }
              }
            ?>
          </div>
          <div style="display:flex; gap:12px; margin-top:8px; color:#666; font-size:12px;">
            <span>Legend:</span>
            <span style="padding:4px 8px; border:1px solid #e74c3c; border-radius:6px;">Available</span>
            <span style="padding:4px 8px; border:1px solid #ddd; background:#f5f5f5; border-radius:6px; color:#999;">Sold</span>
          </div>
        </div>
        <?php endif; ?>

        <button type="submit">Confirm Booking</button>
      </form>
    </section>
  </main>

</body>
</html>
