# Magellan Solutions Library Management System

A full-stack library circulation, catalog, and member self-service portal built with **Laravel 13**, **Inertia.js**, **Vue 3**, **Tailwind CSS 4**, and **XAMPP MySQL**.

## Tech Stack

- **Backend:** PHP 8.3+ / Laravel 13, DomPDF (`barryvdh/laravel-dompdf`)
- **Frontend:** Vue 3 (`<script setup>`), Inertia.js v3, Tailwind CSS 4, `qrcode`
- **Database:** MySQL (XAMPP / MariaDB) with pre-exported SQL dump in [database/library_management_system.sql](database/library_management_system.sql)
- **Code Style & Tests:** Laravel Pint, PHPUnit 12

## Core Features

### Admin & Librarian Desk
- **Executive Dashboard:** Live inventory stats, availability ring gauge, 6-month circulation bar chart, top borrowed books, most active borrowers, overdue alerts, and quick approvals.
- **Catalog & Categories:** Full CRUD for books with cover image upload, ISBN QR code generation/download, shelf locations, categories index/show views, and **Bulk CSV Book Import** (`/books/import-template`, `/books/import`).
- **Circulation & Approvals:** Borrow request confirmation/rejection with client notes, return request confirmation, loan extension approvals, **Waitlist Queue** (`/reservations`) with member notification, and monthly **Loan Calendar** (`/calendar`).
- **Fines, Receipts & Reports:** Overdue penalty calculation, fine Paid/Unpaid tracking with printable DomPDF receipts (`/borrowings/{id}/receipt`), printable/downloadable **PDF Reports** (`/reports/pdf`), and Excel-ready **CSV Exports** (`/reports/csv`).
- **System Settings & Audit Log:** Configurable currency (`₱` or `$`), daily fine rate, max active borrowings, loan duration, renewal limits, and library contact/hours (`/settings`), plus full **Activity / Audit Log** (`/activity-logs`).

### Client Self-Service Portal
- **Public Showcase & Catalog:** Unauthenticated catalog preview at `/explore`, plus authenticated catalog search, availability filter, interactive date calendar loan requests, and client borrow-request cancellation.
- **Reservations, Wishlist & Reviews:** Waitlist queue reservations when copies reach zero, wishlist bookmarking, and 1-5 star ratings & comments per book.
- **Loans, Fines, FAQs & Digital Pass:** Status-filtered borrowing tracking, return & renewal requests, fine status & PDF receipt downloads, searchable FAQs, Pastel Light Mode & Dark Mode toggle, password recovery (`/forgot-password`), **2-Step Email OTP login code** for clients (`/login/code`), and a **Digital Member Library Card** with QR code on `/profile`.

## Local Setup (XAMPP + Laravel)

1. Start **Apache** and **MySQL** in XAMPP Control Panel and ensure a database named `library_management_system` exists (or import `database/library_management_system.sql`).
2. Configure environment and install dependencies:
   ```sh
   composer install
   cp .env.example .env
   php artisan key:generate
   php artisan storage:link
   php artisan migrate --seed
   npm install
   npm run build
   ```
3. *(Optional for real email delivery)* Update `MAIL_*` in `.env` with Gmail SMTP and a Google App Password so client 6-digit login codes and password resets arrive in real inboxes:
   ```env
   MAIL_MAILER=smtp
   MAIL_SCHEME=null
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME="yourgmail@gmail.com"
   MAIL_PASSWORD="your-16-char-app-password"
   MAIL_FROM_ADDRESS="yourgmail@gmail.com"
   ```
4. Run the development server:
   ```sh
   php artisan serve
   ```
   Or with hot module reload:
   ```sh
   composer run dev
   ```

## Default Seeded Administrator

Running `php artisan db:seed` creates a default administrator account (update credentials in production):
- **Email:** `admin@library.local`
- **Password:** `password`

## Testing & Formatting

```sh
php artisan test
vendor/bin/pint --test
```
