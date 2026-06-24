# 🔐 Admin Access Instructions for BookWithMe

## 📋 **Step-by-Step Admin Setup**

### **1. Database Setup (IMPORTANT - Do this first!)**

1. **Start XAMPP Services:**
   - Open XAMPP Control Panel
   - Start **Apache** and **MySQL** services

2. **Create Database:**
   - Open your browser and go to: `http://localhost/phpmyadmin`
   - Click "New" to create a new database
   - Name it: `bookwithme_db`
   - Click "Create"

3. **Import Database Schema:**
   - Click on the `bookwithme_db` database
   - Click "Import" tab
   - Click "Choose File" and select `database/database_setup.sql`
   - Click "Go" to import

### **2. Admin Access**

**Admin Panel URL:** `http://localhost/bookwithme/admin/`

**Default Admin Credentials:**
- **Username:** `admin`
- **Password:** `password`

### **3. Admin Features Available**

Once logged in, you can:

#### **📊 Dashboard Statistics:**
- View total movies count
- View total events count  
- View total bookings count
- View total users count

#### **🎬 Movie Management:**
- Add new movies
- Set movie details (title, genre, release date, duration, rating, price, description)
- Upload movie posters

#### **🎪 Event Management:**
- Add new events
- Set event details (title, category, venue, date, time, price, capacity, description)
- Upload event posters

#### **📈 Analytics:**
- Monitor booking trends
- Track user registrations
- View system statistics

### **4. Testing the Admin Panel**

1. **Access Admin Panel:**
   ```
   http://localhost/bookwithme/admin/
   ```

2. **Login with:**
   - Username: `admin`
   - Password: `password`

3. **Add Sample Data:**
   - Try adding a new movie
   - Try adding a new event
   - Check if they appear on the main website

### **5. Troubleshooting Admin Access**

#### **If you can't access the admin panel:**

1. **Check Database Connection:**
   - Make sure MySQL is running in XAMPP
   - Verify database `bookwithme_db` exists
   - Check if tables were created successfully

2. **Check File Permissions:**
   - Ensure `admin/index.php` exists in your project folder
   - Check if `config.php` is properly configured

3. **Check Browser Console:**
   - Press F12 in your browser
   - Look for any JavaScript errors
   - Check Network tab for failed requests

#### **If login fails:**

1. **Reset Admin Password:**
   - Go to phpMyAdmin
   - Select `bookwithme_db` database
   - Go to `admins` table
   - Edit the admin record
   - Update password to: `$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi` (this is the hash for "password")

2. **Create New Admin:**
   ```sql
   INSERT INTO admins (username, email, password) 
   VALUES ('admin', 'admin@bookwithme.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
   ```

### **6. Admin Panel Security**

- **Change Default Password:** After first login, consider changing the admin password
- **Add More Admins:** You can add multiple admin accounts through the database
- **Secure Access:** Consider restricting admin panel access by IP if needed

### **7. Quick Test Checklist**

- [ ] XAMPP Apache and MySQL are running
- [ ] Database `bookwithme_db` is created
- [ ] Database schema is imported successfully
- [ ] Can access `http://localhost/bookwithme/admin/`
- [ ] Can login with admin credentials
- [ ] Can see dashboard statistics
- [ ] Can add a new movie
- [ ] Can add a new event
- [ ] New content appears on main website

### **8. Admin Panel URLs**

- **Main Admin Panel:** `http://localhost/bookwithme/admin/`
- **Main Website:** `http://localhost/bookwithme/`
- **Movies Page:** `http://localhost/bookwithme/movie.php`
- **Events Page:** `http://localhost/bookwithme/event.php`

---

## 🚨 **Important Notes:**

1. **Database First:** Always set up the database before trying to access admin panel
2. **XAMPP Running:** Make sure both Apache and MySQL services are running
3. **File Path:** Ensure your project files are in `C:\xampp\htdocs\bookwithme\` (or your chosen folder name)
4. **Browser Cache:** Clear browser cache if you see old content

## 📞 **Need Help?**

If you're still having issues:
1. Check XAMPP error logs
2. Verify all files are in the correct directory
3. Make sure database tables exist
4. Test database connection in `config.php`

**Happy Admin-ing! 🎬🎪**
