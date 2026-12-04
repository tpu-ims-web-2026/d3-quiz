-- D3 Quiz Maker (Mark It) - Database Schema & Sample Data
-- Import directly into your selected database in phpMyAdmin (no CREATE DATABASE / USE).

SET NAMES utf8mb4;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('member', 'admin') NOT NULL DEFAULT 'member',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quizzes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(300) NOT NULL DEFAULT '',
  cover_image VARCHAR(255) DEFAULT NULL,
  created_by INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT NOT NULL,
  question_text VARCHAR(300) NOT NULL,
  option_a VARCHAR(150) NOT NULL,
  option_b VARCHAR(150) NOT NULL,
  option_c VARCHAR(150) NOT NULL,
  option_d VARCHAR(150) NOT NULL,
  correct_option ENUM('a', 'b', 'c', 'd') NOT NULL,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  quiz_id INT NOT NULL,
  score INT NOT NULL,
  total INT NOT NULL,
  taken_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Signature feature: a member can take each quiz only once
  UNIQUE KEY one_attempt_per_quiz (user_id, quiz_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample users:
-- admin@example.com  / Admin12345
-- member@example.com / Member12345
-- elif@example.com   / Elif12345
INSERT INTO users (id, name, email, password_hash, role) VALUES
(1, 'Site Admin', 'admin@example.com', '$2y$10$mQmR5U0VbOAWdJyydAdC6.flLmG/jNowu/4Q2ldIRc0jZ.4bMT6vi', 'admin'),
(2, 'Demo Member', 'member@example.com', '$2y$10$CtrePRyN0Z44WUXy6Y.wqOgf81Q5PzEQ4SizbZVXZAJzUe1aajRzu', 'member'),
(3, 'Elif Meral', 'elif@example.com', '$2y$10$hkltrB3hhm3iKIJDn4yADuJvIvs766FsSDZ83fcIqjyvLrFpbjqDK', 'member');

-- Sample quizzes
INSERT INTO quizzes (id, title, description, cover_image, created_by) VALUES
(1, 'HTML5 & CSS3 Essentials', 'Test your knowledge of semantic HTML tags, Flexbox, and responsive media queries.', NULL, 1),
(2, 'PHP & PDO Security', 'Covers POST forms, server-side validation, prepared statements, and XSS prevention.', NULL, 1),
(3, 'JavaScript DOM Basics', 'Core DOM manipulation, form validation, and event handling questions.', NULL, 1);

-- Sample questions
INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES
(1, 'Which HTML5 element represents the dominant content of the document body?', '<section>', '<main>', '<article>', '<header>', 'b'),
(1, 'Which CSS property makes a container use Flexbox layout?', 'display: grid;', 'position: flex;', 'display: flex;', 'layout: flex;', 'c'),
(1, 'What is the purpose of a CSS @media query?', 'Connect to MySQL', 'Apply styles based on screen size or device features', 'Load external fonts', 'Run JavaScript code', 'b'),
(1, 'Which tag is used to link an external CSS stylesheet in HTML?', '<style src="style.css">', '<css href="style.css">', '<link rel="stylesheet" href="css/style.css">', '<script src="style.css">', 'c'),

(2, 'Which function safely escapes user input before printing it in HTML?', 'md5()', 'htmlspecialchars()', 'strip_tags()', 'json_encode()', 'b'),
(2, 'Why should PDO prepared statements be used for SQL queries?', 'They prevent SQL injection attacks', 'They automatically style HTML tables', 'They replace CSS files', 'They send emails faster', 'a'),
(2, 'Which PHP function verifies a plain password against a stored hash?', 'password_check()', 'hash_equals()', 'password_verify()', 'crypt_verify()', 'c'),
(2, 'Which superglobal holds uploaded file information in PHP?', '$_POST', '$_GET', '$_SESSION', '$_FILES', 'd'),

(3, 'Which DOM method selects the first element matching a CSS selector?', 'document.querySelector()', 'document.getElementsByClass()', 'document.selectAll()', 'window.findElement()', 'a'),
(3, 'Which event fires whenever the user types into an input field?', 'submit', 'input', 'load', 'resize', 'b'),
(3, 'What does event.preventDefault() do inside a form submit listener?', 'Clears all local storage', 'Refreshes the browser immediately', 'Stops the browser from submitting the form', 'Deletes the form from the page', 'c'),
(3, 'Which API reads a selected local image file for client-side preview?', 'FileReader', 'WebSocket', 'HistoryAPI', 'Clipboard', 'a');

-- Sample attempt (member@example.com already took quiz 1; quizzes 2 and 3 remain available)
INSERT INTO attempts (user_id, quiz_id, score, total) VALUES
(2, 1, 3, 4),
(3, 1, 4, 4),
(3, 2, 3, 4);
