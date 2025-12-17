# SPSB Admin Dashboard - Project Overview

**Version:** 1.0
**Date:** 2025-12-17
**Backend Repository:** `spsb-admin`
**Frontend Repository:** `spsb` (Landing Page)

---

## 1. System Architecture

### High-Level Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                     CLIENT BROWSERS                              │
└─────────────────────────────────────────────────────────────────┘
         │                                      │
         │                                      │
         ▼                                      ▼
┌──────────────────────┐           ┌──────────────────────┐
│   Landing Page       │           │   Admin Dashboard     │
│   spsb.example.com   │           │  admin.spsb.com      │
│   (Vue 3 + Vite)     │           │  (Laravel 12 + Vue)  │
└──────────────────────┘           └──────────────────────┘
         │                                      │
         │                                      │
         └──────────────┬───────────────────────┘
                        │
                        ▼
            ┌───────────────────────┐
            │   Laravel Backend API  │
            │   (REST API + Auth)    │
            └───────────────────────┘
                        │
                        ▼
            ┌───────────────────────┐
            │   PostgreSQL Database  │
            └───────────────────────┘
```

### Communication Flow

1. **Landing Page → Backend API**
   - User fills booking form on Event Spaces page
   - POST request to `/api/bookings` endpoint
   - No authentication required (public endpoint)
   - CORS enabled for cross-domain requests

2. **Admin Dashboard → Backend API**
   - Authenticated requests with Laravel Sanctum tokens
   - Full CRUD operations on bookings, users, technicians
   - Role-based authorization (superadmin, admin, technician)

---

## 2. Database Schema

### Core Tables

#### `users`
```sql
- id: bigint (PK)
- name: string
- email: string (unique)
- email_verified_at: timestamp (nullable)
- password: string (hashed)
- role: enum('superadmin', 'admin', 'technician')
- phone: string (nullable)
- is_active: boolean (default: true)
- created_at: timestamp
- updated_at: timestamp
- deleted_at: timestamp (soft delete)
```

#### `event_spaces`
```sql
- id: bigint (PK)
- name: string ('CASSIA' or 'Mini CASSIA')
- slug: string (unique)
- capacity: integer
- size_sqft: integer
- description: text
- full_description: text
- amenities: json (array of strings)
- ideal_for: json (array of strings)
- is_active: boolean (default: true)
- created_at: timestamp
- updated_at: timestamp
```

#### `bookings`
```sql
- id: bigint (PK)
- booking_reference: string (unique, auto-generated: BKG-YYYYMMDD-XXXX)
- event_space_id: bigint (FK → event_spaces.id)
- full_name: string
- email: string
- phone: string
- organization: string (nullable)
- event_date: date
- event_start_time: time (nullable, added for admin)
- event_end_time: time (nullable, added for admin)
- guest_count: integer
- event_type: enum('conference', 'seminar', 'corporate', 'wedding', 'birthday', 'meeting', 'other')
- additional_details: text (nullable)
- status: enum('pending', 'confirmed', 'cancelled', 'completed')
- notes: text (nullable, admin notes)
- created_by: bigint (nullable, FK → users.id, if created by admin)
- approved_by: bigint (nullable, FK → users.id)
- approved_at: timestamp (nullable)
- created_at: timestamp
- updated_at: timestamp
- deleted_at: timestamp (soft delete)
```

#### `booking_technicians` (Pivot Table)
```sql
- id: bigint (PK)
- booking_id: bigint (FK → bookings.id)
- technician_id: bigint (FK → users.id where role='technician')
- assigned_by: bigint (FK → users.id, who assigned this technician)
- assigned_at: timestamp
- notes: text (nullable)
- created_at: timestamp
- updated_at: timestamp

Constraints:
- unique(booking_id, technician_id) - prevent duplicate assignments
- check: technician_id must be user with role='technician'
- check: minimum 1, maximum 3 technicians per booking (enforced at application level)
```

#### `activity_logs`
```sql
- id: bigint (PK)
- user_id: bigint (FK → users.id, nullable for public actions)
- subject_type: string (Booking, User, etc.)
- subject_id: bigint
- action: string ('created', 'updated', 'deleted', 'assigned', etc.)
- description: text
- properties: json (old/new values)
- ip_address: string
- user_agent: text
- created_at: timestamp
```

### Relationships

- `bookings` → `event_spaces` (many-to-one)
- `bookings` → `users` (many-to-one via created_by, approved_by)
- `bookings` → `users` (many-to-many via booking_technicians for technicians)
- `activity_logs` → polymorphic to any model

---

## 3. User Roles & Permissions

### Role Hierarchy

#### **Superadmin**
Full system access. Can:
- Manage all users (create, update, delete, change roles)
- Manage all bookings (CRUD operations)
- Manage event spaces (CRUD operations)
- Assign/unassign any technician to bookings
- View all activity logs
- Access system settings
- Generate reports and analytics
- Export data

#### **Admin**
Can:
- Manage bookings (CRUD operations)
- Assign/unassign technicians to bookings
- View and update own profile
- View all technicians
- Approve/reject booking requests
- View activity logs (limited to booking-related)
- Generate reports (limited)

#### **Technician**
Can:
- View bookings assigned to them
- View booking details (read-only)
- Update their availability status
- View their own activity logs
- Update own profile

### Permission Matrix

| Action | Superadmin | Admin | Technician |
|--------|------------|-------|------------|
| View all bookings | ✅ | ✅ | ❌ |
| View own bookings | ✅ | ✅ | ✅ |
| Create booking | ✅ | ✅ | ❌ |
| Update booking | ✅ | ✅ | ❌ |
| Delete booking | ✅ | ✅ | ❌ |
| Assign technician | ✅ | ✅ | ❌ |
| Manage users | ✅ | ❌ | ❌ |
| Manage event spaces | ✅ | ❌ | ❌ |
| View reports | ✅ | ✅ (limited) | ❌ |
| System settings | ✅ | ❌ | ❌ |

---

## 4. Core Features

### 4.1 Booking Management

**Public Booking Submission (from Landing Page)**
- Endpoint: `POST /api/bookings`
- No authentication required
- Creates booking with status: `pending`
- Sends confirmation email to customer
- Sends notification to admins

**Admin Booking Management**
- Calendar view with FullCalendar.js
- List view with filters (status, date range, space, technician)
- Booking details modal/page
- Status workflow: pending → confirmed → completed (or cancelled)
- Email notifications on status changes

### 4.2 Technician Assignment

**Assignment Rules**
- Minimum: 1 technician per booking
- Maximum: 3 technicians per booking
- Any role (superadmin, admin, technician) can view technicians
- Only superadmin/admin can assign/unassign

**Assignment Interface**
- Multi-select dropdown with technician list
- Shows technician availability status
- Validation: prevents assigning same technician twice
- Validation: enforces min/max constraints
- Sends notification to assigned technicians

### 4.3 Calendar View

**FullCalendar Integration**
- Month/Week/Day views
- Color-coded by status:
  - Pending: Yellow/Orange
  - Confirmed: Green
  - Cancelled: Red
  - Completed: Gray
- Click event → Opens booking details modal
- Drag & drop to reschedule (admin only)
- Filter by event space, technician, status

### 4.4 User Management (Superadmin Only)

- CRUD operations for users
- Role assignment
- Active/inactive status toggle
- Password reset functionality
- User activity history

### 4.5 Dashboard Analytics

**Superadmin Dashboard**
- Total bookings (current month/year)
- Revenue metrics (if pricing added later)
- Booking status breakdown (pie chart)
- Space utilization rate
- Top event types
- Technician workload distribution

**Admin Dashboard**
- Pending bookings count
- Today's events
- Upcoming events (next 7 days)
- Recent bookings

**Technician Dashboard**
- Assigned bookings (upcoming)
- Today's schedule
- Calendar view (own assignments only)

### 4.6 Notifications

**Email Notifications**
- Booking confirmation (to customer)
- Booking status updates (to customer)
- New booking alert (to admins)
- Technician assignment (to technician)

**In-App Notifications**
- Real-time notification bell icon
- Stored in database
- Mark as read/unread

---

## 5. API Endpoints

### Public Endpoints (No Auth)

```
POST   /api/bookings                    # Create booking from landing page
GET    /api/event-spaces                # Get available spaces (with details)
```

### Authenticated Endpoints (Sanctum Token Required)

#### Bookings
```
GET    /api/admin/bookings              # List all bookings (with filters)
GET    /api/admin/bookings/{id}         # Get booking details
POST   /api/admin/bookings              # Create booking (admin)
PUT    /api/admin/bookings/{id}         # Update booking
DELETE /api/admin/bookings/{id}         # Delete booking (soft delete)
PATCH  /api/admin/bookings/{id}/status  # Update status
POST   /api/admin/bookings/{id}/assign-technicians  # Assign technicians
DELETE /api/admin/bookings/{id}/technicians/{techId}  # Unassign technician
GET    /api/admin/bookings/calendar     # Calendar data (FullCalendar format)
```

#### Users (Superadmin)
```
GET    /api/admin/users                 # List all users
GET    /api/admin/users/{id}            # Get user details
POST   /api/admin/users                 # Create user
PUT    /api/admin/users/{id}            # Update user
DELETE /api/admin/users/{id}            # Delete user (soft delete)
GET    /api/admin/users/technicians     # List technicians only
```

#### Event Spaces (Superadmin)
```
GET    /api/admin/event-spaces          # List spaces
GET    /api/admin/event-spaces/{id}     # Get space details
POST   /api/admin/event-spaces          # Create space
PUT    /api/admin/event-spaces/{id}     # Update space
DELETE /api/admin/event-spaces/{id}     # Delete space
```

#### Dashboard
```
GET    /api/admin/dashboard/stats       # Dashboard statistics
```

#### Profile
```
GET    /api/admin/profile               # Get current user profile
PUT    /api/admin/profile               # Update profile
PUT    /api/admin/profile/password      # Change password
```

#### Activity Logs
```
GET    /api/admin/activity-logs         # Get activity logs (paginated)
```

---

## 6. Frontend Dashboard Structure

### Tech Stack
- **Framework:** Laravel 12 with Breeze + Vue starter kit
- **Frontend:** Vue 3 with TypeScript
- **Styling:** TailwindCSS v3 with PostCSS
- **Build Tool:** Vite
- **Package Manager:** npm
- **Calendar:** FullCalendar.js
- **State Management:** Pinia (for complex state)
- **HTTP Client:** Axios
- **Form Validation:** Vuelidate or Yup

### Page Structure

```
/login                              # Login page (Laravel Breeze)
/register                           # Register page (disabled or superadmin only)

/dashboard                          # Dashboard (role-based content)

/bookings                           # Booking list page
/bookings/create                    # Create booking (admin form)
/bookings/{id}                      # Booking detail page
/bookings/{id}/edit                 # Edit booking

/calendar                           # FullCalendar view

/users                              # User management (superadmin only)
/users/create                       # Create user
/users/{id}                         # User detail
/users/{id}/edit                    # Edit user

/event-spaces                       # Event spaces management (superadmin)
/event-spaces/create                # Create space
/event-spaces/{id}/edit             # Edit space

/profile                            # User profile
/profile/edit                       # Edit profile

/activity-logs                      # Activity logs (superadmin/admin)
```

### Vue Components

```
layouts/
  ├── AuthenticatedLayout.vue       # Main layout with sidebar/topbar
  ├── GuestLayout.vue               # Login/register layout

components/
  ├── Sidebar.vue                   # Navigation sidebar
  ├── Topbar.vue                    # Header with notifications, profile
  ├── NotificationBell.vue          # Notification dropdown
  ├── BookingStatusBadge.vue        # Status badge component
  ├── BookingCard.vue               # Booking summary card
  ├── BookingModal.vue              # Booking details modal
  ├── TechnicianSelector.vue        # Multi-select for technicians
  ├── Calendar.vue                  # FullCalendar wrapper
  ├── StatsCard.vue                 # Dashboard stat card
  ├── DataTable.vue                 # Reusable table component
  └── ConfirmDialog.vue             # Confirmation dialog

pages/
  ├── Dashboard.vue
  ├── Bookings/
  │   ├── Index.vue
  │   ├── Create.vue
  │   ├── Show.vue
  │   └── Edit.vue
  ├── Calendar/
  │   └── Index.vue
  ├── Users/
  │   ├── Index.vue
  │   ├── Create.vue
  │   ├── Show.vue
  │   └── Edit.vue
  ├── EventSpaces/
  │   ├── Index.vue
  │   ├── Create.vue
  │   └── Edit.vue
  ├── Profile/
  │   ├── Show.vue
  │   └── Edit.vue
  └── ActivityLogs/
      └── Index.vue
```

---

## 7. Technology Stack Setup

### Backend (Laravel 12)

```bash
# Core Dependencies
- laravel/framework: ^12.0
- laravel/sanctum: ^4.0         # API authentication
- laravel/breeze: ^2.0          # Starter kit with Vue
- spatie/laravel-permission: ^6.0  # Role/permission management (optional)
- spatie/laravel-activitylog: ^4.0 # Activity logging

# Database
- PostgreSQL 15+
```

### Frontend (Vue 3 + TypeScript)

```bash
# Core Dependencies
- vue: ^3.5.x
- vue-router: ^4.4.x
- @inertiajs/vue3: ^2.0         # Laravel Breeze uses Inertia.js
- typescript: ^5.7.x
- @fullcalendar/vue3: ^6.1.x
- @fullcalendar/daygrid: ^6.1.x
- @fullcalendar/timegrid: ^6.1.x
- @fullcalendar/interaction: ^6.1.x
- pinia: ^2.2.x                 # State management
- axios: ^1.7.x
- vuelidate or yup              # Form validation

# Dev Dependencies
- @vitejs/plugin-vue: ^5.x
- tailwindcss: ^3.4.x
- autoprefixer: ^10.4.x
- postcss: ^8.4.x
- vite: ^6.0.x
```

### Development Tools
- **Database GUI:** TablePlus or pgAdmin
- **API Testing:** Postman or Insomnia
- **Version Control:** Git

---

## 8. Deployment Considerations

### Subdomain Setup

**Landing Page Domain:**
```
https://spsb.example.com → Vite static build
```

**Admin Dashboard Domain:**
```
https://admin.spsb.example.com → Laravel application (backend + frontend)
```

### CORS Configuration

**Laravel `config/cors.php`:**
```php
'paths' => ['api/*', 'sanctum/csrf-cookie'],
'allowed_origins' => [
    'https://spsb.example.com',  // Landing page domain
    'http://localhost:3001',      // Local development
],
'allowed_methods' => ['*'],
'allowed_headers' => ['*'],
'supports_credentials' => true,
```

### Environment Variables

**.env for Admin Backend:**
```env
APP_NAME="SPSB Admin"
APP_URL=https://admin.spsb.example.com

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=spsb_admin
DB_USERNAME=postgres
DB_PASSWORD=

FRONTEND_URL=https://spsb.example.com

MAIL_MAILER=smtp
# Email config for notifications
```

**Landing Page API URL:**
```env
VITE_API_URL=https://admin.spsb.example.com/api
```

### Security Considerations

1. **API Rate Limiting:** Throttle public booking endpoint
2. **CSRF Protection:** Sanctum CSRF cookie for SPA
3. **XSS Protection:** Sanitize user inputs
4. **SQL Injection:** Use Eloquent ORM, avoid raw queries
5. **Password Policy:** Enforce strong passwords
6. **Session Management:** Secure session cookies
7. **HTTPS Only:** Force HTTPS in production

---

## 9. Development Workflow

### Phase 1: Backend Setup
1. Install Laravel 12 with Breeze (Vue + TypeScript stack)
2. Configure PostgreSQL database
3. Create database schema (migrations)
4. Seed initial data (event spaces, superadmin user)
5. Implement authentication (Sanctum)
6. Create API endpoints

### Phase 2: Frontend Setup
1. Configure Inertia.js with TypeScript
2. Set up TailwindCSS v3
3. Create layout components
4. Implement routing structure
5. Build reusable components

### Phase 3: Core Features
1. Booking management CRUD
2. Calendar integration (FullCalendar)
3. Technician assignment logic
4. Role-based access control
5. Dashboard statistics

### Phase 4: Integration
1. Connect landing page booking form to API
2. Test CORS configuration
3. Implement email notifications
4. Activity logging
5. Error handling

### Phase 5: Testing & Deployment
1. Unit tests for critical logic
2. Feature tests for API endpoints
3. Manual testing of workflows
4. Production deployment
5. DNS configuration for subdomain

---

## 10. Data Flow Example

### Booking Creation from Landing Page

```
1. User fills booking form on spsb.example.com/services/event-spaces
   ↓
2. Vue component sends POST to admin.spsb.example.com/api/bookings
   {
     "event_space_id": 1,
     "full_name": "Ahmad Abdullah",
     "email": "ahmad@example.com",
     "phone": "012-3456789",
     "organization": "ABC Sdn Bhd",
     "event_date": "2025-12-25",
     "guest_count": 150,
     "event_type": "conference",
     "additional_details": "Need projector setup"
   }
   ↓
3. Laravel API validates data
   ↓
4. Creates booking record with status: "pending"
   ↓
5. Sends confirmation email to customer
   ↓
6. Sends notification to all admins
   ↓
7. Returns success response with booking_reference
   ↓
8. Landing page shows success message
```

### Technician Assignment by Admin

```
1. Admin views booking in dashboard
   ↓
2. Clicks "Assign Technicians"
   ↓
3. Selects 2 technicians from dropdown
   ↓
4. Submits assignment
   ↓
5. Backend validates:
   - User has permission
   - 1-3 technicians selected
   - No duplicate assignments
   ↓
6. Creates booking_technicians records
   ↓
7. Logs activity
   ↓
8. Sends email to assigned technicians
   ↓
9. Returns updated booking data
   ↓
10. UI updates to show assigned technicians
```

---

## 11. Initial Data Seeding

### Event Spaces
```php
// CASSIA
name: 'CASSIA'
capacity: 300
size_sqft: 5000
amenities: ['Professional lighting', 'Built-in stage', 'Multiple screens', ...]

// Mini CASSIA
name: 'Mini CASSIA'
capacity: 100
size_sqft: 800
amenities: ['Video conferencing', 'Interactive whiteboard', ...]
```

### Default Superadmin User
```php
name: 'Super Admin'
email: 'admin@spsb.com'
password: (hashed secure password)
role: 'superadmin'
```

---

## 12. Success Metrics

- **Booking Conversion:** Track bookings from landing page vs. admin-created
- **Response Time:** Time from booking submission to confirmation
- **Technician Utilization:** Track assignments per technician
- **Space Utilization:** Booking frequency per space
- **User Satisfaction:** Track cancellation rates

---

## Next Steps

1. **Review & Approve** this overview document
2. **Backend Setup:** Initialize Laravel 12 project structure
3. **Database Setup:** Create migrations and seeders
4. **API Development:** Build RESTful endpoints
5. **Frontend Development:** Build Vue dashboard pages
6. **Integration:** Connect landing page to backend API
7. **Testing:** Comprehensive testing of all features
8. **Deployment:** Configure servers and subdomains

---

**Document Status:** PENDING APPROVAL
**Awaiting:** User confirmation to proceed with Phase 1 implementation
