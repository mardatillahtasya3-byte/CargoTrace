# CargoTrace™ — Global Shipment Visibility & Tracking Platform

[![Laravel Version](https://img.shields.io/badge/Laravel-12.x-red.svg)](https://laravel.com)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-blue.svg)](https://php.net)
[![Database](https://img.shields.io/badge/Database-MySQL%20%7C%20SQLite-orange.svg)](https://www.mysql.com/)
[![Tests](https://img.shields.io/badge/Tests-40%20Passed%20%28100%25%29-emerald.svg)](tests)
[![Live Demo](https://img.shields.io/badge/Live%20Demo-Railway-purple.svg)](https://cargotrace-production-74561381.up.railway.app)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

> **Web Programming 2 — Final Project (UAS)**  
> **Live URL:** [https://cargotrace-production-74561381.up.railway.app](https://cargotrace-production-74561381.up.railway.app)  
> **Author:** Tasya Mardatillah (Sistem Informasi, Jurusan Teknik Elektro, Fakultas Teknik — 2026–2027)  
> **Dosen Pengampu:** MUHAMMAD IKHWANI, S. Pd.I., M.Sc  
> *A software portfolio project demonstrating robust engineering, clean architecture, business domain rules, REST APIs, interactive mapping, automated testing, and third-party service integration.*

---

## 1. Executive Summary & Problem-Solution Statement

### The Problem
In modern international freight forwarding and supply chain logistics:
1. **Fragmented Information:** Milestone updates and vessel tracking are scattered across proprietary carrier platforms, spreadsheets, and manual emails.
2. **Blind Spots for Customers:** Consignees and shippers lack clear visibility into cargo location, historical transit logs, and revised ETAs.
3. **Hidden Exceptions:** Customs holds, adverse maritime weather, and port congestion are not escalated proactively, leading to missed production deadlines and demurrage fees.
4. **Lack of Operational Prioritization:** Logistics operators lack a centralized control tower to filter shipments by delay severity and intervene promptly.

### The Solution: CargoTrace
**CargoTrace** is a global shipment visibility and tracking platform built on Laravel (styled in a **Red & Cream** theme with a cargo-port visual login experience) that bridges the gap between logistics operators, carrier networks, and enterprise customers:
- **Strict Shipment Lifecycle:** Deterministic backend state machine governing progress from booking to physical delivery (with authorized Admin reopen support).
- **Audit-Grade Chronological Timeline:** Immutable event ledger preventing retro-dated updates or overwriting historical events.
- **Algorithmic ETA & Delay Engine:** Dynamic calculation of schedule deviations, automatic classification of delay severity (`LOW`, `MEDIUM`, `HIGH`), and configurable Group A/B/C scenario thresholds.
- **Exception Management Hub:** Structured escalation, tracking, and resolution workflow for operational exceptions (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, etc.).
- **Interactive Real-Time Live Maps (`/peta-transportasi` & `/shipments/{id}`):** Integrated **Leaflet.js** across both the Fleet Control Tower map (`/peta-transportasi`) and individual Shipment Tracking pages (`/shipments/{id}`):
  - **Auto-Live Moving Vehicles:** Ships (`🚢`), cargo aircraft (`✈️`), and trucks (`🚛`) continuously animate along their dateline/Pacific-unwrapped route waypoints on load (with live play/pause, focus, and follow controls), splitting shipment routes into **traveled** (solid) and **remaining** (dashed) paths with a real-time transit progress bar and live GPS coordinates.
  - **Multi-Layer & Navigation Controls:** Switchable **OpenStreetMap**, **CARTO Light**, and **Esri Satellite** layers, `Fit Semua` / `Global` overview controls, unified pan D-pad + zoom slider, keyboard shortcuts, fullscreen fleet drawer, live `/api/fleet/live-positions` polling, and **Open-Meteo** weather telemetry.
- **Extended Logistics Modules:** Freight Billing & Invoices (`/invoices`), separated Customer Management (`/customers` with 10 seeded enterprise customers) & Internal User Management (`/users`), Port/Customs EDI Integration Simulator (`/integrations`), AI ETA Predictor & Microservice Health (`/microservices`), and Group A/B/C Scenario Switcher (`/settings`).
- **Role-Based Access Control (RBAC):** Strict server-side policies segregating Administrator, Logistics Operator, and Customer data access.
- **RESTful API with Sanctum:** Full JSON API specification with token/session authentication, live fleet positions, GPS IoT telemetry pings, validation, pagination, and error isolation.

---

## 2. System Architecture

CargoTrace strictly separates HTTP presentation, domain business rules, and data persistence:

```mermaid
flowchart TD
    Browser["Client Browser / Mobile App / Postman"]
    
    subgraph Routing_Middleware ["HTTP & Security Layer"]
        Routes["Web & API Routes (routes/web.php, routes/api.php)"]
        AuthMid["Auth Middleware (Session / Laravel Sanctum)"]
        RoleMid["Role Middleware (EnsureRole)"]
        Policy["ShipmentPolicy (Gate Authorization)"]
    end

    subgraph Controller_Layer ["Controllers Layer"]
        WebCtrl["Web Controllers (ShipmentController, DashboardController, etc.)"]
        ApiCtrl["API Controllers (Api/ShipmentController, Api/TrackingController, etc.)"]
    end

    subgraph Service_Layer ["Domain Service Layer (Business Logic)"]
        ShipmentService["ShipmentService (Lifecycle & Transitions)"]
        TrackingService["TrackingService (Historical Timelines & Milestones)"]
        EtaService["EtaService (Delay Engine & Severity Evaluation)"]
        ExceptionService["ExceptionService (Exception Logging & Resolution)"]
        ExternalApiService["ExternalApiService (Open-Meteo & Weather Telemetry)"]
    end

    subgraph Data_Layer ["Persistence & External Services"]
        Eloquent["Eloquent ORM (Models & Relations)"]
        Database[("MySQL 8+ / SQLite Database")]
        WeatherAPI["External Weather API (Open-Meteo REST Service)"]
    end

    Browser --> Routes
    Routes --> AuthMid --> RoleMid --> Policy
    Policy --> WebCtrl & ApiCtrl
    WebCtrl --> Service_Layer
    ApiCtrl --> Service_Layer
    ShipmentService & TrackingService & EtaService & ExceptionService --> Eloquent
    ExternalApiService --> WeatherAPI
    Eloquent --> Database
```

---

## 3. Entity-Relationship Diagram (ERD) & Data Dictionary

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "customer owns"
    USERS ||--o{ TRACKING_EVENTS : "logged by"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "logged/resolved by"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ AUDIT_LOGS : "triggers"
    
    CARRIERS ||--o{ SHIPMENTS : "transports"
    LOCATIONS ||--o{ SHIPMENTS : "origin"
    LOCATIONS ||--o{ SHIPMENTS : "destination"
    LOCATIONS ||--o{ TRACKING_EVENTS : "milestone at"
    
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "appends"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "experiences"
    SHIPMENTS ||--o{ NOTIFICATIONS : "relates to"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "admin | operator | customer"
        string phone
        string company_name
        timestamp created_at
    }

    CARRIERS {
        bigint id PK
        string code UK
        string name
        string service_type "OCEAN | AIR | GROUND | MULTIMODAL"
        string contact_email
        boolean is_active
    }

    LOCATIONS {
        bigint id PK
        string code UK
        string name
        string type "PORT | AIRPORT | HUB | WAREHOUSE"
        string city
        string country
        string country_code
        decimal latitude
        decimal longitude
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        string cargo_type
        decimal total_weight_kg
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival
        string current_status "CREATED | BOOKED | PICKED_UP | IN_TRANSIT | DELIVERED | CANCELLED"
        string delay_status "ON_TIME | DELAYED"
        decimal delay_duration_hours
        string delay_severity "NONE | LOW | MEDIUM | HIGH"
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        string event_type
        string status
        bigint location_id FK
        string location_name
        decimal latitude
        decimal longitude
        datetime event_time
        text description
        boolean is_exception
        bigint created_by_user_id FK
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        string exception_type "CUSTOMS_HOLD | WEATHER_DELAY | PORT_CONGESTION | DAMAGED | MISROUTED | DOCUMENTATION_ISSUE"
        string severity "LOW | MEDIUM | HIGH"
        string status "OPEN | INVESTIGATING | RESOLVED"
        text description
        datetime detected_at
        datetime resolved_at
        text resolution_notes
    }
```

### Data Dictionary Summary
| Table | Primary Key | Foreign Keys | Key Constraints & Indexes |
|---|---|---|---|
| `users` | `id` | - | `email` (UNIQUE), `role` (INDEX) |
| `carriers` | `id` | - | `code` (UNIQUE) |
| `locations` | `id` | - | `code` (UNIQUE), `(latitude, longitude)` |
| `shipments` | `id` | `customer_id`, `carrier_id`, `origin_location_id`, `destination_location_id` | `shipment_number` (UNIQUE), `scenario_group`, `current_status` (INDEX), `delay_status` (INDEX) |
| `shipment_items` | `id` | `shipment_id` (CASCADE) | `hs_code` |
| `tracking_events` | `id` | `shipment_id` (CASCADE), `location_id`, `created_by_user_id` | `event_time` (INDEX), chronological validation |
| `shipment_exceptions`| `id` | `shipment_id` (CASCADE), `logged_by_user_id`, `resolved_by_user_id` | `status` (INDEX), `exception_type` (INDEX) |
| `invoices` | `id` | `shipment_id` (CASCADE), `customer_id` | `invoice_number` (UNIQUE), billing & payment status |
| `gps_telemetry_logs` | `id` | `shipment_id` (CASCADE) | `device_id`, live IoT coordinates |
| `integration_logs` | `id` | `shipment_id` (CASCADE) | `event_code`, EDI customs/port events |
| `system_settings` | `id` | - | `key` (UNIQUE), Group A/B/C configuration |
| `notifications` | `id` | `user_id` (CASCADE), `shipment_id` | `is_read` (INDEX) |
| `audit_logs` | `id` | `user_id` | `entity_type` (INDEX), `created_at` (INDEX) |

---

## 4. Key Business Rules & Domain Logic

### A. Shipment Lifecycle & State Progression
The platform enforces a unidirectional lifecycle state machine via `App\Services\ShipmentService`:
$$\text{CREATED} \longrightarrow \text{BOOKED} \longrightarrow \text{PICKED\_UP} \longrightarrow \text{IN\_TRANSIT} \longrightarrow \text{DELIVERED}$$
- **Forward-Only Rule:** Status jumps cannot skip mandatory stages or revert backwards.
- **Terminal State Rule:** Once a shipment reaches `DELIVERED`, it is permanently locked. No further tracking events or status modifications can be applied.
- **Cancellation Rule:** Any active non-terminal status may transition to `CANCELLED` when authorized.

### B. ETA & Delay Calculation Engine (`EtaService`)
Whenever an updated estimated arrival is recorded:
$$\text{Delay Hours} = \max\left(0, \frac{\text{Revised ETA} - \text{Scheduled Arrival}}{3600 \text{ seconds}}\right)$$

**Severity Thresholds:**
- $\text{Delay} = 0$: `NONE` (On-Time)
- $0 < \text{Delay} \le 6\text{ hours}$: `LOW`
- $6 < \text{Delay} \le 24\text{ hours}$: `MEDIUM`
- $\text{Delay} > 24\text{ hours}$: `HIGH`

### C. Configurable Group Scenarios (UAS Brief Slide 23)
The system supports unique group parameters through `config/cargotrace.php` or `.env`:
- **Group A (Active Default):** Southeast Asia $\rightarrow$ Europe &bull; Delay Threshold: **12 Hours** &bull; Primary Exception: `CUSTOMS_HOLD`
- **Group B:** Asia $\rightarrow$ North America &bull; Delay Threshold: **18 Hours** &bull; Primary Exception: `WEATHER_DELAY`
- **Group C:** Southeast Asia $\rightarrow$ Australia &bull; Delay Threshold: **24 Hours** &bull; Primary Exception: `DOCUMENTATION_ISSUE`

### D. Weather Telemetry & External API Fallback
- Calls the **Open-Meteo API** (`https://api.open-meteo.com/v1/forecast`) for coordinates of the current waypoint.
- Extracts live temperature, humidity, wind velocity, and WMO weather codes.
- **Resilience:** Implements a 3-second timeout and catches connection failures gracefully without crashing, falling back to simulated regional maritime state indicators.

---

## 5. User Roles & Access Control Matrix

| Role | Dashboard | View Shipments | Create / Edit Shipments | Add Tracking Events | Manage Exceptions | Master Data & Audit Logs |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| **Administrator** | &check; (Global) | &check; (All) | &check; | &check; | &check; | &check; |
| **Logistics Operator** | &check; (Global) | &check; (All) | &check; | &check; | &check; | &cross; |
| **Customer** | &check; (Own data) | &check; (Own only) | &cross; | &cross; | &cross; (Read only) | &cross; |

---

## 6. Demo Accounts

Sign in on `/login` using email and password credentials via the **Login** button. Once authenticated, a top-bar role switcher in the navigation bar allows switching between demo roles (`admin`, `operator`, and `customer`). The seeder (`CargoTraceSeeder`) also populates **10 enterprise customer accounts** (including Acme Global Trading Ltd, Pacific Electronics Corp, PT Nusantara Agro Ekspor, PT Samudra Logistik Mandiri, CV Maritim Jaya Abadi, PT Indo Farma Global, Nippon Precision Motors, PT Tekstil Prima Sentosa, EuroChem Industrial GmbH, and PT Sinar Pangan Sejahtera) for shipment booking and customer management:

| Role | Demo Email | Password | Access Scope |
|---|---|---|---|
| **Administrator** | `admin@cargotrace.com` | `password123` | Complete system control, master data, users/customers, audit trail |
| **Logistics Operator** | `operator@cargotrace.com` | `password123` | Operations tower, live fleet map, tracking events, exceptions, customers |
| **Customer (Acme)** | `customer@acme.com` | `password123` | Client portal, own shipments (SE Asia $\rightarrow$ Europe & Australia), billing |
| **Customer (Pacific)**| `customer@pacific.com` | `password123` | Client portal, electronics shipments (Asia $\rightarrow$ North America), billing |

---

## 7. Installation & Setup Guide

### Option 1: Zero-Config Quick Start (SQLite — Works Out-of-the-Box)
1. Clone or open the repository:
   ```bash
   cd cargotrace
   ```
2. Copy the environment configuration:
   ```bash
   cp .env.example .env
   ```
3. Generate application key:
   ```bash
   php artisan key:generate
   ```
4. Run migrations and seed realistic demonstration data:
   ```bash
   php artisan migrate:fresh --seed
   ```
5. Start local server:
   ```bash
   php artisan serve
   ```
6. Open in browser: [http://127.0.0.1:8000](http://127.0.0.1:8000)

### Option 2: MySQL Setup (e.g. XAMPP / Laragon / Cloud MySQL)
1. Open MySQL and create a database named `cargotrace`:
   ```sql
   CREATE DATABASE cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Edit `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cargotrace
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Run migrations and seeders:
   ```bash
   php artisan migrate:fresh --seed
   ```
4. Launch the application:
   ```bash
   php artisan serve
   ```

---

## 8. Automated Test Suite

CargoTrace includes **40 automated feature and unit tests** with **171 assertions** covering authentication, state machine transitions, delay math, authorization barriers, separated customer/user management, live tracking maps, UAS assessment checklist rules, and REST APIs.

### Running the Tests:
```bash
php artisan test
```

### Test Evidence:
```text
   PASS  Tests\Unit\ExampleTest
  ✓ that true is true

   PASS  Tests\Feature\AuthTest
  ✓ unauthenticated user cannot access dashboard
  ✓ unauthenticated request to protected api returns 401
  ✓ user can login via web with valid credentials
  ✓ user cannot login with invalid password
  ✓ api login returns valid sanctum token

   PASS  Tests\Feature\ShipmentLifecycleTest
  ✓ shipment is created with created status
  ✓ valid lifecycle status transitions
  ✓ invalid status transition is rejected
  ✓ terminal delivered status cannot be overridden

   PASS  Tests\Feature\EtaDelayRuleTest
  ✓ on time shipment evaluates correctly
  ✓ minor delay evaluates as low severity
  ✓ moderate delay evaluates as medium severity
  ✓ critical delay evaluates as high severity
  ✓ configurable threshold exceeded check

   PASS  Tests\Feature\ShipmentAuthorizationTest
  ✓ customer can view own shipment
  ✓ customer cannot view another customers shipment
  ✓ customer cannot access shipment creation
  ✓ operator and admin can view any shipment

   PASS  Tests\Feature\RestApiTest
  ✓ api shipments listing with sanctum
  ✓ api shipment creation
  ✓ api tracking event creation
  ✓ api dashboard stats endpoint

   PASS  Tests\Feature\CustomerAndUserSeparationTest
  ✓ admin sees separated pelanggan and user menus and scoped lists
  ✓ operator can access customers but is forbidden from users
  ✓ customer cannot access customers or users management
  ✓ customers endpoint creates customer role and isolates internal users
  ✓ users endpoint only creates internal roles and isolates customers

   PASS  Tests\Feature\LiveTrackingMapTest
  ✓ shipment detail page renders live moving map and telemetry
  ✓ fleet map page auto starts live route movement without group presets
  ✓ api fleet live positions supports shipment filter and enriched fields

   PASS  Tests\Feature\UasChecklistCoverageTest
  ✓ chronological tracking rejects retro dated event
  ✓ exception has type severity status and resolves
  ✓ search filter and pagination work on shipments web and api
  ✓ dashboard uses actual database records
  ✓ external weather and geocoding api endpoints return structured json
  ✓ cargotrace seeder populates demo accounts and shipments
  ✓ authenticated user can switch demo roles via navbar switcher
  ✓ shipment detail displays current location and exception severity

  Tests:    40 passed (171 assertions)
```

---

## 9. REST API & Postman Collection

A complete Postman collection is included in the project root: `CargoTrace.postman_collection.json`.

### Endpoints Overview:

#### 1. Authentication
- `POST /api/register` — Register a customer account
- `POST /api/login` — Exchange credentials for a Bearer API token
- `POST /api/logout` — Revoke token (Sanctum)
- `GET  /api/user` — Authenticated user details

#### 2. Operations, Fleet Map & Telemetry
- `GET  /api/dashboard/stats` — Live metrics, status/carrier distributions
- `GET  /api/fleet/live-positions` — Real-time fleet coordinates for `/peta-transportasi`
- `POST /api/scenario/switch` — Switch active Group A/B/C scenario
- `POST /api/telemetry/ping` — Record simulated GPS IoT ping
- `GET  /api/shipments/{id}/telemetry` — Shipment GPS telemetry logs
- `GET  /api/shipments/{id}/ai-prediction` — AI ETA risk prediction
- `GET  /api/weather?latitude={lat}&longitude={lng}` — External weather condition telemetry
- `GET  /api/geocode` — Location geocoding helper

#### 3. Shipments
- `GET    /api/shipments` — Paginated shipments list with filters (`status`, `carrier_id`, `delay_status`, `search`)
- `POST   /api/shipments` — Create shipment order with manifest items
- `GET    /api/shipments/{id}` — Full shipment details, waypoints, and exceptions
- `PUT    /api/shipments/{id}` — Update shipment specs
- `DELETE /api/shipments/{id}` — Soft delete shipment (Admin)

#### 4. Tracking, Exceptions, Billing & System
- `GET   /api/shipments/{id}/tracking` — Chronological timeline of tracking events
- `POST  /api/shipments/{id}/tracking` — Append waypoint and advance status
- `GET   /api/shipments/{id}/exceptions` — List exceptions for shipment
- `POST  /api/shipments/{id}/exceptions` — Log new exception (`CUSTOMS_HOLD`, etc.)
- `PATCH /api/exceptions/{id}` — Resolve exception with resolution notes
- `GET/POST /api/invoices` & `POST /api/invoices/{id}/pay` — Freight billing & payment simulation
- `POST  /api/integrations/simulate` — Port/customs EDI simulation
- `GET   /api/system/health` — Microservice health mesh status

---

## 10. Deployment Guide (Railway / Docker & Cloud / VPS)

### Option A: Railway / Docker Deployment (`Dockerfile` + `railway.toml`)
CargoTrace includes a production-ready `Dockerfile`, `docker/start.sh`, and `railway.toml` configured for Railway (with `/up` healthcheck and HTTPS reverse-proxy support):
1. Connect the GitHub repository to Railway (Railway builds automatically via `Dockerfile`).
2. Set `APP_KEY` and `APP_URL` in Railway Variables (plus `DB_CONNECTION=mysql` and `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` if using managed MySQL; defaults to SQLite when omitted).
3. On container startup, `docker/start.sh` binds Apache to `$PORT`, runs `php artisan migrate --force`, seeds demo data automatically if the `users` table is empty, and caches Laravel config, routes, and views.

### Option B: Cloud / VPS Production Checklist (Nginx)
1. Set production environment variables in `.env`:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.com
   ```
2. Optimize Laravel configuration and route caches:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
3. Run migrations on the production database:
   ```bash
   php artisan migrate --force --seed
   ```
4. Web Server Configuration (Nginx):
   Point root directory to the `/public` folder and pass PHP requests to `php-fpm`.

---

## 11. Known Limitations & Future Work

- **Physical GPS Telemetry:** Current waypoints and IoT telemetry pings are recorded via operator stations, the fleet map simulator, and REST APIs; future iterations can connect directly to live AIS marine transponder streams.
- **Real-Time WebSockets:** Live fleet coordinates currently sync via polling (`/api/fleet/live-positions`) and simulation; real-time push updates can be enabled via Laravel Reverb / Pusher.
- **Bilingual UI Toggle:** The web interface is currently localized in Bahasa Indonesia; adding a dynamic EN/ID switcher via Laravel lang files would allow runtime language switching.

---

## 12. AI Development Assistant & Tooling

This project was developed with the assistance of:
- **AI Coding Assistant / IDE:** **Google Antigravity** (Agentic AI Coding Assistant by Google DeepMind)
- **AI Model:** **Gemini** (**Gemini 4 Hydrogen**)
- **Scope of AI Assistance:** System architecture design (Laravel MVC, Domain Services, Policies & RBAC Middleware), database schema & seeders, Red & Cream Tailwind CSS UI implementation, interactive Leaflet.js fleet map & Open-Meteo integration, separation of Customer (`/customers`) and Internal User (`/users`) management, automated PHPUnit test suite, and bilingual technical documentation.

---

## 13. Attribution & External Libraries

- **Laravel Framework** ([laravel.com](https://laravel.com)) — Backend MVC architecture
- **Laravel Sanctum** — SPA and API token authentication
- **Leaflet.js** ([leafletjs.com](https://leafletjs.com)) — Interactive fleet & route maps
- **OpenStreetMap, CARTO & Esri World Imagery** — Switchable map tile layers (Standard, Light, Satellite)
- **Chart.js** ([chartjs.org](https://www.chartjs.org)) — HTML5 canvas charting
- **Open-Meteo API** ([open-meteo.com](https://open-meteo.com)) — Free open-source weather forecast API
- **Tailwind CSS** ([tailwindcss.com](https://tailwindcss.com)) — Utility-first styling (Red & Cream theme)

---

**CargoTrace™** &bull; Web Programming 2 Final Project &bull; *Build it. Test it. Explain it.*


---

# 🇮🇩 Panduan Belajar & Dokumentasi Bahasa Indonesia

Bagian ini disediakan khusus untuk membantu memahami arsitektur, fitur terbaru, aturan bisnis, dan alur kode sistem CargoTrace (tema **Merah & Krem**).

## 1. Konsep, Fitur Terbaru & Arsitektur Sistem

CargoTrace memisahkan kode menjadi beberapa lapisan (*Layered Architecture*):
1. **Routing & Middleware (`routes/web.php`, `routes/api.php`):** Mengarahkan permintaan browser/API dan memfilter hak akses menggunakan middleware `role` dan `auth`.
2. **Controller (`app/Http/Controllers/`):** Bertanggung jawab menerima input HTTP dan mengembalikan view atau JSON (termasuk `MapController`, `CustomerController`, `UserController`, `InvoiceController`, `IntegrationController`, `MicroserviceController`, `SettingController`, dan `Api\FleetMapController`).
3. **Service Layer (`app/Services/`):** Pusat aturan bisnis aplikasi:
   - `ShipmentService`: Mengatur pembuatan pengiriman dan memvalidasi transisi status (tidak boleh melompat atau kembali ke status awal).
   - `TrackingService`: Mengelola penambahan titik lokasi perjalanan secara kronologis.
   - `EtaService` & `AiEtaPredictionService`: Menghitung jam keterlambatan, severity (`LOW`, `MEDIUM`, `HIGH`), serta prediksi risiko ETA.
   - `ExceptionService`: Menangani kendala kargo (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, dll.) dan resolusinya.
   - `BillingService`, `GpsTelemetryService`, `ExternalIntegrationService`, `GroupScenarioService`, `MicroserviceHealthService`: Modul tagihan invoice, ping GPS IoT, simulasi EDI bea cukai, konfigurasi Group A/B/C, dan status kesehatan layanan.
   - `ExternalApiService`: Memanggil API cuaca live Open-Meteo dengan mekanisme *fallback* jika offline.
4. **Antarmuka Utama, Peta Armada (`/peta-transportasi`) & Pelacakan Pengiriman (`/shipments/{id}`):**
   - **Tampilan Login & Navbar Merah-Krem:** Halaman `/login` menggunakan form email & kata sandi dengan tombol **Login** dan latar gambar pelabuhan kargo ([cargo-bg.jpg](public/images/cargo-bg.jpg)), serta navbar responsif dengan pengalih peran cepat setelah login.
   - **Peta Armada & Pelacakan Live Real-Time:** Baik pada `/peta-transportasi` maupun halaman detail pelacakan pengiriman (`/shipments/{id}` saat menekan **Lacak** / **Lacak & Peta**), ikon kendaraan (`🚢` Kapal, `✈️` Pesawat, `🚛` Truk) **otomatis bergerak live** menyusuri rute *waypoints* lintas Pasifik/global lengkap dengan progres transit (`%`), garis rute yang sudah ditempuh vs sisa rute, koordinat GPS real-time, polling API `/api/fleet/live-positions`, kontrol `Fit Semua` & `Global` (tanpa tombol preset `Grup A/B/C`), ganti layer (`Peta`, `Terang`, `Satelit`), D-pad + slider zoom, shortcut keyboard, serta mode layar penuh.
   - **Data Pelanggan (10 Klien) & User Terpisah:** `CargoTraceSeeder` menyediakan 10 akun pelanggan (`role = customer`) yang langsung tersedia di dropdown pemesanan kargo (`/shipments/create`) dan halaman khusus **Pelanggan** (`/customers`), terpisah dari halaman **User** (`/users`) untuk manajemen akun internal (`admin` & `operator`).

---

## 2. Alur Status Pengiriman (State Machine)

Pengiriman kargo mengikuti alur searah yang ketat:
$$\text{DIBUAT (CREATED)} \longrightarrow \text{DIPESAN (BOOKED)} \longrightarrow \text{DIJEMPUT (PICKED\_UP)} \longrightarrow \text{TRANSIT (IN\_TRANSIT)} \longrightarrow \text{TERKIRIM (DELIVERED)}$$

- **Aturan Terminal:** Status `DELIVERED` adalah status akhir permanen. Setelah barang terkirim, sistem menolak penambahan status baru.
- **Pembatalan:** Kargo dapat diubah statusnya menjadi `CANCELLED` selama belum terkirim.

---

## 3. Rumus Perhitungan Keterlambatan (ETA Delay)

Sistem membandingkan waktu perkiraan tiba terbaru (*Estimated Arrival / ETA*) dengan jadwal tiba awal (*Expected Arrival*):
- Jika $\text{ETA} \le \text{Jadwal Awal}$: Status **Tepat Waktu (ON-TIME)**, Severity = `NONE`.
- Jika $\text{ETA} > \text{Jadwal Awal}$: Status **Terlambat (DELAYED)**.
  - Delay $\le 6$ Jam: Tingkat keparahan **`LOW` (Rendah)**.
  - Delay $6 - 24$ Jam: Tingkat keparahan **`MEDIUM` (Sedang)**.
  - Delay $> 24$ Jam: Tingkat keparahan **`HIGH` (Tinggi / Kritis)**.

---

## 4. Akun Pengujian & Hak Akses (RBAC)

1. **Administrator (`admin@cargotrace.com` / `password123`):**
   - Mengelola master data operator pelayaran dan pelabuhan.
   - Memantau dasbor global dan seluruh riwayat pengiriman.
   - Melihat catatan jejak audit (*security audit logs*).
2. **Operator Logistik (`operator@cargotrace.com` / `password123`):**
   - Membuat pengiriman kargo baru.
   - Memasukkan titik singgah perjalanan (*tracking events*).
   - Mencatat kendala lapangan (*exceptions*) dan menyelesaikan investigasi.
3. **Pelanggan / Klien (`customer@acme.com` / `password123`):**
   - Hanya dapat melihat kargo miliknya sendiri (terisolasi aman di server via `ShipmentPolicy`).
   - Melihat rute peta, cuaca, dan timeline perjalanan.
   - Menerima notifikasi peringatan jika terjadi kendala.

---

## 5. Perintah Berguna untuk Demonstrasi

- **Menjalankan Server Web:**
  ```powershell
  php artisan serve
  ```
- **Menjalankan Pengujian Otomatis (40 Test):**
  ```powershell
  php artisan test
  ```
- **Mengisi Ulang Database dengan Data Demonstrasi:**
  ```powershell
  php artisan migrate:fresh --seed
  ```
- **Deployment Docker / Railway:**
  Konfigurasi tersedia pada `Dockerfile`, `docker/start.sh`, dan `railway.toml` (otomatis menjalankan migrasi, seeding awal jika tabel `users` kosong, serta cache produksi Laravel).

---

## 6. AI yang Digunakan Saat Pembuatan Proyek

Proyek **CargoTrace™** ini dikembangkan menggunakan bantuan AI berikut:
- **Platform / Asisten AI:** **Google Antigravity** (Agentic AI Coding Assistant dari Google DeepMind)
- **Model AI:** **Gemini** (**Gemini 4 Hydrogen**)
- **Peran AI dalam Pembuatan Proyek:** Membantu perancangan arsitektur Laravel (MVC, Service Layer, Policy & Middleware RBAC), pembuatan migrasi/seeder/REST API, desain antarmuka Tailwind CSS tema Merah & Krem, integrasi peta armada interaktif Leaflet.js & Open-Meteo, pemisahan menu dan halaman **Pelanggan** (`/customers`) dan **User** (`/users`), penulisan automated tests (`php artisan test`), serta penyusunan dokumentasi README.
