# Excel to Chart

A professional data visualization tool for MCN agencies. Transform Excel files into business-style charts (line, bar, pie) with real-time editing. Export high-resolution images perfect for PPT presentations.

为MCN机构打造的数据可视化工具，支持导入Excel生成商务风格图表，一键导出为PPT插图。

## Features

- **One-click Start** - Double-click `start.command` to run
- **Excel Import** - Support `.xlsx` and `.xls` formats
- **Three Chart Types** - Line-area, Bar-compare, Pie-distribution
- **Real-time Editing** - Click to edit titles, metrics, and summaries
- **HD Export** - 2x resolution export, perfect for PPT
- **User Authentication** - Secure login system with invite-code registration
- **Admin Dashboard** - Manage invite codes and view usage history

## Quick Start

### 1. Prerequisites

- PHP 8.0+
- MySQL 5.7+
- Composer

### 2. Installation

```bash
# Clone the repository
git clone https://github.com/linkinxiong/excel-to-chart.git
cd excel-to-chart

# Install dependencies
composer install

# Configure environment
cp .env.example .env
# Edit .env with your database credentials
```

### 3. Database Setup

Create a MySQL database and import the schema:

```sql
CREATE DATABASE mcn_chart DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

The tables will be created automatically on first run, or you can run:

```bash
mysql -u root -p mcn_chart < database.sql
```

### 4. Start the Server

```bash
./start.command
```

Or manually:

```bash
php -S localhost:8080 -t . router.php
```

### 5. Login

Default admin account:
- **Username**: `admin`
- **Password**: `sk84fun`

## User Guide

### Admin Functions

1. **Create Invite Codes**
   - Login as admin
   - Go to Admin Dashboard
   - Set usage limit and expiration (default 7 days, max 365 days)
   - Generate invite codes for new users

2. **Manage Invite Codes**
   - View all codes and their status
   - Enable/disable codes
   - View registration history

### Regular Users

1. Register with a valid invite code
2. Login to access the chart generator
3. Import Excel data
4. Edit charts in real-time
5. Export as PNG for presentations

## Excel Data Format

Recommended format:

| Month | 2024 Sales | 2025 Sales |
|-------|------------|------------|
| Jan   | 0          | 0          |
| Feb   | 0          | 0          |
| ...   | ...        | ...        |
| Dec   | 5          | 8          |

- First row: column headers (series names)
- First column: labels (months/categories)
- Remaining columns: data values

## Project Structure

```
excel-to-chart/
├── public/
│   ├── index.html        # Main application
│   ├── login.html        # Login/Register page
│   ├── admin.html        # Admin dashboard
│   ├── css/
│   │   └── style.css
│   └── js/
│       ├── app.js
│       ├── chart.js
│       └── editor.js
│
├── backend/
│   ├── config.php        # Configuration (reads from .env)
│   ├── auth.php          # Authentication API
│   ├── invite.php        # Invite code API
│   ├── upload.php        # File upload handler
│   ├── parse.php         # Excel parser
│   └── src/
│       └── Database.php  # Database connection class
│
├── templates/            # Chart templates
├── .env.example          # Environment template
├── .gitignore
├── composer.json
└── start.command         # One-click startup
```

## Tech Stack

| Module | Technology |
|--------|------------|
| Chart Library | ECharts 5.4 |
| Screenshot Export | html2canvas 1.4 |
| Backend | PHP 8.x |
| Database | MySQL 5.7+ |
| Excel Parser | PhpSpreadsheet 1.29 |
| Frontend | Vanilla JavaScript |
| Auth | PHP Session |

## Configuration

Edit `.env` file:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=mcn_chart
DB_USER=your_username
DB_PASS=your_password
```

## License

MIT License

## Version History

- **v1.1.0** - Added user authentication and invite code system
- **v1.0.0** - Initial release with basic chart generation
