# Chicken Wholesale Management Information System (MIS)

A professional, simple, and responsive web-based management system for chicken wholesale businesses. Built with vanilla PHP and MySQL for easy customization and deployment.

## 🐔 Features

### Core Functionality
- **Capital Management** - Track initial capital and current balance
- **Purchase Management** - Record chicken purchases from suppliers
- **Sales Management** - Process sales with flexible payment options (Cash, Mobile Money, Loan/Credit)
- **Inventory Tracking** - Monitor stock levels with water loss accounting
- **Debtor Management** - Track and manage customer debts and payments
- **Expense Tracking** - Record and categorize business expenses
- **Supplier Management** - Maintain supplier information and contacts
- **Reports & Analytics** - Daily and monthly business reports

### Key Highlights
- ✅ **Single-user system** - Perfect for small to medium wholesale operations
- ✅ **Mobile-first responsive design** - Works seamlessly on all devices
- ✅ **Daily transaction views** - Focus on today's operations
- ✅ **Monthly reporting** - Comprehensive monthly summaries
- ✅ **Water loss tracking** - Account for evaporation/shrinkage with monetary value calculation
- ✅ **Debt payment tracking** - Separate tracking of sales vs debt payments
- ✅ **Professional UI** - Clean interface with Font Awesome icons
- ✅ **Simple vanilla PHP** - Easy to understand and customize

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher / MariaDB 10.3 or higher
- Apache/Nginx web server
- Modern web browser

## 🚀 Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/chicken-mis.git
   cd chicken-mis
   ```

2. **Setup Database**
   - Create a MySQL database named `chicken_mis`
   - Import the schema:
     ```bash
     mysql -u root -p chicken_mis < database/schema.sql
     ```
   - Run the water loss update (if needed):
     ```bash
     mysql -u root -p chicken_mis < database/add_water_loss_amount.sql
     ```

3. **Configure Database Connection**
   - Copy `config/database.php.example` to `config/database.php`
   - Update database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     define('DB_NAME', 'chicken_mis');
     ```

4. **Set Permissions**
   ```bash
   chmod 755 -R chicken-mis/
   ```

5. **Access the System**
   - Navigate to `http://localhost/chicken-mis`
   - Default login: `admin` / `admin123`
   - **Change the default password immediately after first login**

## 📱 Usage

### Daily Operations
- **Purchases** - Record daily chicken purchases from suppliers
- **Sales** - Process sales with flexible payment terms
- **Expenses** - Track daily operating costs
- **Inventory** - Record water loss at end of day

### Transaction Views
- All transaction pages default to **Today's View**
- Use date picker to view specific dates
- Click "View All" for complete history
- Click "Today's View" to return to current day

### Monthly Analysis
- Navigate to **Reports** page
- Select **Monthly Report**
- Choose month and year
- View comprehensive monthly summaries

### Stock Management
**Current Stock Calculation:**
```
Current Stock = Total Purchased - Total Sold - Total Water Loss
```

**Water Loss:**
- Record daily at end of operations
- System calculates monetary value based on purchase prices
- Reduces profit but tracked separately for reporting

## 🗂️ Project Structure

```
chicken-mis/
├── assets/
│   └── css/
│       └── style.css          # Main stylesheet
├── config/
│   └── database.php           # Database configuration (not in repo)
├── database/
│   ├── schema.sql             # Main database schema
│   └── add_water_loss_amount.sql  # Water loss column update
├── includes/
│   ├── header.php             # Common header with navigation
│   ├── footer.php             # Common footer
│   └── functions.php          # Helper functions
├── pages/
│   ├── dashboard.php          # Main dashboard
│   ├── capital.php            # Capital management
│   ├── purchases.php          # Purchase records
│   ├── sales.php              # Sales transactions
│   ├── debtors.php            # Debtor management
│   ├── expenses.php           # Expense tracking
│   ├── inventory.php          # Stock and water loss
│   ├── suppliers.php          # Supplier management
│   ├── reports.php            # Daily/Monthly reports
│   └── profile.php            # User profile management
├── index.php                  # Login page
├── logout.php                 # Logout handler
├── .gitignore                 # Git ignore rules
├── .htaccess                  # Apache configuration
├── INSTALLATION.txt           # Detailed installation guide
└── README.md                  # This file
```

## 🔐 Security

- All inputs are sanitized using `sanitize()` function
- Prepared statements used for database queries
- Password hashing using PHP's `password_hash()`
- Session-based authentication
- Login required for all pages

**Important:** Change the default admin password immediately after installation!

## 🎨 Customization

The system is built with vanilla PHP for easy customization:

- **Styling:** Edit `assets/css/style.css`
- **Database:** Modify `includes/functions.php` for queries
- **Layout:** Update `includes/header.php` and `includes/footer.php`
- **Pages:** Individual page files in `pages/` directory

## 📊 Database Tables

- `users` - User accounts
- `capital` - Capital tracking
- `suppliers` - Supplier information
- `purchases` - Purchase records
- `customers` - Customer information
- `sales` - Sales transactions
- `payments` - Debt payment tracking
- `expenses` - Expense records
- `inventory` - Stock and water loss tracking

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## 📄 License

This project is open source and available under the [MIT License](LICENSE).

## 👨‍💻 Author

Built with ❤️ for chicken wholesale businesses

## 📞 Support

For issues, questions, or suggestions:
- Open an issue on GitHub
- Email: your.email@example.com

## 🎯 Roadmap

- [ ] Multi-user support with roles
- [ ] Email/SMS notifications for low stock
- [ ] Automated backup system
- [ ] Export reports to PDF/Excel
- [ ] Mobile app version
- [ ] Multi-currency support

---

**Note:** This system is designed for single-user wholesale operations. For multi-user or enterprise needs, additional features and security measures may be required.
