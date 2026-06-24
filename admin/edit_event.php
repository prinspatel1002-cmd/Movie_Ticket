<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
if (!isset($_SESSION['admin_logged_in'])) { header('Location: index.php'); exit(); }
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$e = mysqli_query($conn, "SELECT * FROM events WHERE id=$id");
$event = mysqli_fetch_assoc($e);
if (!$event) { die('Event not found'); }
$msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $title = mysqli_real_escape_string($conn, $_POST['title']);
  $category = mysqli_real_escape_string($conn, $_POST['category']);
  $venue = mysqli_real_escape_string($conn, $_POST['venue']);
  $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
  $event_time = mysqli_real_escape_string($conn, $_POST['event_time']);
  $poster = mysqli_real_escape_string($conn, $_POST['poster']);
  $price = (float)$_POST['price'];
  $description = mysqli_real_escape_string($conn, $_POST['description']);
  $max_capacity = (int)$_POST['max_capacity'];
  $q = "UPDATE events SET title='$title', category='$category', venue='$venue', event_date='$event_date', event_time='$event_time', poster='$poster', price=$price, description='$description', max_capacity=$max_capacity WHERE id=$id";
  if (mysqli_query($conn, $q)) { $msg='Saved'; $event = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM events WHERE id=$id")); }
  else { $msg='Error: '.mysqli_error($conn); }
  // Create Show for this event from this page
  if (isset($_POST['create_show']) && isset($_POST['theater']) && isset($_POST['show_datetime'])) {
    $theater = (int)$_POST['theater'];
    $screen = isset($_POST['screen']) && $_POST['screen'] !== '' ? (int)$_POST['screen'] : 'NULL';
    $show_datetime = mysqli_real_escape_string($conn, $_POST['show_datetime']);
    $sprice = isset($_POST['sprice']) ? (float)$_POST['sprice'] : (float)$price;
    $sql = "INSERT INTO shows (type, ref_id, theater_id, screen_id, show_datetime, price) VALUES ('event',$id,$theater,$screen,'$show_datetime',$sprice)";
    if (mysqli_query($conn, $sql)) { $msg = ($msg? $msg.' · ' : '').'Show created'; } else { $msg = ($msg? $msg.' · ' : '').('Show error: '.mysqli_error($conn)); }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8"><title>Edit Event</title>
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
    <h2>Edit Event</h2>
    <?php if($msg): ?><div class="notice"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <form method="post" class="booking-form">
      <label>Title</label>
      <input name="title" value="<?php echo htmlspecialchars($event['title']); ?>" required>
      <label>Category</label>
      <input name="category" value="<?php echo htmlspecialchars($event['category']); ?>">
      <label>Venue</label>
      <input name="venue" value="<?php echo htmlspecialchars($event['venue']); ?>">
      <label>Date</label>
      <input type="date" name="event_date" value="<?php echo htmlspecialchars($event['event_date']); ?>">
      <label>Time</label>
      <input type="time" name="event_time" value="<?php echo htmlspecialchars($event['event_time']); ?>">
      <label>Poster URL</label>
      <input name="poster" value="<?php echo htmlspecialchars($event['poster']); ?>">
      <label>Price</label>
      <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($event['price']); ?>">
      <label>Max Capacity</label>
      <input type="number" name="max_capacity" value="<?php echo (int)$event['max_capacity']; ?>">
      <label>Description</label>
      <textarea name="description" rows="5"><?php echo htmlspecialchars($event['description']); ?></textarea>
      <button type="submit">Save</button>
      <a class="book-btn" href="index.php" style="text-decoration:none;">Back</a>
    </form>

    <h3 style="margin-top:24px;">Create Show for this Event</h3>
    <?php $theaters_rs = mysqli_query($conn, "SELECT id,name FROM theaters ORDER BY name"); $has_theaters = ($theaters_rs && mysqli_num_rows($theaters_rs)>0); ?>
    <form method="post" class="booking-form">
      <div class="row section">
        <div>
          <label>Theater <span style=\"color:#c0392b\">*</span></label>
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
          <label>Show Datetime <span style=\"color:#c0392b\">*</span></label>
          <input type="datetime-local" name="show_datetime" required placeholder="YYYY-MM-DD HH:MM" step="60" min="<?php echo date('Y-m-d\TH:i'); ?>">
          <div class="inline-help">Must be a future time.</div>
        </div>
        <div>
          <label>Price <span style=\"color:#c0392b\">*</span></label>
          <input type="number" name="sprice" step="0.01" min="0" value="<?php echo htmlspecialchars($event['price']); ?>">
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
