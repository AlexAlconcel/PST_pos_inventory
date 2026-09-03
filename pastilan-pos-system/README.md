# Pastilan (PST) - Point of Sale & Inventory Management System

A complete POS and inventory management system designed for small Filipino snack stalls ("pastilan"). Built with pure HTML, CSS, JavaScript frontend and PHP/MySQL backend.

## Features

### Core System
- **User Authentication** - Secure login with role-based access (Admin/Cashier)
- **Dashboard** - Real-time sales analytics, low-stock alerts, daily summaries
- **Product Management** - Full CRUD with category, pricing, stock levels
- **POS Interface** - Fast checkout with search, cart management, tax calculations
- **Sales History** - Transaction tracking, date range filtering, CSV export
- **Inventory Management** - Stock adjustment tracking, expiry monitoring, status alerts

### Technology Stack
- **Frontend**: Pure HTML5, CSS3, Vanilla JavaScript (No frameworks)
- **Backend**: PHP with PDO (prepared statements)
- **Database**: MySQL with proper indexing
- **Authentication**: Session-based with bcrypt password hashing
- **Security**: SQL injection prevention, XSS protection, input sanitization

## Setup Instructions

### 1. Database Setup
\`\`\`bash
# Import the database schema
mysql -u root -p < database.sql
\`\`\`

### 2. Configure Database Connection
Edit `config.php` with your database credentials:
\`\`\`php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'pastilan_pst');
\`\`\`

### 3. Folder Structure
\`\`\`
pastilan-pst/
├── index.php              (Redirects to login)
├── login.php              (Login page)
├── dashboard.php          (Main dashboard)
├── pos.php                (Point of sale)
├── products.php           (Product management)
├── sales-history.php      (Sales reports)
├── inventory.php          (Inventory management)
├── settings.php           (Admin settings)
├── config.php             (Database config)
├── api/
│   ├── login.php
│   ├── logout.php
│   ├── products-crud.php
│   ├── process-sale.php
│   ├── get-sales.php
│   ├── get-sale-detail.php
│   ├── export-csv.php
│   ├── get-inventory.php
│   ├── adjust-stock.php
│   └── get_dashboard_data.php
├── styles/
│   ├── main.css
│   ├── dashboard.css
│   ├── products.css
│   ├── pos.css
│   ├── sales.css
│   ├── inventory.css
│   └── toast.css
└── js/
    ├── utils.js
    ├── dashboard.js
    ├── products.js
    ├── pos.js
    ├── sales-history.js
    └── inventory.js
\`\`\`

### 4. Default Credentials
- **Username**: admin
- **Password**: (leave blank for demo)
- **Role**: Admin (can access all features)

### 5. Running Locally
\`\`\`bash
# Using PHP built-in server
php -S localhost:8000

# Then visit: http://localhost:8000/login.php
\`\`\`

## Key Features Explained

### POS Interface
- Search products by name or barcode
- Real-time cart updates
- Automatic tax calculation (12% standard)
- Multiple payment types (Cash, Card, Check)
- Print receipts with invoice numbers
- Automatic inventory deduction on sale

### Dashboard
- Total products count
- Daily sales summary
- Transaction count
- Low-stock alerts (products below threshold)
- Real-time updates every 30 seconds

### Inventory Management
- Visual status indicators (In Stock, Low Stock, Expired)
- Sortable columns (by name, quantity, price, threshold)
- Quick stock adjustment modal
- Reason tracking for all adjustments
- Expiry date monitoring

### Sales Reports
- Date range filtering (default: last 30 days)
- Summary totals (sales, tax, transaction count, average)
- CSV export for external analysis
- Detailed transaction view with item breakdown
- Cashier tracking

### Security
- Password hashing with bcrypt
- Session-based authentication
- Prepared statements for all queries
- Input validation and sanitization
- XSS prevention
- CSRF protection via session tokens

## Database Schema

### users
- id, username, password_hash, role, created_at

### products
- id, name, category, quantity, price, expiry_date, supplier, low_stock_threshold, created_at, updated_at

### sales
- id, invoice_no, cashier_id, total_amount, tax, payment_type, payment_amount, change_amount, created_at

### sales_items
- id, sale_id, product_id, quantity, unit_price, subtotal

### stock_adjustments
- id, product_id, qty_change, reason, user_id, created_at

## Customization

### Adding Categories
Edit the category options in:
- `inventory.php` - Inventory & Product Management
- `pos.php` - POS Interface

### Changing Tax Rate
Edit `js/pos.js`:
\`\`\`javascript
const TAX_RATE = 0.12; // Change to desired rate
\`\`\`

### Modifying Currency
The system uses Philippine Peso (₱) by default. To change:
1. Update `formatCurrency()` function in `js/utils.js`
2. Change the currency symbol and locale as needed

## Troubleshooting

**Login issues:**
- Verify database connection in `config.php`
- Check database tables exist: `mysql -u root -p pastilan_pst -e "SHOW TABLES;"`

**Missing products in POS:**
- Ensure products are added in Products page
- Check database has products table

**Stock not updating:**
- Verify sales transaction was completed
- Check `sales_items` table has entries
- Verify `products.quantity` was decremented

## Future Enhancements
- Barcode scanner integration
- Multi-location support
- Advanced analytics and charts
- Customer loyalty program
- Email/SMS receipts
- Backup and restore functionality
- Mobile app version

## License
Created for small business owners. Feel free to customize for your needs.
