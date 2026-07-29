-- Database initialization script
CREATE DATABASE IF NOT EXISTS thermosentry;
USE thermosentry;

-- Grant permissions
GRANT ALL PRIVILEGES ON thermosentry.* TO 'thermosentry'@'%';
FLUSH PRIVILEGES;