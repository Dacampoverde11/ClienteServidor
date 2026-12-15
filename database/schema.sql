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


-- ============================================================
-- Módulo Servicios
-- ============================================================
CREATE TABLE IF NOT EXISTS services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255),
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes BETWEEN 1 AND 600),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO services (name, description, price, duration_minutes, status) VALUES
    ('Entrenamiento personal', 'Sesión uno a uno con instructor certificado', 25.00, 60, 'active'),
    ('Evaluación nutricional', 'Medición corporal y recomendaciones de dieta', 15.00, 45, 'active'),
    ('Masaje deportivo', 'Recuperación muscular post entrenamiento', 30.00, 50, 'active'),
    ('Sauna', 'Acceso a sauna seca', 8.00, 30, 'inactive')
ON CONFLICT (name) DO NOTHING;


-- ============================================================
-- Módulo Gestionar Rutinas de Ejercicios
-- ============================================================
-- Una rutina puede asignarse a un miembro (opcional) y contiene ejercicios por día
CREATE TABLE IF NOT EXISTS routines (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(20) NOT NULL CHECK (goal IN ('strength', 'hypertrophy', 'endurance', 'weight_loss', 'flexibility')),
    level VARCHAR(20) NOT NULL CHECK (level IN ('beginner', 'intermediate', 'advanced')),
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS routine_exercises (
    id SERIAL PRIMARY KEY,
    routine_id INTEGER NOT NULL REFERENCES routines(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7), -- 1 = Lunes (ISO-8601)
    exercise_name VARCHAR(100) NOT NULL,
    sets SMALLINT NOT NULL CHECK (sets BETWEEN 1 AND 20),
    reps SMALLINT NOT NULL CHECK (reps BETWEEN 1 AND 100),
    rest_seconds SMALLINT NOT NULL DEFAULT 60 CHECK (rest_seconds BETWEEN 0 AND 600),
    notes VARCHAR(255)
);

INSERT INTO routines (name, goal, level, member_id, description)
SELECT 'Fuerza principiante', 'strength', 'beginner',
       (SELECT id FROM members WHERE email = 'juan.perez@email.com'),
       'Rutina de cuerpo completo 3 días por semana'
WHERE NOT EXISTS (SELECT 1 FROM routines WHERE name = 'Fuerza principiante');

INSERT INTO routine_exercises (routine_id, day_of_week, exercise_name, sets, reps, rest_seconds)
SELECT r.id, e.day_of_week, e.exercise_name, e.sets, e.reps, e.rest_seconds
FROM routines r
CROSS JOIN (VALUES
    (1, 'Sentadilla', 4, 10, 90),
    (1, 'Press de banca', 4, 8, 90),
    (3, 'Peso muerto', 3, 8, 120),
    (5, 'Dominadas asistidas', 3, 10, 60)
) AS e(day_of_week, exercise_name, sets, reps, rest_seconds)
WHERE r.name = 'Fuerza principiante'
  AND NOT EXISTS (SELECT 1 FROM routine_exercises x WHERE x.routine_id = r.id);


-- ============================================================
-- Módulo Gestionar Alimentación - Dieta Semanal
-- ============================================================
-- Un plan por miembro y semana (la semana inicia en lunes); máximo una
-- comida de cada tipo por día dentro del plan.
CREATE TABLE IF NOT EXISTS diet_plans (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(20) NOT NULL CHECK (goal IN ('weight_loss', 'maintenance', 'muscle_gain')),
    week_start DATE NOT NULL CHECK (EXTRACT(ISODOW FROM week_start) = 1),
    daily_calories INTEGER NOT NULL CHECK (daily_calories BETWEEN 800 AND 6000),
    notes VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (member_id, week_start)
);

CREATE TABLE IF NOT EXISTS diet_meals (
    id SERIAL PRIMARY KEY,
    diet_plan_id INTEGER NOT NULL REFERENCES diet_plans(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7), -- 1 = Lunes (ISO-8601)
    meal_type VARCHAR(20) NOT NULL CHECK (meal_type IN ('breakfast', 'morning_snack', 'lunch', 'afternoon_snack', 'dinner')),
    description VARCHAR(255) NOT NULL,
    calories INTEGER NOT NULL CHECK (calories BETWEEN 0 AND 3000),
    UNIQUE (diet_plan_id, day_of_week, meal_type)
);

INSERT INTO diet_plans (member_id, name, goal, week_start, daily_calories, notes)
SELECT id, 'Plan definición semana 1', 'weight_loss', '2026-12-14', 2000, 'Beber 2 litros de agua al día'
FROM members WHERE email = 'maria.garcia@email.com'
ON CONFLICT (member_id, week_start) DO NOTHING;

INSERT INTO diet_meals (diet_plan_id, day_of_week, meal_type, description, calories)
SELECT p.id, m.day_of_week, m.meal_type, m.description, m.calories
FROM diet_plans p
CROSS JOIN (VALUES
    (1, 'breakfast', 'Avena con frutos rojos y yogur griego', 450),
    (1, 'lunch', 'Pechuga de pollo, arroz integral y ensalada', 700),
    (1, 'dinner', 'Salmón al horno con verduras', 550),
    (2, 'breakfast', 'Tortilla de claras con espinaca', 400)
) AS m(day_of_week, meal_type, description, calories)
WHERE p.name = 'Plan definición semana 1'
ON CONFLICT (diet_plan_id, day_of_week, meal_type) DO NOTHING;


-- ============================================================
-- Módulo Gestionar Accesos
-- ============================================================
-- Registro de ingresos/salidas. Los intentos rechazados también se guardan
-- (auditoría). Un miembro solo puede tener un ingreso abierto a la vez.
CREATE TABLE IF NOT EXISTS access_logs (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    check_in TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    check_out TIMESTAMP,
    result VARCHAR(10) NOT NULL CHECK (result IN ('granted', 'denied')),
    denial_reason VARCHAR(100),
    CONSTRAINT chk_access_result CHECK (
        (result = 'granted' AND denial_reason IS NULL)
        OR (result = 'denied' AND denial_reason IS NOT NULL AND check_out IS NULL)
    ),
    CONSTRAINT chk_access_times CHECK (check_out IS NULL OR check_out >= check_in)
);

CREATE UNIQUE INDEX IF NOT EXISTS uq_access_open_per_member
    ON access_logs (member_id) WHERE result = 'granted' AND check_out IS NULL;


-- ============================================================
-- Módulo Gestionar Productos Gym
-- ============================================================
CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    sku VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(20) NOT NULL CHECK (category IN ('supplement', 'drink', 'apparel', 'accessory')),
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    min_stock INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO products (sku, name, category, price, stock, min_stock, status) VALUES
    ('SUP-001', 'Proteína Whey 2 lb', 'supplement', 45.00, 12, 5, 'active'),
    ('SUP-002', 'Creatina 300 g', 'supplement', 30.00, 3, 5, 'active'),
    ('BEB-001', 'Bebida isotónica 500 ml', 'drink', 1.50, 48, 20, 'active'),
    ('ROP-001', 'Camiseta Dry-Fit Gym', 'apparel', 18.00, 10, 3, 'active'),
    ('ACC-001', 'Guantes de entrenamiento', 'accessory', 12.00, 0, 4, 'active')
ON CONFLICT (sku) DO NOTHING;
