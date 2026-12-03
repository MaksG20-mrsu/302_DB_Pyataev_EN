PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS master_services;
DROP TABLE IF EXISTS work_order_services;
DROP TABLE IF EXISTS work_orders;
DROP TABLE IF EXISTS appointment_services;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS master_schedules;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS employees;

CREATE TABLE employees (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name       TEXT    NOT NULL,
    position        TEXT    NOT NULL DEFAULT 'мастер',
    phone           TEXT,
    email           TEXT    UNIQUE,
    hire_date       TEXT    NOT NULL DEFAULT (date('now')),
    termination_date TEXT,
    is_master       INTEGER NOT NULL DEFAULT 0 CHECK (is_master IN (0, 1)),
    master_percent  REAL    CHECK (master_percent IS NULL OR (master_percent >= 0 AND master_percent <= 100)),
    is_active       INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1))
);

CREATE TABLE services (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    name             TEXT    NOT NULL UNIQUE,
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes > 0),
    price            REAL    NOT NULL CHECK (price >= 0)
);

CREATE TABLE master_services (
    master_id  INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    PRIMARY KEY (master_id, service_id),
    FOREIGN KEY (master_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

CREATE TABLE clients (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone     TEXT NOT NULL,
    email     TEXT
);

CREATE TABLE master_schedules (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id  INTEGER NOT NULL,
    work_date  TEXT    NOT NULL,
    start_time TEXT    NOT NULL,
    end_time   TEXT    NOT NULL,
    CHECK (end_time > start_time),
    UNIQUE (master_id, work_date, start_time),
    FOREIGN KEY (master_id) REFERENCES employees(id) ON DELETE CASCADE
);

CREATE TABLE appointments (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id       INTEGER NOT NULL,
    master_id       INTEGER NOT NULL,
    start_datetime  TEXT    NOT NULL,
    end_datetime    TEXT    NOT NULL,
    status          TEXT    NOT NULL DEFAULT 'planned' CHECK (status IN ('planned', 'completed', 'cancelled')),
    created_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (master_id) REFERENCES employees(id) ON DELETE RESTRICT
);

CREATE TABLE appointment_services (
    appointment_id INTEGER NOT NULL,
    service_id     INTEGER NOT NULL,
    PRIMARY KEY (appointment_id, service_id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

CREATE TABLE work_orders (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id      INTEGER NOT NULL,
    client_id      INTEGER NOT NULL,
    appointment_id INTEGER,
    performed_at   TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total_amount   REAL    NOT NULL DEFAULT 0,
    FOREIGN KEY (master_id) REFERENCES employees(id) ON DELETE RESTRICT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

CREATE TABLE work_order_services (
    work_order_id INTEGER NOT NULL,
    service_id    INTEGER NOT NULL,
    quantity      INTEGER NOT NULL DEFAULT 1,
    price_at_time REAL    NOT NULL,
    PRIMARY KEY (work_order_id, service_id),
    FOREIGN KEY (work_order_id) REFERENCES work_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

-- ТЕСТОВЫЕ ДАННЫЕ
INSERT INTO employees (full_name, position, phone, is_master, master_percent) VALUES
    ('Пятаев Егор Николаевич', 'мастер', '+7-900-100-01-01', 1, 30.0),
    ('Иванов Иван Иванович',   'мастер', '+7-900-100-02-02', 1, 25.0),
    ('Петров Пётр Петрович',   'мастер', '+7-900-100-03-03', 1, 20.0);

INSERT INTO services (name, duration_minutes, price) VALUES
    ('Замена масла', 60, 1500.00),
    ('Шиномонтаж', 45, 2000.00),
    ('Компьютерная диагностика', 30, 1200.00),
    ('Замена тормозных колодок', 90, 3500.00);

-- Привязка услуг к мастерам
INSERT INTO master_services (master_id, service_id) VALUES
    (1, 1), (1, 3), -- Пятаев: масло, диагностика
    (2, 2), (2, 4), -- Иванов: шиномонтаж, колодки
    (3, 1), (3, 2), (3, 3), (3, 4); -- Петров: всё умеет

INSERT INTO clients (full_name, phone) VALUES
    ('Кузнецов Алексей', '+7-911-200-01-01');

-- График работы
INSERT INTO master_schedules (master_id, work_date, start_time, end_time) VALUES
    (1, '2026-12-10', '09:00', '18:00'),
    (2, '2026-12-10', '10:00', '19:00'),
    (3, '2026-12-10', '09:00', '15:00');