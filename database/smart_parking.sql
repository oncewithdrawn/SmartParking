-- WARNING: re-importing drops the existing database
-- Tables and columns follow the relational schema diagram.
DROP DATABASE IF EXISTS smart_parking;
CREATE DATABASE smart_parking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_parking;

CREATE TABLE `USER` (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  account_status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  user_type ENUM('Driver','Owner','Admin','Multiple') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE DRIVER (
  user_id INT PRIMARY KEY,
  driving_license_no VARCHAR(40) NOT NULL UNIQUE,
  license_verified BOOLEAN NOT NULL DEFAULT FALSE,
  FOREIGN KEY (user_id) REFERENCES `USER`(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE PARKING_OWNER (
  user_id INT PRIMARY KEY,
  business_name VARCHAR(120) NOT NULL,
  verification_status ENUM('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
  FOREIGN KEY (user_id) REFERENCES `USER`(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ADMIN (
  user_id INT PRIMARY KEY,
  admin_level VARCHAR(30) NOT NULL DEFAULT 'Manager',
  FOREIGN KEY (user_id) REFERENCES `USER`(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE VEHICLE (
  vehicle_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  vehicle_number VARCHAR(30) NOT NULL UNIQUE,
  vehicle_type ENUM('Car','Motorcycle','Van') NOT NULL,
  FOREIGN KEY (user_id) REFERENCES `USER`(user_id)
) ENGINE=InnoDB;

CREATE TABLE PARKING_AREA (
  area_id INT AUTO_INCREMENT PRIMARY KEY,
  owner_user_id INT NOT NULL,
  admin_user_id INT NOT NULL,
  area_name VARCHAR(100) NOT NULL,
  address VARCHAR(200) NOT NULL,
  capacity INT NOT NULL CHECK (capacity > 0),
  opening_hours VARCHAR(11) NOT NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  UNIQUE (area_name, address),
  FOREIGN KEY (owner_user_id) REFERENCES PARKING_OWNER(user_id),
  FOREIGN KEY (admin_user_id) REFERENCES ADMIN(user_id)
) ENGINE=InnoDB;

CREATE TABLE PARKING_SLOT (
  slot_id INT AUTO_INCREMENT PRIMARY KEY,
  area_id INT NOT NULL,
  slot_number VARCHAR(20) NOT NULL,
  vehicle_type ENUM('Car','Motorcycle','Van') NOT NULL,
  slot_status ENUM('Available','Reserved','Occupied','Inactive') NOT NULL DEFAULT 'Available',
  UNIQUE (area_id, slot_number),
  FOREIGN KEY (area_id) REFERENCES PARKING_AREA(area_id)
) ENGINE=InnoDB;

CREATE TABLE PARKING_RATE (
  rate_id INT AUTO_INCREMENT PRIMARY KEY,
  area_id INT NOT NULL,
  vehicle_type ENUM('Car','Motorcycle','Van') NOT NULL,
  hourly_rate DECIMAL(10,2) NOT NULL CHECK (hourly_rate > 0),
  daily_rate DECIMAL(10,2) NOT NULL CHECK (daily_rate > 0),
  UNIQUE (area_id, vehicle_type),
  FOREIGN KEY (area_id) REFERENCES PARKING_AREA(area_id)
) ENGINE=InnoDB;

CREATE TABLE BOOKING (
  booking_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  vehicle_id INT NOT NULL,
  slot_id INT NOT NULL,
  booking_start DATETIME NOT NULL,
  booking_end DATETIME NOT NULL,
  booking_status ENUM('Confirmed','Checked In','Completed','Cancelled') NOT NULL DEFAULT 'Confirmed',
  CHECK (booking_end > booking_start),
  INDEX (slot_id, booking_start, booking_end),
  FOREIGN KEY (user_id) REFERENCES `USER`(user_id),
  FOREIGN KEY (vehicle_id) REFERENCES VEHICLE(vehicle_id),
  FOREIGN KEY (slot_id) REFERENCES PARKING_SLOT(slot_id)
) ENGINE=InnoDB;

CREATE TABLE PARKING_SESSION (
  session_id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL UNIQUE,
  rate_id INT NOT NULL,
  check_in_time DATETIME NOT NULL,
  check_out_time DATETIME NULL,
  total_fee DECIMAL(10,2) NULL CHECK (total_fee >= 0),
  session_status ENUM('Active','Completed') NOT NULL DEFAULT 'Active',
  CHECK (check_out_time >= check_in_time),
  FOREIGN KEY (booking_id) REFERENCES BOOKING(booking_id),
  FOREIGN KEY (rate_id) REFERENCES PARKING_RATE(rate_id)
) ENGINE=InnoDB;

CREATE TABLE SUBSCRIPTION_PLAN (
  plan_id INT AUTO_INCREMENT PRIMARY KEY,
  plan_name VARCHAR(80) NOT NULL UNIQUE,
  plan_fee DECIMAL(10,2) NOT NULL CHECK (plan_fee > 0),
  duration INT NOT NULL CHECK (duration > 0), -- months: 1 = monthly, 12 = yearly
  plan_status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB;

CREATE TABLE SUBSCRIPTION (
  subscription_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  plan_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  subscription_status ENUM('Active','Expired') NOT NULL DEFAULT 'Active',
  CHECK (end_date >= start_date),
  FOREIGN KEY (user_id) REFERENCES `USER`(user_id),
  FOREIGN KEY (plan_id) REFERENCES SUBSCRIPTION_PLAN(plan_id)
) ENGINE=InnoDB;

CREATE TABLE PAYMENT (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  booking_id INT NULL,
  subscription_id INT NULL,
  amount DECIMAL(10,2) NOT NULL CHECK (amount > 0),
  payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  payment_method ENUM('Cash','Card','Mobile Banking') NOT NULL,
  payment_status ENUM('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Pending',
  payment_type ENUM('Booking','Subscription') NOT NULL,
  CHECK ((booking_id IS NULL) <> (subscription_id IS NULL)),
  CHECK ((payment_type = 'Booking') = (booking_id IS NOT NULL)),
  INDEX (payment_status, payment_date),
  FOREIGN KEY (user_id) REFERENCES `USER`(user_id),
  FOREIGN KEY (booking_id) REFERENCES BOOKING(booking_id),
  FOREIGN KEY (subscription_id) REFERENCES SUBSCRIPTION(subscription_id)
) ENGINE=InnoDB;

-- Business rules enforced by the database itself. Safe to import again; no data is changed.
DROP TRIGGER IF EXISTS session_check_insert;
DROP TRIGGER IF EXISTS payment_check_insert;
DROP TRIGGER IF EXISTS booking_check_insert;
DROP TRIGGER IF EXISTS booking_check_update;
DROP TRIGGER IF EXISTS driver_keep_role;
DROP TRIGGER IF EXISTS owner_keep_role;
DROP TRIGGER IF EXISTS admin_keep_role;
DELIMITER $$
CREATE TRIGGER booking_check_insert BEFORE INSERT ON BOOKING FOR EACH ROW
BEGIN
  IF NOT EXISTS (SELECT 1 FROM VEHICLE v INNER JOIN PARKING_SLOT s ON s.slot_id = NEW.slot_id AND s.vehicle_type = v.vehicle_type
      WHERE v.vehicle_id = NEW.vehicle_id AND v.user_id = NEW.user_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Booking user, vehicle and slot do not match';
  END IF;
END$$
CREATE TRIGGER booking_check_update BEFORE UPDATE ON BOOKING FOR EACH ROW
BEGIN
  IF (NEW.user_id <> OLD.user_id OR NEW.vehicle_id <> OLD.vehicle_id OR NEW.slot_id <> OLD.slot_id)
     AND NOT EXISTS (SELECT 1 FROM VEHICLE v INNER JOIN PARKING_SLOT s ON s.slot_id = NEW.slot_id AND s.vehicle_type = v.vehicle_type
      WHERE v.vehicle_id = NEW.vehicle_id AND v.user_id = NEW.user_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Booking user, vehicle and slot do not match';
  END IF;
END$$
CREATE TRIGGER session_check_insert BEFORE INSERT ON PARKING_SESSION FOR EACH ROW
BEGIN
  IF NOT EXISTS (SELECT 1 FROM BOOKING b INNER JOIN PARKING_SLOT s ON s.slot_id = b.slot_id
      INNER JOIN PARKING_RATE r ON r.area_id = s.area_id AND r.vehicle_type = s.vehicle_type
      WHERE b.booking_id = NEW.booking_id AND r.rate_id = NEW.rate_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rate does not match the booked slot';
  END IF;
END$$
CREATE TRIGGER payment_check_insert BEFORE INSERT ON PAYMENT FOR EACH ROW
BEGIN
  IF NOT (NEW.user_id <=> COALESCE((SELECT user_id FROM BOOKING WHERE booking_id = NEW.booking_id),
      (SELECT user_id FROM SUBSCRIPTION WHERE subscription_id = NEW.subscription_id))) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment user does not match its booking or subscription';
  END IF;
END$$
CREATE TRIGGER driver_keep_role BEFORE DELETE ON DRIVER FOR EACH ROW
BEGIN
  IF NOT EXISTS (SELECT 1 FROM PARKING_OWNER WHERE user_id = OLD.user_id) AND NOT EXISTS (SELECT 1 FROM ADMIN WHERE user_id = OLD.user_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A user must keep at least one role';
  END IF;
END$$
CREATE TRIGGER owner_keep_role BEFORE DELETE ON PARKING_OWNER FOR EACH ROW
BEGIN
  IF NOT EXISTS (SELECT 1 FROM DRIVER WHERE user_id = OLD.user_id) AND NOT EXISTS (SELECT 1 FROM ADMIN WHERE user_id = OLD.user_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A user must keep at least one role';
  END IF;
END$$
CREATE TRIGGER admin_keep_role BEFORE DELETE ON ADMIN FOR EACH ROW
BEGIN
  IF NOT EXISTS (SELECT 1 FROM DRIVER WHERE user_id = OLD.user_id) AND NOT EXISTS (SELECT 1 FROM PARKING_OWNER WHERE user_id = OLD.user_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A user must keep at least one role';
  END IF;
END$$
DELIMITER ;
