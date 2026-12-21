# Task Manager — Back-End Programming Project

**Author:** Parvin Salahov  
**University:** UFAZ  
**Course:** Back-End Programming — L2 Computer Science

## Project Overview

Task Manager is a database-driven web application designed to help users create, organize, track, and manage their daily tasks. The application uses PHP, object-oriented programming, PDO, and a relational MySQL database.

## Live Demo

https://parvinsalahov.alwaysdata.net/

## Main Features

- Create, view, update, and delete tasks.
- Assign categories, priorities, statuses, and estimated durations to tasks.
- Assign multiple tags to a task.
- Update task status directly from the dashboard.
- Search tasks by title or description.
- Filter tasks by category, priority, status, and creation date.
- Sort tasks in ascending or descending order.
- Display task counts for individual statuses.
- Calculate completion rates and overdue task counts.
- Visualize task distributions by status, priority, and category.
- Export task data to CSV.
- Responsive user interface.
- Server-side input validation and error handling.
- Upcoming deadline reminders for tasks due within the next seven days.
- Printable task summaries with browser printing and PDF saving support.

## Technologies Used

| Technology | Purpose |
|---|---|
| PHP 8 | Server-side application logic |
| PDO | Secure database interaction |
| MySQL | Relational database management |
| HTML5 | Page structure |
| CSS3 | Styling and responsive layout |
| JavaScript | Client-side interactions |
| Chart.js | Statistical visualizations |
| Alwaysdata | Web hosting |
| GitHub | Source code version control |

## Project Structure

```text
backend-task-manager/
├── config/
│   ├── db.php
│   └── db.example.php
├── public/
│   ├── assets/
│   ├── index.php
│   ├── create.php
│   ├── edit.php
│   ├── delete.php
│   ├── stats.php
│   └── export_csv.php
├── src/
│   ├── bootstrap.php
│   ├── Task.php
│   ├── Category.php
│   ├── Priority.php
│   ├── Status.php
│   ├── Tag.php
│   ├── TaskRepository.php
│   └── view.php
├── sql/
│   ├── schema.sql
│   └── schema_hosting.sql
├── docs/
│   ├── ERD.pdf
│   ├── mockup.pdf
│   └── mockup.drawio
├── .gitignore
├── README.md
└── REPORT.md
```

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/ParvinSalahov/backend-task-manager.git
cd backend-task-manager
```

### 2. Database Setup

Two SQL scripts are provided:

- `sql/schema.sql`: Local database initialization.
- `sql/schema_hosting.sql`: Initialization of an existing hosting database.

Import the appropriate SQL file using MySQL or phpMyAdmin.

**Warning:** These scripts contain DROP TABLE statements. Use an empty development database or create a backup before importing.

### 3. Configure the Database

Copy `config/db.example.php` to `config/db.local.php`.

Update the configuration with your own database credentials.

The private configuration file is excluded from version control through `.gitignore`.

### 4. Start the Application

Ensure that PHP, MySQL, and the PDO MySQL extension are available.

Run the following command from the project root:

```bash
php -S localhost:8000 -t public
```

Open http://localhost:8000 in your browser.

## Database Design

The relational database contains seven tables:

- tasks
- categories
- priorities
- statuses
- estimated_times
- tags
- tasks_tags

The database uses primary keys, foreign keys, one-to-many relationships, and a many-to-many relationship between tasks and tags.

## Security

The application implements:

- PDO prepared statements.
- SQL injection prevention through parameterized queries.
- CSRF token validation.
- HTML output escaping.
- Server-side input validation.
- Secure session cookie configuration.
- Database transaction management.
- Exception handling.
- Private database configuration.
- Whitelisted sorting parameters.

## Documentation

- [Entity Relationship Diagram](docs/ERD.pdf)
- [Application Mockup](docs/mockup.pdf)
- [Editable Mockup](docs/mockup.drawio)
- [Technical Project Report](REPORT.md)

## Testing

All 17 PHP files, including the private local configuration file, passed PHP 8.3 syntax validation.

## Author

Parvin Salahov  
Computer Science Student — UFAZ

GitHub: https://github.com/ParvinSalahov

Developed as part of the Back-End Programming course.