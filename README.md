# Task Management REST API

## Overview

This project is a RESTful Task Management API built with Laravel 12.

The application supports user authentication, multi-tenancy, task management, caching, background jobs, and automated testing while following Laravel best practices and clean architecture principles.

---

# Features

## Authentication

* User Registration
* User Login
* User Logout
* Token-based authentication using Laravel Sanctum

---

## Multi-Tenancy

Each user belongs to a single tenant (organization).

Every task is associated with a tenant, and users can only access tasks that belong to their own organization.

Tenant isolation is implemented using:

* Global Eloquent Scope (`TenantScope`)
* Reusable `BelongsToTenant` trait
* Laravel Authorization Policies (`TaskPolicy`)

This ensures complete data isolation between tenants.

---

## Task Management

The API supports full CRUD operations for tasks.

Each task contains:

* Title
* Description
* Status (`todo`, `in_progress`, `done`)
* Due Date

Supported endpoints:

* Create Task
* List Tasks
* View Task
* Update Task
* Delete Task

---

## Filtering & Searching

Task listing supports:

* Filter by status
* Search by title
* Pagination

Example:

```
GET /api/tasks?status=done

GET /api/tasks?search=laravel

GET /api/tasks?page=2
```

---

## Performance

### Redis Caching

Task listings are cached using Redis.

Cache keys are generated per tenant and include:

* Tenant ID
* Page
* Status filter
* Search keyword

Whenever a task is created, updated, or deleted, the tenant's cached task listings are automatically invalidated.

---

### Queue Jobs

A queued background job (`LogTaskActivity`) is dispatched whenever a task is:

* Created
* Updated
* Deleted

The job stores activity logs and simulates sending notifications without delaying the API response.

---

## Validation

Laravel Form Requests are used to validate every incoming request.

Examples include:

* RegisterRequest
* LoginRequest
* StoreTaskRequest
* UpdateTaskRequest

---

## API Resources

Laravel API Resources are used to format JSON responses.

This keeps response formatting separate from business logic and ensures a consistent API structure.

---

## Testing

Feature tests were written for:

### Authentication

* User Registration
* User Login
* Invalid Login
* User Logout

### Task Management

* Create Task
* List Tasks
* View Task
* Update Task
* Delete Task
* Filter by Status
* Search by Title
* Pagination

### Tenant Isolation

* Prevent listing another tenant's tasks
* Prevent viewing another tenant's tasks
* Prevent updating another tenant's tasks
* Prevent deleting another tenant's tasks

---

# Technologies Used

* PHP 8.x
* Laravel 12
* Laravel Sanctum
* Redis
* MySQL
* PHPUnit

---

# Installation

Clone the repository:

```bash
git clone <repository-url>

cd task-manager-api
```

Install dependencies:

```bash
composer install
```

Create the environment file:

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

Configure your database and Redis connection inside `.env`.

Run the migrations:

```bash
php artisan migrate
```

Start the application:

```bash
php artisan serve
```

Run the queue worker:

```bash
php artisan queue:work
```

---

# Running Tests

Run all automated tests:

```bash
php artisan test
```

---

# API Endpoints

## Authentication

| Method | Endpoint        |
| ------ | --------------- |
| POST   | `/api/register` |
| POST   | `/api/login`    |
| POST   | `/api/logout`   |

---

## Tasks

| Method | Endpoint          |
| ------ | ----------------- |
| GET    | `/api/tasks`      |
| POST   | `/api/tasks`      |
| GET    | `/api/tasks/{id}` |
| PUT    | `/api/tasks/{id}` |
| DELETE | `/api/tasks/{id}` |

---

# Project Structure

```
app
├── Http
│   ├── Controllers
│   ├── Requests
│   └── Resources
├── Jobs
├── Models
├── Policies
├── Scopes
├── Traits
```

The project separates responsibilities using Laravel best practices:

* Controllers handle HTTP requests.
* Form Requests handle validation.
* API Resources format responses.
* Policies handle authorization.
* Global Scopes enforce tenant isolation.
* Traits provide reusable tenant behavior.
* Jobs handle background processing.

---

# AI Usage

AI was used as a development assistant to discuss architecture, explain Laravel best practices, review implementation decisions, generate initial test scaffolding, and help debug issues during development.

All implementation decisions, code integration, testing, and final verification were completed manually.
