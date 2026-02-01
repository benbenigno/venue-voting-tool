# Venue Voting Tool

A web-based venue planning tool that allows teams to collaboratively select and anonymously vote on venues such as hotels, restaurants, and event spaces.

## Features

- **User Registration with Invitation Codes**: Create private events with unique invitation codes
- **Google Maps Integration**: Submit venues using Google Maps links for easy location sharing
- **Anonymous Voting**: Users vote without seeing who submitted which venue
- **Cannot Vote for Own Submission**: Ensures fair voting by preventing self-voting
- **Real-time Progress Tracking**: See how many participants have submitted and voted
- **Admin Controls**: Event creators can manage the voting phases
- **Mobile Responsive**: Works seamlessly on desktop and mobile devices
- **Navy Blue & White Theme**: Professional, clean design

## How It Works

### 1. Create an Event
1. Go to the "Create Event" tab
2. Enter an event name and optional description
3. Click "Create Event"
4. You'll receive two codes:
   - **Invitation Code**: Share with your team to join
   - **Admin Code**: Keep private - gives you control over the event

### 2. Join an Event
1. Enter the invitation code (or admin code for admin access)
2. Create a username and password
3. You're now part of the event

### 3. Submit a Venue
1. Find a venue on Google Maps
2. Click "Share" and copy the link
3. Enter the venue name and paste the Google Maps link
4. Optionally add address and venue type
5. Click "Submit Venue"

### 4. Vote
1. Admin moves the event to "Voting" phase
2. Review all submitted venues
3. Click on a venue to select it (you cannot vote for your own)
4. Click "Submit Vote"

### 5. View Results
1. Admin moves the event to "Results" phase
2. See the ranked list of venues by vote count
3. The winning venue is highlighted at the top

## Technical Stack

- **Backend**: PHP 7.4+ with SQLite database
- **Frontend**: Vanilla JavaScript with modern ES6+
- **Styling**: Custom CSS with CSS Variables
- **Database**: SQLite (no external database server needed)

## File Structure

```
venue-voting-tool/
├── api/
│   ├── auth.php       # Authentication endpoints
│   ├── venues.php     # Venue management endpoints
│   └── votes.php      # Voting endpoints
├── assets/
│   ├── css/
│   │   └── style.css  # Main stylesheet
│   └── js/
│       └── app.js     # Main JavaScript application
├── data/              # SQLite database (created automatically)
├── includes/
│   ├── auth.php       # Authentication functions
│   ├── config.php     # Configuration settings
│   ├── database.php   # Database connection
│   ├── venues.php     # Venue functions
│   └── votes.php      # Voting functions
├── index.html         # Main application page
├── .htaccess          # Apache configuration
└── README.md          # This file
```

## Deployment on Hostinger.com

### Prerequisites
- A Hostinger hosting account (shared hosting works fine)
- Domain pointed to Hostinger (e.g., benbenigno.com)
- PHP 7.4 or higher enabled

### Step-by-Step Deployment

#### 1. Access File Manager
1. Log in to your Hostinger account
2. Go to **Hosting** → Select your domain
3. Click **File Manager** (or use FTP)

#### 2. Navigate to Public Directory
1. Go to `public_html` folder (this is your web root)
2. If deploying to a subdomain or subdirectory, navigate accordingly

#### 3. Upload Files
1. Upload all files from the `venue-voting-tool` folder
2. Maintain the folder structure:
   ```
   public_html/
   ├── api/
   ├── assets/
   ├── includes/
   ├── index.html
   └── .htaccess
   ```

**Using File Manager:**
- Click "Upload" and upload files/folders
- Or create a ZIP, upload it, then extract

**Using FTP:**
- Connect using credentials from Hostinger dashboard
- Upload all files maintaining structure

#### 4. Set Permissions
1. Create `data` folder in root if it doesn't exist
2. Set permissions:
   - `data/` folder: 755 (or 775 if issues)
   - PHP files: 644
   - Folders: 755

**In File Manager:**
- Right-click → Permissions
- Set appropriate values

#### 5. Configure for Production
Edit `includes/config.php`:

```php
// Update APP_URL to your domain
define('APP_URL', 'https://benbenigno.com');

// For production, ensure these are set:
error_reporting(0);
ini_set('display_errors', 0);
```

#### 6. Enable HTTPS
1. In Hostinger dashboard, go to **SSL**
2. Enable free SSL certificate
3. Uncomment HTTPS redirect in `.htaccess`:
   ```apache
   RewriteCond %{HTTPS} off
   RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```

#### 7. Verify PHP Version
1. In Hostinger, go to **Advanced** → **PHP Configuration**
2. Ensure PHP 7.4+ is selected
3. Enable required extensions:
   - pdo_sqlite
   - json
   - mbstring

#### 8. Test the Application
1. Visit your domain: `https://benbenigno.com`
2. Create a test event
3. Test the full workflow:
   - Create event → Register users → Submit venues → Vote → View results

### Deploying to Subdirectory

If you want to deploy to a subdirectory (e.g., `benbenigno.com/venuevoting`):

1. Create folder `voting` in `public_html`
2. Upload all files to `voting/`
3. Access via `https://benbenigno.com/venuevoting`

### Troubleshooting

#### "500 Internal Server Error"
- Check `.htaccess` syntax
- Verify PHP version compatibility
- Check file permissions

#### Database errors
- Ensure `data/` folder exists and is writable (755 or 775)
- Check PHP has SQLite extension enabled

#### Blank page
- Enable error reporting temporarily in `config.php`
- Check Hostinger error logs

#### Session issues
- Ensure PHP sessions are enabled
- Check `session.cookie_secure` setting matches your HTTPS status

### Security Recommendations

1. **Use HTTPS**: Always use SSL certificate
2. **Regular Backups**: Back up the SQLite database regularly
3. **Update Codes**: If admin code is compromised, create a new event
4. **PHP Version**: Keep PHP updated to latest stable version

## API Reference

### Authentication

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/auth.php?action=create-event` | POST | Create new event |
| `/api/auth.php?action=register` | POST | Register new user |
| `/api/auth.php?action=login` | POST | Login existing user |
| `/api/auth.php?action=logout` | GET | Logout current user |
| `/api/auth.php?action=status` | GET | Check auth status |
| `/api/auth.php?action=update-status` | POST | Update event phase (admin) |

### Venues

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/venues.php?action=submit` | POST | Submit a venue |
| `/api/venues.php?action=list` | GET | List all venues |
| `/api/venues.php?action=stats` | GET | Get event statistics |

### Votes

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/votes.php?action=cast` | POST | Cast a vote |
| `/api/votes.php?action=results` | GET | Get voting results |

## License

This project is provided as-is for personal and commercial use.

## Support

For issues or questions, please create an issue in the repository or contact the developer.
