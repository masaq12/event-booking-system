# Event Booking System - API Documentation

A comprehensive Laravel-based REST API for managing events, tickets, bookings, and payments with role-based access control.

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Technology Stack](#technology-stack)
- [Quick Start](#quick-start)
- [Authentication](#authentication)
- [API Endpoints](#api-endpoints)
- [Request/Response Examples](#requestresponse-examples)
- [Error Handling](#error-handling)
- [Rate Limiting](#rate-limiting)
- [Testing](#testing)
- [Deployment](#deployment)

---

## Overview

The Event Booking System is a robust backend API that enables event organizers to create and manage events, customers to discover and book tickets, and administrators to oversee the entire platform. Built with Laravel 10.x, it features JWT authentication, role-based permissions, queued notifications, and comprehensive testing.

### System Capabilities

- **Multi-role User Management**: Admin, Organizer, and Customer roles
- **Event Management**: Create, update, delete, and discover events
- **Ticket System**: Multiple ticket types per event with inventory management
- **Booking Engine**: Real-time booking with double-booking prevention
- **Payment Processing**: Mocked payment gateway integration
- **Notifications**: Email notifications for booking confirmations
- **Caching**: Optimized event listings with cache layer
- **Queue System**: Background job processing for emails
- **API Documentation**: Complete Postman collection included

---

## Features

### Core Features

✅ **Authentication & Authorization**
- User registration with validation
- JWT token-based authentication (Laravel Sanctum)
- Role-based access control (RBAC)
- Token refresh and revocation

✅ **Event Management**
- CRUD operations for events
- Search and filtering (by date, location, title)
- Pagination support
- Event ownership validation

✅ **Ticket Management**
- Multiple ticket types per event (VIP, Standard, Economy, etc.)
- Price and quantity management
- Inventory tracking
- Ticket availability checks

✅ **Booking System**
- Real-time booking creation
- Quantity validation
- Double-booking prevention middleware
- Booking status tracking (pending, confirmed, cancelled)
- Booking cancellation

✅ **Payment Processing**
- Mocked payment service
- Payment status tracking (success, failed, refunded)
- Transaction history
- Payment validation

✅ **Notifications**
- Email notifications on booking confirmation
- Queued email processing
- Customizable email templates

✅ **Advanced Features**
- Query scopes trait for reusable filters
- Service layer architecture
- Database transactions
- Cache management
- API rate limiting
- Comprehensive error handling

---

## Technology Stack

### Backend
- **Framework**: Laravel 10.x
- **PHP Version**: 8.1+
- **Database**: MySQL 8.0+ / MariaDB 10.3+
- **Authentication**: Laravel Sanctum (API tokens)
- **Queue**: Database driver (configurable to Redis/Beanstalkd)
- **Cache**: File driver (configurable to Redis/Memcached)
- **Email**: SMTP (configurable)

### Development Tools
- **Testing**: PHPUnit with Laravel testing utilities
- **API Testing**: Postman collection included
- **Code Quality**: Laravel Pint for code formatting
- **Debugging**: Laravel Telescope (optional)
- **Version Control**: Git

### Key Laravel Packages
- `laravel/sanctum` - API authentication
- `laravel/tinker` - Interactive REPL
- Laravel built-in queue system
- Laravel notification system
- Laravel cache system

---

## Quick Start

### Installation

```bash
# Clone repository
git clone https://github.com/yourusername/event-booking-system.git
cd event-booking-system

# Install dependencies
composer install

# Environment setup
cp .env.example .env
php artisan key:generate

# Configure database in .env
DB_DATABASE=event_booking
DB_USERNAME=root
DB_PASSWORD=your_password

# Run migrations and seed
php artisan migrate --seed

# Start server
php artisan serve

# Start queue worker (separate terminal)
php artisan queue:work
```

**Quick Test:**
```bash
curl http://localhost:8000/api/health
# Expected: {"status":"ok","timestamp":"2024-01-01T12:00:00.000000Z"}
```

👉 See [QUICKSTART.md](QUICKSTART.md) for a 5-minute tutorial  
👉 See [INSTALLATION.md](INSTALLATION.md) for detailed setup

---

## Authentication

### Overview

The API uses **Laravel Sanctum** for token-based authentication. After registration or login, clients receive an API token that must be included in the `Authorization` header for protected endpoints.

### Authentication Flow

```
1. Register/Login → Receive Token
2. Include Token in Headers → Access Protected Routes
3. Logout → Revoke Token
```

### Token Usage

**Header Format:**
```
Authorization: Bearer YOUR_TOKEN_HERE
```

**Token Lifespan:**
- Tokens do not expire by default
- Tokens can be manually revoked via logout
- Multiple tokens per user supported

---

## API Endpoints

### Base URL

```
http://localhost:8000/api
```

---

### Authentication Endpoints

#### Register User

Create a new user account.

**Endpoint:** `POST /api/register`

**Access:** Public

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "phone": "1234567890",
  "role": "customer"
}
```

**Validation Rules:**
- `name`: required, string, max:255
- `email`: required, email, unique:users
- `password`: required, string, min:8, confirmed
- `phone`: required, string, max:20
- `role`: required, enum: admin, organizer, customer

**Success Response (201):**
```json
{
  "message": "User registered successfully",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "1234567890",
    "role": "customer",
    "created_at": "2024-01-01T12:00:00.000000Z",
    "updated_at": "2024-01-01T12:00:00.000000Z"
  },
  "token": "1|abcdef123456..."
}
```

**Error Response (422):**
```json
{
  "message": "The email has already been taken.",
  "errors": {
    "email": [
      "The email has already been taken."
    ]
  }
}
```

---

#### Login

Authenticate user and receive API token.

**Endpoint:** `POST /api/login`

**Access:** Public

**Request Body:**
```json
{
  "email": "john@example.com",
  "password": "password123"
}
```

**Validation Rules:**
- `email`: required, email
- `password`: required, string

**Success Response (200):**
```json
{
  "message": "Login successful",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "1234567890",
    "role": "customer"
  },
  "token": "1|abcdef123456..."
}
```

**Error Response (401):**
```json
{
  "message": "Invalid credentials"
}
```

---

#### Logout

Revoke current authentication token.

**Endpoint:** `POST /api/logout`

**Access:** Protected (requires authentication)

**Headers:**
```
Authorization: Bearer YOUR_TOKEN
```

**Success Response (200):**
```json
{
  "message": "Logged out successfully"
}
```

---

#### Get Current User

Retrieve authenticated user's information.

**Endpoint:** `GET /api/me`

**Access:** Protected

**Headers:**
```
Authorization: Bearer YOUR_TOKEN
```

**Success Response (200):**
```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@example.com",
  "phone": "1234567890",
  "role": "customer",
  "created_at": "2024-01-01T12:00:00.000000Z",
  "updated_at": "2024-01-01T12:00:00.000000Z"
}
```

---

### Event Endpoints

#### List All Events

Retrieve paginated list of events with filtering and search.

**Endpoint:** `GET /api/events`

**Access:** Protected

**Query Parameters:**
- `page`: Page number (default: 1)
- `per_page`: Items per page (default: 15)
- `search`: Search in title and description
- `date_from`: Filter events from date (YYYY-MM-DD)
- `date_to`: Filter events to date (YYYY-MM-DD)
- `location`: Filter by location

**Example Requests:**
```bash
# Basic request
GET /api/events

# With pagination
GET /api/events?page=2&per_page=10

# With search
GET /api/events?search=music

# With date filter
GET /api/events?date_from=2024-12-01&date_to=2024-12-31

# With location filter
GET /api/events?location=New York

# Combined filters
GET /api/events?search=conference&date_from=2024-12-01&location=San Francisco
```

**Success Response (200):**
```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "title": "Tech Conference 2024",
      "description": "Annual technology conference",
      "date": "2024-12-15T10:00:00.000000Z",
      "location": "San Francisco, CA",
      "created_by": 2,
      "organizer": {
        "id": 2,
        "name": "John Organizer",
        "email": "organizer1@example.com"
      },
      "tickets_count": 3,
      "created_at": "2024-01-01T12:00:00.000000Z",
      "updated_at": "2024-01-01T12:00:00.000000Z"
    }
  ],
  "first_page_url": "http://localhost:8000/api/events?page=1",
  "from": 1,
  "last_page": 2,
  "last_page_url": "http://localhost:8000/api/events?page=2",
  "next_page_url": "http://localhost:8000/api/events?page=2",
  "path": "http://localhost:8000/api/events",
  "per_page": 15,
  "prev_page_url": null,
  "to": 15,
  "total": 25
}
```

**Cache:** Results cached for 1 hour (configurable)

---

#### Get Event Details

Retrieve single event with all tickets.

**Endpoint:** `GET /api/events/{id}`

**Access:** Protected

**Success Response (200):**
```json
{
  "id": 1,
  "title": "Tech Conference 2024",
  "description": "Annual technology conference featuring the latest innovations",
  "date": "2024-12-15T10:00:00.000000Z",
  "location": "San Francisco, CA",
  "created_by": 2,
  "organizer": {
    "id": 2,
    "name": "John Organizer",
    "email": "organizer1@example.com",
    "phone": "1234567890"
  },
  "tickets": [
    {
      "id": 1,
      "type": "VIP",
      "price": "299.99",
      "quantity": 50,
      "available": 45,
      "event_id": 1,
      "created_at": "2024-01-01T12:00:00.000000Z",
      "updated_at": "2024-01-01T12:00:00.000000Z"
    },
    {
      "id": 2,
      "type": "Standard",
      "price": "99.99",
      "quantity": 200,
      "available": 180,
      "event_id": 1,
      "created_at": "2024-01-01T12:00:00.000000Z",
      "updated_at": "2024-01-01T12:00:00.000000Z"
    }
  ],
  "created_at": "2024-01-01T12:00:00.000000Z",
  "updated_at": "2024-01-01T12:00:00.000000Z"
}
```

**Error Response (404):**
```json
{
  "message": "Event not found"
}
```

---

#### Create Event

Create a new event (Organizer/Admin only).

**Endpoint:** `POST /api/events`

**Access:** Protected (Organizer, Admin)

**Request Body:**
```json
{
  "title": "My Amazing Event",
  "description": "An incredible experience you won't forget",
  "date": "2024-12-31T18:00:00",
  "location": "Seattle, WA"
}
```

**Validation Rules:**
- `title`: required, string, max:255
- `description`: required, string
- `date`: required, date, after:now
- `location`: required, string, max:255

**Success Response (201):**
```json
{
  "message": "Event created successfully",
  "event": {
    "id": 6,
    "title": "My Amazing Event",
    "description": "An incredible experience you won't forget",
    "date": "2024-12-31T18:00:00.000000Z",
    "location": "Seattle, WA",
    "created_by": 2,
    "organizer": {
      "id": 2,
      "name": "John Organizer",
      "email": "organizer1@example.com"
    },
    "created_at": "2024-01-01T12:00:00.000000Z",
    "updated_at": "2024-01-01T12:00:00.000000Z"
  }
}
```

**Error Response (403):**
```json
{
  "message": "Unauthorized. Only organizers and admins can create events."
}
```

---

#### Update Event

Update existing event (Owner/Admin only).

**Endpoint:** `PUT /api/events/{id}`

**Access:** Protected (Event Owner, Admin)

**Request Body:**
```json
{
  "title": "Updated Event Title",
  "description": "Updated description",
  "date": "2025-01-15T18:00:00",
  "location": "Portland, OR"
}
```

**Validation Rules:** Same as Create Event (all fields optional)

**Success Response (200):**
```json
{
  "message": "Event updated successfully",
  "event": {
    "id": 6,
    "title": "Updated Event Title",
    "description": "Updated description",
    "date": "2025-01-15T18:00:00.000000Z",
    "location": "Portland, OR",
    "created_by": 2,
    "updated_at": "2024-01-01T13:00:00.000000Z"
  }
}
```

**Error Response (403):**
```json
{
  "message": "Unauthorized. You can only update your own events."
}
```

---

#### Delete Event

Delete event (Owner/Admin only).

**Endpoint:** `DELETE /api/events/{id}`

**Access:** Protected (Event Owner, Admin)

**Success Response (200):**
```json
{
  "message": "Event deleted successfully"
}
```

**Error Response (403):**
```json
{
  "message": "Unauthorized. You can only delete your own events."
}
```

**Error Response (409):**
```json
{
  "message": "Cannot delete event with existing bookings"
}
```

---

### Ticket Endpoints

#### Create Ticket

Add ticket to event (Event Owner/Admin only).

**Endpoint:** `POST /api/events/{event_id}/tickets`

**Access:** Protected (Event Owner, Admin)

**Request Body:**
```json
{
  "type": "VIP",
  "price": 299.99,
  "quantity": 100
}
```

**Validation Rules:**
- `type`: required, string, max:50
- `price`: required, numeric, min:0
- `quantity`: required, integer, min:1

**Success Response (201):**
```json
{
  "message": "Ticket created successfully",
  "ticket": {
    "id": 16,
    "type": "VIP",
    "price": "299.99",
    "quantity": 100,
    "event_id": 6,
    "created_at": "2024-01-01T12:00:00.000000Z",
    "updated_at": "2024-01-01T12:00:00.000000Z"
  }
}
```

---

#### Update Ticket

Update ticket details (Event Owner/Admin only).

**Endpoint:** `PUT /api/tickets/{id}`

**Access:** Protected (Event Owner, Admin)

**Request Body:**
```json
{
  "type": "Premium VIP",
  "price": 349.99,
  "quantity": 150
}
```

**Validation Rules:** Same as Create Ticket (all fields optional)

**Success Response (200):**
```json
{
  "message": "Ticket updated successfully",
  "ticket": {
    "id": 16,
    "type": "Premium VIP",
    "price": "349.99",
    "quantity": 150,
    "event_id": 6,
    "updated_at": "2024-01-01T13:00:00.000000Z"
  }
}
```

---

#### Delete Ticket

Delete ticket (Event Owner/Admin only).

**Endpoint:** `DELETE /api/tickets/{id}`

**Access:** Protected (Event Owner, Admin)

**Success Response (200):**
```json
{
  "message": "Ticket deleted successfully"
}
```

**Error Response (409):**
```json
{
  "message": "Cannot delete ticket with existing bookings"
}
```

---

### Booking Endpoints

#### Create Booking

Book tickets for an event (Customer only).

**Endpoint:** `POST /api/tickets/{ticket_id}/bookings`

**Access:** Protected (Customer)

**Request Body:**
```json
{
  "quantity": 2
}
```

**Validation Rules:**
- `quantity`: required, integer, min:1

**Success Response (201):**
```json
{
  "message": "Booking created successfully",
  "booking": {
    "id": 1,
    "user_id": 5,
    "ticket_id": 1,
    "quantity": 2,
    "status": "pending",
    "total_amount": "599.98",
    "ticket": {
      "id": 1,
      "type": "VIP",
      "price": "299.99",
      "event": {
        "id": 1,
        "title": "Tech Conference 2024",
        "date": "2024-12-15T10:00:00.000000Z",
        "location": "San Francisco, CA"
      }
    },
    "created_at": "2024-01-01T12:00:00.000000Z",
    "updated_at": "2024-01-01T12:00:00.000000Z"
  }
}
```

**Error Response (400):**
```json
{
  "message": "Insufficient tickets available"
}
```

**Error Response (409):**
```json
{
  "message": "You already have a pending booking for this ticket"
}
```

**Note:** PreventDoubleBooking middleware prevents multiple pending bookings

---

#### List My Bookings

Get all bookings for authenticated customer.

**Endpoint:** `GET /api/bookings`

**Access:** Protected (Customer)

**Query Parameters:**
- `status`: Filter by status (pending, confirmed, cancelled)

**Example:**
```bash
GET /api/bookings?status=confirmed
```

**Success Response (200):**
```json
{
  "bookings": [
    {
      "id": 1,
      "user_id": 5,
      "ticket_id": 1,
      "quantity": 2,
      "status": "confirmed",
      "total_amount": "599.98",
      "ticket": {
        "id": 1,
        "type": "VIP",
        "price": "299.99",
        "event": {
          "id": 1,
          "title": "Tech Conference 2024",
          "date": "2024-12-15T10:00:00.000000Z",
          "location": "San Francisco, CA"
        }
      },
      "payment": {
        "id": 1,
        "amount": "599.98",
        "status": "success"
      },
      "created_at": "2024-01-01T12:00:00.000000Z",
      "updated_at": "2024-01-01T12:15:00.000000Z"
    }
  ]
}
```

---

#### Cancel Booking

Cancel a booking (Customer only).

**Endpoint:** `PUT /api/bookings/{id}/cancel`

**Access:** Protected (Customer, Booking Owner)

**Success Response (200):**
```json
{
  "message": "Booking cancelled successfully",
  "booking": {
    "id": 1,
    "user_id": 5,
    "ticket_id": 1,
    "quantity": 2,
    "status": "cancelled",
    "updated_at": "2024-01-01T13:00:00.000000Z"
  }
}
```

**Error Response (400):**
```json
{
  "message": "Cannot cancel booking with status: confirmed"
}
```

**Note:** Only pending bookings can be cancelled

---

### Payment Endpoints

#### Process Payment

Process payment for a booking (mocked).

**Endpoint:** `POST /api/bookings/{booking_id}/payment`

**Access:** Protected (Customer, Booking Owner)

**Success Response (200):**
```json
{
  "message": "Payment processed successfully",
  "payment": {
    "id": 1,
    "booking_id": 1,
    "amount": "599.98",
    "status": "success",
    "created_at": "2024-01-01T12:15:00.000000Z",
    "updated_at": "2024-01-01T12:15:00.000000Z"
  },
  "booking": {
    "id": 1,
    "status": "confirmed",
    "total_amount": "599.98"
  }
}
```

**Error Response (400):**
```json
{
  "message": "Booking already has a payment"
}
```

**Error Response (402):**
```json
{
  "message": "Payment failed. Please try again.",
  "payment": {
    "id": 1,
    "status": "failed"
  }
}
```

**Note:** Payment simulation has 80% success rate. Email notification queued on success.

---

#### Get Payment Details

Retrieve payment information.

**Endpoint:** `GET /api/payments/{id}`

**Access:** Protected (Payment Owner, Admin)

**Success Response (200):**
```json
{
  "id": 1,
  "booking_id": 1,
  "amount": "599.98",
  "status": "success",
  "booking": {
    "id": 1,
    "user_id": 5,
    "ticket_id": 1,
    "quantity": 2,
    "status": "confirmed",
    "ticket": {
      "id": 1,
      "type": "VIP",
      "price": "299.99",
      "event": {
        "id": 1,
        "title": "Tech Conference 2024",
        "date": "2024-12-15T10:00:00.000000Z"
      }
    }
  },
  "created_at": "2024-01-01T12:15:00.000000Z",
  "updated_at": "2024-01-01T12:15:00.000000Z"
}
```

---

## Request/Response Examples

### Complete Booking Flow

```bash
# 1. Register
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Jane Customer",
    "email": "jane@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "9876543210",
    "role": "customer"
  }'
# Save the token from response

# 2. Browse Events
curl -X GET http://localhost:8000/api/events \
  -H "Authorization: Bearer YOUR_TOKEN"

# 3. View Event Details
curl -X GET http://localhost:8000/api/events/1 \
  -H "Authorization: Bearer YOUR_TOKEN"

# 4. Book Tickets
curl -X POST http://localhost:8000/api/tickets/1/bookings \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"quantity": 2}'
# Save booking_id from response

# 5. Process Payment
curl -X POST http://localhost:8000/api/bookings/1/payment \
  -H "Authorization: Bearer YOUR_TOKEN"

# 6. View My Bookings
curl -X GET http://localhost:8000/api/bookings \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Create Event and Tickets Flow

```bash
# 1. Login as Organizer
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "organizer1@example.com",
    "password": "password"
  }'
# Save the token

# 2. Create Event
curl -X POST http://localhost:8000/api/events \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Rock Concert 2024",
    "description": "Biggest rock concert of the year",
    "date": "2024-12-31T20:00:00",
    "location": "Madison Square Garden, NY"
  }'
# Save event_id from response

# 3. Create VIP Tickets
curl -X POST http://localhost:8000/api/events/6/tickets \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "VIP",
    "price": 499.99,
    "quantity": 50
  }'

# 4. Create Standard Tickets
curl -X POST http://localhost:8000/api/events/6/tickets \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "Standard",
    "price": 199.99,
    "quantity": 200
  }'
```

---

## Error Handling

### Standard Error Response Format

All errors follow a consistent format:

```json
{
  "message": "Error description",
  "errors": {
    "field_name": [
      "Specific error message"
    ]
  }
}
```

### HTTP Status Codes

| Code | Meaning | Usage |
|------|---------|-------|
| 200 | OK | Successful GET, PUT, DELETE |
| 201 | Created | Successful POST (resource created) |
| 400 | Bad Request | Invalid request data |
| 401 | Unauthorized | Missing or invalid token |
| 403 | Forbidden | Insufficient permissions |
| 404 | Not Found | Resource doesn't exist |
| 409 | Conflict | Resource conflict (e.g., double booking) |
| 422 | Unprocessable Entity | Validation failed |
| 429 | Too Many Requests | Rate limit exceeded |
| 500 | Internal Server Error | Server error |

### Common Error Scenarios

**Validation Error (422):**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password must be at least 8 characters."]
  }
}
```

**Authentication Error (401):**
```json
{
  "message": "Unauthenticated."
}
```

**Authorization Error (403):**
```json
{
  "message": "Unauthorized. You can only update your own events."
}
```

**Not Found Error (404):**
```json
{
  "message": "Event not found"
}
```

**Business Logic Error (400):**
```json
{
  "message": "Insufficient tickets available"
}
```

---

## Rate Limiting

### Default Limits

- **Unauthenticated requests**: 60 requests per minute
- **Authenticated requests**: 60 requests per minute per user
- **Configurable** via `.env`: `API_RATE_LIMIT=60`

### Rate Limit Headers

Each response includes rate limit information:

```
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 59
X-RateLimit-Reset: 1640000000
```

### Rate Limit Exceeded Response (429)

```json
{
  "message": "Too Many Requests"
}
```

---

## Testing

### Running Tests

```bash
# Run all tests
php artisan test

# Run specific test suite
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit

# Run specific test file
php artisan test tests/Feature/AuthenticationTest.php

# Run with coverage
php artisan test --coverage

# Run with detailed output
php artisan test --verbose
```

### Test Structure

```
tests/
├── Feature/
│   ├── AuthenticationTest.php
│   ├── EventManagementTest.php
│   ├── TicketManagementTest.php
│   ├── BookingTest.php
│   └── PaymentTest.php
└── Unit/
    └── PaymentServiceTest.php
```

### Test Coverage

- ✅ User Registration
- ✅ User Login/Logout
- ✅ Event CRUD Operations
- ✅ Ticket CRUD Operations
- ✅ Booking Creation
- ✅ Booking Cancellation
- ✅ Payment Processing
- ✅ Role-based Permissions
- ✅ Double Booking Prevention
- ✅ Notification Queuing

### Sample Test Output

```
PASS  Tests\Feature\AuthenticationTest
✓ user can register successfully
✓ user can login with valid credentials
✓ user cannot login with invalid credentials
✓ user can logout

PASS  Tests\Feature\BookingTest
✓ customer can create booking
✓ customer cannot book twice for same ticket
✓ customer can cancel pending booking

Tests:  25 passed
Time:   5.23s
```

---

## Deployment

### Production Checklist

- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `APP_DEBUG=false`
- [ ] Generate secure `APP_KEY`
- [ ] Configure production database
- [ ] Set up SSL certificates
- [ ] Configure production mail server
- [ ] Set up Redis for cache/queue (recommended)
- [ ] Configure Supervisor for queue workers
- [ ] Set up cron for scheduled tasks
- [ ] Run optimization commands
- [ ] Set proper file permissions
- [ ] Configure backup strategy
- [ ] Set up monitoring (Sentry, New Relic)
- [ ] Configure API rate limiting
- [ ] Test all critical paths

### Optimization Commands

```bash
# Production optimizations
composer install --optimize-autoloader --no-dev
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

### Supervisor Configuration

Create `/etc/supervisor/conf.d/event-booking-worker.conf`:

```ini
[program:event-booking-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/project/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/project/storage/logs/worker.log
stopwaitsecs=3600
```

### Cron Configuration

```bash
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

---

## Architecture & Design

For detailed system architecture, design patterns, and technical decisions, see:

👉 [ARCHITECTURE.md](ARCHITECTURE.md) - Complete system design documentation

---

## Project Information

For project overview, setup summary, and quick reference:

👉 [PROJECT_SUMMARY.md](PROJECT_SUMMARY.md) - Project summary and reference

---

## Additional Resources

### Postman Collection

Import the provided Postman collection for easy API testing:
- File: `event_booking_postman_collection.json`
- Includes all endpoints with pre-configured requests
- Environment variables for easy switching between environments

### Documentation Files

- **INSTALLATION.md** - Detailed installation guide
- **QUICKSTART.md** - 5-minute quick start tutorial
- **ARCHITECTURE.md** - System design and architecture
- **PROJECT_SUMMARY.md** - Project overview and summary

### Laravel Resources

- [Laravel Documentation](https://laravel.com/docs)
- [Laravel Sanctum](https://laravel.com/docs/sanctum)
- [Laravel Queues](https://laravel.com/docs/queues)
- [Laravel Testing](https://laravel.com/docs/testing)

---

## License

This project is licensed under the MIT License.

---

## Support

For issues, questions, or contributions:
- GitHub Issues: [Create Issue](https://github.com/yourusername/event-booking-system/issues)
- Documentation: This README and related docs
- Email: support@example.com

---

**Built with ❤️ using Laravel**
