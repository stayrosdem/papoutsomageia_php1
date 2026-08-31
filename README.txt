ΠΑΠΟΥΤΣΟΜΑΓΕΙΑ — PHP + MySQL

ΑΠΑΙΤΗΣΕΙΣ
- XAMPP (Apache + MySQL/MariaDB)
- PHP 8.x
- MySQL/MariaDB

ΕΓΚΑΤΑΣΤΑΣΗ ΣΕ XAMPP
1. Αντέγραψε τον φάκελο papoutsomageia_php μέσα στο C:\xampp\htdocs\
2. Άνοιξε XAMPP και ξεκίνα Apache και MySQL.
3. Άνοιξε http://localhost/phpmyadmin
4. Πήγαινε Import και επίλεξε sql/database.sql
5. Άνοιξε http://localhost/papoutsomageia_php/
6. Admin: http://localhost/papoutsomageia_php/admin/login.php

DEMO LOGIN
Username: admin
Password: password

ΣΗΜΑΝΤΙΚΟ: Άλλαξε τον κωδικό πριν το ανεβάσεις online. Για παραγωγή πρέπει να δημιουργηθεί νέος password hash και να ενεργοποιηθεί HTTPS.

ΤΙ ΜΠΟΡΕΙΣ ΝΑ ΚΑΝΕΙΣ ΑΠΟ ΤΟ ADMIN
- Προσθήκη / επεξεργασία / διαγραφή προϊόντων
- Αλλαγή τιμών
- Αλλαγή φωτογραφιών μέσω URL
- Ενεργοποίηση/απενεργοποίηση προϊόντων
- Προσθήκη / επεξεργασία / διαγραφή κατηγοριών

ΕΠΟΜΕΝΟ ΒΗΜΑ
Μπορούμε να προσθέσουμε πραγματικό upload φωτογραφιών, αναζήτηση/φίλτρα, sizes/νούμερα, stock, παραγγελίες, checkout, email ειδοποιήσεις και πιο ασφαλές production authentication.
