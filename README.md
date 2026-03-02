# Clinic Queue REAL v3

## What you get
- Doctor schedules: working days + hours + break + slot length + disable doctor (keeps history)
- Recurring slot generator (range: week/month) + close-day (holiday)
- Queue system: Q001… per doctor/day + admin "Next" button + public Waiting Screen
- Patient portal: track by phone/ticket, check-in, cancel with OTP (OTP is queued to SMS)
- Roles: MANAGER / RECEPTION / DOCTOR (doctor sees only their own doctor appointments)
- Reports: charts + audit logs + SMS queue
- Export CSV

## Setup (Mac XAMPP)
1) Copy folder to:
   /Applications/XAMPP/xamppfiles/htdocs/clinic
2) Permissions (mac):
   cd /Applications/XAMPP/xamppfiles/htdocs
   sudo chmod -R 755 clinic
   sudo chown -R daemon:daemon clinic
3) Start Apache + MySQL in XAMPP Manager
4) Import DB:
   http://localhost/phpmyadmin -> Import -> database.sql
5) Open:
   Patient: http://localhost/clinic/
   Admin:   http://localhost/clinic/admin/login.php  (admin / 123456)

## First day admin workflow
1) Doctors page: set each doctor schedule (days/hours/break/slot)
2) Slots page: generate range (e.g. today -> +30 days)
3) Appointments: approve bookings
4) Queue page: press Next to update Waiting Screen
