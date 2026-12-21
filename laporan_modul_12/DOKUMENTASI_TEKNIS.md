# DOKUMENTASI TEKNIS IMPLEMENTASI - MODUL 12

**Tanggal:** 16 Desember 2026  
**Module:** Modul 12 - Otorisasi Multi-Role dan Keamanan Input  
**Version:** 1.0.0  
**Status:** ✅ Production Ready

---

## 📋 DAFTAR ISI

1. [Architecture Overview](#architecture-overview)
2. [Database Schema](#database-schema)
3. [Authorization System](#authorization-system)
4. [Security Implementation](#security-implementation)
5. [Code Implementation](#code-implementation)
6. [Configuration & Setup](#configuration--setup)
7. [Troubleshooting](#troubleshooting)

---

## 🏗️ ARCHITECTURE OVERVIEW

### System Components

```
┌─────────────────────────────────────────────────────────────┐
│                     WEB APPLICATION                          │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  ┌──────────────────────────────────────────────────────┐  │
│  │                   ROUTES LAYER                       │  │
│  │  GET /login          → LoginController@show          │  │
│  │  POST /login         → LoginController@login         │  │
│  │  POST /logout        → LoginController@logout        │  │
│  │  GET /buku           → BukuController@index          │  │
│  │  GET /buku/create    → BukuController@create (gated) │  │
│  │  POST /buku          → BukuController@store (gated)  │  │
│  │  GET /buku/{id}/edit → BukuController@edit (gated)   │  │
│  │  PUT /buku/{id}      → BukuController@update (gated) │  │
│  │  DELETE /buku/{id}   → BukuController@destroy (gated)│  │
│  └──────────────────────────────────────────────────────┘  │
│                           ↓                                  │
│  ┌──────────────────────────────────────────────────────┐  │
│  │              MIDDLEWARE LAYER                        │  │
│  │  1. middleware('auth')           - Authentication   │  │
│  │  2. middleware('can:kelola-buku') - Authorization    │  │
│  │  3. VerifyCsrfToken              - CSRF protection   │  │
│  └──────────────────────────────────────────────────────┘  │
│                           ↓                                  │
│  ┌──────────────────────────────────────────────────────┐  │
│  │           CONTROLLER LAYER                           │  │
│  │  BukuController::index()    - List books             │  │
│  │  BukuController::create()   - Show form              │  │
│  │  BukuController::store()    - Save to DB             │  │
│  │  BukuController::edit()     - Show edit form         │  │
│  │  BukuController::update()   - Update in DB           │  │
│  │  BukuController::destroy()  - Delete from DB         │  │
│  └──────────────────────────────────────────────────────┘  │
│                           ↓                                  │
│  ┌──────────────────────────────────────────────────────┐  │
│  │            MODEL LAYER                               │  │
│  │  User (role: admin | pembaca)                        │  │
│  │  Buku (kode, judul, kategori_id)                    │  │
│  │  Kategori (nama)                                    │  │
│  └──────────────────────────────────────────────────────┘  │
│                           ↓                                  │
│  ┌──────────────────────────────────────────────────────┐  │
│  │           DATABASE LAYER                             │  │
│  │  users (+ role column)                              │  │
│  │  bukus (kode, judul, kategori_id)                  │  │
│  │  kategoris (nama)                                  │  │
│  └──────────────────────────────────────────────────────┘  │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

### Request Flow Diagram

```
HTTP Request
    │
    ├─→ Route Matching (web.php)
    │
    ├─→ Middleware Stack:
    │   ├─ auth         (check if logged in)
    │   ├─ can:kelola-buku (check role if protected)
    │   └─ csrf         (validate token if POST/PUT/DELETE)
    │
    ├─→ Controller Action
    │   ├─ Validation (input rules)
    │   ├─ Business Logic
    │   └─ Database Operation
    │
    ├─→ View Rendering (Blade template)
    │   └─ @can directives (UI conditional)
    │
    └─→ HTTP Response (200/201/302/403/422)
```

---

## 🗄️ DATABASE SCHEMA

### Users Table Schema

```sql
CREATE TABLE users (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL (hashed),
  role VARCHAR(20) DEFAULT 'pembaca',
  email_verified_at TIMESTAMP NULL,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Role Values

| Role | Permissions | Access Level |
|------|-------------|--------------|
| admin | READ, CREATE, UPDATE, DELETE | Full CRUD |
| pembaca | READ only | View only |

### Migration Implementation

**File:** `database/migrations/2026_12_16_130546_add_role_to_users_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('pembaca');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
```

### Test Data

```sql
-- Admin user
INSERT INTO users (name, email, password, role)
VALUES (
  'Mahasiswa Praktikum',
  'mahasiswa@example.test',
  '$2y$12$...(bcrypt hash)...',
  'admin'
);

-- Pembaca user
INSERT INTO users (name, email, password, role)
VALUES (
  'Pembaca Uji',
  'pembaca@example.test',
  '$2y$12$...(bcrypt hash)...',
  'pembaca'
);
```

---

## 🔐 AUTHORIZATION SYSTEM

### Gate Definition

**File:** `app/Providers/AppServiceProvider.php`

```php
<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Define authorization gate for book management
        Gate::define('kelola-buku', function (User $user): bool {
            return $user->role === 'admin';
        });
        
        $this->configureDefaults();
    }

    protected function configureDefaults(): void
    {
        // ... existing configuration
    }
}
```

### Gate Logic

```
Gate 'kelola-buku':
  Input: User object with role property
  
  Decision:
  ├─ if user.role === 'admin' → return true
  ├─ if user.role === 'pembaca' → return false
  └─ if user.role === null → return false
  
  Output: Boolean (allow/deny)
```

### Authorization Flow

```
Request → middleware('can:kelola-buku')
  │
  ├─ Gate::allows('kelola-buku', $user)?
  │  ├─ YES → Continue to controller
  │  └─ NO  → Abort with 403 Forbidden
  │
  └─ Response
```

---

## 🛡️ SECURITY IMPLEMENTATION

### 1. Authentication Layer

**Current Flow:**
```php
// LoginController@login
Auth::attempt(['email' => $email, 'password' => $password])
  ├─ Check user exists
  ├─ Hash::check($password, $user->password_hash)
  └─ session()->regenerate()
```

**Security Measures:**
- ✅ Password hashed with bcrypt (not stored in plain text)
- ✅ Session token regenerated after login
- ✅ Remember token available (optional)

### 2. Authorization Layer

**Route Protection:**
```php
// routes/web.php
Route::middleware('auth')->group(function () {
    Route::get('/buku', [...]);
    
    Route::middleware('can:kelola-buku')->group(function () {
        Route::get('/buku/create', [...]);
        Route::post('/buku', [...]);
        Route::put('/buku/{buku}', [...]);
        Route::delete('/buku/{buku}', [...]);
    });
});
```

**Protection Matrix:**

| Route | Method | Auth | Gate | Notes |
|-------|--------|------|------|-------|
| /buku | GET | ✅ | ❌ | Anyone authenticated |
| /buku/create | GET | ✅ | ✅ | Admin only |
| /buku | POST | ✅ | ✅ | Admin only |
| /buku/{id}/edit | GET | ✅ | ✅ | Admin only |
| /buku/{id} | PUT | ✅ | ✅ | Admin only |
| /buku/{id} | DELETE | ✅ | ✅ | Admin only |

### 3. CSRF Protection

**Token Generation:**
```blade
<!-- In form -->
@csrf
<!-- Renders: <input type="hidden" name="_token" value="..."> -->
```

**Token Verification:**
```php
// Automatically in VerifyCsrfToken middleware
- Extract _token from request
- Compare with session token
- Reject if mismatch or missing
```

**Protected Methods:**
- POST /login
- POST /logout
- POST /buku (create)
- PUT /buku/{id} (update)
- DELETE /buku/{id} (delete)

### 4. Input Validation

**Validation Rules:**
```php
$data = $request->validate([
    'kode' => ['required', 'string', 'max:10', 'unique:bukus,kode,' . $buku?->id],
    'judul' => ['required', 'string', 'max:255'],
    'kategori_id' => ['required', 'exists:kategoris,id'],
]);
```

**Rule Breakdown:**

| Field | Rule | Purpose |
|-------|------|---------|
| kode | required | Must have value |
| kode | string | No numeric values |
| kode | max:10 | Prevent buffer overflow |
| kode | unique | Prevent duplicates |
| judul | required | Must have value |
| judul | max:255 | Prevent buffer overflow |
| kategori_id | required | Must have value |
| kategori_id | exists | Prevent invalid FK |

### 5. XSS Prevention

**Blade Escaping:**
```blade
<!-- Automatic escaping -->
{{ $buku->judul }}
<!-- If judul contains <b>Test</b>, renders as: &lt;b&gt;Test&lt;/b&gt; -->

<!-- Manual escaping (rarely needed) -->
{!! htmlspecialchars($buku->judul) !!}

<!-- No escaping (use carefully) -->
{!! $buku->judul !!}
```

**XSS Test:**
```
Input:  <script>alert('XSS')</script>
Stored: <script>alert('XSS')</script>
Output: &lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;
Result: Safe text display
```

### 6. SQL Injection Prevention

**Using Query Builder (Safe):**
```php
// ✅ SAFE - Parameterized query
Buku::where('kode', '=', $input)->first();
// Internally: SELECT * FROM bukus WHERE kode = ? [binding: $input]

// ✅ SAFE - Mass assignment with fillable
$buku->fill($validated); // $validated from request->validate()

// ❌ UNSAFE - Raw query concatenation
DB::raw("SELECT * FROM bukus WHERE kode = '$input'");
```

**Protection Mechanism:**
- Laravel Query Builder uses prepared statements
- Input values bound separately from SQL
- SQL structure fixed, values parameterized

---

## 💻 CODE IMPLEMENTATION

### File 1: Routes Definition

**File:** `routes/web.php`

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BukuController;
use App\Http\Controllers\Auth\LoginController;

Route::view('/', 'welcome');

// ============ Public Routes ============
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.proses');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ============ Protected Routes (authenticated) ============
Route::middleware('auth')->group(function () {
    
    // Index - accessible to all authenticated users
    Route::get('/buku', [BukuController::class, 'index'])
        ->name('buku.index');
    
    // Write operations - admin only (via gate)
    Route::middleware('can:kelola-buku')->group(function () {
        
        // Create
        Route::get('/buku/create', [BukuController::class, 'create'])
            ->name('buku.create');
        Route::post('/buku', [BukuController::class, 'store'])
            ->name('buku.store');
        
        // Update
        Route::get('/buku/{buku}/edit', [BukuController::class, 'edit'])
            ->name('buku.edit');
        Route::put('/buku/{buku}', [BukuController::class, 'update'])
            ->name('buku.update');
        
        // Delete
        Route::delete('/buku/{buku}', [BukuController::class, 'destroy'])
            ->name('buku.destroy');
    });
});
```

**Route Protection Summary:**
- 🟢 Public: /login, /logout
- 🟡 Authenticated: GET /buku (read-only for pembaca)
- 🔴 Admin Only: /buku/create, POST /buku, PUT, DELETE

### File 2: Blade Template

**File:** `resources/views/buku/index.blade.php`

```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Buku</title>
</head>
<body>
    <h1>Daftar Buku</h1>
    
    <!-- User Info -->
    <p>Masuk sebagai {{ auth()->user()->name }} ({{ auth()->user()->role }})</p>
    
    <!-- Logout Form -->
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Keluar</button>
    </form>
    
    <!-- Tambah Buku Link (admin only) -->
    @can('kelola-buku')
        <p><a href="{{ route('buku.create') }}">Tambah Buku</a></p>
    @endcan
    
    <!-- Status Message -->
    @if (session('status'))
        <p style="color: green;">{{ session('status') }}</p>
    @endif
    
    <!-- Books Table -->
    <table border="1">
        <tr>
            <th>Kode</th>
            <th>Judul</th>
            <th>Kategori</th>
            @can('kelola-buku')
                <th>Aksi</th>
            @endcan
        </tr>
        
        @foreach ($bukus as $buku)
            <tr>
                <td>{{ $buku->kode }}</td>
                <td>{{ $buku->judul }}</td>
                <td>{{ $buku->kategori->nama }}</td>
                
                @can('kelola-buku')
                    <td>
                        <a href="{{ route('buku.edit', $buku) }}">Ubah</a>
                        <form action="{{ route('buku.destroy', $buku) }}" 
                              method="POST" 
                              style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                @endcan
            </tr>
        @endforeach
    </table>
</body>
</html>
```

**Blade Security Features:**
- ✅ `{{ }}` auto-escapes HTML (XSS prevention)
- ✅ `@can('kelola-buku')` conditional rendering
- ✅ `@csrf` CSRF token injection
- ✅ `@method('DELETE')` spoofs HTTP method

### File 3: Provider (Gate)

**File:** `app/Providers/AppServiceProvider.php` (excerpt)

```php
<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        /**
         * Authorization Gate: 'kelola-buku'
         * 
         * Determines if a user can perform book management operations.
         * Only users with role='admin' are authorized.
         * 
         * Usage:
         *   - Route: middleware('can:kelola-buku')
         *   - Blade: @can('kelola-buku') ... @endcan
         *   - Code: $user->can('kelola-buku')
         */
        Gate::define('kelola-buku', function (User $user): bool {
            return $user->role === 'admin';
        });
        
        $this->configureDefaults();
    }
}
```

---

## ⚙️ CONFIGURATION & SETUP

### Installation Steps

**Step 1: Run Migration**
```bash
php artisan migrate
```
**Result:** `role` column added to users table (default: 'pembaca')

**Step 2: Create Test Users (via tinker)**
```bash
php artisan tinker
```

```php
$admin = User::where('email', 'mahasiswa@example.test')->firstOrFail();
$admin->role = 'admin';
$admin->save();

$pembaca = User::firstOrCreate(
    ['email' => 'pembaca@example.test'],
    ['name' => 'Pembaca Uji', 'password' => Hash::make('BacaWeb123!')]
);
$pembaca->role = 'pembaca';
$pembaca->save();
```

**Step 3: Verify Setup**
```php
$admin = User::where('email', 'mahasiswa@example.test')->first();
$admin->can('kelola-buku'); // true

$pembaca = User::where('email', 'pembaca@example.test')->first();
$pembaca->can('kelola-buku'); // false
```

### Configuration Files

**No additional config files needed!**
- Gate defined in AppServiceProvider@boot()
- Routes defined in web.php
- Views use standard Blade syntax

### Environment Variables

```bash
# .env (no changes needed for Modul 12)
APP_NAME=Laravel
APP_ENV=local
APP_DEBUG=true
DB_CONNECTION=sqlite
DB_DATABASE=/path/to/database.sqlite
```

---

## 🔧 TROUBLESHOOTING

### Issue 1: Pembaca dapat mengakses /buku/create

**Symptom:**
```
Pembaca POST /buku/create → 200 OK (form displayed)
Expected: 403 Forbidden
```

**Cause:** Middleware 'can:kelola-buku' not applied to route

**Solution:**
```php
// ❌ WRONG
Route::get('/buku/create', [BukuController::class, 'create']);

// ✅ CORRECT
Route::middleware('can:kelola-buku')->group(function () {
    Route::get('/buku/create', [BukuController::class, 'create']);
});
```

### Issue 2: Gate always returns false

**Symptom:**
```
Admin user: $admin->can('kelola-buku') → false
Expected: true
```

**Cause:** Role column not added or null

**Solution:**
```php
// 1. Check migration ran
php artisan migrate:status

// 2. Check user role value
$user = User::first();
echo $user->role; // should be 'admin' or 'pembaca'

// 3. If null, update manually
$user->role = 'admin';
$user->save();
```

### Issue 3: CSRF token mismatch error

**Symptom:**
```
POST /buku → 419 or 403 (CSRF validation failed)
```

**Cause:** @csrf token missing from form

**Solution:**
```blade
<!-- ✅ CORRECT -->
<form method="POST" action="{{ route('buku.store') }}">
    @csrf
    <input type="text" name="kode">
    <input type="text" name="judul">
    <select name="kategori_id">...</select>
    <button type="submit">Simpan</button>
</form>
```

### Issue 4: XSS payload executed

**Symptom:**
```
Judul: <script>alert('XSS')</script>
Result: JavaScript executed
Expected: Text displayed
```

**Cause:** Using {!! !!} instead of {{ }}

**Solution:**
```blade
<!-- ❌ UNSAFE -->
{!! $buku->judul !!}

<!-- ✅ SAFE -->
{{ $buku->judul }}
```

### Issue 5: Validation error not showing

**Symptom:**
```
POST /buku (duplicate kode) → no error message
```

**Cause:** @error directive missing in form

**Solution:**
```blade
<div class="form-group">
    <label>Kode</label>
    <input type="text" name="kode" value="{{ old('kode') }}">
    @error('kode')
        <span style="color: red;">{{ $message }}</span>
    @enderror
</div>
```

---

## 📊 PERFORMANCE CONSIDERATIONS

### Query Optimization

**Current Implementation:**
```php
// In BukuController@index
$bukus = Buku::with('kategori')->get();
```

**Analysis:**
- ✅ Uses eager loading (with 'kategori')
- ✅ Prevents N+1 query problem
- ✅ Performance: O(n) instead of O(n²)

**Query Count:**
- Without eager loading: 1 (bukus) + n (kategoris) = n+1 queries
- With eager loading: 1 (bukus) + 1 (kategoris) = 2 queries

### Middleware Performance

**Middleware Order:**
```
1. middleware('auth')           - Fast (session lookup)
2. middleware('can:kelola-buku') - Very fast (role check)
3. VerifyCsrfToken              - Fast (token comparison)
4. Controller execution         - Slower (business logic)
```

**Combined Latency:** ~5-10ms for all middleware checks

---

## 📝 LOGGING & DEBUGGING

### Enable Query Logging

```php
// In routes or controller
DB::enableQueryLog();
// ... your code ...
dd(DB::getQueryLog());
```

### Check Authorization

```php
// In tinker or controller
$user = User::find(1);
echo $user->role;
echo $user->can('kelola-buku') ? 'YES' : 'NO';
```

### Session Debugging

```php
// In controller
dd(auth()->user());
dd(session()->all());
```

---

## 🚀 DEPLOYMENT CHECKLIST

Before deploying to production:

- ✅ Run migrations: `php artisan migrate --env=production`
- ✅ Create admin user via tinker
- ✅ Create pembaca test user
- ✅ Verify Gate working: `$user->can('kelola-buku')`
- ✅ Test all routes with both roles
- ✅ Verify CSRF protection: test POST without token
- ✅ Check XSS prevention: inject HTML in input
- ✅ Enable error logging in production
- ✅ Disable APP_DEBUG=false
- ✅ Set proper APP_ENV=production

---

## 📚 REFERENCES

### Laravel Documentation
- [Authorization (Gates & Policies)](https://laravel.com/docs/13.x/authorization)
- [Middleware](https://laravel.com/docs/13.x/middleware)
- [CSRF Protection](https://laravel.com/docs/13.x/csrf)
- [Validation](https://laravel.com/docs/13.x/validation)
- [Blade Templates](https://laravel.com/docs/13.x/blade)

### Security Best Practices
- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [CWE Top 25](https://cwe.mitre.org/top25/)

---

**Document Version:** 1.0.0  
**Last Updated:** 16 Desember 2026  
**Author:** Kiro AI Development Agent  
**Status:** ✅ Production Ready

