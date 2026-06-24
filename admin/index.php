<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

// Simple admin authentication (you can enhance this)
$admin_logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// Ensure admins table exists and seed default admin if empty
$createAdmins = "CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
mysqli_query($conn, $createAdmins);

// Self-heal: create core booking-related tables if missing
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS theaters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    city VARCHAR(100) NOT NULL,
    address VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS screens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    theater_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    seat_rows INT NOT NULL DEFAULT 10,
    seat_cols INT NOT NULL DEFAULT 12,
    FOREIGN KEY (theater_id) REFERENCES theaters(id) ON DELETE CASCADE
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS shows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('movie','event') NOT NULL,
    ref_id INT NOT NULL,
    theater_id INT NOT NULL,
    screen_id INT NULL,
    show_datetime DATETIME NOT NULL,
    price DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (theater_id) REFERENCES theaters(id) ON DELETE CASCADE
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS booking_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    seat_label VARCHAR(10) NOT NULL,
    UNIQUE KEY booking_seat_unique (booking_id, seat_label)
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS show_sold_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    show_id INT NOT NULL,
    seat_label VARCHAR(10) NOT NULL,
    UNIQUE KEY show_seat_unique (show_id, seat_label)
)");

// Add bookings.show_id if missing
@mysqli_query($conn, "ALTER TABLE bookings ADD COLUMN IF NOT EXISTS show_id INT NULL");

$has_admin = mysqli_query($conn, "SELECT COUNT(*) AS c FROM admins");
if ($has_admin && (int)mysqli_fetch_assoc($has_admin)['c'] === 0) {
    // password: password
    mysqli_query($conn, "INSERT INTO admins (username, email, password) VALUES ('admin','admin@bookwithme.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')");
}

// Lightweight self-migrations to ensure newer columns exist (for older DBs)
@mysqli_query($conn, "ALTER TABLE movies ADD COLUMN IF NOT EXISTS duration INT");
@mysqli_query($conn, "ALTER TABLE movies ADD COLUMN IF NOT EXISTS rating DECIMAL(2,1)");
@mysqli_query($conn, "ALTER TABLE movies ADD COLUMN IF NOT EXISTS price DECIMAL(8,2) DEFAULT 0");
@mysqli_query($conn, "ALTER TABLE movies ADD COLUMN IF NOT EXISTS description TEXT");

@mysqli_query($conn, "ALTER TABLE events ADD COLUMN IF NOT EXISTS venue VARCHAR(200)");
@mysqli_query($conn, "ALTER TABLE events ADD COLUMN IF NOT EXISTS event_date DATE");
@mysqli_query($conn, "ALTER TABLE events ADD COLUMN IF NOT EXISTS event_time TIME");
@mysqli_query($conn, "ALTER TABLE events ADD COLUMN IF NOT EXISTS price DECIMAL(8,2) DEFAULT 0");
@mysqli_query($conn, "ALTER TABLE events ADD COLUMN IF NOT EXISTS description TEXT");
@mysqli_query($conn, "ALTER TABLE events ADD COLUMN IF NOT EXISTS max_capacity INT");

// Screens columns migration (rename reserved keywords if present)
@mysqli_query($conn, "ALTER TABLE screens CHANGE `rows` `seat_rows` INT");
@mysqli_query($conn, "ALTER TABLE screens CHANGE `cols` `seat_cols` INT");
// Ensure users has avatar_url column for profile pictures
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN avatar_url VARCHAR(255) NULL");

if (!$admin_logged_in) {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $safeUser = mysqli_real_escape_string($conn, $username);
        
        $sql = "SELECT * FROM admins WHERE username='$safeUser'";
        $result = mysqli_query($conn, $sql);
        if ($result && mysqli_num_rows($result) > 0) {
            $admin = mysqli_fetch_assoc($result);
            $stored = $admin['password'];
            $ok = false;
            // If stored is a valid password_hash
            $info = password_get_info($stored);
            if (!empty($info['algo'])) {
                $ok = password_verify($password, $stored);
            } else {
                // Legacy: accept plaintext or md5 and upgrade to bcrypt
                if ($stored === $password || $stored === md5($password)) {
                    $ok = true;
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    mysqli_query($conn, "UPDATE admins SET password='".mysqli_real_escape_string($conn, $newHash)."' WHERE id=".(int)$admin['id']);
                }
            }
            if ($ok) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_username'] = $admin['username'];
                header("Location: index.php");
                exit();
            }
        } else if (!$result) {
            $error = "Database error: ".mysqli_error($conn).". Ensure database_setup.sql is imported.";
        }
        if (!isset($error)) { $error = "Invalid credentials!"; }
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login - BookWithMe</title>
        <style>
            body { font-family: Arial, sans-serif; background: #f4f4f4; }
            .admin-login { max-width: 400px; margin: 100px auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
            .admin-login h2 { text-align: center; margin-bottom: 20px; color: #333; }
            .admin-login input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
            .admin-login button { width: 100%; padding: 10px; background: #e60023; color: white; border: none; border-radius: 5px; cursor: pointer; }
            .admin-login button:hover { background: #b3001a; }
            .error { color: red; text-align: center; margin-bottom: 10px; }
        </style>
    </head>
    <body>
        <div class="admin-login">
            <h2>Admin Login</h2>
            <?php if(isset($error)) echo "<div class='error'>$error</div>"; ?>
            <form method="POST">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit">Login</button>
            </form>
            <p style="text-align: center; margin-top: 20px;">
                <a href="../index.php">← Back to Home</a>
            </p>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_movie'])) {
        $title = mysqli_real_escape_string($conn, $_POST['title']);
        $genre = mysqli_real_escape_string($conn, $_POST['genre']);
        $release_date = $_POST['release_date'];
        $duration_hours = isset($_POST['duration_hours']) ? (int)$_POST['duration_hours'] : 0;
        $duration_minutes = isset($_POST['duration_minutes']) ? (int)$_POST['duration_minutes'] : 0;
        if ($duration_minutes < 0) { $duration_minutes = 0; }
        if ($duration_minutes > 59) { $duration_minutes = 59; }
        if ($duration_hours < 0) { $duration_hours = 0; }
        $duration = ($duration_hours * 60) + $duration_minutes;
        $rating = (float)$_POST['rating'];
        $poster = mysqli_real_escape_string($conn, $_POST['poster']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $price = (float)$_POST['price'];
        
        $sql = "INSERT INTO movies (title, genre, release_date, duration, rating, poster, description, price) 
                VALUES ('$title', '$genre', '$release_date', $duration, $rating, '$poster', '$description', $price)";
        
        if (mysqli_query($conn, $sql)) {
            $success = "Movie added successfully!";
        } else {
            $error = "Error adding movie: " . mysqli_error($conn);
        }
    }
    
    if (isset($_POST['add_event'])) {
        $title = mysqli_real_escape_string($conn, $_POST['title']);
        $category = mysqli_real_escape_string($conn, $_POST['category']);
        $venue = mysqli_real_escape_string($conn, $_POST['venue']);
        $event_date = $_POST['event_date'];
        $event_time = $_POST['event_time'];
        $price = (float)$_POST['price'];
        $poster = mysqli_real_escape_string($conn, $_POST['poster']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $max_capacity = (int)$_POST['max_capacity'];
        
        $sql = "INSERT INTO events (title, category, venue, event_date, event_time, price, poster, description, max_capacity) 
                VALUES ('$title', '$category', '$venue', '$event_date', '$event_time', $price, '$poster', '$description', $max_capacity)";
        
        if (mysqli_query($conn, $sql)) {
            $success = "Event added successfully!";
        } else {
            $error = "Error adding event: " . mysqli_error($conn);
        }
    }
    // Delete single movie
    if (isset($_POST['delete_movie_id'])) {
        $mid = (int)$_POST['delete_movie_id'];
        // Remove related shows first
        mysqli_query($conn, "DELETE FROM shows WHERE type='movie' AND ref_id=$mid");
        if (mysqli_query($conn, "DELETE FROM movies WHERE id=$mid")) {
            $success = 'Movie deleted.';
        } else { $error = 'Failed to delete movie: '.mysqli_error($conn); }
    }
    // Delete single event
    if (isset($_POST['delete_event_id'])) {
        $eid = (int)$_POST['delete_event_id'];
        mysqli_query($conn, "DELETE FROM shows WHERE type='event' AND ref_id=$eid");
        if (mysqli_query($conn, "DELETE FROM events WHERE id=$eid")) {
            $success = 'Event deleted.';
        } else { $error = 'Failed to delete event: '.mysqli_error($conn); }
    }
    // Update booking status
    if (isset($_POST['update_booking_status'])) {
        $bid = (int)$_POST['booking_id'];
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        $pay = mysqli_real_escape_string($conn, $_POST['payment_status']);
        if (mysqli_query($conn, "UPDATE bookings SET status='$status', payment_status='$pay' WHERE id=$bid")) {
            $success = 'Booking updated.';
        } else { $error = 'Failed to update booking: '.mysqli_error($conn); }
    }
    // Seed future shows for all items missing one (helper)
    if (isset($_POST['seed_shows'])) {
        // ensure at least one theater
        $t = mysqli_query($conn, "SELECT id FROM theaters LIMIT 1");
        if (!$t || mysqli_num_rows($t)===0) {
            mysqli_query($conn, "INSERT INTO theaters (name, city, address) VALUES ('Default Theater','YourCity','Main Road')");
        }
        $theater_id = 0; $tr = mysqli_query($conn, "SELECT id FROM theaters ORDER BY id LIMIT 1");
        if ($tr && ($row=mysqli_fetch_assoc($tr))) { $theater_id = (int)$row['id']; }
        // movies without future shows
        $rs = mysqli_query($conn, "SELECT m.id, COALESCE(m.price,0) AS price FROM movies m WHERE NOT EXISTS (SELECT 1 FROM shows s WHERE s.type='movie' AND s.ref_id=m.id AND s.show_datetime>=NOW())");
        $count=0;
        if ($rs) { while($m = mysqli_fetch_assoc($rs)) { $p = (float)$m['price']; if ($p<=0) $p=200; mysqli_query($conn, "INSERT INTO shows (type, ref_id, theater_id, screen_id, show_datetime, price) VALUES ('movie',".(int)$m['id'].", $theater_id, NULL, DATE_ADD(NOW(), INTERVAL 1 DAY), $p)"); $count++; } }
        // events without future shows
        $rs2 = mysqli_query($conn, "SELECT e.id, COALESCE(e.price,0) AS price FROM events e WHERE NOT EXISTS (SELECT 1 FROM shows s WHERE s.type='event' AND s.ref_id=e.id AND s.show_datetime>=NOW())");
        if ($rs2) { while($e = mysqli_fetch_assoc($rs2)) { $p = (float)$e['price']; if ($p<=0) $p=200; mysqli_query($conn, "INSERT INTO shows (type, ref_id, theater_id, screen_id, show_datetime, price) VALUES ('event',".(int)$e['id'].", $theater_id, NULL, DATE_ADD(NOW(), INTERVAL 2 DAY), $p)"); $count++; } }
        $success = ($count>0) ? ("Created $count demo show(s).") : 'Everything already has a future show.';
    }
    if (isset($_POST['add_theater'])) {
        $t_name = mysqli_real_escape_string($conn, $_POST['t_name']);
        $t_city = mysqli_real_escape_string($conn, $_POST['t_city']);
        $t_addr = mysqli_real_escape_string($conn, $_POST['t_addr']);
        if (mysqli_query($conn, "INSERT INTO theaters (name, city, address) VALUES ('$t_name','$t_city','$t_addr')")) {
            $success = 'Theater added.';
        } else { $error = 'Failed to add theater: '.mysqli_error($conn); }
    }
    if (isset($_POST['add_screen'])) {
        $theater_id = (int)$_POST['theater_id'];
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $rows = (int)$_POST['rows'];
        $cols = (int)$_POST['cols'];
        if (mysqli_query($conn, "INSERT INTO screens (theater_id, name, seat_rows, seat_cols) VALUES ($theater_id,'$name',$rows,$cols)")) {
            $success = 'Screen added.';
        } else { $error = 'Failed to add screen: '.mysqli_error($conn); }
    }
    if (isset($_POST['add_show'])) {
        $stype = $_POST['stype'] === 'event' ? 'event' : 'movie';
        $ref = (int)$_POST['ref'];
        $theater = (int)$_POST['theater'];
        $screen = strlen($_POST['screen']) ? (int)$_POST['screen'] : 'NULL';
        $dt = mysqli_real_escape_string($conn, $_POST['show_datetime']);
        $price = (float)$_POST['price'];
        $sql = "INSERT INTO shows (type, ref_id, theater_id, screen_id, show_datetime, price) VALUES ('$stype',$ref,$theater,$screen,'$dt',$price)";
        if (mysqli_query($conn, $sql)) { $success = 'Show added.'; } else { $error = 'Failed to add show: '.mysqli_error($conn); }
    }
    if (isset($_POST['clear_movies_events'])) {
        // Remove all shows first (they reference movies/events)
        $ok = true;
        if (!mysqli_query($conn, "DELETE FROM shows")) { $ok = false; $error = 'Failed to remove shows: '.mysqli_error($conn); }
        if ($ok && !mysqli_query($conn, "DELETE FROM movies")) { $ok = false; $error = 'Failed to remove movies: '.mysqli_error($conn); }
        if ($ok && !mysqli_query($conn, "DELETE FROM events")) { $ok = false; $error = 'Failed to remove events: '.mysqli_error($conn); }
        if ($ok) { $success = 'All existing movies and events have been removed.'; }
    }
}

// Fetch statistics
$movie_count = mysqli_query($conn, "SELECT COUNT(*) as count FROM movies")->fetch_assoc()['count'];
$event_count = mysqli_query($conn, "SELECT COUNT(*) as count FROM events")->fetch_assoc()['count'];
$booking_count = mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'];
$user_count = mysqli_query($conn, "SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - BookWithMe</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #f4f4f4; }
        .admin-header { background: #333; color: white; padding: 20px; display: flex; justify-content: space-between; align-items: center; }
        .admin-content { padding: 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); text-align: center; }
        .stat-number { font-size: 2em; font-weight: bold; color: #e60023; }
        .form-section { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .form-section h3 { margin-top: 0; color: #333; }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .form-row input, .form-row select, .form-row textarea { padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .form-row textarea { grid-column: 1 / -1; height: 80px; }
        .btn { padding: 10px 20px; background: #e60023; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .btn:hover { background: #b3001a; }
        .success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .error { color: red; background: #f8d7da; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="admin-header">
        <h1>Admin Panel - BookWithMe</h1>
        <div>
            <span>Welcome, <?php echo $_SESSION['admin_username']; ?>!</span>
            <a href="?logout=1" style="color: white; margin-left: 20px;">Logout</a>
        </div>
    </div>

    <div class="admin-content">
        <?php if(isset($success)) echo "<div class='success'>$success</div>"; ?>
        <?php if(isset($error)) echo "<div class='error'>$error</div>"; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $movie_count; ?></div>
                <div>Movies</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $event_count; ?></div>
                <div>Events</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $booking_count; ?></div>
                <div>Total Bookings</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $user_count; ?></div>
                <div>Users</div>
            </div>
        </div>

        <!-- Add Movie Form -->
        <div class="form-section">
            <h3>Add New Movie</h3>
            <form method="POST">
                <div class="form-row">
                    <input type="text" name="title" placeholder="Movie Title" required>
                    <input type="text" name="genre" placeholder="Genre" required>
                    <input type="date" name="release_date" required placeholder="YYYY-MM-DD" inputmode="numeric" pattern="\d{4}-\d{2}-\d{2}">
                    <div style="display:flex; gap:8px; align-items:center;">
                        <input type="number" name="duration_hours" placeholder="Hours" min="0" style="width:110px;">
                        <input type="number" name="duration_minutes" placeholder="Minutes" min="0" max="59" style="width:120px;">
                    </div>
                </div>
                <div class="form-row">
                    <input type="number" name="rating" step="0.1" min="0" max="10" placeholder="Rating (0-10)" required>
                    <input type="text" name="poster" placeholder="Poster URL" required>
                    <input type="number" name="price" step="0.01" placeholder="Price" required>
                </div>
                <div class="form-row">
                    <textarea name="description" placeholder="Movie Description" required></textarea>
                </div>
                <button type="submit" name="add_movie" class="btn">Add Movie</button>
            </form>
        </div>

        <!-- Add Event Form -->
        <div class="form-section">
            <h3>Add New Event</h3>
            <form method="POST">
                <div class="form-row">
                    <input type="text" name="title" placeholder="Event Title" required>
                    <input type="text" name="category" placeholder="Category" required>
                    <input type="text" name="venue" placeholder="Venue" required>
                    <input type="date" name="event_date" required placeholder="YYYY-MM-DD" inputmode="numeric" pattern="\d{4}-\d{2}-\d{2}">
                </div>
                <div class="form-row">
                    <input type="time" name="event_time" required>
                    <input type="number" name="price" step="0.01" placeholder="Price" required>
                    <input type="text" name="poster" placeholder="Poster URL" required>
                    <input type="number" name="max_capacity" placeholder="Max Capacity" required>
                </div>
                <div class="form-row">
                    <textarea name="description" placeholder="Event Description" required></textarea>
                </div>
                <button type="submit" name="add_event" class="btn">Add Event</button>
            </form>
        </div>

        <!-- Recent Bookings -->
        <div class="form-section">
            <h3>Recent Bookings</h3>
            <div style="margin-bottom:10px;">
              <a href="export_bookings.php" class="btn">Export CSV</a>
            </div>
            <div style="overflow:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#fafafa">
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">ID</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Title</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Type</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Show Time</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Theater</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Tickets</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Amount</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">User</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Status</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Payment</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $bq = "SELECT b.*, 
                              COALESCE(m.title, e.title) AS item_title,
                              CASE WHEN b.movie_id IS NOT NULL THEN 'movie' ELSE 'event' END AS item_type,
                              s.show_datetime,
                              t.name AS theater_name
                       FROM bookings b
                       LEFT JOIN movies m ON b.movie_id=m.id
                       LEFT JOIN events e ON b.event_id=e.id
                       LEFT JOIN shows s ON b.show_id=s.id
                       LEFT JOIN theaters t ON s.theater_id=t.id
                       ORDER BY b.booking_date DESC LIMIT 100";
                $brs = mysqli_query($conn, $bq);
                if ($brs) { while($bk = mysqli_fetch_assoc($brs)) { ?>
                    <tr>
                        <td style="padding:8px; border-bottom:1px solid #eee;">#<?php echo $bk['id']; ?></td>
                        <td style="padding:8px; border-bottom:1px solid #eee;"><?php echo htmlspecialchars($bk['item_title']); ?></td>
                        <td style="padding:8px; border-bottom:1px solid #eee; text-transform:capitalize;"><?php echo $bk['item_type']; ?></td>
                        <td style="padding:8px; border-bottom:1px solid #eee;"><?php echo $bk['show_datetime'] ? date('M d, Y h:i A', strtotime($bk['show_datetime'])) : '-'; ?></td>
                        <td style="padding:8px; border-bottom:1px solid #eee;"><?php echo htmlspecialchars($bk['theater_name'] ?: '-'); ?></td>
                        <td style="padding:8px; border-bottom:1px solid #eee;"><?php echo (int)$bk['tickets']; ?></td>
                        <td style="padding:8px; border-bottom:1px solid #eee;">₹<?php echo number_format((float)$bk['total_amount'], 2); ?></td>
                        <td style="padding:8px; border-bottom:1px solid #eee;">
                          <?php echo htmlspecialchars($bk['user_name']); ?><br>
                          <span style="color:#666; font-size:12px;"><?php echo htmlspecialchars($bk['user_email']); ?></span>
                        </td>
                        <td style="padding:8px; border-bottom:1px solid #eee; text-transform:capitalize;"><?php echo htmlspecialchars($bk['status']); ?></td>
                        <td style="padding:8px; border-bottom:1px solid #eee; text-transform:capitalize;"><?php echo htmlspecialchars($bk['payment_status']); ?></td>
                        <td style="padding:8px; border-bottom:1px solid #eee;">
                          <form method="post" style="display:flex; gap:6px; align-items:center;">
                            <input type="hidden" name="booking_id" value="<?php echo (int)$bk['id']; ?>">
                            <select name="status">
                              <option value="confirmed" <?php echo $bk['status']=='confirmed'?'selected':''; ?>>confirmed</option>
                              <option value="pending" <?php echo $bk['status']=='pending'?'selected':''; ?>>pending</option>
                              <option value="cancelled" <?php echo $bk['status']=='cancelled'?'selected':''; ?>>cancelled</option>
                            </select>
                            <select name="payment_status">
                              <option value="paid" <?php echo $bk['payment_status']=='paid'?'selected':''; ?>>paid</option>
                              <option value="pending" <?php echo $bk['payment_status']=='pending'?'selected':''; ?>>pending</option>
                              <option value="failed" <?php echo $bk['payment_status']=='failed'?'selected':''; ?>>failed</option>
                            </select>
                            <button class="btn" name="update_booking_status">Update</button>
                          </form>
                        </td>
                    </tr>
                <?php } } ?>
                </tbody>
            </table>
            </div>
        </div>

        <!-- Manage Existing Movies -->
        <div class="form-section">
            <h3>Manage Movies</h3>
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#fafafa">
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Title</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Genre</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Price</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $ml = mysqli_query($conn, "SELECT id, title, genre, price FROM movies ORDER BY title");
                    if($ml){ while($m = mysqli_fetch_assoc($ml)){ ?>
                        <tr>
                            <td style="padding:8px; border-bottom:1px solid #eee;"><?php echo htmlspecialchars($m['title']); ?></td>
                            <td style="padding:8px; border-bottom:1px solid #eee;"><?php echo htmlspecialchars($m['genre']); ?></td>
                            <td style="padding:8px; border-bottom:1px solid #eee;">₹<?php echo number_format((float)$m['price'],2); ?></td>
                            <td style="padding:8px; border-bottom:1px solid #eee; display:flex; gap:8px;">
                                <a class="btn" href="edit_movie.php?id=<?php echo (int)$m['id']; ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Delete this movie and its shows?');">
                                  <input type="hidden" name="delete_movie_id" value="<?php echo (int)$m['id']; ?>">
                                  <button type="submit" class="btn" style="background:#c0392b;">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>

        <!-- Manage Existing Events -->
        <div class="form-section">
            <h3>Manage Events</h3>
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#fafafa">
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Title</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Category</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Price</th>
                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $el = mysqli_query($conn, "SELECT id, title, category, price FROM events ORDER BY title");
                    if($el){ while($e = mysqli_fetch_assoc($el)){ ?>
                        <tr>
                            <td style="padding:8px; border-bottom:1px solid #eee;"><?php echo htmlspecialchars($e['title']); ?></td>
                            <td style="padding:8px; border-bottom:1px solid #eee;"><?php echo htmlspecialchars($e['category']); ?></td>
                            <td style="padding:8px; border-bottom:1px solid #eee;">₹<?php echo number_format((float)$e['price'],2); ?></td>
                            <td style="padding:8px; border-bottom:1px solid #eee; display:flex; gap:8px;">
                                <a class="btn" href="edit_event.php?id=<?php echo (int)$e['id']; ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Delete this event and its shows?');">
                                  <input type="hidden" name="delete_event_id" value="<?php echo (int)$e['id']; ?>">
                                  <button type="submit" class="btn" style="background:#c0392b;">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>
        <!-- Theater Management -->
        <div class="form-section">
            <h3>Manage Theaters</h3>
            <form method="POST">
                <div class="form-row">
                    <input type="text" name="t_name" placeholder="Theater Name" required>
                    <input type="text" name="t_city" placeholder="City" required>
                    <input type="text" name="t_addr" placeholder="Address" required>
                </div>
                <button type="submit" name="add_theater" class="btn">Add Theater</button>
            </form>
        </div>

        <!-- Screen Management -->
        <div class="form-section">
            <h3>Manage Screens</h3>
            <form method="POST">
                <div class="form-row">
                    <select name="theater_id" required>
                        <option value="">Select Theater</option>
                        <?php $trs = mysqli_query($conn, "SELECT id, name FROM theaters ORDER BY name"); while($t = mysqli_fetch_assoc($trs)): ?>
                          <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                    <input type="text" name="name" placeholder="Screen Name" required>
                    <input type="number" name="rows" placeholder="Rows" min="5" max="20" required>
                    <input type="number" name="cols" placeholder="Cols" min="5" max="25" required>
                </div>
                <button type="submit" name="add_screen" class="btn">Add Screen</button>
            </form>
        </div>

        <!-- Show Management -->
        <div class="form-section">
            <h3>Create Show</h3>
            <form method="POST">
                <div class="form-row">
                    <select name="stype" required>
                        <option value="movie">Movie</option>
                        <option value="event">Event</option>
                    </select>
                    <select name="ref" required>
                        <option value="">Select Movie/Event</option>
                        <optgroup label="Movies">
                          <?php $ms = mysqli_query($conn, "SELECT id, title FROM movies ORDER BY title"); while($m = mysqli_fetch_assoc($ms)): ?>
                            <option value="<?php echo $m['id']; ?>">M: <?php echo htmlspecialchars($m['title']); ?></option>
                          <?php endwhile; ?>
                        </optgroup>
                        <optgroup label="Events">
                          <?php $es = mysqli_query($conn, "SELECT id, title FROM events ORDER BY title"); while($e = mysqli_fetch_assoc($es)): ?>
                            <option value="<?php echo $e['id']; ?>">E: <?php echo htmlspecialchars($e['title']); ?></option>
                          <?php endwhile; ?>
                        </optgroup>
                    </select>
                    <select name="theater" required>
                        <option value="">Select Theater</option>
                        <?php $trs2 = mysqli_query($conn, "SELECT id, name FROM theaters ORDER BY name"); while($t = mysqli_fetch_assoc($trs2)): ?>
                          <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                    <select name="screen">
                        <option value="">(Optional) Select Screen</option>
                        <?php $scs = mysqli_query($conn, "SELECT sc.id, CONCAT(th.name,' - ',sc.name) AS label FROM screens sc JOIN theaters th ON sc.theater_id=th.id ORDER BY th.name, sc.name"); while($s = mysqli_fetch_assoc($scs)): ?>
                          <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['label']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-row">
                    <input type="datetime-local" name="show_datetime" required>
                    <input type="number" name="price" step="0.01" placeholder="Price" required>
                </div>
                <button type="submit" name="add_show" class="btn">Create Show</button>
            </form>
        </div>

        <div style="text-align: center; margin-top: 30px;">
            <a href="../index.php" class="btn">← Back to Website</a>
        </div>

        <!-- Danger Zone -->
        <div class="form-section" style="margin-top:20px; border:2px dashed #e74c3c;">
            <h3 style="color:#c0392b;">Danger Zone</h3>
            <p style="color:#555;">Remove all existing Movies and Events (and their Shows). Use this if you want to start clean and add everything manually from the admin panel. This does not delete previous bookings.</p>
            <form method="POST" onsubmit="return confirm('Are you sure? This will delete ALL movies, events and shows.');">
                <button type="submit" name="clear_movies_events" class="btn" style="background:#c0392b;">Delete ALL Movies & Events</button>
            </form>
            <hr>
            <p style="color:#555;">Or, auto-create one future show for every movie/event that currently has none (uses the first theater).</p>
            <form method="POST">
                <button type="submit" name="seed_shows" class="btn">Create Demo Shows</button>
            </form>
        </div>
    </div>
</body>
</html>
