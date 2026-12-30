-- Business rules enforced by the database itself. Safe to import again; no data is changed.
USE smart_parking;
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
