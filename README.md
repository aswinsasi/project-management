# Project Management System - Backend API

A Laravel-based RESTful API for managing projects, tasks, and team collaboration with role-based access control.

## Tech Stack

- **Framework:** Laravel 11.x
- **Authentication:** Laravel Sanctum (token-based)
- **Database:** MySQL / SQLite (for testing)
- **Queue:** Database driver (configurable)
- **Caching:** File/Redis (configurable)
- **Testing:** PHPUnit

## Architecture

```
app/
├── Http/
│   ├── Controllers/Api/     # REST API controllers
│   ├── Middleware/           # RoleMiddleware, LogActivity
│   ├── Requests/            # Form request validation
│   └── Resources/           # API resource transformers
├── Models/                  # Eloquent models with relationships
├── Services/                # Business logic (TaskAssignmentService)
├── Traits/                  # Reusable scopes (CommonQueryScopes)
├── Jobs/                    # Queued jobs (SendTaskAssignedNotification)
└── Notifications/           # Email notifications (TaskAssignedNotification)
```

## Setup Instructions

### 1. Clone & Install Dependencies

```bash
git clone <repository-url>
cd project-management-system
composer install
```

### 2. Environment Setup

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Configure Database

Edit `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=project_management
DB_USERNAME=root
DB_PASSWORD=your_password
```

### 4. Run Migrations & Seed Database

```bash
php artisan migrate
php artisan db:seed
```

This seeds: **3 admins, 3 managers, 5 users, 5 projects, 10 tasks, 10 comments**

All seeded users have the password: `password`

### 5. Start Queue Worker

```bash
php artisan queue:work
```

### 6. Start Development Server

```bash
php artisan serve
```

API is available at: `http://localhost:8000/api`

## Role-Based Access Control

| Role    | Permissions                                          |
|---------|------------------------------------------------------|
| Admin   | Full CRUD on Projects, view all                      |
| Manager | Full CRUD on Tasks, view projects                    |
| User    | View projects/tasks, update assigned tasks, comments |

## API Endpoints

### Authentication

| Method | Endpoint       | Description           | Auth Required |
|--------|----------------|-----------------------|---------------|
| POST   | /api/register  | Register new user     | No            |
| POST   | /api/login     | Login & get token     | No            |
| POST   | /api/logout    | Revoke current token  | Yes           |
| GET    | /api/me        | Get current user      | Yes           |

### Projects

| Method | Endpoint             | Description      | Role Required |
|--------|----------------------|------------------|---------------|
| GET    | /api/projects        | List all projects| Any           |
| GET    | /api/projects/{id}   | Show project     | Any           |
| POST   | /api/projects        | Create project   | Admin         |
| PUT    | /api/projects/{id}   | Update project   | Admin         |
| DELETE | /api/projects/{id}   | Delete project   | Admin         |

### Tasks

| Method | Endpoint                          | Description    | Role Required         |
|--------|-----------------------------------|----------------|-----------------------|
| GET    | /api/projects/{project_id}/tasks  | List tasks     | Any                   |
| GET    | /api/tasks/{id}                   | Show task      | Any                   |
| POST   | /api/projects/{project_id}/tasks  | Create task    | Manager/Admin         |
| PUT    | /api/tasks/{id}                   | Update task    | Manager/Assigned User |
| DELETE | /api/tasks/{id}                   | Delete task    | Manager/Admin         |

### Comments

| Method | Endpoint                       | Description     | Role Required |
|--------|--------------------------------|-----------------|---------------|
| GET    | /api/tasks/{task_id}/comments  | List comments   | Any           |
| POST   | /api/tasks/{task_id}/comments  | Add comment     | Any           |

### Query Parameters

- `?search=keyword` — Search projects/tasks by title
- `?status=pending|in-progress|done` — Filter tasks by status

## Authentication

All protected endpoints require a Bearer token in the Authorization header:

```
Authorization: Bearer {your_token}
```

## Running Tests

```bash
# Run all tests
php artisan test

# Run with coverage report
php artisan test --coverage

# Run specific test suite
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit
```

## Key Design Decisions

1. **Service Pattern**: `TaskAssignmentService` encapsulates task creation business logic, making it testable and reusable.
2. **Trait Pattern**: `CommonQueryScopes` provides `filterByStatus()` and `searchByTitle()` scopes reusable across models.
3. **Queued Notifications**: Task assignment emails are dispatched to a queue, keeping API responses fast.
4. **Caching**: Project listings are cached for 10 minutes with cache invalidation on writes.
5. **Activity Logging**: Custom middleware logs every API request for audit purposes.
6. **Form Requests**: All validation is handled in dedicated Request classes, keeping controllers clean.
7. **API Resources**: Consistent JSON response structure using Laravel Resources.

## Postman Collection

Import the included `postman_collection.json` file into Postman to test all endpoints.
