# Task Manager — Technical Project Report

**Author:** Parvin Salahov L2 CS

- The application is developed using native PHP 8, MySQL, PDO, HTML5, CSS3 and JavaScript.
- The architecture separates configuration, business logic, database access and presentation.
- Object-oriented PHP classes represent Task, Category, Priority, Status and Tag entities.
- TaskRepository centralizes CRUD operations, database queries and statistical calculations.
- The relational database contains seven tables with primary and foreign keys.
- Lookup tables avoid repeated values, while tasks_tags implements a many-to-many relationship.
- Database transactions maintain consistency when creating or updating tasks and tags.
- PDO prepared statements and parameter binding help prevent SQL injection.
- Server-side validation and HTML output escaping protect data integrity and help prevent XSS.
- PHP sessions provide CSRF protection and feedback messages.
- Private database credentials are excluded from version control using .gitignore.
- Search, filtering, sorting and statistical calculations are performed through PHP and SQL.
- Original enhancements include CSV export, overdue indicators, completion rates, direct status updates, upcoming deadline reminders and printable task summaries.
- The interface uses responsive CSS Grid, Flexbox and Chart.js visualizations.
- The application was tested locally and deployed at https://parvinsalahov.alwaysdata.net/.