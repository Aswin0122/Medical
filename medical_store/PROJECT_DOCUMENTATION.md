# Medical Resource Management System
## Complete System Documentation

---

## 1. PROJECT STRUCTURE

```
medical_store/              ← Root folder (place inside htdocs)
│
├── index.html              ← Main HTML file (all pages in one file)
├── database.sql            ← SQL file to create database & tables
│
├── css/
│   └── style.css           ← All CSS styles (responsive, modern UI)
│
├── js/
│   └── app.js              ← All JavaScript (navigation, API calls, UI logic)
│
└── php/
    ├── db.php              ← Database connection
    ├── items.php           ← CRUD operations for inventory items
    ├── sales.php           ← Sales/issue handling (auto-reduces stock)
    └── auth.php            ← Login, logout, session management
```

---

## 2. DATABASE DESIGN

**Database Name:** `medical_store`

### Table 1: `users`
| Column      | Type         | Description                |
|-------------|--------------|----------------------------|
| id          | INT (PK, AI) | Unique user ID             |
| username    | VARCHAR(100) | Login username             |
| password    | VARCHAR(255) | Hashed password            |
| created_at  | TIMESTAMP    | Account creation date      |

### Table 2: `items`
| Column      | Type          | Description                     |
|-------------|---------------|---------------------------------|
| id          | INT (PK, AI)  | Unique item ID                  |
| name        | VARCHAR(200)  | Item name                       |
| category    | VARCHAR(100)  | Category (Tablets, PPE, etc.)   |
| quantity    | INT           | Current stock quantity          |
| unit        | VARCHAR(50)   | Unit (pcs, strips, bottles)     |
| expiry_date | DATE          | Expiry date (nullable)          |
| price       | DECIMAL(10,2) | Price per unit in ₹             |
| supplier    | VARCHAR(200)  | Supplier company name           |
| created_at  | TIMESTAMP     | Date added                      |
| updated_at  | TIMESTAMP     | Last update date                |

### Table 3: `sales`
| Column        | Type          | Description                     |
|---------------|---------------|---------------------------------|
| id            | INT (PK, AI)  | Unique sale ID                  |
| item_id       | INT (FK)      | References items.id             |
| quantity_sold | INT           | How many units issued           |
| total_amount  | DECIMAL(10,2) | Total price (qty × price)       |
| issued_to     | VARCHAR(200)  | Department or patient name      |
| sale_date     | DATE          | Date of issue                   |
| notes         | TEXT          | Additional notes                |
| created_at    | TIMESTAMP     | Record creation time            |

**Relationships:**
- `sales.item_id` → `items.id` (Foreign Key with CASCADE DELETE)

---

## 3. FILE-BY-FILE EXPLANATION

### `php/db.php`
- Creates a MySQLi connection to the `medical_store` database
- Defines constants: DB_HOST, DB_USER, DB_PASS, DB_NAME
- Returns an error JSON if connection fails

### `php/items.php`
Handles all inventory operations via `action` parameter:
- `get_all` — Fetch all items with search/filter support + status flags (low_stock, expired)
- `get_one` — Get single item by ID (for editing)
- `add` — Insert new item into database
- `update` — Update existing item
- `delete` — Remove item from database
- `stats` — Dashboard statistics (counts, total value)
- `categories` — Unique category list for filter dropdown

### `php/sales.php`
- `add` — Record a sale AND automatically reduce item stock using database transaction (BEGIN/COMMIT/ROLLBACK)
- `get_all` — Fetch all sale records with item name joined
- `summary` — Aggregate stats for reports page
- `delete` — Remove a sale record

### `php/auth.php`
- `login` — Validates username + password (supports hashed and plain)
- `logout` — Destroys PHP session
- `check` — Returns current session status

### `js/app.js`
- Navigation between pages (SPA style, no page reload)
- All `fetch()` API calls to PHP backend
- Dashboard stats loading with animated counters
- Inventory table rendering with color-coded rows
- Add/Edit item form submission
- Sales recording + quick sell modal
- Toast notifications (success/error/warning)
- Search with debounce (350ms delay)
- Mobile sidebar toggle

### `css/style.css`
- CSS Custom Properties (variables) for theming
- Sidebar + main content layout
- Stats cards with colored top borders
- Responsive table with status row highlighting
- Modal overlay with backdrop blur
- Toast notification animations
- Mobile-first responsive design

---

## 4. MODULES EXPLAINED

### Module 1: Inventory Management Module
**Purpose:** Add, update, delete, and view all medical resources.

**How it works:**
1. Admin fills the "Add Item" form with name, category, quantity, unit, expiry date, price, supplier
2. JavaScript collects form data and sends POST request to `php/items.php?action=add`
3. PHP validates the data and inserts into `items` table
4. Edit/Delete buttons in the inventory table trigger update/delete operations
5. All changes reflect immediately without page reload

**Key Features:**
- Category-wise filtering (Tablets, Syringes, PPE, etc.)
- Search by name, category, or supplier
- 8 unit types supported (pcs, strips, bottles, etc.)

---

### Module 2: Stock & Expiry Monitoring Module
**Purpose:** Automatically detect and alert about low stock and expired items.

**How it works:**
1. Every time items are fetched, PHP adds status flags:
   - `is_low_stock = true` if quantity < 10
   - `is_expired = true` if expiry_date < today
   - `is_expiring_soon = true` if expiry within 30 days
2. Dashboard shows counts via SQL queries:
   - `SELECT COUNT(*) FROM items WHERE quantity < 10` → Low Stock count
   - `SELECT COUNT(*) FROM items WHERE expiry_date < CURDATE()` → Expired count
3. Inventory table rows are color-highlighted:
   - 🔴 Red rows = Expired items
   - 🟡 Yellow rows = Low stock items
4. Alert banners appear at the top of Dashboard with clickable links

**Database Queries Used:**
```sql
SELECT COUNT(*) FROM items WHERE quantity < 10;
SELECT COUNT(*) FROM items WHERE expiry_date < CURDATE();
SELECT COUNT(*) FROM items WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY);
```

---

### Module 3: Usage / Sales Module
**Purpose:** Record every time a medical item is issued, and automatically update the stock.

**How it works:**
1. Admin selects an item from the dropdown (shows current stock)
2. Enters quantity to issue, department, and date
3. JavaScript sends POST to `php/sales.php?action=add`
4. PHP uses a **database transaction**:
   ```
   BEGIN TRANSACTION
   → Check if enough stock exists
   → INSERT into sales table
   → UPDATE items SET quantity = quantity - issued_qty
   COMMIT (or ROLLBACK if any step fails)
   ```
5. Transaction ensures data consistency — if the update fails, the sale record is also rolled back
6. Response shows new stock level, updated in UI immediately

**Auto Stock Reduction Example:**
- Item: Paracetamol, Stock: 100
- Issue 20 strips to Ward A
- New Stock: 80 (automatically updated)
- Sale record created with: item_id, qty=20, amount=310, issued_to='Ward A'

---

## 5. SYSTEM WORKING — STEP BY STEP

**Step 1: Login**
- User opens `index.html` → Login page appears
- Enter username: `admin`, password: `admin123`
- JS sends POST to `php/auth.php?action=login`
- PHP checks credentials, sets session, returns success
- Dashboard loads with stats

**Step 2: Dashboard**
- Stats cards load: Total Items, Low Stock, Expired, Stock Value
- Alert banners appear if critical issues exist
- Recent items and recent sales tables load

**Step 3: Add Item**
- Click "Add Item" in sidebar or header
- Fill form: name, category, quantity, expiry, price, supplier
- Click "Save Item" → POST to `items.php?action=add`
- Success toast appears, redirect to inventory

**Step 4: View & Search Inventory**
- All items shown in table
- Color-coded: red = expired, yellow = low stock
- Search bar: type to filter (debounced — no unnecessary calls)
- Category dropdown for quick filter

**Step 5: Edit Item**
- Click ✏️ Edit button on any row
- Form auto-fills with current values
- Modify and click "Update Item"

**Step 6: Issue Item (Sales)**
- Click 💊 button on any item row (quick modal)
- OR go to "Issue / Sales" page for full form
- Select item, enter quantity, department, date
- Stock automatically reduces after submission

**Step 7: Reports**
- View total transactions, revenue
- Today's and this month's issue count
- Top 5 most-issued items

**Step 8: Logout**
- Click on username in sidebar footer or logout button
- Session destroyed, back to login page

---

## 6. HOW TO RUN — XAMPP STEP BY STEP

### Prerequisites:
- Download & install **XAMPP** from https://www.apachefriends.org

### Steps:

**Step 1:** Open XAMPP Control Panel

**Step 2:** Start **Apache** and **MySQL** (click Start buttons)
- Both status lights should turn green

**Step 3:** Copy the project folder
- Copy `medical_store` folder to: `C:\xampp\htdocs\`
- Final path: `C:\xampp\htdocs\medical_store\`

**Step 4:** Create the database
- Open browser, go to: `http://localhost/phpmyadmin`
- Click **"New"** on left sidebar
- Database name: `medical_store` → Click **Create**
- Click the `medical_store` database
- Click **"SQL"** tab at top
- Copy-paste all contents of `database.sql` into the box
- Click **"Go"** button
- You should see: "3 tables created, 10+ rows inserted"

**Step 5:** Configure database connection (if needed)
- Open `php/db.php`
- Change `DB_USER` if your MySQL username is not `root`
- Change `DB_PASS` if you have set a MySQL password
- Default XAMPP has username `root` and no password

**Step 6:** Open the application
- Go to browser: `http://localhost/medical_store/`
- Login with: **admin** / **admin123**

**Step 7:** Test the system
- Check Dashboard for stats
- Add a new item using Add Item form
- View it in Inventory
- Issue the item using the 💊 button
- Check that stock reduces automatically
- View Reports page

### Troubleshooting:
| Issue | Solution |
|-------|----------|
| "Database connection failed" | Check if MySQL is running in XAMPP |
| "Page not found" | Make sure folder is inside `htdocs` |
| White/blank page | Check PHP error log in XAMPP |
| Login not working | Run the `database.sql` again to insert default user |

---

## 7. VIVA EXPLANATION (15–20 Minutes)

---

### Introduction (2 minutes)

"Good morning/afternoon. My project is titled **'Medical Resource Management System'**, developed as my final year project.

I have built a web-based application that helps hospitals, clinics, and medical stores manage their medical resources like tablets, syringes, gloves, masks, and other supplies efficiently.

The system is built using **HTML, CSS, JavaScript** for the frontend, **PHP** for backend logic, and **MySQL** as the database. I have used **XAMPP** as the local development environment."

---

### Problem Statement (2 minutes)

"In most hospitals and small clinics today, medical inventory is tracked manually using paper registers or basic Excel sheets. This leads to several serious problems:

1. **Stock wastage** — Expired medicines are not detected on time, causing financial loss
2. **Stock-outs** — Low stock is not noticed until items run out completely, affecting patient care
3. **Manual errors** — Human mistakes in recording quantities, prices, and dates
4. **No history** — No proper record of which items were given to which department or patient
5. **Time-consuming** — Staff spends hours manually checking stock levels

This is especially critical in medical settings where running out of essential supplies can be life-threatening."

---

### Solution (3 minutes)

"My Medical Resource Management System solves all these problems through 3 main modules:

**Module 1 — Inventory Management:**
Staff can add, edit, and delete medical resources with details like name, category, quantity, expiry date, price, and supplier. The system supports 8 different unit types and 8 categories.

**Module 2 — Stock & Expiry Monitoring:**
The system automatically checks all items every time the page loads. If any item has quantity below 10, it flags it as 'Low Stock'. If the expiry date has passed, it flags it as 'Expired'. These alerts appear as colored banners on the dashboard and highlighted rows in the inventory table — red for expired, yellow for low stock.

**Module 3 — Usage/Sales Module:**
When a medical item is issued to a ward, department, or patient, the staff records it in the system. The system uses a database transaction to simultaneously add a sale record AND reduce the stock count. This ensures data consistency — if any step fails, nothing is recorded.

The system also has a Dashboard with live statistics and a Reports page showing top issued items."

---

### Technical Explanation (3 minutes)

"Technically, the system works as a Single Page Application:

- The frontend is a single `index.html` file with 5 sections (Dashboard, Add Item, Inventory, Sales, Reports). JavaScript hides and shows sections without reloading the page.
- The backend has 3 PHP files handling different operations. All responses are in JSON format.
- JavaScript uses the `fetch()` API to communicate with PHP asynchronously.
- The database has 3 related tables with a foreign key relationship between `items` and `sales`.
- I have used database transactions in the sales module to ensure that stock reduction and sale recording either both happen, or neither happens.
- The UI is fully responsive using CSS Grid and Flexbox, so it works on mobile devices too."

---

### Advantages (2 minutes)

1. **Real-time monitoring** — Stock levels and expiry dates checked automatically
2. **Automated alerts** — No need to manually check — system warns instantly
3. **Accurate records** — Database transactions prevent partial updates
4. **Easy to use** — Clean, modern interface requires no technical knowledge
5. **Search & Filter** — Find any item in seconds by name, category, or supplier
6. **Audit trail** — Complete history of every item issued, to whom, and when
7. **Cost savings** — Prevents wastage from expired items and stock-outs
8. **Scalable** — Can be extended with more features like barcode scanning or purchase orders

---

### Real-Time Example (2 minutes)

"Consider this scenario at a government hospital:

The hospital has 500 units of Paracetamol 500mg. Without a system, a nurse checks stock manually every week. By the time she notices only 8 strips remain, it's a weekend and the supplier can't deliver until Monday. The ICU runs out of pain medication.

With my system:
- When stock drops below 10, a **yellow alert** appears immediately on the dashboard
- The store manager sees it the moment they log in
- The alert says: '1 item has low stock. Click to view.'
- They immediately place an order before stock runs out.

Similarly, if some masks expire in 2 months, the system flags them as 'Expiring Soon' 30 days in advance, allowing the hospital to use them up or return them to the supplier before they go to waste.

This is the real-world value of my system."

---

### Possible Viva Questions & Answers

**Q: Why did you use PHP instead of Node.js?**
A: PHP is simpler to set up with XAMPP, widely used in hospital management systems, and very suitable for beginners. It runs directly without any package installation.

**Q: What is a database transaction and why did you use it?**
A: A transaction groups multiple SQL operations so they either all succeed or all fail together. I used it in the sales module — I need to insert a sale record AND reduce stock at the same time. If one fails, the other should not happen. Without a transaction, stock could reduce but the sale record might not be created, causing inconsistency.

**Q: How does the low stock alert work?**
A: In `items.php`, after fetching all items, the PHP code checks: if `quantity < 10`, it adds a flag `is_low_stock = true`. The dashboard also runs `SELECT COUNT(*) FROM items WHERE quantity < 10` to show the count.

**Q: What is the purpose of the `updated_at` column?**
A: MySQL automatically updates this timestamp whenever a row is modified. I use it to sort items by most recently updated, so the latest changes appear at the top.

**Q: How is the password stored?**
A: Using PHP's `password_hash()` function which creates a bcrypt hash. During login, `password_verify()` compares the entered password with the hash securely.

**Q: Can this system be used on the internet?**
A: Currently it runs on localhost using XAMPP. To deploy it on the internet, I would upload it to a hosting server with PHP and MySQL support (like cPanel hosting), update the database credentials in `db.php`, and add HTTPS for security.

**Q: What are the limitations of your project?**
A: 
- Only one user role (admin) — no multi-user with different permissions
- No barcode scanning support
- No automated email alerts
- No purchase order management
- No data backup feature
These can be added in a future version.

**Q: What is responsive design?**
A: The UI adjusts automatically for different screen sizes. On mobile phones, the sidebar becomes a hidden drawer opened by a menu button. Tables scroll horizontally. CSS Grid changes from multi-column to single-column layout.

---

## 8. TECHNOLOGIES USED

| Technology | Purpose | Version |
|------------|---------|---------|
| HTML5      | Page structure and forms | 5 |
| CSS3       | Styling, animations, responsive layout | 3 |
| JavaScript | Frontend logic, fetch API, DOM manipulation | ES6+ |
| PHP        | Server-side logic, database operations | 7.4+ |
| MySQL      | Database storage | 5.7+ |
| XAMPP      | Local development server | Any |
| Google Fonts | Plus Jakarta Sans font | CDN |

---

## 9. FUTURE ENHANCEMENTS

1. **Role-based access** — Doctor, Pharmacist, Admin roles with different permissions
2. **Barcode scanning** — Use camera to scan medicine barcodes for quick entry
3. **Email/SMS alerts** — Auto-send low stock and expiry alerts to admin's phone
4. **Purchase orders** — Track orders placed with suppliers
5. **Reports with charts** — Visual graphs for stock trends using Chart.js
6. **PDF/Excel export** — Download inventory or sales reports
7. **Multi-branch support** — Manage inventory across multiple hospital branches
8. **Audit log** — Track who made what changes and when

---

*Project developed by [Your Name] — [Organization Name] — [Year]*
