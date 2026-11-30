USE tour_agency;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL,
    fio VARCHAR(150) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATE NOT NULL
);

INSERT IGNORE INTO users (login, password_hash, role, fio, created_at) VALUES
('admin', '$2y$12$KC.5dbw5uSSZ4k4enrPFb.dupUDOC6XOqmxkFgGjCv7J0qmECbedO', 'admin', 'Волков Сергей Николаевич', CURDATE()),
('manager', '$2y$12$jyal4pQ66eBBvaaL2ABa2.iQuHGk7UEqhPYqhLb8lh6XRZHWO1K/6', 'manager', 'Смирнова Анна Петровна', CURDATE()),
('accountant', '$2y$12$O8HEViy7GhDHj6nbuGQOS./Wh/hyfhHVJJzVBbReqmb0DeYYbUy6e', 'accountant', 'Козлов Дмитрий Игоревич', CURDATE());
