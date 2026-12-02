-- ============================================================
-- Simple Blog — database schema
-- Database: simple_blog
--
-- HOW TO USE (XAMPP):
--   1. Open phpMyAdmin (http://localhost/phpmyadmin)
--   2. Click "Import", choose this file, click "Go"
--   3. The database, table and sample data are created for you
--
-- TABLE:
--   posts — one row per blog post (title, author, category,
--   body, created / updated dates)
-- ============================================================

CREATE DATABASE IF NOT EXISTS simple_blog
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE simple_blog;

-- -------------------------
-- Table: posts
-- -------------------------
CREATE TABLE IF NOT EXISTS posts (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(120) NOT NULL UNIQUE,
  author     VARCHAR(50)  NOT NULL,
  category   ENUM('Web Development','Programming','Projects','Study Tips','Life')
             NOT NULL DEFAULT 'Life',
  body       TEXT         NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
             ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- SAMPLE DATA — 6 posts across all 5 categories
-- ============================================================

INSERT INTO posts (title, author, category, body, created_at) VALUES
('How I Built My First Portfolio Website', 'Mirza Zubair', 'Web Development', 'When I started my BSCS degree, I had no online presence at all — no portfolio, no GitHub profile, nothing a client or employer could look at. So I decided to build a simple portfolio website with plain HTML, CSS and Bootstrap.

The first version was just one page: my name, a short introduction, my skills, and a few projects. Nothing fancy. But putting it online on GitHub Pages changed everything — for the first time I had a link I could actually share with people.

The biggest lesson was this: your first portfolio does not have to be perfect. It just has to exist. You can improve the design later, add better projects later, and rewrite the text later. What matters is having something real to show.

Today that same portfolio has fourteen projects, a services section for freelance clients, and my photo in the hero section. It started as one small page. Start small, publish it, and keep improving it — that is the whole secret.', '2026-11-20 10:15:00'),

('React vs PHP: What I Learned in My 5th Semester', 'Mirza Zubair', 'Programming', 'In my 5th semester I worked with two very different tools at the same time: React on the frontend and PHP on the backend. At first I kept mixing them up in my head, so here is the simple difference I finally understood.

React runs in the browser. It is for what the user sees and touches — buttons, forms, lists that update without reloading the page. When you click a button in my expense tracker and the total changes instantly, that is React doing its job.

PHP runs on the server. It is for what happens behind the scenes — saving a form to the database, checking a password, reading rows from MySQL. When you submit a student record and it is stored in the database, that is PHP doing its job.

Neither one is better. A real website needs both: React (or plain JavaScript) for the experience, and PHP with MySQL for the data. Learning them together was confusing at first, but now I can build a complete full-stack project on my own — and that is a skill worth having.', '2026-11-24 18:40:00'),

('Building a Blood Donation System for Our Exhibition', 'Mirza Zubair', 'Projects', 'Our university exhibition needed a real project, and I chose something that actually matters: a blood donation management system. The idea is simple — connect people who need blood with donors in their city.

The system has three parts. Donors can register with their blood group and city. Anyone who needs blood can search donors by blood group and city, or submit a blood request. An admin dashboard shows the total donors, pending requests, and lets the admin mark a request as fulfilled.

The hardest part was not the code — it was the design. My first version looked like a typical AI-generated page, so I rebuilt it on a real charity template with real photos, proper colours, and a dark mode. The difference was night and day.

It also taught me real security: prepared statements so nobody can inject SQL, password hashing for logins, and validation on every form. A project that handles real people''s data has to be built properly, not just quickly.', '2026-11-25 14:05:00'),

('5 Study Tips That Got Me Through Exam Season', 'Mirza Zubair', 'Study Tips', 'Exam season in BSCS means six papers in two weeks, and the only way I survived it was a simple system. Here are the five tips that actually worked for me.

First, study from your own slides and notebook, not from random YouTube videos. The paper is set from what your teacher taught, so your own material is the closest thing to the paper itself.

Second, write practice questions for every topic. Reading a topic once is not enough — you only find out what you do not know when you try to answer a question about it.

Third, teach the topic to someone else. If you can explain a concept in simple words to a classmate, you actually understand it. If you cannot, you need to study it again.

Fourth, make short notes you can revise the night before the paper. Long notes are useless when you have three hours left.

Fifth, sleep before the paper. An all-nighter costs you more marks than it saves. A fresh mind remembers; a tired mind guesses.', '2026-11-05 09:30:00'),

('Why I Started Learning Python (and What I Built First)', 'Mirza Zubair', 'Programming', 'I already knew HTML, CSS, JavaScript and PHP, so why learn Python? Because almost every job post I read mentioned it — and because I wanted to write small tools that run in the terminal, not just websites.

Python surprised me. There is no semicolon, no curly braces, and a program that takes thirty lines in other languages takes ten lines in Python. The first thing I built was a GPA calculator for the terminal: type your marks, get your GPA and grade instantly, using the same grading scale as my web GPA calculator.

Then I built a password generator and a quiz game. Each one took less than an hour, and each one taught me something new — loops, functions, random numbers, reading and writing files.

My advice to any student: do not learn a language just to add it to your CV. Learn it by building something you will actually use. A small tool you built yourself teaches you more than ten tutorial videos.', '2026-11-28 20:12:00'),

('My First Steps Into Freelancing', 'Mirza Zubair', 'Life', 'Freelancing sounded impossible to me a year ago. Who would pay a student with no degree and no work experience? But I realised every freelancer starts with zero clients — the difference is that some of them start anyway.

My first step was not Fiverr or Upwork. It was my portfolio. Before any client takes you seriously, they want to see real work: live websites, clean code on GitHub, and projects that solve real problems. So I built one project every single day and put them all online.

My second step was learning to explain my work in simple words. A client does not care what React or MySQL is — they care that their website loads fast, looks good on a phone, and brings them customers. So I wrote my portfolio the way I would explain it to a shopkeeper, not to a teacher.

I have not landed my first paid client yet, and I am honest about that. But the portfolio is ready, the skills are real, and the work is public. The next step is simply to keep showing up — one project, one client message, one day at a time.', '2026-12-01 21:45:00');
