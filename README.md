# 📰 PHP News Blog

A small news site in plain PHP and MySQL. Visitors sign up and read the news feed; an admin adds, edits and deletes news from a separate panel. No framework, no Composer packages: one `Database` class with prepared statements, PHP sessions and Bootstrap 5 from a CDN.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-utf8mb4-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green)

## 📑 Table of Contents

- [Features](#-features)
- [Screenshots](#-screenshots)
- [Getting Started](#-getting-started)
- [Configuration](#-configuration)
- [How It Works](#-how-it-works)
- [Project Structure](#-project-structure)
- [Tech Stack](#-tech-stack)
- [Contributing](#-contributing)
- [License](#-license)
- [Connect with Me](#-connect-with-me)

## ✨ Features

- 📝 **Sign up** — full name, username (3–50 characters: `a-z`, `0-9`, `.`, `_`), password (at least 6 characters) and confirmation; a taken username gets a clear message.
- 🔐 **Login** — `password_hash()` / `password_verify()`, a fresh session id after sign-in, the same message for an unknown user and a wrong password.
- 🧭 **Role-based pages** — users land on the news feed (`/`), admins on the panel (`/admin/`); each page checks the role and sends everyone else to the login page.
- 📋 **News feed** — cards with title, text (line breaks kept) and date, newest first.
- ➕ **Add news** — title (up to 255 characters) and content, saved over `fetch()` with a SweetAlert2 result.
- ✏️ **Edit news** — the form is pre-filled; saving without changes is reported as a success too.
- 🗑️ **Delete news** — a SweetAlert2 "Are you sure?" dialog, then the card disappears without a reload.
- 🚪 **Logout** — with a confirmation dialog on the list pages.
- 🛡️ **Security basics** — prepared statements everywhere, `htmlspecialchars()` on all output, a CSRF token on every form and on delete, delete is POST-only and answers 403 to non-admins, database errors go to the PHP error log instead of the page.
- 👑 **No default admin password** — the admin account is created from the command line (`bin/create-admin.php`).
- 📱 **Responsive** — Bootstrap grid: two columns on desktop, one on phones, collapsible navbar.

## 📸 Screenshots

### 🖥️ Desktop

| Login | Wrong password |
| :---: | :---: |
| ![Login](./screenshots/desktop-login.webp) | ![Login error](./screenshots/desktop-login-error.webp) |
| **Sign up** | **News feed (user)** |
| ![Sign up](./screenshots/desktop-signup.webp) | ![News feed](./screenshots/desktop-news-feed.webp) |
| **Admin panel** | **Delete confirmation** |
| ![Admin panel](./screenshots/desktop-admin-panel.webp) | ![Delete confirmation](./screenshots/desktop-delete-confirm.webp) |
| **Add news** | **Edit news** |
| ![Add news](./screenshots/desktop-add-news.webp) | ![Edit news](./screenshots/desktop-edit-news.webp) |

### 📱 Mobile

| Login | News feed | Admin panel | Admin menu |
| :---: | :---: | :---: | :---: |
| <img src="./screenshots/mobile-login.webp" alt="Mobile login" width="190"> | <img src="./screenshots/mobile-news-feed.webp" alt="Mobile news feed" width="190"> | <img src="./screenshots/mobile-admin-panel.webp" alt="Mobile admin panel" width="190"> | <img src="./screenshots/mobile-admin-menu.webp" alt="Mobile admin menu" width="190"> |

## 🚀 Getting Started

You need PHP 8.0+ with the `mysqli` extension and MySQL 8 (or MariaDB). Bootstrap, Bootstrap Icons, Font Awesome and SweetAlert2 load from CDNs, so the browser needs internet access.

```bash
git clone https://github.com/Iqbolshoh/php-news-blog.git
cd php-news-blog

# 1. Create the database, tables and one sample news item
mysql -u root -p < database.sql

# 2. Create the admin account (prints a random password if ADMIN_PASSWORD is not set)
php bin/create-admin.php admin "Your Name"

# 3. Start the built-in server
php -S 127.0.0.1:8000
```

Open <http://127.0.0.1:8000/login/>. Log in with the admin account to manage news, or use **Sign Up** to create a regular reader account.

With XAMPP, MAMP or any Apache/Nginx + PHP host, copy the folder into the web root and import `database.sql` with phpMyAdmin instead of step 1.

## ⚙️ Configuration

`config.php` reads the connection settings from environment variables. The defaults match a local XAMPP setup:

| Variable | Default |
| --- | --- |
| `DB_HOST` | `localhost` |
| `DB_USERNAME` | `root` |
| `DB_PASSWORD` | *(empty)* |
| `DB_NAME` | `news_db` |

```bash
DB_USERNAME=news DB_PASSWORD=secret php -S 127.0.0.1:8000
```

`bin/create-admin.php <username> ["Full Name"]` creates an admin, or resets the password and role of an existing user with that username. Set `ADMIN_PASSWORD` to choose the password; otherwise a random one is generated and printed once. The script only runs from the command line (it returns 404 over the web).

## 🔍 How It Works

| Page | Who | What it does |
| --- | --- | --- |
| `login/` | guests | login form; signed-in users are redirected by role |
| `signup/` | guests | creates a `user` account and signs it in |
| `/` (`index.php`) | `user` | news feed, newest first |
| `admin/` | `admin` | news cards with Edit / Delete and an "Add News" button |
| `admin/add.php` | `admin` | GET shows the form, POST (fetch) returns JSON |
| `admin/edit.php?id=` | `admin` | GET shows the pre-filled form, POST (fetch) returns JSON; unknown id → 404 |
| `admin/delete.php` | `admin` | POST `id` + `csrf_token`, returns JSON |
| `logout/` | anyone | destroys the session and goes to the login page |

The database has two tables: `users` (`name`, unique `username`, password hash, `role` = `admin` or `user`) and `news` (`title`, `content`, `user_id` → `users.id` with `ON DELETE CASCADE`, timestamps).

## 🗂 Project Structure

```text
php-news-blog/
├── index.php            # News feed for readers
├── config.php           # DB settings (env), Database class, CSRF and sign-in helpers
├── database.sql         # news_db schema + one sample news item
├── bin/
│   └── create-admin.php # CLI: create or reset an admin account
├── login/index.php      # Login form
├── signup/index.php     # Sign-up form
├── logout/index.php     # Ends the session
├── admin/
│   ├── index.php        # Admin news list
│   ├── add.php          # Add news
│   ├── edit.php         # Edit news
│   └── delete.php       # Delete news (JSON)
├── screenshots/         # Images used in this README
└── LICENSE
```

## 🛠 Tech Stack

- 🐘 **PHP 8** — sessions, `mysqli` prepared statements, `password_hash()`
- 🗄️ **MySQL** — `utf8mb4` database with a foreign key from news to users
- 🅱️ **Bootstrap 5.3** + **Bootstrap Icons** — layout, cards, navbar
- 🔣 **Font Awesome 6.5** — the show/hide password eye
- 🔔 **SweetAlert2** — result, delete and logout dialogs

## 🤝 Contributing

Ideas that would fit well:

- 🖼️ a cover image for each news item;
- 🔎 search and pagination on the feed;
- 👥 a public feed that works without an account;
- 🧑‍💼 a user list for the admin.

1. Fork the repository.
2. Create a branch: `git checkout -b feature/my-idea`.
3. Commit your changes: `git commit -m "Add my idea"`.
4. Push the branch and open a pull request.

## 📄 License

This project is available under the [MIT License](./LICENSE).

## 📬 Connect with Me

💬 I love meeting new people and talking about tech, business and creative ideas. You can reach me on any of these platforms:

<div align="center">

[![Website](https://img.shields.io/badge/Website-4285F4?style=for-the-badge&logo=googlechrome&logoColor=white)](https://iqbolshoh.uz)
[![Gmail](https://img.shields.io/badge/Gmail-EA4335?style=for-the-badge&logo=gmail&logoColor=white)](mailto:iilhomjonov777@gmail.com)
[![GitHub](https://img.shields.io/badge/GitHub-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/iqbolshoh)
[![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white)](https://linkedin.com/in/iqbolshoh)
[![Telegram](https://img.shields.io/badge/Telegram-26A5E4?style=for-the-badge&logo=telegram&logoColor=white)](https://t.me/+998997799333)
[![WhatsApp](https://img.shields.io/badge/WhatsApp-25D366?style=for-the-badge&logo=whatsapp&logoColor=white)](https://wa.me/998997799333)
[![Instagram](https://img.shields.io/badge/Instagram-E4405F?style=for-the-badge&logo=instagram&logoColor=white)](https://instagram.com/iqbolshoh.dev)
[![X](https://img.shields.io/badge/X-000000?style=for-the-badge&logo=x&logoColor=white)](https://x.com/iqbolshoh_dev)
[![YouTube](https://img.shields.io/badge/YouTube-FF0000?style=for-the-badge&logo=youtube&logoColor=white)](https://www.youtube.com/@iqbolshoh_dev)

</div>
