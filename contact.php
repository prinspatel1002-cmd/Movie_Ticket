<?php
session_start();
require_once __DIR__ . '/includes/config.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message_text = mysqli_real_escape_string($conn, $_POST['message']);
    
    // Insert contact message into database
    $sql = "INSERT INTO contact_messages (name, email, subject, message, created_at) 
            VALUES ('$name', '$email', '$subject', '$message_text', NOW())";
    
    if (mysqli_query($conn, $sql)) {
        $message = "Thank you for your message! We'll get back to you soon.";
    } else {
        $error = "Error sending message. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact Us - BookWithMe</title>
  <link rel="stylesheet" href="assets/css/index.css">
  <style>
    .contact-container {
      max-width: 800px;
      margin: 40px auto;
      padding: 20px;
    }
    
    .contact-form {
      background: white;
      padding: 40px;
      border-radius: 15px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.1);
      margin-bottom: 40px;
    }
    
    .contact-info {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 30px;
      margin-top: 40px;
    }
    
    .info-card {
      background: white;
      padding: 30px;
      border-radius: 15px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.1);
      text-align: center;
    }
    
    .info-card h3 {
      color: #333;
      margin-bottom: 15px;
    }
    
    .info-card p {
      color: #666;
      margin: 5px 0;
    }
    
    .success-message {
      background: #d4edda;
      color: #155724;
      padding: 15px;
      border-radius: 10px;
      margin-bottom: 20px;
      text-align: center;
    }
    
    .error-message {
      background: #f8d7da;
      color: #721c24;
      padding: 15px;
      border-radius: 10px;
      margin-bottom: 20px;
      text-align: center;
    }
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
        <li><a href="contact.php">Contact</a></li>
      </ul>
      <div class="auth-buttons">
        <?php if(isset($_SESSION['user_id'])): ?>
          <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
          <a href="auth/logout.php">Logout</a>
          <a href="my_bookings.php">My Bookings</a>
        <?php else: ?>
          <a href="auth/login.html">Login</a>
          <a href="auth/signup.html">Sign Up</a>
        <?php endif; ?>
      </div>
    </nav>
  </header>

  <main>
    <div class="contact-container">
      <h1 style="text-align: center; color: #333; margin-bottom: 40px;">Contact Us</h1>
      
      <?php if($message): ?>
        <div class="success-message"><?php echo $message; ?></div>
      <?php endif; ?>
      
      <?php if($error): ?>
        <div class="error-message"><?php echo $error; ?></div>
      <?php endif; ?>
      
      <div class="contact-form">
        <h2>Send us a Message</h2>
        <form method="POST" class="booking-form">
          <label>Name:</label>
          <input type="text" name="name" required>
          
          <label>Email:</label>
          <input type="email" name="email" required>
          
          <label>Subject:</label>
          <input type="text" name="subject" required>
          
          <label>Message:</label>
          <textarea name="message" rows="5" style="padding: 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 16px; transition: all 0.3s ease;" required></textarea>
          
          <button type="submit">Send Message</button>
        </form>
      </div>
      
      <div class="contact-info">
        <div class="info-card">
          <h3>📧 Email</h3>
          <p>support@bookwithme.com</p>
          <p>info@bookwithme.com</p>
        </div>
        
        <div class="info-card">
          <h3>📞 Phone</h3>
          <p>+91 9876543210</p>
          <p>+91 9876543211</p>
        </div>
        
        <div class="info-card">
          <h3>📍 Address</h3>
          <p>123 Cinema Street</p>
          <p>Ahmedabad, Gujarat 380001</p>
          <p>India</p>
        </div>
        
        <div class="info-card">
          <h3>🕒 Hours</h3>
          <p>Mon - Fri: 9:00 AM - 9:00 PM</p>
          <p>Sat - Sun: 10:00 AM - 10:00 PM</p>
        </div>
      </div>
    </div>
  </main>
</body>
</html>
