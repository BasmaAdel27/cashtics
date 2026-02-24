# 🎯 Log Viewer - Quick Start Guide

## Installation & Setup (Already Done ✅)

All files have been created and integrated into your Laravel application. Here's what was set up:

### Files Created:
1. ✅ `app/Http/Controllers/LogController.php` - Controller with log parsing logic
2. ✅ `app/Http/Middleware/CheckAdminAccess.php` - Admin authorization middleware
3. ✅ `resources/views/logs/index.blade.php` - Beautiful UI with Alpine.js
4. ✅ `routes/web.php` - Updated with log viewer routes
5. ✅ `bootstrap/app.php` - Middleware registration

## 🚀 Access the Log Viewer

### Step 1: Start Your Laravel Server
```bash
php artisan serve
```

### Step 2: Login as Admin
Ensure you're logged in as an admin user (check your admin account exists)

### Step 3: Visit the Log Viewer
```
http://localhost:8000/logs
```

## 📋 What You Get

### Main Interface Features:
- **📅 Date Selector** - Choose which day's logs to view
- **🔍 Real-Time Search** - Filter logs by keyword or timestamp
- **🎚️ Level Filters** - Toggle ERROR, WARNING, INFO, DEBUG
- **🔄 Auto-Refresh** - Auto-update every 5 seconds
- **⬇️ Download** - Export log files
- **🌙 Dark Mode** - Built-in dark theme support

### Display Features:
- Color-coded log levels (Red=ERROR, Orange=WARNING, Blue=INFO, Gray=DEBUG)
- Monospace font for readability
- Line numbers and timestamps
- Stack trace support for exceptions
- Shows total count of logs and filtered results

## 🔐 Security Features

✅ **Admin-Only Access** - Only users with `type = 'admin'` can view logs  
✅ **Authentication Required** - Must be logged in  
✅ **Rate Limiting** - API limited to 30 requests/minute  
✅ **Directory Traversal Protection** - Prevents `../` attacks  
✅ **CSRF Protection** - Laravel CSRF middleware protects routes  

## 📊 API Endpoints

All endpoints require authentication + admin privileges

### Get Available Dates
```bash
GET /api/logs/dates
Response: { "dates": ["2024-11-22", "2024-11-21", ...], "current_date": "2024-11-22" }
```

### Get Log Content
```bash
GET /api/logs/content/2024-11-22
Response: { "date": "2024-11-22", "logs": [...], "total_lines": 150 }
```

### Download Log File
```bash
GET /logs/download/2024-11-22
Response: File download (laravel-2024-11-22.log)
```

## 🛠️ Troubleshooting

### Issue: "Access denied" Message
**Solution:** 
- Verify you're logged in
- Check your user record: `SELECT * FROM users WHERE id = YOUR_ID AND type = 'admin';`
- Update if needed: `UPDATE users SET type = 'admin' WHERE id = YOUR_ID;`

### Issue: No Logs Appear
**Solution:**
- Check if logs exist: `ls -la storage/logs/`
- Create test log: `echo "[$(date +'%Y-%m-%d %H:%M:%S')] test.INFO: Test log" >> storage/logs/laravel-$(date +'%Y-%m-%d').log`
- Refresh the viewer

### Issue: Date Dropdown Empty
**Solution:**
- Ensure logs directory exists: `mkdir -p storage/logs`
- Create at least one log file

### Issue: Middleware Error
**Solution:**
- Clear cache: `php artisan config:clear && php artisan cache:clear`
- Restart server: `php artisan serve`

## 📚 Code Structure

### LogController.php
- `index()` - Renders the main log viewer page
- `listDates()` - Returns available log dates (JSON)
- `getLogs($date)` - Fetches and parses log content (JSON)
- `parseLogFile()` - Intelligently parses Laravel log format
- `formatLogEntry()` - Extracts timestamp, level, message
- `downloadLog()` - File download endpoint

### CheckAdminAccess.php Middleware
- Verifies user is authenticated
- Checks if `user->type === 'admin'`
- Returns 403 if unauthorized

### index.blade.php View
- **Alpine.js** for reactivity (no build process needed)
- **Tailwind CSS** for styling (already in your app)
- **Real-time filtering** as you type
- **Auto-refresh** capability
- **Dark mode** support

## 🎨 Customization

### Change Throttle Rate
Edit `routes/web.php`:
```php
->middleware(['admin.check', 'throttle:60,1']) // 60 requests per minute
```

### Change Refresh Interval
Edit `resources/views/logs/index.blade.php`:
```javascript
this.autoRefreshInterval = setInterval(() => this.loadLogs(), 5000); // 5 seconds
// Change 5000 to desired milliseconds
```

### Change Log Path
Edit `app/Http/Controllers/LogController.php`:
```php
protected string $logPath = 'storage/logs'; // Change here
```

### Add More Log Levels
Edit the blade view level filters section:
```blade
<button @click="toggleFilter('CUSTOM')">CUSTOM</button>
```

## 📈 Performance Tips

For very large log files (>100MB):

1. **Implement Pagination:**
   - Modify `parseLogFile()` to return limited results
   - Add offset/limit parameters to API

2. **Use Log Rotation:**
   ```bash
   php artisan tinker
   > File::delete(File::files(storage_path('logs')));
   ```

3. **Archive Old Logs:**
   - Create a command to compress old logs
   - Schedule with Laravel scheduler

## 🧪 Test It Out

1. **Create test logs:**
```bash
php artisan tinker
> Log::info('Test info message');
> Log::warning('Test warning message');
> Log::error('Test error message');
> exit;
```

2. **Visit the log viewer and verify they appear**

3. **Test search by typing keywords**

4. **Toggle filters on/off**

5. **Enable auto-refresh and verify it updates**

## ✨ You're All Set!

Your Laravel log viewer is ready to use. Visit `http://localhost:8000/logs` and start monitoring your application logs in real-time!

### Next Steps:
- ✅ Test with real logs
- ✅ Share with your team
- ✅ Monitor in production (with authentication)
- ✅ Customize styling to match your app theme

## 📞 Support

For detailed documentation, see `LOG_VIEWER_README.md`

Happy logging! 🚀
