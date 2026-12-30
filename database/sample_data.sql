USE smart_parking;
SET time_zone = '+06:00'; -- dates are relative to the import time
START TRANSACTION;
INSERT INTO `USER` (user_id,name,email,phone,password,user_type) VALUES
(1,'Nadia Rahman','nadia@example.com','01700000001','$2y$10$RWhm7CM7aLpX26APF0dAaexf3e9t1.1FqAVlzEyJyNqE.eVchOIZi','Driver'),
(2,'Tanvir Ahmed','tanvir@example.com','01700000002','$2y$10$RWhm7CM7aLpX26APF0dAaexf3e9t1.1FqAVlzEyJyNqE.eVchOIZi','Multiple'),
(3,'Farah Karim','farah@example.com','01700000003','$2y$10$RWhm7CM7aLpX26APF0dAaexf3e9t1.1FqAVlzEyJyNqE.eVchOIZi','Admin');
INSERT INTO DRIVER VALUES (1,'DL-1001',TRUE),(2,'DL-1002',FALSE);
INSERT INTO PARKING_OWNER VALUES (2,'Tanvir Parking Ltd','Verified');
INSERT INTO ADMIN VALUES (3,'Manager');
INSERT INTO VEHICLE VALUES (1,1,'DHAKA-GA-11-1234','Car'),(2,2,'DHAKA-HA-22-5678','Motorcycle');
INSERT INTO PARKING_AREA VALUES (1,2,3,'Gulshan Lot','Gulshan 1, Dhaka',20,'07:00-23:00','Active');
INSERT INTO PARKING_SLOT VALUES (1,1,'A1','Car','Occupied'),(2,1,'A2','Car','Available'),(3,1,'B1','Motorcycle','Available');
INSERT INTO PARKING_RATE VALUES (1,1,'Car',60,500),(2,1,'Motorcycle',20,150);
INSERT INTO BOOKING VALUES
(1,1,1,1,NOW() - INTERVAL 3 HOUR, NOW() - INTERVAL 1 HOUR,'Checked In'),
(2,2,2,3,NOW() - INTERVAL 26 HOUR, NOW() - INTERVAL 24 HOUR,'Completed');
INSERT INTO PARKING_SESSION VALUES (1,1,1,NOW() - INTERVAL 3 HOUR,NULL,NULL,'Active'),
(2,2,2,NOW() - INTERVAL 26 HOUR,NOW() - INTERVAL 24 HOUR,40,'Completed');
INSERT INTO SUBSCRIPTION_PLAN VALUES (1,'Monthly',2000,1,'Active'),(2,'Yearly',20000,12,'Active');
INSERT INTO SUBSCRIPTION VALUES (1,1,1,CURDATE() - INTERVAL 14 DAY, CURDATE() - INTERVAL 14 DAY + INTERVAL 1 MONTH - INTERVAL 1 DAY,'Active');
INSERT INTO PAYMENT (user_id,booking_id,subscription_id,amount,payment_date,payment_method,payment_status,payment_type) VALUES
(2,2,NULL,40,NOW() - INTERVAL 24 HOUR,'Cash','Paid','Booking'),
(1,NULL,1,2000,NOW() - INTERVAL 14 DAY,'Mobile Banking','Paid','Subscription');
COMMIT;
