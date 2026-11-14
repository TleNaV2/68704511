# 68704511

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
