<?php
require_once __DIR__ . '/includes/config.php'; // DB connection

if(isset($_GET['query'])){
    $search = mysqli_real_escape_string($conn, $_GET['query']);

    // Movies search
    $movie_sql = "SELECT id, title, poster FROM movies WHERE title LIKE '%$search%'";
    $movie_result = mysqli_query($conn, $movie_sql);

    // Events search
    $event_sql = "SELECT id, title, poster FROM events WHERE title LIKE '%$search%'";
    $event_result = mysqli_query($conn, $event_sql);
}
?>

<h2>Search Results for "<?php echo htmlspecialchars($search); ?>"</h2>

<h3>Movies:</h3>
<?php
if(mysqli_num_rows($movie_result) > 0){
    while($row = mysqli_fetch_assoc($movie_result)){
        echo '<div>';
        echo '<img src="'.htmlspecialchars(asset_image($row['poster'])).'" width="100">';
        echo '<p>'.$row['title'].'</p>';
        echo '</div>';
    }
} else {
    echo "<p>No movies found.</p>";
}
?>

<h3>Events:</h3>
<?php
if(mysqli_num_rows($event_result) > 0){
    while($row = mysqli_fetch_assoc($event_result)){
        echo '<div>';
        echo '<img src="'.htmlspecialchars(asset_image($row['poster'])).'" width="100">';
        echo '<p>'.$row['title'].'</p>';
        echo '</div>';
    }
} else {
    echo "<p>No events found.</p>";
}
?>
