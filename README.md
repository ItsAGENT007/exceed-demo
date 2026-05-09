# EXCEED Team Website

Dark, elegant esports website for Team EXCEED — Delta Force.

## Quick Setup

1. Upload the entire `exceed/` folder to your web server (Apache/Nginx with PHP 7.4+)
2. Make sure the `data/` and `assets/uploads/` directories are **writable** by the web server:
   ```
   chmod 755 data/
   chmod 755 assets/uploads/
   chmod 755 assets/uploads/tournaments/
   ```
3. Visit `https://yourdomain.com/` to see the website
4. Visit `https://yourdomain.com/admin/admin.php` for the admin panel

## Default Admin Credentials

- **Username:** `admin`
- **Password:** `exceed2024`

> ⚠️ **Change the password immediately after first login** via Settings → Change Admin Password

## Admin Panel Features

| Section | What you can do |
|---|---|
| **Dashboard** | Overview stats |
| **Achievements** | Add/delete achievements, upload tournament logos |
| **Matches** | Add matches, update results/scores, delete |
| **News** | Publish/hide/delete news posts |
| **Settings** | Site name, slogan, description, Discord link (show/hide), social media links, marquee text, change password |

## File Structure

```
exceed/
├── index.php           ← Main website
├── assets/
│   ├── logo.png        ← EXCEED logo
│   ├── css/main.css    ← Stylesheet
│   ├── js/main.js      ← Scripts
│   └── uploads/
│       └── tournaments/ ← Tournament logos (uploaded via admin)
├── data/
│   ├── db.php          ← Database engine
│   ├── settings.json   ← Site settings
│   ├── achievements.json
│   ├── matches.json
│   ├── news.json
│   └── admin.json      ← Hashed credentials
└── admin/
    └── admin.php       ← Admin panel
```

## Requirements

- PHP 7.4 or higher
- Apache or Nginx
- No MySQL / database setup required — everything uses JSON flat files

## Discord Integration

To show/hide the Discord button:
1. Go to Admin → Settings
2. Enter your Discord invite URL
3. Check/uncheck "Show Discord button on website"
4. Save Settings

## Notes

- No recruitment section (as requested)
- No community polling
- No guestbook
- All data stored in `/data/*.json` files — easy to backup
