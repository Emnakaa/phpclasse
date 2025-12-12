-- Schema avec authentification
-- Important: Supprimer les anciennes tables d'abord pour éviter les conflits

-- Suppression dans le bon ordre (enfants avant parents)
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS rides;
DROP TABLE IF EXISTS users;

-- 1. Table users d'abord (sans dépendances)
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Table rides ensuite (avec foreign key vers users)
CREATE TABLE rides (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  origin VARCHAR(100) NOT NULL,
  destination VARCHAR(100) NOT NULL,
  ride_date DATE NOT NULL,
  ride_time TIME NOT NULL,
  seats_available INT NOT NULL CHECK (seats_available >= 0),
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  poster_session_id VARCHAR(64) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user_id (user_id),
  CONSTRAINT fk_ride_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des réservations (historique minimal)
CREATE TABLE reservations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ride_id INT UNSIGNED NOT NULL,
  qty INT NOT NULL,
  session_id VARCHAR(64) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ride_id (ride_id),
  CONSTRAINT fk_res_ride FOREIGN KEY (ride_id) REFERENCES rides(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Index supplémentaires pour performances
CREATE INDEX idx_rides_date ON rides(ride_date, ride_time);
CREATE INDEX idx_rides_od ON rides(origin, destination);
CREATE INDEX idx_rides_poster ON rides(poster_session_id);

