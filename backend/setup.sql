CREATE TABLE IF NOT EXISTS concerns (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id VARCHAR(255) NOT NULL,
  title VARCHAR(255),
  description TEXT,
  category VARCHAR(100),
  attachments TEXT,
  update_notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);