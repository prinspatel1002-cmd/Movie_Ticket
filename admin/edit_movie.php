<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
if (!isset($_SESSION['admin_logged_in'])) { header('Location: index.php'); exit(); }
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$m = mysqli_query($conn, "SELECT * FROM movies WHERE id=$id");
$movie = mysqli_fetch_assoc($m);
if (!$movie) { die('Movie not found'); }
$msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  // Save movie details only when save button used
  if (isset($_POST['save_movie'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title'] ?? '');
    $genre = mysqli_real_escape_string($conn, $_POST['genre'] ?? '');
    $release_date = mysqli_real_escape_string($conn, $_POST['release_date'] ?? '');
    $duration = isset($_POST['duration']) ? (int)$_POST['duration'] : (int)($movie['duration'] ?? 0);
    $rating = isset($_POST['rating']) ? (float)$_POST['rating'] : (float)($movie['rating'] ?? 0);
    $poster = mysqli_real_escape_string($conn, $_POST['poster'] ?? '');
    $price = isset($_POST['price']) ? (float)$_POST['price'] : (float)($movie['price'] ?? 0);
    $description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');
    $q = "UPDATE movies SET title='$title', genre='$genre', release_date='$release_date', duration=$duration, rating=$rating, poster='$poster', price=$price, description='$description' WHERE id=$id";
    if (mysqli_query($conn, $q)) { $msg='Saved'; $movie = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM movies WHERE id=$id")); }
    else { $msg='Error: '.mysqli_error($conn); }
  }
  // Create Show for this movie from this page
  if (isset($_POST['create_show']) && isset($_POST['theater']) && isset($_POST['show_datetime'])) {
    $theater = (int)$_POST['theater'];
    $screen = isset($_POST['screen']) && $_POST['screen'] !== '' ? (int)$_POST['screen'] : 'NULL';
    $show_datetime = mysqli_real_escape_string($conn, $_POST['show_datetime']);
    $sprice = isset($_POST['sprice']) ? (float)$_POST['sprice'] : (float)($movie['price'] ?? 0);
    $sql = "INSERT INTO shows (type, ref_id, theater_id, screen_id, show_datetime, price) VALUES ('movie',$id,$theater,$screen,'$show_datetime',$sprice)";
    if (mysqli_query($conn, $sql)) { $msg = ($msg? $msg.' · ' : '').'Show created'; } else { $msg = ($msg? $msg.' · ' : '').('Show error: '.mysqli_error($conn)); }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8"><title>Edit Movie</title>
  <link rel="stylesheet" href="../assets/css/index.css">
  <style>
    .wrap{max-width:1000px;margin:30px auto;background:#fff;padding:24px;border-radius:12px;box-shadow:0 8px 25px rgba(0,0,0,.08);} 
    .notice{background:#d4edda;color:#155724;padding:10px;border-radius:8px;margin-bottom:10px}
    .booking-form input,.booking-form select,.booking-form textarea{width:100%; box-sizing:border-box}
    .booking-form label{margin-top:6px; display:block; font-weight:600}
    .booking-form .row{display:grid; grid-template-columns: repeat(auto-fit, minmax(220px,1fr)); gap:12px}
    .section{margin-top:22px; padding-top:10px; border-top:1px solid #eee}
    .inline-help{color:#666; font-size:12px}
    @media (max-width: 768px){ .booking-form .row{grid-template-columns: 1fr} }
  </style>
</head>
<body>
  <div class="wrap">
    <h2>Edit Movie</h2>
    <?php if($msg): ?><div class="notice"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <form method="post" class="booking-form">
      <label>Title</label>
      <input name="title" value="<?php echo htmlspecialchars($movie['title']); ?>" required>
      <label>Genre</label>
      <input name="genre" value="<?php echo htmlspecialchars($movie['genre']); ?>">
      <label>Release Date</label>
      <input type="date" name="release_date" value="<?php echo htmlspecialchars($movie['release_date']); ?>">
      <label>Duration (min)</label>
      <input type="number" name="duration" value="<?php echo (int)$movie['duration']; ?>">
      <label>Rating (0-10)</label>
      <input type="number" step="0.1" min="0" max="10" name="rating" value="<?php echo htmlspecialchars($movie['rating']); ?>">
      <label>Poster URL</label>
      <input name="poster" value="<?php echo htmlspecialchars($movie['poster']); ?>">
      <label>Price</label>
      <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($movie['price']); ?>">
      <label>Description</label>
      <textarea name="description" rows="5"><?php echo htmlspecialchars($movie['description']); ?></textarea>
      <button type="submit" name="save_movie">Save</button>
      <a class="book-btn" href="index.php" style="text-decoration:none;">Back</a>
    </form>

    <h3 style="margin-top:24px;">Create Show for this Movie</h3>
    <?php $theaters_rs = mysqli_query($conn, "SELECT id,name FROM theaters ORDER BY name"); $has_theaters = ($theaters_rs && mysqli_num_rows($theaters_rs)>0); ?>
    <form method="post" class="booking-form">
      <div class="row">
      <div class="row section">
        <div>
          <label>Theater <span style="color:#c0392b">*</span></label>
          <?php if(!$has_theaters): ?>
            <div style="background:#fff3cd;color:#856404;padding:10px;border-radius:8px;">No theaters found. Add one in Admin → Manage Theaters before creating a show.</div>
          <?php else: ?>
          <select name="theater" id="theaterSelect" required>
            <option value="">Select Theater</option>
            <?php mysqli_data_seek($theaters_rs,0); while($t = mysqli_fetch_assoc($theaters_rs)): ?>
              <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
            <?php endwhile; ?>
          </select>
          <?php endif; ?>
        </div>
        <div>
          <label>Screen (optional)</label>
          <select name="screen" id="screenSelect">
            <option value="">-- None --</option>
            <?php $scs = mysqli_query($conn, "SELECT sc.id, sc.theater_id, sc.name, th.name AS tname FROM screens sc JOIN theaters th ON sc.theater_id=th.id ORDER BY th.name, sc.name"); while($s = $scs && mysqli_fetch_assoc($scs)): ?>
              <option value="<?php echo $s['id']; ?>" data-theater="<?php echo $s['theater_id']; ?>"><?php echo htmlspecialchars($s['tname'].' - '.$s['name']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div>
          <label>Show Datetime <span style="color:#c0392b">*</span></label>
          <input type="datetime-local" name="show_datetime" required placeholder="YYYY-MM-DD HH:MM" step="60" min="<?php echo date('Y-m-d\TH:i'); ?>">
          <div class="inline-help">Must be a future time.</div>
        </div>
        <div>
          <label>Price <span style="color:#c0392b">*</span></label>
          <input type="number" name="sprice" step="0.01" min="0" value="<?php echo htmlspecialchars($movie['price']); ?>">
        </div>
      </div>
      <button type="submit" name="create_show" <?php echo $has_theaters? '' : 'disabled'; ?>>Create Show</button>
    </form>
    <script>
      (function(){
        var theater = document.getElementById('theaterSelect');
        var screen = document.getElementById('screenSelect');
        if(theater && screen){
          function filterScreens(){
            var th = theater.value;
            for (var i=0;i<screen.options.length;i++){
              var opt = screen.options[i];
              var thid = opt.getAttribute('data-theater');
              if(!thid || th === '' || opt.value === '') { opt.style.display = ''; continue; }
              opt.style.display = (thid === th) ? '' : 'none';
            }
            screen.value = '';
          }
          theater.addEventListener('change', filterScreens);
          filterScreens();
        }
      })();
    </script>
  </div>
</body>
</html>
