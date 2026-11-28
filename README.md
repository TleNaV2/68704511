# 68704511

## หัวข้อฝึกสอบ

โปรเจกต์นี้มีตัวอย่างการเข้าสู่ระบบ, CRUD, การแสดงข้อมูลแบบตาราง และเมนูนำทาง
สำหรับทดลองในเครื่อง โดยหน้าเพิ่ม/แก้ไข/ลบจะแสดงให้ผู้ใช้ที่เข้าสู่ระบบแล้ว
ส่วนการตรวจสิทธิ์ในตัวอย่างนี้เป็นการตรวจฝั่งหน้าเว็บเพื่อการเรียนรู้เท่านั้น
ไม่ควรนำไปใช้ป้องกัน API ในระบบจริงโดยไม่มีการตรวจสอบสิทธิ์ฝั่งเซิร์ฟเวอร์

### 1. เข้าสู่ระบบและออกจากระบบ

- หน้าเข้าสู่ระบบ: `src/views/Login.vue`
- API ตรวจสอบชื่อผู้ใช้และรหัสผ่าน: `php.api/login.php`
- เมนูแสดงชื่อผู้ใช้และปุ่ม Logout: `src/components/Navbar.vue`
- Router ตรวจสอบหน้าที่ต้องเข้าสู่ระบบ: `src/router/index.js`
- สมัครลูกค้าก่อนทดลองเข้าสู่ระบบได้จากเมนู Register

### 2. เพิ่ม แสดง แก้ไข และลบข้อมูล

ตัวอย่าง CRUD พนักงาน:

- แสดง: `php.api/show_employee.php` และ `src/views/Employee.vue`
- เพิ่ม: `php.api/add_employee.php` และ `src/views/Add_employee.vue`
- แก้ไข: `php.api/update_employee.php` และ `src/views/Edit_employee.vue`
- ลบ: `php.api/delete_employee.php` และปุ่มลบใน `src/views/Employee.vue`

ตัวอย่าง CRUD ลูกค้ามีหน้า `src/views/Customer_crud.vue` และ API ใน `php.api/`
ที่ขึ้นต้นด้วย `show_customer`, `add_customer`, `update_customer` และ `delete_customer`

### 3. แสดงข้อมูลเป็นคอลัมน์

ดู `<table>`, `<thead>`, `<th>` และ `v-for` ใน `src/views/Employee.vue`
หรือ `src/views/Customer.vue` เพื่อดูการแสดงหัวคอลัมน์และข้อมูลแต่ละแถว

### 4. เมนูนำทาง

เมนูหลักและเมนูย่อย Product/Register อยู่ใน `src/components/Navbar.vue`
เส้นทางที่เมนูเปิดอยู่ใน `src/router/index.js`

## Project setup
```
npm install
```

### Database setup

Start Apache and MySQL in XAMPP, create a database named `db_shop`, and import
`php.api/db_shop.sql` using phpMyAdmin. The SQL file contains the schema and
sample product records, employee records, and the leave-request table. The
leave page is available at `/leave`; a requester selects an employee from the
employee list, submits a leave request, and can view requests for that employee.
A signed-in administrator can review all pending requests.
The assets API creates the `assets` table automatically when it is first requested.

### Compiles and hot-reloads for development
```
npm run serve
```

### Compiles and minifies for production
```
npm run build
```

### Customize configuration
See [Configuration Reference](https://cli.vuejs.org/config/).
