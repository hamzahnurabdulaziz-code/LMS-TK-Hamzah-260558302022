# ARSITEKTUR LARAVEL 13 & LIVEWIRE 4
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Versi:** 1.0.0-PROD  
**Arsitektur:** Layered MVC + Reactive Livewire 4 + Domain Services  
**Tanggal:** 13 November 2026

---

## 1. Prinsip Utama Arsitektur

Refactoring arsitektural ini memisahkan tanggung jawab sistem ke dalam 7 layer yang jelas dan terisolasi:

```
┌────────────────────────────────────────────────────────┐
│  1. Routing Layer (routes/web.php, routes/auth.php)   │
│     • URL endpoints, middleware role, route names      │
└───────────────────────────┬────────────────────────────┘
                            │
┌───────────────────────────▼────────────────────────────┐
│  2. Presentation Layer:                                │
│     A. Layout & Partials (resources/views/layouts/)    │
│     B. Reusable Components (resources/views/components)│
│     C. Livewire Components (app/Livewire/)             │
│     D. Blade Pages (resources/views/)                  │
└───────────────────────────┬────────────────────────────┘
                            │
┌───────────────────────────▼────────────────────────────┐
│  3. Controller Layer (app/Http/Controllers/)           │
│     • HTTP Controllers, API, Health, Auth, PDF stream  │
└───────────────────────────┬────────────────────────────┘
                            │
┌───────────────────────────▼────────────────────────────┐
│  4. Service & Domain Layer (app/Services/)             │
│     • AttendanceService, ReportService,                │
│       AssessmentService, GeminiAiService               │
└───────────────────────────┬────────────────────────────┘
                            │
┌───────────────────────────▼────────────────────────────┐
│  5. Policy & Security Layer (app/Policies/)            │
│     • RaporPolicy, RoleMiddleware, Rate Limiter        │
└───────────────────────────┬────────────────────────────┘
                            │
┌───────────────────────────▼────────────────────────────┐
│  6. Data Layer (app/Models/)                           │
│     • Eloquent Models, Typed Relations, Casts, Scopes  │
└───────────────────────────┬────────────────────────────┘
                            │
┌───────────────────────────▼────────────────────────────┐
│  7. Database Layer (MySQL / SQLite)                    │
│     • Transactional Safety, Foreign Keys, Indexes      │
└────────────────────────────────────────────────────────┘
```

---

## 2. Standar Komponen Livewire 4

Setiap komponen Livewire diatur dengan standar:
- Menggunakan class-based components di `app/Livewire/`.
- Template Blade di `resources/views/livewire/`.
- Komunikasi reaktif menggunakan event dispatching (`wire:click`, `$dispatch`).
- Proteksi otorisasi server-side pada setiap action sensitif (`Gate::authorize`).
- State sanitasi dan validasi realtime (`$rules`, `$validate`).
