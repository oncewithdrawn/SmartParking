# Smart Parking Management System
CSE370 Database Systems, BRAC University. PHP 8 (PDO), MySQL/MariaDB, Bootstrap 5 (included locally), HTML, CSS, vanilla JavaScript.

## Setup (XAMPP)
1. Copy the `SmartParking` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL.
3. In phpMyAdmin import `database/smart_parking.sql`, then `database/sample_data.sql`. **The first file deletes any existing `smart_parking` database.**
4. Open http://localhost/SmartParking/

Re-import both files after this version: column names changed to match the schema diagram, so an older database will not work.
`database/reset_password.sql` sets every password to 1234; `database/triggers.sql` re-creates the triggers.

## Demo accounts (password: 1234)
| Email | Role | Access |
|---|---|---|
| farah@example.com | Admin | Dashboard, management, reports, parking, payments |
| tanvir@example.com | Owner and driver | Driver pages; parking pages for own areas only |
| nadia@example.com | Driver | Own vehicles, bookings, subscriptions, history |

## Features
- Parking areas, slots and rates: add, view, edit, delete
- Users with overlapping roles; driver registration; password change
- Vehicles, parking search and filters, booking, cancellation, history
- Check-in, check-out, fee calculation, overstay detection
- Booking and subscription payments, dashboard and reports

## Folders
| Folder | Contents |
|---|---|
| `admin/` | Management pages and reports |
| `driver/` | Vehicles, search, booking, subscriptions, history |
| `parking/` | Check-in, check-out, sessions, overstay |
| `payments/` | Payment management and details |
| `includes/` | Layout, login rules, shared functions |
| `config/` | Database connection and settings |
| `assets/` | CSS, JavaScript, Bootstrap, logo |
| `database/` | SQL scripts |

## Rules
- A slot shows Reserved from 30 minutes before a booking until it ends, and Occupied while a vehicle is checked in.
- One slot or vehicle cannot have two overlapping bookings.
- Check-in opens 30 minutes before the start time and closes at the end time.
- Each started hour is billed at the hourly rate, and a day never costs more than the daily rate. Time past the booking is billed separately.
- Check-out creates a pending payment. Amounts come from the database.

## Subscription discount
- Monthly plan: 10% off booked parking time. Yearly plan: 20% off.
- The subscription must be paid and cover the check-in date. Overstay time gets no discount.
- Card and Mobile Banking are simulated and count as paid at once. Cash stays pending.

## Password recovery
Login page, Forgot password, enter the mobile number. The 6-digit code lasts 5 minutes. No SMS service is connected: read the code in `logs/sms.php` (open it in an editor).

## Database notes
- `USER` is the superclass of `DRIVER`, `PARKING_OWNER` and `ADMIN` (total, overlapping). Triggers block removing a user's last role.
- `PARKING_SESSION.booking_id` is unique: one booking has at most one session.
- A `CHECK` constraint allows exactly one of `PAYMENT.booking_id` and `PAYMENT.subscription_id`.
- Triggers check booking user/vehicle/slot, session rate and payment user.
- `USER.password` stores a hash, never the plain password.
- `user_type` repeats what the subtype tables already say; the application keeps it in step (Multiple for several roles).
- `opening_hours` is stored as `HH:MM-HH:MM`.
- `PAYMENT.user_id` follows the ER diagram (USER pays PAYMENT) and the hand-drawn schema.

## Differences between the supplied diagrams
The typed schema diagram was followed, together with the ER/EER diagrams. The hand-drawn schema differs:
BOOKING has no `user_id` or `slot_id` (`slot_id` appears under PARKING_SESSION), SUBSCRIPTION has no `end_date`,
PARKING_AREA labels the admin key `admin_level`, and it writes `driver_license_no`, `slot_no` and `vehicle_rate`.
The typed schema has no `PAYMENT.user_id`. The project brief says BOOKING references PARKING_RATE, but the diagrams do not, so only PARKING_SESSION has `rate_id`. **Correct the diagram you submit so it matches the database.**

## Demo steps
1. Log in as tanvir, open Overstays: DHAKA-GA-11-1234 is still parked.
2. Check it out. Log in as farah and mark the pending payment paid.
3. As nadia, book a slot starting a few minutes from now (07:00 to 23:00).
4. Try the same slot and time again: it is refused.
5. As tanvir, check that booking in and then out.

## SQL for the viva
| Topic | File |
|---|---|
| Transactions, `FOR UPDATE` | `driver/bookings.php`, `parking/checkin.php`, `parking/checkout.php` |
| `GROUP BY`, `HAVING`, aggregates, subquery | `admin/reports.php` |
| `UNION ALL`, `NOT EXISTS` | `payments/payments.php` |
| `INNER JOIN`, `LEFT JOIN` | `payments/payment_details.php`, `admin/users.php` |
| Constraints, triggers | `database/smart_parking.sql`, `database/triggers.sql` |

## Known limitations
- Recovery SMS is simulated. A real system needs an SMS gateway and a server-wide limit on code requests.
- The diagrams give no data types, so these were chosen in the SQL script. Subscription `duration` is in months (1 monthly, 12 yearly).
- The database cannot force a new `USER` row to have a role. The application does this.
- The feature list excludes a login page. It was added on request.
- Tested on Linux with PHP 8.3 and MariaDB 10.11, not yet on Windows XAMPP.
