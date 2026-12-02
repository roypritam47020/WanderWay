WanderWay Complete - Core PHP + MySQL

প্রয়োজন:
- XAMPP (Apache + MySQL)
- PHP 8.0+
- phpMyAdmin

ইনস্টল:
1) ZIP extract করে folder-টি C:\xampp\htdocs\WanderWay_Complete এ রাখুন।
2) XAMPP থেকে Apache ও MySQL Start করুন।
3) phpMyAdmin খুলুন: http://localhost/phpmyadmin
4) আপনার পুরোনো wanderway_db থাকলে আগে Export দিয়ে Backup নিন।
5) নতুন/খালি database-এ database/schema.sql Import করুন।
   গুরুত্বপূর্ণ: আপনার আগের ২০টি টেবিলের structure আলাদা হলে সরাসরি schema import করে পুরোনো database overwrite করবেন না। আগে backup নিন এবং structure মিলিয়ে নিন।
6) config/database.php-এ host, database, username, password ঠিক করুন।
7) Browser-এ খুলুন:
   http://localhost/WanderWay_Complete/public/setup_admin.php
8) নিজের Admin name, email এবং নতুন password দিয়ে Admin account তৈরি করুন।
   Password কমপক্ষে ৮ অক্ষরের হবে; database-এ password_hash() দিয়ে hash হয়ে সেভ হবে।
9) Admin login:
   http://localhost/WanderWay_Complete/public/login.php
10) Admin dashboard:
   http://localhost/WanderWay_Complete/public/admin.php
11) Admin setup শেষ হলে public/setup_admin.php ফাইলটি delete করুন।

Customer:
- Register: /public/register.php
- Login: /public/login.php
- Packages: /public/packages.php
- Booking: /public/booking.php
- Dashboard: /public/dashboard.php

Admin:
- Dashboard থেকে Users, Destinations, Packages, Bookings, Payments, Coupons, Hotels, Rooms, Transports, Tour Guides, Reviews ও Messages manage করা যাবে।
- Admin role_id = 1, Customer role_id = 2.

গুরুত্বপূর্ণ সীমাবদ্ধতা:
- এটি একটি runnable starter/full-feature foundation। আপনার আগের database schema-এর সব column এখানে একই নাও হতে পারে।
- Image upload, live payment gateway, email/SMS, advanced reports এবং complete hotel/transport reservation workflow production deployment-এর আগে আলাদা করে implement/test করতে হবে।
- Local project-এ setup_admin.php ব্যবহার শেষে delete করুন।
- Public hosting-এ যাওয়ার আগে HTTPS, server config, backups, validation, authorization ও security testing করুন।
