# pecelLele Inventaris

pecelLele Inventaris tracks items, categories, suppliers, and stock for Kelompok pecelLele. The app runs on PHP with PDO, MySQL or MariaDB, Bootstrap 5, Bootstrap Icons, and vanilla JavaScript.

## Project structure

The repository uses the layout below. Run `tree /F /A` in PowerShell or `git ls-files --others --exclude-standard` to inspect the current files.

```text
FP-Pweb/
├── assets/
│   ├── css/
│   │   └── style.css             # CSS variables, layout, and responsive rules
│   └── js/
│       └── app.js                # Form validation, modal handlers, password toggle, and toasts
├── auth/
│   ├── login.php                 # Admin sign-in page
│   └── logout.php                # POST sign-out handler with CSRF verification
├── config/
│   └── db.php                    # Singleton PDO connection via get_db
├── database/
│   └── DoksliLeleSungut.sql      # Schema, foreign keys, and seed records
├── includes/
│   ├── auth.php                  # Session, admin guard, and CSRF helpers
│   ├── flash.php                 # One-time session flash helpers
│   ├── footer.php                # Shared footer, flash toast, and script tags
│   ├── header.php                # Shared head, sticky navigation bar, and sign-out form
│   └── helpers.php               # URL builder, Rupiah formatting, escaping, and badge helpers
├── pages/
│   ├── categories.php            # Category CRUD and search
│   ├── items.php                 # Item CRUD, search, and pagination
│   └── suppliers.php             # Supplier CRUD and search
├── .gitignore
├── GLOSSARY.md                   # Domain terms
├── index.php                     # Dashboard with summary counts and stock alerts
└── README.md
```

## Requirements

Install these components before you run the app.

- XAMPP or another local stack with PHP 8.0 or later, the `pdo_mysql` extension, and Apache.
- MySQL 5.7 or later, or MariaDB 10.4 or later.
- A web browser with internet access to load Bootstrap 5.3.3, Bootstrap Icons 1.11.3, and Google Fonts from their CDNs.

## Run the app

Follow these steps to run the app on XAMPP.

1. Copy this folder into `C:\xampp\htdocs\FP-Pweb`.
2. Open the XAMPP Control Panel.
3. Click **Start** next to **Apache** and **MySQL**.
4. Import `database/DoksliLeleSungut.sql` into MySQL.
	- In phpMyAdmin, open `http://localhost/phpmyadmin`, select the **Import** tab, choose `database/DoksliLeleSungut.sql`, and click **Import**.
	- In PowerShell, run this command instead:

	```powershell
	cmd /c "C:\xampp\mysql\bin\mysql.exe -u root < database\DoksliLeleSungut.sql"
	```

	The script creates the `DoksliLeleSungut` database with `admins`, `categories`, `suppliers`, and `items` tables and inserts seed records.
5. If your MySQL server uses a password or a non-default port, edit `config/db.php` or set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS`.
	By default, `config/db.php` connects to `127.0.0.1` on port `3306` with database `DoksliLeleSungut`, user `root`, and an empty password.
6. Open `http://localhost/FP-Pweb/` in your browser.
	The app redirects guests to `auth/login.php`.
7. Sign in with username `admin` and password `admin123`.

To run the app without Apache, start the built-in PHP server from the repository root and open `http://localhost:8000/`.

```powershell
C:\xampp\php\php.exe -S localhost:8000
```

## Application overview

Each section below describes the files and behavior of one area of the app.

### Authentication

Authentication lives in `auth/login.php`, `auth/logout.php`, and `includes/auth.php`.

- Passwords use `password_hash()` and `password_verify()`.
- Successful sign-in regenerates the session ID.
- Every POST form verifies a CSRF token.
- Protected pages redirect unauthenticated requests to `auth/login.php`.
- The sign-in form includes a password visibility toggle and inline validation errors.

### Dashboard

The dashboard lives in `index.php`.

- The hero card shows how many items have a stock of `5` or less.
- Four summary cards display totals for **Total Barang**, **Kategori**, **Supplier**, and **Total Stok**.
- The **Stok menipis** panel lists every item with `stock <= 5`. It marks `0` as **Habis** and `1` through `5` as **Menipis**.
- The **Barang per kategori** panel renders proportional bars for item counts in each category.

### Items

Item management lives in `pages/items.php`.

- You can create, edit, and delete items through Bootstrap modals.
- Mutations validate inputs on both the client and server, then redirect with a flash toast.
- Prices are whole Rupiah values stored as `DECIMAL(12,0)` and formatted as `Rp 12.500`.
- Search matches item name, category name, and supplier name across pages of 8 items.

### Categories

Category management lives in `pages/categories.php`.

- You can create, edit, search, and delete categories.
- Each card shows the category item count and total stock with a deterministic pastel chip derived from the category ID.
- Deletion stops with an error message when one or more items still reference the category.

### Suppliers

Supplier management lives in `pages/suppliers.php`.

- You can create, edit, search, and delete suppliers with optional phone and address fields.
- Each card lists the items linked to that supplier.
- Deleting a supplier sets `supplier_id` to `NULL` on linked items instead of deleting those items.

### Layout and accessibility

Shared styles and scripts live in `assets/css/style.css`, `assets/js/app.js`, `includes/header.php`, and `includes/footer.php`.

- Viewports below `992px` move the top navigation bar to a fixed bottom dock with `56px` touch targets.
- Item table rows stack into labeled cards below `992px` through `data-label` attributes.
- Interactive controls include a skip link, visible focus rings, ARIA live regions, inline field errors, and clickable error summaries.
