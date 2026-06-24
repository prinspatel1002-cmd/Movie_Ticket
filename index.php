<?php
session_start();
require_once __DIR__ . '/includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BookWithMe</title>
  <link rel="stylesheet" href="assets/css/index.css">
  <script src="assets/js/script.js"></script>
</head>
<body>
  <header>
    <nav class="navbar">
      <div class="logo">BookWithMe</div>
      <ul class="nav-links">
        <li><a href="index.php">Home</a></li>
        <li><a href="movie.php">Movies</a></li>
        <li><a href="event.php">Events</a></li>
        <li><a href="contact.php">Contact</a></li>
      </ul>
      <div class="auth-buttons">
        <?php if(isset($_SESSION['user_id'])): ?>
          <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
          <a href="user_dashboard.php">Dashboard</a>
          <a href="my_bookings.php">My Bookings</a>
          <a href="profile.php">Profile</a>
          <a href="auth/logout.php">Logout</a>
        <?php else: ?>
          <a href="auth/login.html">Login</a>
          <a href="auth/signup.html">Sign Up</a>
        <?php endif; ?>
      </div>
    </nav>
  </header>

  <main>
    <!-- Hero Section -->
    <section id="hero-section">
      <div class="hero-content">
        <h1>Book Your Tickets Anytime, Anywhere</h1>
        <p>Movies • Events • Shows • Concerts</p>
        
        <!-- Updated Search Bar -->
        <div class="search-bar">
          <input type="text" id="search-input" placeholder="Search movies or events...">
          <button type="button" id="search-btn">Search</button>
          <ul id="search-suggestions"></ul>
        </div>

      </div>
    </section>

    <!-- Movies Section -->
    <section id="movies-section">
      <h2>Movies</h2>
      <div class="movies-container">
        <!-- Example movies - later can load dynamically from DB -->
        <div class="movie-card">
          <img src="assets/images/FILM-1.jpg" alt="AVENGERS ENDGAME">
          <h3>AVENGERS ENDGAME</h3>
          <p>Action • Sci-Fi</p>
        </div>

        <div class="movie-card">
          <img src="assets/images/FILM-2.jpg" alt="Jawan">
          <h3>Jawan</h3>
          <p>Drama • Action</p>
        </div>

        <div class="movie-card">
          <img src="https://m.media-amazon.com/images/I/71c05lTE03L._AC_SY679_.jpg" alt="Inception">
          <h3>Inception</h3>
          <p>Thriller • Sci-Fi</p>
        </div>
      </div>
    </section>

    <!-- Events Section -->
    <section id="events-section">
      <h2>Events</h2>
      <div class="events-container">
        <!-- Example events - later can load dynamically from DB -->
        <div class="event-card">
          <img src="assets/images/event-1.jpg" alt="Live Concert">
          <h3>Live Concert</h3>
          <p>Music • 25 Dec</p>
        </div>

        <div class="event-card">
          <img src="assets/images/event-2.jpg" alt="Stand-Up Comedy">
          <h3>Stand-Up Comedy</h3>
          <p>Comedy • 30 Dec</p>
        </div>

        <div class="event-card">
          <img src="assets/images/event-3.jpg" alt="Navaratri">
          <h3>Navaratri</h3>
          <p>Ras-Garaba • 22 Sep to 2 Oct</p>
        </div>
      </div>
    </section>
  </main>

  <hr>

  <!-- Footer -->
  <footer id="footer">
    <div class="footer-container">
      <div class="footer-section">
        <h3>About Us</h3>
        <p>BookWithMe helps you book tickets for movies, events, hotels, and travel trips easily and quickly.</p>
      </div>

      <div class="footer-section">
        <h3>Quick Links</h3>
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="movie.php">Movies</a></li>
          <li><a href="event.php">Events</a></li>
        </ul>
      </div>

      <div class="footer-section">
        <h3>Contact Us</h3>
        <p>Email: support@bookwithme.com</p>
        <p>Phone: +91 91********</p>
        <p>Address: Ahmedabad, India</p>
      </div>
    </div>

    <div class="footer-bottom">
      <p>&copy; 2025 BookWithMe. All rights reserved.</p>
    </div>
  </footer>
</body>
<script>
const searchInput = document.getElementById('search-input');
const searchBtn = document.getElementById('search-btn');
const suggestionsBox = document.getElementById('search-suggestions');

function performSearch(query) {
    if(query.length > 0) {
        fetch('api/search_ajax.php?query=' + encodeURIComponent(query))
        .then(res => res.json())
        .then(data => {
            suggestionsBox.innerHTML = '';
            if(data.length > 0) {
                data.forEach(item => {
                    const li = document.createElement('li');
                    li.innerHTML = item.title;
                    li.setAttribute('data-type', item.type);
                    li.addEventListener('click', () => {
                        window.location.href = `booking.php?type=${item.type}&id=${item.id}`;
                    });
                    suggestionsBox.appendChild(li);
                });
                suggestionsBox.style.display = 'block';
            } else {
                suggestionsBox.innerHTML = '<li style="text-align: center; color: #666;">No results found</li>';
                suggestionsBox.style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            suggestionsBox.innerHTML = '<li style="text-align: center; color: #e74c3c;">Search error. Please try again.</li>';
            suggestionsBox.style.display = 'block';
        });
    } else {
        suggestionsBox.innerHTML = '';
        suggestionsBox.style.display = 'none';
    }
}

searchInput.addEventListener('input', function() {
    const query = this.value.trim();
    performSearch(query);
});

searchBtn.addEventListener('click', function() {
    const query = searchInput.value.trim();
    if(query.length > 0) {
        window.location.href = `search.php?query=${encodeURIComponent(query)}`;
    }
});

searchInput.addEventListener('keypress', function(e) {
    if(e.key === 'Enter') {
        const query = this.value.trim();
        if(query.length > 0) {
            window.location.href = `search.php?query=${encodeURIComponent(query)}`;
        }
    }
});

// Hide suggestions when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.search-bar')) {
        suggestionsBox.style.display = 'none';
    }
});
</script>


</html>
