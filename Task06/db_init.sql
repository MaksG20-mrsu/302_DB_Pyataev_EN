-- ============================================================
-- Task06. База данных для автоматизации работы СТОА
-- СУБД: SQLite
-- ============================================================

PRAGMA foreign_keys = ON;

-- ============================================================
-- 1. Работники (кадровый учёт)
-- ============================================================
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
    master_percent  REAL    CHECK (master_percent IS NULL
                                   OR (master_percent >= 0 AND master_percent <= 100)),
    is_active       INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    CHECK (termination_date IS NULL OR termination_date >= hire_date),
    CHECK (is_master = 1 OR master_percent IS NULL)
);

-- ============================================================
-- 2. Справочник услуг
-- ============================================================
CREATE TABLE services (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    name             TEXT    NOT NULL UNIQUE,
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes > 0),
    price            REAL    NOT NULL CHECK (price >= 0)
);

-- ============================================================
-- 3. Клиенты
-- ============================================================
CREATE TABLE clients (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone     TEXT NOT NULL,
    email     TEXT
);

-- ============================================================
-- 4. Индивидуальный график мастеров
-- ============================================================
CREATE TABLE master_schedules (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id  INTEGER NOT NULL,
    work_date  TEXT    NOT NULL,
    start_time TEXT    NOT NULL,
    end_time   TEXT    NOT NULL,
    CHECK (end_time > start_time),
    UNIQUE (master_id, work_date, start_time),
    FOREIGN KEY (master_id) REFERENCES employees(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- ============================================================
-- 5. Предварительная запись
-- ============================================================
CREATE TABLE appointments (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id       INTEGER NOT NULL,
    master_id       INTEGER NOT NULL,
    start_datetime  TEXT    NOT NULL,
    end_datetime    TEXT    NOT NULL,
    status          TEXT    NOT NULL DEFAULT 'planned'
                    CHECK (status IN ('planned', 'completed', 'cancelled')),
    created_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (end_datetime > start_datetime),
    FOREIGN KEY (client_id) REFERENCES clients(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (master_id) REFERENCES employees(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

-- ============================================================
-- 6. Услуги в предварительной записи (M:N)
-- ============================================================
CREATE TABLE appointment_services (
    appointment_id INTEGER NOT NULL,
    service_id     INTEGER NOT NULL,
    PRIMARY KEY (appointment_id, service_id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

-- ============================================================
-- 7. Фактически выполненные работы
-- ============================================================
CREATE TABLE work_orders (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id      INTEGER NOT NULL,
    client_id      INTEGER NOT NULL,
    appointment_id INTEGER,
    performed_at   TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total_amount   REAL    NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
    notes          TEXT,
    FOREIGN KEY (master_id) REFERENCES employees(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (client_id) REFERENCES clients(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- ============================================================
-- 8. Услуги в выполненной работе (M:N)
-- ============================================================
CREATE TABLE work_order_services (
    work_order_id INTEGER NOT NULL,
    service_id    INTEGER NOT NULL,
    quantity      INTEGER NOT NULL DEFAULT 1 CHECK (quantity > 0),
    price_at_time REAL    NOT NULL CHECK (price_at_time >= 0),
    PRIMARY KEY (work_order_id, service_id),
    FOREIGN KEY (work_order_id) REFERENCES work_orders(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

-- ============================================================
-- 9. Индексы для отчётов и поиска
-- ============================================================
CREATE INDEX idx_employees_name        ON employees(full_name);
CREATE INDEX idx_employees_active      ON employees(is_active);
CREATE INDEX idx_services_name         ON services(name);
CREATE INDEX idx_appointments_master   ON appointments(master_id, start_datetime);
CREATE INDEX idx_appointments_client   ON appointments(client_id);
CREATE INDEX idx_schedules_master_date ON master_schedules(master_id, work_date);
CREATE INDEX idx_work_orders_master    ON work_orders(master_id, performed_at);
CREATE INDEX idx_work_orders_client    ON work_orders(client_id);
CREATE INDEX idx_work_orders_date      ON work_orders(performed_at);

-- ============================================================
-- ТЕСТОВЫЕ ДАННЫЕ
-- ============================================================

-- Сотрудники (включая уволенного — история сохраняется)
INSERT INTO employees (full_name, position, phone, email, hire_date, termination_date, is_master, master_percent, is_active) VALUES
    ('Пятаев Егор Николаевич', 'мастер',        '+7-900-100-01-01', 'pyataev@example.com',    '2023-01-15', NULL,         1, 30.0, 1),
    ('Иванов Иван Иванович',   'мастер',        '+7-900-100-02-02', 'ivanov@example.com',     '2022-06-01', NULL,         1, 25.0, 1),
    ('Петров Пётр Петрович',   'мастер',        '+7-900-100-03-03', 'petrov@example.com',     '2021-03-10', '2025-09-30', 1, 20.0, 0),
    ('Сидорова Анна Сергеевна','администратор', '+7-900-100-04-04', 'sidorova@example.com',   '2023-08-20', NULL,         0, NULL, 1);

-- Услуги
INSERT INTO services (name, duration_minutes, price) VALUES
    ('Замена масла',                 60, 1500.00),
    ('Шиномонтаж',                   45, 2000.00),
    ('Компьютерная диагностика',     30, 1200.00),
    ('Замена тормозных колодок',     90, 3500.00),
    ('Развал-схождение',             60, 2500.00);

-- Клиенты
INSERT INTO clients (full_name, phone, email) VALUES
    ('Кузнецов Алексей Викторович', '+7-911-200-01-01', 'kuznetsov@mail.ru'),
    ('Морозова Ольга Ивановна',     '+7-911-200-02-02', 'morozova@mail.ru'),
    ('Смирнов Дмитрий Олегович',    '+7-911-200-03-03', 'smirnov@mail.ru');

-- График мастеров (индивидуальный)
INSERT INTO master_schedules (master_id, work_date, start_time, end_time) VALUES
    (1, '2026-11-10', '09:00', '18:00'),
    (1, '2026-11-11', '09:00', '18:00'),
    (2, '2026-11-10', '10:00', '19:00'),
    (2, '2026-11-12', '10:00', '19:00');

-- Предварительные записи
INSERT INTO appointments (client_id, master_id, start_datetime, end_datetime, status) VALUES
    (1, 1, '2026-11-10 10:00', '2026-11-10 11:00', 'completed'),
    (2, 2, '2026-11-10 12:00', '2026-11-10 13:30', 'completed'),
    (3, 1, '2026-11-11 14:00', '2026-11-11 15:00', 'planned');

-- Услуги в записях
INSERT INTO appointment_services (appointment_id, service_id) VALUES
    (1, 1),
    (2, 4),
    (3, 3);

-- Выполненные работы
INSERT INTO work_orders (master_id, client_id, appointment_id, performed_at, total_amount, notes) VALUES
    (1, 1, 1,    '2026-11-10 11:00', 1500.00, 'Замена масла выполнена'),
    (2, 2, 2,    '2026-11-10 13:30', 3500.00, 'Замена колодок'),
    (3, 3, NULL, '2025-08-15 10:00', 1200.00, 'Старая работа уволенного мастера');

-- Услуги в выполненных работах
INSERT INTO work_order_services (work_order_id, service_id, quantity, price_at_time) VALUES
    (1, 1, 1, 1500.00),
    (2, 4, 1, 3500.00),
    (3, 3, 1, 1200.00);