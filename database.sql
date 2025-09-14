USE facechain_db;

-- Voters table
CREATE TABLE voters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    national_id VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    facial_data TEXT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    has_voted BOOLEAN DEFAULT FALSE
);

-- Candidates table
CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    party VARCHAR(100),
    position VARCHAR(100) NOT NULL
);

-- Votes table with hash chain implementation
CREATE TABLE votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id INT NOT NULL,
    candidate_id INT NOT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    vote_hash VARCHAR(255) NOT NULL,
    previous_hash VARCHAR(255) NOT NULL,
    FOREIGN KEY (voter_id) REFERENCES voters(id),
    FOREIGN KEY (candidate_id) REFERENCES candidates(id)
);

-- System metadata for hash chain
CREATE TABLE system_metadata (
    id INT AUTO_INCREMENT PRIMARY KEY,
    last_hash VARCHAR(255) NOT NULL DEFAULT '0'
);

-- Insert initial metadata
INSERT INTO system_metadata (last_hash) VALUES ('0');

-- Insert sample candidates
INSERT INTO candidates (name, party, position) VALUES 
('John Smith', 'Democrat', 'President'),
('Jane Doe', 'Republican', 'President'),
('Robert Johnson', 'Independent', 'President');