-- Script de creación de base de datos para el sistema de Gimnasio
-- Este script crea las tablas en el SERVIDOR de base de datos PostgreSQL

-- Crear base de datos (ejecutar como superusuario)
-- CREATE DATABASE gimnasio_db;
-- \c gimnasio_db;

-- Tabla de Miembros
CREATE TABLE IF NOT EXISTS members (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    registration_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Clases
CREATE TABLE IF NOT EXISTS classes (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    instructor VARCHAR(100) NOT NULL,
    schedule_time TIME NOT NULL,
    schedule_days VARCHAR(50) NOT NULL, -- Ej: 'Lunes, Miércoles, Viernes'
    capacity INTEGER NOT NULL CHECK (capacity > 0),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Tipos de Membresía
CREATE TABLE IF NOT EXISTS membership_types (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_days INTEGER NOT NULL CHECK (duration_days > 0),
    description TEXT
);

-- Tabla de Pagos
CREATE TABLE IF NOT EXISTS payments (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    membership_type_id INTEGER NOT NULL REFERENCES membership_types(id),
    amount DECIMAL(10, 2) NOT NULL CHECK (amount >= 0),
    payment_date DATE NOT NULL DEFAULT CURRENT_DATE,
    payment_method VARCHAR(50) DEFAULT 'cash' CHECK (payment_method IN ('cash', 'card', 'transfer')),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertar datos de ejemplo para tipos de membresía
INSERT INTO membership_types (name, price, duration_days, description) VALUES
    ('Mensual', 50.00, 30, 'Membresía mensual estándar'),
    ('Trimestral', 135.00, 90, 'Membresía trimestral con descuento'),
    ('Anual', 500.00, 365, 'Membresía anual con máximo descuento')
ON CONFLICT (name) DO NOTHING;

-- Insertar datos de ejemplo
INSERT INTO members (name, email, phone, registration_date) VALUES
    ('Juan Pérez', 'juan.perez@email.com', '0987654321', '2024-01-15'),
    ('María García', 'maria.garcia@email.com', '0987654322', '2024-02-20'),
    ('Carlos López', 'carlos.lopez@email.com', '0987654323', '2024-03-10')
ON CONFLICT (email) DO NOTHING;

INSERT INTO classes (name, instructor, schedule_time, schedule_days, capacity, description) VALUES
    ('Yoga Matutino', 'Ana Martínez', '08:00:00', 'Lunes, Miércoles, Viernes', 20, 'Clase de yoga para principiantes'),
    ('CrossFit', 'Pedro Rodríguez', '18:00:00', 'Martes, Jueves, Sábado', 15, 'Entrenamiento de alta intensidad'),
    ('Pilates', 'Laura Sánchez', '10:00:00', 'Lunes, Miércoles, Viernes', 18, 'Clase de pilates para fortalecimiento')
ON CONFLICT DO NOTHING;


-- ============================================================
-- Módulo Gestionar Casilleros (Grupo 2)
-- ============================================================

-- Tabla de Casilleros
-- Reglas de integridad aplicadas en el SERVIDOR de base de datos:
--   * Código único por casillero
--   * Un miembro puede tener como máximo un casillero (member_id UNIQUE)
--   * Ocupado  <=> tiene miembro y periodo válido; libre/mantenimiento <=> sin miembro
CREATE TABLE IF NOT EXISTS lockers (
    id SERIAL PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    location VARCHAR(100) NOT NULL,
    size VARCHAR(10) NOT NULL DEFAULT 'medium' CHECK (size IN ('small', 'medium', 'large')),
    monthly_price DECIMAL(10, 2) NOT NULL DEFAULT 0 CHECK (monthly_price >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'occupied', 'maintenance')),
    member_id INTEGER UNIQUE REFERENCES members(id),
    assigned_date DATE,
    expiration_date DATE,
    notes VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_locker_assignment CHECK (
        (status = 'occupied' AND member_id IS NOT NULL AND assigned_date IS NOT NULL
            AND expiration_date IS NOT NULL AND expiration_date > assigned_date)
        OR (status <> 'occupied' AND member_id IS NULL
            AND assigned_date IS NULL AND expiration_date IS NULL)
    )
);

-- Al eliminar un miembro, su casillero se libera automáticamente
CREATE OR REPLACE FUNCTION release_locker_on_member_delete() RETURNS TRIGGER AS $$
BEGIN
    UPDATE lockers
    SET member_id = NULL, assigned_date = NULL, expiration_date = NULL, status = 'available'
    WHERE member_id = OLD.id;
    RETURN OLD;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_release_locker_on_member_delete ON members;
CREATE TRIGGER trg_release_locker_on_member_delete
    BEFORE DELETE ON members
    FOR EACH ROW EXECUTE FUNCTION release_locker_on_member_delete();

-- Datos de ejemplo de casilleros
INSERT INTO lockers (code, location, size, monthly_price, status) VALUES
    ('A-01', 'Vestidor Hombres - Pasillo 1', 'small', 4.00, 'available'),
    ('A-02', 'Vestidor Hombres - Pasillo 1', 'medium', 5.00, 'available'),
    ('B-01', 'Vestidor Mujeres - Pasillo 1', 'medium', 5.00, 'available'),
    ('B-02', 'Vestidor Mujeres - Pasillo 2', 'large', 7.50, 'maintenance')
ON CONFLICT (code) DO NOTHING;
