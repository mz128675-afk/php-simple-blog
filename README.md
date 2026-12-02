# Simple Blog — Project #16

A simple blog built with **HTML, CSS, Bootstrap, PHP and MySQL**. Write posts, read them,
edit or delete them — all posts are stored in a MySQL database. A static demo (same design,
same sample posts) is included for GitHub Pages, which cannot run PHP.

## Features

- **Write posts** — title, author, category and content, in a modal form
- **Read posts** — a full reading page per post (word count + reading time, related posts)
- **Edit & delete posts** — edit from the list or from the reading page, delete with confirmation
- **Search** — by title, content or author (LIKE wildcards escaped, so `%` searches for a real `%`)
- **Category filter** — Web Development, Programming, Projects, Study Tips, Life
- **Sort** — newest first, oldest first, or title A–Z (all in the address bar, so a search can be bookmarked)
- **Stats cards** — total posts, categories in use, total words written, latest post
- **Validation on every save** — title 5–120 chars, author 3–50 chars, a real category,
  content 20–10,000 chars, no duplicate titles; failed saves re-open the form with the
  errors highlighted and the typed values kept
- **Security** — PDO prepared statements (SQL-injection safe), CSRF tokens on all forms,
  all output escaped (no stored XSS), generic error messages to the browser

## Tech used

HTML · CSS · Bootstrap 5 · PHP (plain, no framework) · MySQL (PDO)

## How to run (XAMPP)

1. Copy this folder to `C:\xampp\htdocs\simple-blog`
2. Start **Apache** and **MySQL** in the XAMPP Control Panel
3. Open phpMyAdmin (http://localhost/phpmyadmin) → **Import** → choose
   `database/schema.sql` → **Go**. This creates the `simple_blog` database,
   the `posts` table and 6 sample posts.
4. Open http://localhost/simple-blog — the blog loads with the sample posts.

## Files

| File | What it does |
| --- | --- |
| `index.php` | Post list: stats, search, category filter, sort, add/edit/delete modals |
| `view.php` | Read one post in full, with related posts from the same category |
| `add.php` | Saves a new post (POST only, CSRF + validation) |
| `edit.php` | Saves changes to a post (POST only, CSRF + validation) |
| `delete.php` | Deletes a post (POST only, CSRF) |
| `includes/config.php` | Database connection (PDO), helpers, CSRF, validation |
| `assets/css/style.css` | Custom styles on top of Bootstrap |
| `assets/js/app.js` | Modal handling + live character/word counter |
| `database/schema.sql` | Database, table + 6 sample posts |
| `demo/index.html` | Static demo for GitHub Pages (same design + sample posts, CRUD via localStorage) |

## Sample posts

6 posts across all 5 categories, written by Mirza Zubair — including "How I Built My
First Portfolio Website", "React vs PHP: What I Learned in My 5th Semester" and
"Building a Blood Donation System for Our Exhibition".

## Demo (GitHub Pages)

GitHub Pages cannot run PHP or MySQL, so the live demo is the static version in
`demo/` — same design, same sample posts, and you can add/edit/delete posts there too
(saved in your browser with localStorage). The full system with the database runs on
XAMPP locally — see "How to run" above.

## Project #16 in the GitHub portfolio

Built 2026-12-02 as part of the daily portfolio project series (one project every day,
using only the languages Mirza already knows). Upload to GitHub awaits Mirza's approval.
