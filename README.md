# DryClean Pro - Dry Cleaning Management System

A complete web-based dry cleaning management system built with PHP, MySQL, and Bootstrap. Features both an admin panel for staff and a customer portal for online bookings.

## Features

### Authentication & Authorization
- Multi-role authentication: Admin, Staff, and Customer
- Secure password hashing with bcrypt
- Role-based access control
- Profile management with password change

### Admin/Staff Dashboard (`/modules/`)
- Real-time summary cards (Orders, Revenue, Customers)
- Recent orders table with quick actions
- Quick action buttons for common tasks

### Customer Management
- Walk-in customers: Add, edit, delete
- Online customers: View registered portal users
- Customer statistics and order history
- Search and filter functionality

### Order Management
- Create orders with multiple services
- Auto-calculate prices
- Order status workflow: Received → Washing → Drying → Ironing → Ready → Delivered
- Pickup scheduling (date, time, address)
- Online order tracking for customers

### Service/Pricing Management
- Admin can define service types and prices
- Predefined services with descriptions
- Enable/disable services

### Billing & Invoice
- Automatic invoice generation
- Detailed breakdown of services and costs
- Print-friendly receipt page

### Payment System
- **Online Payments**: Paystack integration (cards, bank transfer, USSD)
- **Bank Transfer**: Direct bank transfer with payment proof upload
- **Offline Payments**: Cash, Bank Transfer, POS
- Payment history and verification
- Pending payment alerts
- Staff can record cash payments and update order status

### Reports Module
- Daily, weekly, monthly revenue reports
- Custom date range filtering
- Top customers analysis
- Popular services tracking
- Order status breakdown
- CSV export functionality

### User Management (Admin Only)
- Add/edit/delete staff and customer users
- Assign roles (admin/staff/customer)
- User activity tracking

### Customer Portal (`/customer/`)
- Self-service registration and login
- View available services and prices
- Book services online with pickup scheduling
- Online payment via Paystack or Bank Transfer
- Track order status
- View order history
- Profile management

### Public Website
- **Home Page**: Hero section, services overview, blog preview
- **Services Page**: Complete list with pricing
- **Blog Page**: Public blog posts and articles

### Blog System
- Admin can create, edit, publish blog posts
- Rich text editor with image support
- Public blog listing and single post view
- Author tracking

## Requirements

- PHP 7.4 or higher (PHP 8.x recommended)
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- cURL extension (for Paystack API)
- Modern web browser

## Installation

### Step 1: Clone/Download the Project

```bash
# If using git
git clone <repository-url> Dry_clean

# Or download and extract the ZIP file to your web directory
```

### Step 2: Setup Database

1. Open phpMyAdmin or MySQL command line
2. Create a new database named `dry_clean_db`
3. Import the schema update file:

```sql
-- Using phpMyAdmin:
-- 1. Select the database
-- 2. Go to Import tab
-- 3. Choose config/schema_update.sql

-- Or using MySQL command line:
mysql -u root -p dry_clean_db < config/schema_update.sql
```

### Step 3: Configure Database Connection

Edit `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '');            // Your MySQL password
define('DB_NAME', 'dry_clean_db'); // Database name
```

### Step 4: Configure Paystack (Optional - for online payments)

Edit `config/database.php` with your Paystack keys:

```php
define('PAYSTACK_PUBLIC_KEY', 'pk_live_your_public_key');
define('PAYSTACK_SECRET_KEY', 'sk_live_your_secret_key');
define('PAYSTACK_CALLBACK_URL', '/Dry_clean/customer/payment/callback.php');
```

Get your keys from: https://dashboard.paystack.com

### Step 5: Set File Permissions

```bash
# On Linux/Mac
chmod 755 -R ./

# Make sure these directories are writable
chmod 777 assets/images/
chmod 777 assets/images/blog/
```

### Step 6: Access the Application

1. Start your web server (WAMP/XAMPP)
2. Open browser and navigate to:
   ```
   http://localhost/Dry_clean/
   ```

## Default Login Credentials

### Admin/Staff
| Role  | Email                | Password |
|-------|----------------------|----------|
| Admin | admin@dryclean.com   | admin123 |
| Staff | staff@dryclean.com   | admin123 |

### Customer (Demo)
| Role     | Email               | Password |
|----------|---------------------|----------|
| Customer | customer@demo.com   | password |

**Important:** Change these passwords immediately after first login!

## Project Structure

```
/Dry_clean
├── assets/
│   ├── css/
│   │   ├── style.css           # Main stylesheet
│   │   └── customer.css        # Customer portal styles
│   └── js/
│       └── app.js              # JavaScript functions
├── blog/
│   ├── index.php               # Public blog listing
│   └── view.php                # Single blog post
├── config/
│   ├── database.php            # Database configuration
│   └── schema_update.sql       # Database schema updates
├── customer/                    # Customer Portal
│   ├── auth/
│   │   ├── login.php           # Customer login
│   │   ├── register.php        # Customer registration
│   │   └── logout.php          # Logout handler
│   ├── payment/
│   │   ├── pay.php             # Payment page (Paystack/Bank Transfer)
│   │   ├── verify.php          # Payment verification
│   │   ├── callback.php        # Paystack callback
│   │   ├── process_transfer.php # Handle bank transfer submission
│   │   └── transfer_success.php # Bank transfer success page
│   ├── dashboard.php           # Customer dashboard
│   ├── book.php                # Book service
│   ├── orders.php              # Order history
│   ├── order-details.php        # Order details/tracking
│   └── profile.php             # Customer profile
├── includes/
│   ├── header.php               # Main header (authenticated)
│   ├── footer.php              # Main footer
│   ├── login_header.php        # Login page header
│   ├── login_footer.php        # Login page footer
│   ├── sidebar.php             # Navigation sidebar
│   └── topbar.php              # Top navigation bar
├── modules/
│   ├── auth/
│   │   ├── login.php           # Admin/Staff login
│   │   ├── logout.php          # Logout handler
│   │   ├── profile.php         # User profile
│   │   └── register.php        # Add user (admin)
│   ├── blog/
│   │   ├── index.php           # Blog management
│   │   ├── create.php          # Create blog post
│   │   ├── edit.php            # Edit blog post
│   │   ├── delete.php          # Delete blog post
│   │   └── publish.php         # Publish blog post
│   ├── customers/
│   │   ├── index.php           # Walk-in customers
│   │   ├── create.php          # Add customer
│   │   ├── edit.php            # Edit customer
│   │   ├── view.php            # Customer details
│   │   ├── delete.php          # Delete customer
│   │   └── online-customers.php # Online customers
│   ├── orders/
│   │   ├── index.php           # Orders list
│   │   ├── create.php          # Create order
│   │   ├── view.php            # Order details
│   │   ├── invoice.php         # Invoice/print view
│   │   ├── edit.php            # Edit order
│   │   └── delete.php          # Delete order
│   ├── payments/
│   │   ├── index.php           # Payment list
│   │   └── record.php          # Record offline payment
│   ├── reports/
│   │   ├── index.php           # Reports dashboard
│   │   └── export.php          # CSV export
│   ├── services/
│   │   ├── index.php           # Services list
│   │   ├── create.php          # Add service
│   │   ├── edit.php            # Edit service
│   │   └── delete.php          # Delete service
│   └── users/
│       ├── index.php           # Users list
│       ├── create.php          # Add user
│       ├── edit.php            # Edit user
│       └── delete.php          # Delete user
├── index.php                    # Public home page
├── services.php                # Public services page
└── README.md                   # This file
```

## Database Schema

### Tables

1. **users** - User accounts (admin, staff, customer)
2. **online_customers** - Customer profiles with addresses
3. **customers** - Walk-in customer information
4. **services** - Service types and pricing
5. **orders** - Order records with pickup details
6. **order_items** - Individual items in orders
7. **payments** - Payment records (online & offline)
8. **blog_posts** - Blog articles
9. **blog_categories** - Blog categories
10. **paystack_settings** - Paystack API configuration

### Relationships

- Orders → Walk-in Customers (Many-to-One)
- Orders → Online Customers/Users (Many-to-One)
- Order Items → Orders (Many-to-One)
- Order Items → Services (Many-to-One)
- Payments → Orders (Many-to-One)
- Blog Posts → Users/Authors (Many-to-One)

## Security Features

- Password hashing with `password_hash()` (bcrypt)
- SQL injection prevention with prepared statements
- XSS prevention with `htmlspecialchars()`
- Session-based authentication
- Role-based access control
- Secure payment handling with Paystack

## Usage Tips

### For Customers (Online Portal)

#### Registering
1. Go to http://localhost/Dry_clean/customer/auth/register.php
2. Fill in your details
3. Login with your credentials

#### Booking a Service
1. Go to "Book Service" from dashboard
2. Select services and quantities
3. Choose pickup date and time
4. Enter pickup address
5. Click "Proceed to Payment"
6. Choose payment method: Paystack or Bank Transfer
7. For Bank Transfer: Transfer to the provided account and upload payment proof
8. For Paystack: Complete payment via Paystack

#### Tracking Orders
1. Go to "My Orders"
2. Click on an order to see status
3. Pay outstanding orders online (Paystack or Bank Transfer)

### For Staff/Admin

#### Creating an Order (Walk-in)
1. Go to Orders → Click "New Order"
2. Select or add a customer
3. Set due date and notes
4. Add garments by selecting services
5. Click "Create Order"

#### Bank Transfer (Customer Portal)
1. Go to payment page
2. Select "Bank Transfer" option
3. Transfer to the displayed account details
4. Upload payment proof (screenshot/receipt)
5. Click "I Have Made Payment"
6. Wait for staff verification

#### Managing Blog
1. Go to Blog (Admin only)
2. Click "New Post"
3. Add title, content, and featured image
4. Set status (Draft/Published)
5. Save

## Customization

### Adding New Services
1. Go to Services
2. Click "Add Service"
3. Enter name, price, and description

### Modifying Prices
1. Go to Services
2. Click edit on the service
3. Update the price

### Adding New Admin/Staff Users (Admin)
1. Go to User Management
2. Click "Add User"
3. Fill in details and assign role

### Enabling/Disabling Services
1. Go to Services
2. Edit the service
3. Toggle the is_active field

## Troubleshooting

### Database Connection Error
- Check credentials in `config/database.php`
- Ensure MySQL is running
- Verify database `dry_clean_db` exists

### Payment Issues
- Verify Paystack keys are correct
- Ensure cURL extension is enabled
- Check Paystack dashboard for transaction status

### Login Issues
- Clear browser cookies and cache
- Check session directory permissions
- Verify password hash format

### File Upload Issues
- Check write permissions on `assets/images/`
- Verify PHP `upload_max_filesize` setting
- Check `post_max_size` configuration

## Support

For issues or feature requests, please create an issue in the repository.

## License

This project is provided as-is for educational and commercial use.
