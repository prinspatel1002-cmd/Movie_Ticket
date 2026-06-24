<?php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

$query = isset($_GET['query']) ? mysqli_real_escape_string($conn, $_GET['query']) : '';

$result = [];

if ($query) {
    // Search movies
$movie_sql = "SELECT id, title FROM movies WHERE title LIKE '%$query%' OR SOUNDEX(title) = SOUNDEX('$query') ORDER BY title LIKE '$query%' DESC, title LIMIT 8";
    $movie_res = mysqli_query($conn, $movie_sql);
    
    if ($movie_res) {
        while($row = mysqli_fetch_assoc($movie_res)){
            $row['type'] = 'movie';
            $result[] = $row;
        }
    }

    // Search events
$event_sql = "SELECT id, title FROM events WHERE title LIKE '%$query%' OR SOUNDEX(title) = SOUNDEX('$query') ORDER BY title LIKE '$query%' DESC, title LIMIT 8";
    $event_res = mysqli_query($conn, $event_sql);
    
    if ($event_res) {
        while($row = mysqli_fetch_assoc($event_res)){
            $row['type'] = 'event';
            $result[] = $row;
        }
    }
}

echo json_encode($result);
?>
