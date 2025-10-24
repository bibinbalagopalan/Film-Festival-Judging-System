SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Users table (Admins and Judges)
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','judge') NOT NULL DEFAULT 'judge',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Films table
CREATE TABLE `films` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `directors` text NOT NULL,
  `duration` varchar(20) DEFAULT NULL,
  `synopsis` text,
  `watch_link` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Judge assignments table
CREATE TABLE `judge_assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judge_id` int(11) NOT NULL,
  `film_id` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`judge_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`film_id`) REFERENCES `films`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_assignment` (`judge_id`, `film_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Scores table (updated - comments are now optional)
CREATE TABLE `scores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judge_id` int(11) NOT NULL,
  `film_id` int(11) NOT NULL,
  `presentation_style` int(11) NOT NULL,
  `social_relevance` int(11) NOT NULL,
  `aesthetic_pleasure` int(11) NOT NULL,
  `technical_quality` int(11) NOT NULL,
  `general_considerations` int(11) NOT NULL,
  `total_score` int(11) NOT NULL,
  `comments` text DEFAULT NULL, -- Changed from NOT NULL to NULL (optional)
  `submitted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_edited_at` timestamp NULL DEFAULT NULL,
  `is_edited` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  FOREIGN KEY (`judge_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`film_id`) REFERENCES `films`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_scoring` (`judge_id`, `film_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Score history table (updated - comments are now optional)
CREATE TABLE `score_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `score_id` int(11) NOT NULL,
  `presentation_style` int(11) NOT NULL,
  `social_relevance` int(11) NOT NULL,
  `aesthetic_pleasure` int(11) NOT NULL,
  `technical_quality` int(11) NOT NULL,
  `general_considerations` int(11) NOT NULL,
  `total_score` int(11) NOT NULL,
  `comments` text DEFAULT NULL, -- Changed from NOT NULL to NULL (optional)
  `edited_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`score_id`) REFERENCES `scores`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin user (password: admin123)
INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES 
('Administrator', 'admin@filmfestival.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample judges
INSERT INTO `users` (`name`, `email`, `password`, `role`, `phone`) VALUES 
('John Judge', 'john@filmfestival.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'judge', '123-456-7890'),
('Sarah Smith', 'sarah@filmfestival.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'judge', '123-456-7891'),
('Mike Johnson', 'mike@filmfestival.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'judge', '123-456-7892');

-- Insert sample films
INSERT INTO `films` (`title`, `directors`, `duration`, `synopsis`, `watch_link`) VALUES 
('The Last Sunset', 'Jane Director', '01:45:00', 'A story about final moments and new beginnings.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'),
('Urban Dreams', 'Mike Filmmaker', '01:30:00', 'Life in the city through different perspectives.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'),
('Silent Echoes', 'Sarah Creator', '02:15:00', 'A journey through memory and time.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'),
('Coastal Memories', 'Director One', '01:20:00', 'Memories by the sea', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'),
('Mountain Echo', 'Director Two', '01:35:00', 'Stories from the mountains', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ');

-- Automatically assign ALL films to ALL judges
INSERT IGNORE INTO judge_assignments (judge_id, film_id)
SELECT u.id, f.id 
FROM users u 
CROSS JOIN films f 
WHERE u.role = 'judge' AND u.is_active = 1;

COMMIT;