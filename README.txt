EMPLOYEE PAYROLL MANAGEMENT SYSTEM - XAMPP

1. Install and open XAMPP Control Panel.
2. Start Apache and MySQL.
3. Copy the employee_payroll folder into C:\xampp\htdocs\
4. Open http://localhost/phpmyadmin
5. Click Import, choose employee_payroll/database.sql, then click Import/Go.
6. Open http://localhost/employee_payroll/

Default database connection: host 127.0.0.1, database employee_payroll, username root, password blank.
If your MySQL root account has a password, update $pass in index.php.

Demonstration rates: HRA 20%, DA 10%, PF 12% of basic salary. Edit payroll() in index.php to customize.

SECURITY: This is a local classroom demo. Do not expose to the public Internet or use for real employee payroll without login/authorization, HTTPS, backups, statutory payroll rules, and further security review.
