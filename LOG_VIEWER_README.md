# Laravel Log Viewer

A modern, web-based log viewer for your Laravel application with real-time filtering, search, and dark mode support.

## 🎯 Features

✅ **Browse Daily Logs** - View logs from any date in `YYYY-MM-DD` format  
✅ **Real-Time Search** - Filter logs by keyword, timestamp, or content  
✅ **Level Filtering** - Toggle ERROR, WARNING, INFO, DEBUG levels  
✅ **Color-Coded Display** - Visual distinction by log level  
✅ **Auto-Refresh** - Enable periodic refresh every 5 seconds  
✅ **Dark Mode** - Built-in dark theme support  
✅ **Download Logs** - Export log files directly  
✅ **Responsive Design** - Works on desktop, tablet, and mobile  
✅ **Admin-Only Access** - Secured with authentication & authorization  
✅ **Rate Limited** - API endpoints throttled to prevent abuse  

## 📁 Files Created

```
app/Http/Controllers/LogController.php          # Main controller logic
app/Http/Middleware/CheckAdminAccess.php       # Admin authorization
resources/views/logs/index.blade.php            # Main UI
routes/web.php                                  # Routes (updated)
bootstrap/app.php                               # Middleware registration (updated)
```

## 🚀 Usage

### Access the Log Viewer

```
http://localhost:8000/logs
```

**Requirements:**
- You must be authenticated (logged in)
- Your user account must have `type = 'admin'`

### Routes Available

| Route | Method | Description | Throttle |
|-------|--------|-------------|----------|
| `/logs` | GET | View log viewer page | None |
| `/api/logs/dates` | GET | List available log dates | None |
| `/api/logs/content/{date?}` | GET | Fetch log content (defaults to today) | 30/min |
| `/logs/download/{date?}` | GET | Download log file | None |

### API Examples

```bash
# List all available log dates
curl http://localhost:8000/api/logs/dates

# Get today's logs
curl http://localhost:8000/api/logs/content

# Get logs for specific date
curl http://localhost:8000/api/logs/content/2024-11-22

# Download log file
curl http://localhost:8000/logs/download/2024-11-22 -o laravel-2024-11-22.log
```

## 🔒 Security

✅ **Authentication Required** - All endpoints require login  
✅ **Admin-Only Access** - Custom middleware checks `user->type === 'admin'`  
✅ **Directory Traversal Protected** - Date validation prevents `../` attacks  
✅ **Rate Limiting** - API content endpoint throttled to 30 requests/minute  
✅ **Authorization** - Fails gracefully if user lacks permissions  

## 🎨 Features Breakdown

### Date Selector
- Dropdown lists all available log files
- Formatted display showing weekday, month, day, year
- Auto-selects today's logs on page load

### Search & Filtering
- Real-time search across timestamp, level, and message
- Toggle individual log levels on/off
- "Clear Filters" button resets all selections
- Shows count of matching logs

### Log Display
- Monospace font (Monaco/Courier) for readability
- Color-coded by level:
  - **ERROR** - Red (#EF4444)
  - **WARNING** - Yellow/Orange (#FBBF24)
  - **INFO** - Blue (#3B82F6)
  - **DEBUG** - Gray (#6B7280)
- Line numbers for reference
- Auto-scroll to bottom button
- Max 100 logs displayed for performance

### Auto-Refresh
- Toggle button to enable/disable
- Updates every 5 seconds when enabled
- Shows loading state during refresh

### Download
- Direct download link for selected date's log file
- Uses standard file download (`.log` format)

## 🔧 Configuration

### Log Path
Currently configured to read from: `storage/logs/laravel-{Y-m-d}.log`

To change log path, modify in `LogController.php`:
```php
protected string $logPath = 'storage/logs'; // Change this path
```

### Max File Size
By default, reads entire files. For very large logs (>100MB), consider:
1. Chunking (read in segments)
2. Streaming (tail approach)
3. Pagination

### Throttle Rate
API endpoint throttled to 30 requests per minute. Adjust in `routes/web.php`:
```php
->middleware(['admin.check', 'throttle:60,1']) // 60 per minute
```

## 📊 Log Parsing

The controller intelligently parses Laravel logs:

```
[2024-11-22 10:30:45] production.ERROR: Exception thrown
Exception stack trace...
[2024-11-22 10:30:46] production.WARNING: Something went wrong
```

- Handles multi-line stack traces
- Extracts timestamp, level, and message
- Displays raw content for debugging

## 🧪 Testing

### Manual Testing

1. **Login as admin:**
   ```bash
   # Via browser or API
   ```

2. **Navigate to logs:**
   ```
   http://localhost:8000/logs
   ```

3. **Test features:**
   - Select different dates ✓
   - Search for keywords ✓
   - Toggle log levels ✓
   - Enable auto-refresh ✓
   - Download log file ✓

### Automated Testing (Optional)

```bash
# Create test logs
echo "[2024-11-22 12:00:00] production.ERROR: Test error" >> storage/logs/laravel-2024-11-22.log
echo "[2024-11-22 12:00:01] production.INFO: Test info" >> storage/logs/laravel-2024-11-22.log

# Verify viewer displays them
```

## 🐛 Troubleshooting

| Issue | Solution |
|-------|----------|
| "Access denied" | Ensure logged-in user has `type = 'admin'` |
| No logs appear | Verify logs exist in `storage/logs/` directory |
| Empty date dropdown | Check if logs exist for selected dates |
| Slow performance | Large log files? Implement pagination/chunking |
| "File not found" error | Ensure date format is `YYYY-MM-DD` |

## 📝 Future Enhancements

Optional features to add:
- [ ] Pagination for large files
- [ ] Live tail mode (streaming)
- [ ] Log level statistics/charts
- [ ] Email logs to admin
- [ ] Archive old logs
- [ ] Full-text search optimization
- [ ] Log rotation management UI
- [ ] Performance monitoring metrics

## 📄 License

Part of the Cashtics Laravel application.

## 👤 Support

For issues or feature requests, contact the development team.
