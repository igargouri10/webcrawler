
-- Database Schema for Focused Web Search Engine

-- Table to store unique keywords found in page titles
CREATE TABLE IF NOT EXISTS keywords (
    kwID INT AUTO_INCREMENT PRIMARY KEY,
    keyword VARCHAR(255) NOT NULL, -- Increased size for longer words/phrases
    UNIQUE KEY (keyword)           -- Ensure keywords are unique
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table to store crawled URL information
CREATE TABLE IF NOT EXISTS url_title (
    urlID INT AUTO_INCREMENT PRIMARY KEY, -- This is the crucial part
    url VARCHAR(2048) NOT NULL,
    title VARCHAR(512),
    meta_keywords TEXT,
    meta_description TEXT,
    last_crawled TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY (url(767))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Inverted Index: Maps keywords to URLs (many-to-many)
CREATE TABLE IF NOT EXISTS www_index (
    kwID INT NOT NULL,
    urlID INT NOT NULL,
    PRIMARY KEY (kwID, urlID),
    FOREIGN KEY (kwID) REFERENCES keywords(kwID) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (urlID) REFERENCES url_title(urlID) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Optional: Table for stopwords (if you want to manage them in DB)
-- CREATE TABLE IF NOT EXISTS stopwords (
--   word VARCHAR(64) PRIMARY KEY
-- ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- -- Populate with common stopwords
-- -- INSERT INTO stopwords (word) VALUES ('a'), ('an'), ('the'), ...;
