# pecelLele

> A simple web app to manage inventory items, stock, categories, and suppliers.

---

## Contributors <a name="contributors"></a>

 <div align="center" id="contributor">
   <strong>
     <h3> Kelompok 12: pecelLele </h3>
     <table align="center">
       <tr align="center">
         <td>NRP</td>
         <td>Name</td>
         <td>GitHub</td>
       </tr>
       <tr align="center">
         <td>5025251084</td>
         <td>Radhit Akriandra</td>
         <td align="center" >
           <div style="margin-right: 20px;">
           <a href="https://github.com/dhitshine" ><img src="https://github.com/dhitshine.png" width="48px;" alt=""/> 
             <br/> <sub><b> @dhitshine </b></sub></a><br/>
           </div>
         </td>
       </tr>
       <tr align="center">
         <td>5025251204</td>
         <td>Althof Rahmatullah</td>
         <td align="center" >
           <div style="margin-right: 20px;">
           <a href="https://github.com/Linney1" ><img src="https://github.com/Linney1.png" width="48px;" alt=""/> 
             <br/> <sub><b> @Linney1 </b></sub></a><br/>
           </div>
         </td>
       </tr>
     </table>
   </strong>
 </div>
<br>

---

## About

pecelLele is an inventory management app created as a Final Project for the Web Programming Course (EF234301).

The app lets an admin record items, categories, and suppliers, then check stock totals and low-stock alerts on a dashboard. It uses PHP 8, MySQL, and plain HTML, CSS, and JavaScript, with no framework or build step.

## Project structure

```text
├── assets/
│   ├── css/
│   │   └── style.css             # CSS variables, layout, and responsive rules
│   └── js/
│       └── app.js                # Form validation, modal handlers, password toggle, and toasts
├── auth/
│   ├── login.php                 # Admin sign-in page
│   └── logout.php                # POST sign-out handler with CSRF check
├── config/
│   └── db.php                    # PDO connection with environment overrides
├── database/
│   └── DoksliLeleSungut.sql      # Schema, foreign keys, and seed records
├── includes/
│   ├── auth.php                  # Session, admin guard, and CSRF helpers
│   ├── flash.php                 # One-time session flash helpers
│   ├── footer.php                # Shared footer, flash toast, and scripts
│   ├── header.php                # Shared head, navigation bar, and sign-out form
│   └── helpers.php               # URL builder, Rupiah formatting, escaping, and badge helpers
├── pages/
│   ├── categories.php            # Category CRUD and search
│   ├── items.php                 # Item CRUD, search, and pagination
│   └── suppliers.php             # Supplier CRUD and search
├── .gitignore
├── index.php                     # Dashboard with summary counts and stock alerts
└── README.md
```

## Requirements

- PHP 8.0 or later with the `pdo_mysql` extension.
- MySQL 5.7 or later, or MariaDB 10.4 or later.
- A web server with PHP support, such as Apache from XAMPP.
- A browser with internet access. Bootstrap 5.3.3, Bootstrap Icons 1.11.3, and Google Fonts load from CDNs.

The app has no Composer or npm dependencies.

## Run the app

1. Start MySQL and Apache, or start `php -S` for local development.
2. Import `database/DoksliLeleSungut.sql`. The script creates the `DoksliLeleSungut` database, drops and recreates its tables, and inserts seed data.
3. Open `auth/login.php` in the browser.
4. Sign in with username `admin` and password `admin123`.

### On Windows

1. Install XAMPP and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy the project folder into `C:\xampp\htdocs\`.
3. Open `http://localhost/phpmyadmin`, select **Import**, choose `database/DoksliLeleSungut.sql`, and click **Go**.
4. Open `http://localhost/<folder-name>/auth/login.php`, where `<folder-name>` is the copied folder name.

### On Linux

1. Start MySQL with `sudo systemctl start mysql` or `sudo systemctl start mariadb`.
2. Import the schema with `mysql -u root < database/DoksliLeleSungut.sql`.
3. Run `php -S localhost:8000` from the project root.
4. Open `http://localhost:8000/auth/login.php`.

### Database connection

`config/db.php` defaults to host `127.0.0.1`, port `3306`, database `DoksliLeleSungut`, user `root`, and an empty password. To override a default, set the matching environment variable before Apache or PHP starts: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, or `DB_PASS`.

## Application overview

The app is server-rendered PHP. Every page is a separate entry point that loads shared includes, runs its query or POST handler, and renders HTML. The UI is in Indonesian.

### Authentication

![](images/image_1.png)

### Home Page

![](images/image.png)

### Item

![](images/image_8.png)

### Categories

![](images/image_6.png)

### Supplier

![](images/image_8.png)

### Create

![](images/image_2.png)

### Read

![](images/image_5.png)

### Update

![](images/image_3.png)

### Delete

![](images/image_4.png)

## Architecture

The project has no framework, router, or build step. Apache or `php -S` serves the PHP files directly.

```mermaid
flowchart TD
    Browser["Browser"]
    Assets["assets/css/style.css<br/>assets/js/app.js"]
    Pages["Page entry points<br/>index.php, pages/*.php, auth/*.php"]
    Shared["Shared includes<br/>auth.php, flash.php, header.php, footer.php, helpers.php"]
    DB["config/db.php<br/>get_db() PDO"]
    MySQL[("MySQL<br/>DoksliLeleSungut")]

    Browser -->|"GET or POST request"| Pages
    Browser -->|"loads styles and scripts"| Assets
    Pages -->|"require helpers, guards, and layout"| Shared
    Pages -->|"prepare and run queries"| DB
    DB -->|"prepared statements"| MySQL
    MySQL -->|"result rows"| DB
    DB -->|"PDO result"| Pages
    Pages -->|"HTML response"| Browser
```

- `config/db.php` returns one PDO connection per request from `get_db`. It reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` from the environment and falls back to local defaults.
- `includes/auth.php` starts the session, checks login state, and provides CSRF helpers. `includes/flash.php` stores and reads one-time messages in the session. `includes/helpers.php` holds escaping, URL, and formatting helpers. `includes/header.php` and `includes/footer.php` render the shared layout.
- `pages/` and `index.php` contain the page logic and markup. Each file handles its own GET and POST requests.
- `database/DoksliLeleSungut.sql` defines the four tables (`admins`, `categories`, `suppliers`, `items`), their keys and foreign keys, and the seed data.
- `assets/css/style.css` and `assets/js/app.js` contain the styles and client-side behavior. The JS adds form validation feedback, modal prefill, password toggling, search clearing, and toast auto-hide. The server-side checks still run without JavaScript.

All database access uses prepared statements. Output passes through `e()` for HTML escaping. `app_url()` builds links that work at the web root and in a subdirectory.
