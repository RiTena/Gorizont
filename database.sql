CREATE DATABASE IF NOT EXISTS tour_agency CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tour_agency;

CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fio VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL
);

CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fio VARCHAR(150) NOT NULL,
    role VARCHAR(50) NOT NULL
);

CREATE TABLE tours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    country VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    seats INT NOT NULL DEFAULT 0
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    tour_id INT NOT NULL,
    employee_id INT NULL,
    created_at DATE NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Новая',
    total_sum DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (tour_id) REFERENCES tours(id),
    FOREIGN KEY (employee_id) REFERENCES employees(id)
);

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    paid_at DATE NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

CREATE TABLE contracts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    contract_number VARCHAR(50) NOT NULL,
    signed_at DATE NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

INSERT INTO employees (fio, role) VALUES
('Смирнова Анна Петровна', 'Менеджер'),
('Козлов Дмитрий Игоревич', 'Бухгалтер'),
('Волков Сергей Николаевич', 'Администратор');

INSERT INTO clients (fio, phone) VALUES
('Иванов Иван Сергеевич', '+7 (917) 412-34-56'),
('Петрова Елена Викторовна', '+7 (927) 523-45-67'),
('Сидоров Алексей Павлович', '+7 (905) 634-56-78'),
('Морозова Ольга Дмитриевна', '+7 (987) 745-67-89'),
('Кузнецов Артём Олегович', '+7 (919) 856-78-90');

INSERT INTO tours (title, country, price, seats) VALUES
('Пляжный отдых', 'Турция', 65000.00, 4),
('Экскурсионный тур', 'Италия', 98000.00, 2),
('Горнолыжный тур', 'Россия', 54000.00, 0),
('Морской круиз', 'Греция', 112000.00, 6),
('Сафари и отдых', 'ОАЭ', 87000.00, 3);

INSERT INTO orders (client_id, tour_id, employee_id, created_at, status, total_sum) VALUES
(1, 1, 1, '2026-10-12', 'Оплачена', 65000.00),
(2, 2, 1, '2026-10-18', 'Подтверждена', 98000.00),
(3, 4, 1, '2026-10-25', 'Новая', 112000.00),
(4, 5, 1, '2026-10-05', 'Завершена', 87000.00),
(5, 1, 1, '2026-10-10', 'Отменена', 65000.00);

INSERT INTO contracts (order_id, contract_number, signed_at) VALUES
(1, 'ДОГ-2026/0001', '2026-10-12'),
(2, 'ДОГ-2026/0002', '2026-10-19'),
(4, 'ДОГ-2026/0004', '2026-10-05');

INSERT INTO payments (order_id, amount, paid_at) VALUES
(1, 65000.00, '2026-10-13'),
(4, 87000.00, '2026-10-06');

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
