<?php
session_start();
require_once __DIR__ . '/includes/config.php';
if (!isset($_SESSION['user_id'])) { header('Location: auth/login.html'); exit(); }

$user_id = (int)$_SESSION['user_id'];
$name = $_SESSION['user_name'] ?? '';
$email = $_SESSION['user_email'] ?? '';
$avatar_url = '';
$qr = mysqli_query($conn, "SELECT avatar_url FROM users WHERE id=$user_id");
if ($qr && ($row = mysqli_fetch_assoc($qr))) { $avatar_url = $row['avatar_url'] ?? ''; }
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $new_name = trim($_POST['name'] ?? '');
  $new_avatar = trim($_POST['avatar_url'] ?? '');
  if ($new_name !== '') {
    $safe = mysqli_real_escape_string($conn, $new_name);
    $safeAvatar = mysqli_real_escape_string($conn, $new_avatar);
    if (mysqli_query($conn, "UPDATE users SET name='$safe', avatar_url='$safeAvatar' WHERE id=$user_id")) {
      $_SESSION['user_name'] = $new_name;
      $name = $new_name;
      $avatar_url = $new_avatar;
      $msg = 'Profile updated';
    } else {
      $msg = 'Failed to update: '.mysqli_error($conn);
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile - BookWithMe</title>
  <link rel="stylesheet" href="assets/css/index.css">
  <style>
    .profile-wrap { max-width: 600px; margin: 40px auto; background:#fff; padding:24px; border-radius:12px; box-shadow:0 8px 25px rgba(0,0,0,.08); }
    .notice { margin-bottom:10px; color:#155724; background:#d4edda; padding:8px 12px; border-radius:6px; }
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
        <span>Welcome, <?php echo htmlspecialchars($name); ?>!</span>
        <a href="user_dashboard.php">Dashboard</a>
        <a href="auth/logout.php">Logout</a>
      </div>
    </nav>
  </header>

  <div class="profile-wrap">
    <h2>Profile</h2>
    <?php if($msg): ?><div class="notice"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <div style="display:flex; align-items:center; gap:16px; margin-bottom:16px;">
      <div style="width:90px;height:90px;border-radius:50%;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,.15);background:#f0f0f0;display:flex;align-items:center;justify-content:center;">
        <?php if($avatar_url): ?>
          <img src="<?php echo htmlspecialchars($avatar_url); ?>" alt="Avatar" style="width:100%;height:100%;object-fit:cover;">
        <?php else: ?>
          <span style="color:#999;font-weight:700;"><?php echo strtoupper(substr($name,0,1)); ?></span>
        <?php endif; ?>
      </div>
      <div>
        <div><strong><?php echo htmlspecialchars($name); ?></strong></div>
        <div style="color:#666; font-size:14px;"><?php echo htmlspecialchars($email); ?></div>
      </div>
    </div>
    <form method="post" class="booking-form">
      <label>Display Name</label>
      <input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
      <label>Avatar Image URL</label>
      <input type="url" name="avatar_url" value="<?php echo htmlspecialchars($avatar_url); ?>" placeholder="https://...">
      <button type="submit">Save</button>
    </form>
  </div>
</body>
</html>
