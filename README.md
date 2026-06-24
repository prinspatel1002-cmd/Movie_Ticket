# BookWithMe - Ticket Booking Platform

A modern, responsive ticket booking platform for movies and events built with HTML, CSS, JavaScript, and PHP.

## 🚀 Features

### ✨ Core Features
- **User Authentication** - Secure login/signup system with password hashing
- **Movie Booking** - Browse and book movie tickets
- **Event Booking** - Browse and book event tickets
- **Search Functionality** - Real-time search with AJAX suggestions
- **Booking History** - View past bookings
- **Admin Panel** - Manage movies, events, and bookings
- **Contact System** - Contact form with message storage
- **Responsive Design** - Works on all devices

### 🎨 Enhanced UI/UX
- Modern gradient design
- Smooth animations and transitions
- Interactive hover effects
- Loading animations
- Notification system
- Back-to-top button
- Enhanced search suggestions with icons

## 📋 Prerequisites

- **XAMPP** (Apache, MySQL, PHP)
- **Web Browser** (Chrome, Firefox, Safari, Edge)
- **Text Editor** (VS Code, Sublime Text, etc.)

## 🛠️ Installation & Setup

### 1. Download and Install XAMPP
- Download XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
- Install and start Apache and MySQL services

### 2. Setup Project
```bash
# Clone or copy the project into XAMPP htdocs
cd C:\xampp\htdocs\

# Example: clone your repo
git clone <your-repo-url> bookwithme
cd bookwithme
```

### 3. Database Setup
1. Open **phpMyAdmin** (http://localhost/phpmyadmin)
2. Create a new database named `bookwithme_db`
3. Import `database/database_setup.sql` or run the SQL commands manually
4. The database will be created with sample data

### 4. Configuration
- Default database settings are in `includes/config.php` (works with XAMPP out of the box)
- To customize, copy `includes/config.example.php` to `includes/config.php` and edit credentials

### 5. Access the Application
- Open your browser and go to: `http://localhost/bookwithme/`
- Admin panel: `http://localhost/bookwithme/admin/`

## 📁 Project Structure

```
bookwithme/
├── admin/                      # Admin panel
│   ├── index.php               # Admin dashboard & login
│   ├── edit_movie.php
│   ├── edit_event.php
│   └── export_bookings.php
├── api/
│   └── search_ajax.php         # AJAX search handler
├── assets/
│   ├── css/index.css           # Main stylesheet
│   ├── js/script.js            # Enhanced JavaScript
│   └── images/                 # Posters and static images
├── auth/                       # Authentication
│   ├── login.html / login.php
│   ├── signup.html / signup.php
│   └── logout.php
├── database/
│   ├── database_setup.sql      # Database schema & seed data
│   └── maintenance_fix.sql
├── docs/
│   └── ADMIN_ACCESS_GUIDE.md
├── includes/
│   ├── config.php              # Database configuration
│   └── config.example.php      # Config template for new setups
├── index.php                   # Homepage
├── movie.php                   # Movies listing
├── event.php                   # Events listing
├── booking.php                 # Booking form
├── booking_success.php
├── contact.php
├── search.php
├── my_bookings.php
├── profile.php
├── user_dashboard.php
├── .gitignore
└── README.md
```

## 🗄️ Database Schema

### Tables Created:
- **users** - User accounts
- **movies** - Movie information
- **events** - Event information
- **bookings** - Booking records
- **admins** - Admin accounts
- **contact_messages** - Contact form submissions

## 👤 Default Admin Credentials

- **Username:** admin
- **Password:** password
- **Email:** admin@bookwithme.com

## 🎯 Usage Guide

### For Users:
1. **Sign Up** - Create a new account
2. **Browse** - View movies and events
3. **Search** - Use the search bar to find specific content
4. **Book** - Click "Book Now" to make a reservation
5. **View Bookings** - Check your booking history

### For Admins:
1. **Login** - Access admin panel at `/admin/`
2. **Add Movies** - Use the admin form to add new movies
3. **Add Events** - Use the admin form to add new events
4. **View Statistics** - See booking and user statistics

## 🔧 Customization

### Adding New Features:
1. **New Pages** - Create PHP files following the existing structure
2. **Styling** - Modify `assets/css/index.css` for design changes
3. **Functionality** - Add JavaScript to `assets/js/script.js`
4. **Database** - Update schema as needed

### Styling:
- Modify CSS variables in `assets/css/index.css`
- Update color schemes and gradients
- Add new animations and effects

## 🐛 Troubleshooting

### Common Issues:

1. **Database Connection Error**
   - Check XAMPP MySQL service is running
   - Verify database credentials in `includes/config.php`

2. **Images Not Loading**
   - Ensure image files are in `assets/images/`
   - Check file permissions

3. **AJAX Search Not Working**
   - Check browser console for JavaScript errors
   - Verify `api/search_ajax.php` is accessible

4. **Login Issues**
   - Clear browser cache and cookies
   - Check session configuration

## 📱 Responsive Design

The application is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones
- Various screen sizes

## 🔒 Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention with `mysqli_real_escape_string()`
- Session management
- Input validation
- XSS protection

## 🚀 Future Enhancements

Potential features to add:
- Payment gateway integration
- Email notifications
- Seat selection system
- User reviews and ratings
- Social media integration
- Mobile app development
- Advanced admin analytics
- Multi-language support

## 📞 Support

This is just for example it is not a real things
For support or questions:
- Email: support@bookwithme.com
- Phone: +91 9999999999
- Address: Ahmedabad, India

## 📄 License

This project is created for educational purposes. Feel free to use and modify as needed.

## 📦 Git Setup

```bash
cd path/to/bookwithme
git init
git add .
git commit -m "Initial commit: BookWithMe ticket booking platform"
git remote add origin <your-github-repo-url>
git push -u origin main
```

---

**Happy Booking! 🎬🎪**
