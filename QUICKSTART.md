# Quick Start Guide - Event Booking System

Get up and running with the Event Booking System in just 5 minutes!

## Prerequisites

- PHP 8.1+, Composer, MySQL installed
- Basic terminal/command line knowledge

---

## ⚡ 5-Minute Setup

### Step 1: Install & Configure (2 minutes)

```bash
# Clone and install
git clone https://github.com/yourusername/event-booking-system.git
cd event-booking-system
composer install

# Setup environment
cp .env.example .env
php artisan key:generate
```

Update `.env` with your database:
```env
DB_DATABASE=event_booking
DB_USERNAME=root
DB_PASSWORD=your_password
```

### Step 2: Database Setup (1 minute)

```bash
# Create database
mysql -u root -p -e "CREATE DATABASE event_booking"

# Run migrations and seed data
php artisan migrate --seed
```

### Step 3: Start Server (30 seconds)

```bash
# Terminal 1: Start Laravel
php artisan serve

# Terminal 2: Start Queue Worker (new window)
php artisan queue:work
```

🎉 **Done!** API is now running at `http://localhost:8000/api`

---

## 🧪 Quick Test (1.5 minutes)

### Test 1: Register a User (30 seconds)

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "1234567890",
    "role": "customer"
  }'
```

**Expected:** User created with token returned

### Test 2: Login (30 seconds)

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

**Copy the token from response!** Use it as `YOUR_TOKEN` below.

### Test 3: Browse Events (30 seconds)

```bash
curl http://localhost:8000/api/events \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Expected:** List of 5 seeded events

---

## 🚀 Using Postman (Recommended)

### Import Collection

1. Open Postman
2. Click **Import**
3. Select `event_booking_postman_collection.json`
4. Set collection variable `base_url` to `http://localhost:8000/api`

### Quick Workflow

1. **Register** → Copies token automatically
2. **Login** → Updates token
3. **Get Events** → Browse available events
4. **Create Booking** → Book a ticket
5. **Process Payment** → Complete payment (mocked)

---

## 📋 Seeded Data

After seeding, you have instant access to:

### Users (all password: `password`)

| Role | Email | Description |
|------|-------|-------------|
| Admin | admin@example.com | Full system access |
| Organizer | organizer1@example.com | Create/manage events |
| Organizer | organizer2@example.com | Create/manage events |
| Customer | customer1@example.com | Book tickets |
| Customer | customer2@example.com | Book tickets |

### Events

5 pre-created events:
- **Tech Conference 2024** (San Francisco) - 30 days ahead
- **Music Festival Summer** (Austin) - 45 days ahead
- **Business Summit 2024** (New York) - 60 days ahead
- **Art Exhibition** (Los Angeles) - 20 days ahead
- **Food & Wine Festival** (Miami) - 50 days ahead

Each event has 3 ticket types:
- **VIP**: $299.99 (50 available)
- **Standard**: $99.99 (200 available)
- **Economy**: $49.99 (300 available)

---

## 🎯 Quick Scenarios

### Scenario 1: Book a Ticket as Customer

```bash
# 1. Login as customer
TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"customer1@example.com","password":"password"}' \
  | jq -r '.token')

# 2. Get event list
curl -s http://localhost:8000/api/events \
  -H "Authorization: Bearer $TOKEN" | jq

# 3. Book a ticket (use ticket_id from event details)
curl -X POST http://localhost:8000/api/tickets/1/bookings \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "quantity": 2
  }' | jq

# 4. Process payment (use booking_id from response)
curl -X POST http://localhost:8000/api/bookings/1/payment \
  -H "Authorization: Bearer $TOKEN" | jq
```

### Scenario 2: Create Event as Organizer

```bash
# 1. Login as organizer
TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"organizer1@example.com","password":"password"}' \
  | jq -r '.token')

# 2. Create event
curl -X POST http://localhost:8000/api/events \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "My Amazing Event",
    "description": "An incredible experience",
    "date": "2024-12-31 18:00:00",
    "location": "Seattle, WA"
  }' | jq

# 3. Add tickets (use event_id from response)
curl -X POST http://localhost:8000/api/events/6/tickets \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "VIP",
    "price": 199.99,
    "quantity": 100
  }' | jq
```

### Scenario 3: Admin Access

```bash
# Login as admin (access all events and bookings)
TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}' \
  | jq -r '.token')

# View all events (including others' events)
curl http://localhost:8000/api/events \
  -H "Authorization: Bearer $TOKEN" | jq
```

---

## 🔑 Key Endpoints Summary

### Authentication
```bash
POST /api/register      # Create new user
POST /api/login         # Get auth token
POST /api/logout        # Invalidate token
GET  /api/me            # Get current user
```

### Events
```bash
GET    /api/events           # List all events
GET    /api/events/{id}      # Event details with tickets
POST   /api/events           # Create event (organizer)
PUT    /api/events/{id}      # Update event (organizer)
DELETE /api/events/{id}      # Delete event (organizer)
```

### Tickets
```bash
POST   /api/events/{id}/tickets  # Create ticket (organizer)
PUT    /api/tickets/{id}         # Update ticket (organizer)
DELETE /api/tickets/{id}         # Delete ticket (organizer)
```

### Bookings
```bash
POST /api/tickets/{id}/bookings   # Create booking (customer)
GET  /api/bookings                # My bookings (customer)
PUT  /api/bookings/{id}/cancel    # Cancel booking (customer)
```

### Payments
```bash
POST /api/bookings/{id}/payment  # Process payment (mocked)
GET  /api/payments/{id}          # Payment details
```

---

## 🔍 Common Commands

```bash
# View logs
tail -f storage/logs/laravel.log

# Clear caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear

# Reset database
php artisan migrate:fresh --seed

# Run tests
php artisan test

# Check routes
php artisan route:list

# Tinker (interactive shell)
php artisan tinker
```

---

## 🐛 Quick Troubleshooting

### Server won't start
```bash
php artisan config:clear
php artisan cache:clear
php artisan serve
```

### Database connection error
```bash
# Check .env settings
# Verify database exists
mysql -u root -p -e "SHOW DATABASES;"
```

### 419 CSRF errors
```bash
php artisan key:generate
php artisan config:clear
```

### Queue jobs not processing
```bash
php artisan queue:restart
php artisan queue:work
```

### Permissions error
```bash
chmod -R 775 storage bootstrap/cache
```

---

## 📊 Testing with Real Scenarios

### Complete Booking Flow

1. **Customer registers** → Gets token
2. **Browse events** → Find interesting event
3. **View event details** → See available tickets
4. **Create booking** → Select ticket and quantity
5. **Process payment** → Complete transaction
6. **Receive email** → Booking confirmation (check queue)
7. **View bookings** → See booking history

### Organizer Workflow

1. **Organizer logs in** → Gets token
2. **Create event** → Set title, date, location
3. **Add tickets** → Create VIP, Standard, Economy
4. **Manage event** → Update details if needed
5. **View bookings** → See who booked (through event details)

### Admin Tasks

1. **Admin logs in** → Full access token
2. **View all events** → See system-wide events
3. **Manage any event** → Edit/delete any event
4. **Monitor system** → Check logs and queues

---

## 🎓 Learning Path

Now that you're set up:

1. **Try all endpoints** using Postman collection
2. **Read [README.md](README.md)** for detailed API docs
3. **Review [ARCHITECTURE.md](ARCHITECTURE.md)** to understand the design
4. **Explore the code** in `app/` directory
5. **Run tests** to see how they work
6. **Customize** for your needs

---

## 📦 What You Get

After this 5-minute setup:

✅ Fully functional REST API  
✅ JWT authentication with Sanctum  
✅ Role-based access control (Admin, Organizer, Customer)  
✅ 5 sample events with tickets  
✅ 9 pre-created users  
✅ Email notifications (queued)  
✅ Payment processing (mocked)  
✅ Complete test suite  
✅ Postman collection for testing  

---

## 🚀 Next Steps

### Development
- Modify event/ticket attributes
- Add custom validation rules
- Implement real payment gateway
- Add file upload for event images
- Create event categories

### Production
- Configure SSL certificates
- Set up Redis for caching
- Configure real SMTP for emails
- Set up Supervisor for queues
- Enable API rate limiting
- Add monitoring (New Relic, Sentry)

---

## 💡 Pro Tips

1. **Use Postman** for testing - it's much faster than curl
2. **Keep queue worker running** to process notifications
3. **Check logs** if something doesn't work: `storage/logs/laravel.log`
4. **Use Tinker** for database queries: `php artisan tinker`
5. **Run tests often**: `php artisan test`
6. **Read responses** - they contain helpful error messages

---

## 🆘 Need Help?

- **Installation issues?** → Check [INSTALLATION.md](INSTALLATION.md)
- **API questions?** → Read [README.md](README.md)
- **Architecture questions?** → See [ARCHITECTURE.md](ARCHITECTURE.md)
- **Can't find something?** → Check [PROJECT_SUMMARY.md](PROJECT_SUMMARY.md)

---

**🎉 Congratulations!** You now have a working Event Booking System. Start exploring the API with Postman or dive into the code to customize it for your needs.

**Happy Coding!** 🚀
