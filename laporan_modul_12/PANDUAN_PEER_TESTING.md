# PANDUAN PEER TESTING - MODUL 12

**Tanggal:** 16 Desember 2026  
**Module:** Modul 12 - Otorisasi Multi-Role dan Keamanan Input  
**Durasi Testing:** ~30 menit  
**Reviewer:** [Nama Teman/Peer]

---

## 📋 PRE-TEST CHECKLIST

Sebelum mulai testing, pastikan:

- ✅ Application berjalan: `php artisan serve`
- ✅ Database ter-migrate: `php artisan migrate`
- ✅ Test users sudah ada (lihat di bawah)
- ✅ Browser developer tools siap (F12)
- ✅ Notebook/document untuk mencatat hasil

---

## 👥 TEST USERS

### Admin User
```
Email:    mahasiswa@example.test
Password: LatihanWeb123!
Role:     admin
Access:   Full CRUD
```

### Pembaca User
```
Email:    pembaca@example.test
Password: BacaWeb123!
Role:     pembaca
Access:   Read-only
```

---

## 🧪 TEST SUITE 1: AUTHORIZATION (Admin vs Pembaca)

### Test 1.1: Admin - Lihat Dashboard Lengkap

**Objective:** Verify admin can see full UI with edit/delete buttons

**Steps:**
1. Open browser: http://127.0.0.1:8000/login
2. Login:
   - Email: `mahasiswa@example.test`
   - Password: `LatihanWeb123!`
3. Click Masuk

**Expected Result:**
```
✅ Redirect to /buku
✅ See: "Masuk sebagai Mahasiswa Praktikum (admin)"
✅ See: "Tambah Buku" link
✅ Table has columns: Kode | Judul | Kategori | Aksi
✅ Table rows have: [Ubah] [Hapus] buttons
```

**Evidence to Document:**
- [ ] Screenshot of full dashboard
- [ ] URL shows /buku
- [ ] User role shows "admin"
- [ ] Tambah Buku link visible
- [ ] Aksi column with buttons present

---

### Test 1.2: Pembaca - Lihat Dashboard Terbatas

**Objective:** Verify pembaca sees read-only view without edit UI

**Steps:**
1. Logout (click "Keluar" button)
2. Login again:
   - Email: `pembaca@example.test`
   - Password: `BacaWeb123!`
3. Click Masuk

**Expected Result:**
```
✅ Redirect to /buku
✅ See: "Masuk sebagai Pembaca Uji (pembaca)"
✅ NO "Tambah Buku" link (hidden)
✅ Table has columns: Kode | Judul | Kategori (NO Aksi column)
✅ Table rows show books only (no edit/delete buttons)
```

**Evidence to Document:**
- [ ] Screenshot of limited dashboard
- [ ] URL shows /buku
- [ ] User role shows "pembaca"
- [ ] Tambah Buku link MISSING
- [ ] Aksi column MISSING

**Comparison:**
- Admin: See "Tambah Buku" and "Aksi" column
- Pembaca: No "Tambah Buku" and no "Aksi" column

---

### Test 1.3: Pembaca - Block Access to /buku/create

**Objective:** Verify pembaca gets 403 when accessing create form

**Steps (as Pembaca):**
1. Try to access: http://127.0.0.1:8000/buku/create (paste in URL bar)
2. Press Enter

**Expected Result:**
```
❌ 403 Forbidden error page
❌ NOT 404 Not Found
❌ NOT 302 Redirect
❌ Form NOT displayed
```

**Why This Matters:**
- 403 = "You don't have permission" (authorization denied)
- 404 = "Page doesn't exist" (poor security, shouldn't use for blocked)
- 302 = "Redirect" (leaks that feature exists)

**Evidence to Document:**
- [ ] Screenshot of 403 error
- [ ] Error message visible
- [ ] No form displayed

---

### Test 1.4: Pembaca - Try Manual POST to /buku

**Objective:** Verify pembaca cannot create book even with valid CSRF token

**Steps (as Pembaca):**
1. First, login as admin and create a form with CSRF token
2. Copy the CSRF token value from HTML source (F12 → Inspector)
3. Use Postman/curl to POST to /buku with:
   ```
   POST http://127.0.0.1:8000/buku
   Body: kode=BK999&judul=Test&kategori_id=1&_token=[copied_token]
   ```
4. OR manually fill form, then switch user to Pembaca, then submit

**Expected Result:**
```
❌ HTTP 403 Forbidden
❌ Database: NO new book created
❌ Pembaca blocked even with valid CSRF token
```

**Why This Matters:**
- Authorization middleware runs BEFORE CSRF check
- Authorization is PRIMARY protection
- CSRF is secondary protection

**Evidence to Document:**
- [ ] Screenshot of 403 response
- [ ] Database check: no new book added
- [ ] Network tab shows 403 status code

---

## 🔐 TEST SUITE 2: SECURITY (CSRF, Validation, XSS)

### Test 2.1: CSRF Protection - Missing Token

**Objective:** Verify POST without CSRF token fails

**Steps (as Admin):**
1. Open browser DevTools (F12)
2. Go to Network tab
3. Navigate to /buku/create
4. Inspect form HTML to see `<input name="_token">`
5. Using curl or Postman, make POST without _token:
   ```bash
   curl -X POST http://127.0.0.1:8000/buku \
     -d "kode=CSRF_TEST&judul=Test&kategori_id=1"
   ```

**Expected Result:**
```
❌ HTTP 403 Forbidden (CSRF validation failed)
❌ Database: NO new book added
❌ Error message about CSRF token
```

**Evidence to Document:**
- [ ] Screenshot of curl command
- [ ] 403 response shown
- [ ] Database verified (no insertion)

---

### Test 2.2: Input Validation - Duplicate Kode

**Objective:** Verify duplicate kode is rejected

**Steps (as Admin):**
1. Navigate to /buku
2. Click "Tambah Buku"
3. Fill form:
   - Kode: `BK001` (this already exists)
   - Judul: `Duplicate Test`
   - Kategori: Select any
4. Click Simpan

**Expected Result:**
```
❌ HTTP 422 Unprocessable Entity (or redirect with errors)
❌ Form redisplayed with error message
❌ Error: "The kode field must be unique."
❌ old('kode') and old('judul') preserved in form
❌ Database: NO new book added
```

**Evidence to Document:**
- [ ] Screenshot of error message
- [ ] Form shows old data (preserved)
- [ ] Database check: count unchanged

---

### Test 2.3: Input Validation - Missing Field

**Objective:** Verify required field validation

**Steps (as Admin):**
1. Navigate to /buku/create
2. Leave "Kode" field EMPTY
3. Fill other fields:
   - Judul: `Test`
   - Kategori: Select any
4. Click Simpan

**Expected Result:**
```
❌ HTTP 422 Unprocessable Entity
❌ Form redisplayed with error
❌ Error: "The kode field is required."
❌ old('judul') preserved
❌ Database: NO new book added
```

**Evidence to Document:**
- [ ] Screenshot of error
- [ ] Required field validation works

---

### Test 2.4: XSS Prevention - HTML in Input

**Objective:** Verify HTML tags are escaped, not executed

**Steps (as Admin):**
1. Navigate to /buku/create
2. Fill form:
   - Kode: `BK_XSS`
   - Judul: `<b>Bold</b> & <i>Italic</i>`
   - Kategori: Select any
3. Click Simpan
4. Go to /buku and view the new book

**Expected Result:**
```
✅ HTTP 201 Created (validation passes, no input sanitization needed)
✅ Database: Judul stored as: "<b>Bold</b> & <i>Italic</i>"
✅ In /buku table, judul displays as TEXT, not bold/italic
✅ HTML entities showing: &lt;b&gt;Bold&lt;/b&gt;
```

**Why This Matters:**
- Input stored as-is (no sanitization)
- Output escaped (Blade {{ }} does this)
- Safe even if attacker injects: `<script>alert('XSS')</script>`

**Evidence to Document:**
- [ ] Screenshot of book created
- [ ] HTML showing as text in table
- [ ] No script execution (no alert box)
- [ ] Database check shows raw HTML stored

---

### Test 2.5: XSS Prevention - Script Tag

**Objective:** Verify script tags don't execute

**Steps (as Admin):**
1. Navigate to /buku/create
2. Fill form:
   - Kode: `BK_SCRIPT`
   - Judul: `<script>alert('XSS Vulnerability')</script>`
   - Kategori: Select any
3. Click Simpan
4. Go back to /buku

**Expected Result:**
```
✅ No alert box appears
✅ Script tag stored as text in database
✅ Judul displays as: &lt;script&gt;alert(&#039;XSS Vulnerability&#039;)&lt;/script&gt;
✅ No JavaScript execution at any point
```

**Evidence to Document:**
- [ ] Screenshot: no alert box
- [ ] Screenshot: script showing as text in table
- [ ] Database: script stored literally

---

## ✏️ TEST SUITE 3: CREATE & UPDATE OPERATIONS

### Test 3.1: Admin - Create Valid Book

**Objective:** Verify admin can successfully create book

**Steps (as Admin):**
1. Navigate to /buku/create
2. Fill form:
   - Kode: `BK_PEER01`
   - Judul: `Peer Review Testing`
   - Kategori: Select any
3. Click Simpan

**Expected Result:**
```
✅ HTTP 302 Redirect to /buku
✅ Success message: "Buku berhasil ditambahkan"
✅ New book appears in table: BK_PEER01
✅ Database: 1 new row inserted
```

**Evidence to Document:**
- [ ] Screenshot of redirect with success message
- [ ] Screenshot: book visible in table
- [ ] Database: SELECT COUNT(*) FROM bukus (verify count increased)

---

### Test 3.2: Admin - Update Book

**Objective:** Verify admin can update existing book

**Steps (as Admin):**
1. In /buku table, find recently created book `BK_PEER01`
2. Click "Ubah" link
3. Change judul to: `Peer Review Testing - Updated`
4. Click Simpan

**Expected Result:**
```
✅ HTTP 302 Redirect to /buku
✅ Success message: "Buku berhasil diubah"
✅ Updated judul appears in table
✅ Database: judul changed
```

**Evidence to Document:**
- [ ] Screenshot: success message
- [ ] Screenshot: updated judul in table

---

### Test 3.3: Pembaca - Try to Access Create Form

**Objective:** Verify pembaca blocked from create UI

**Steps (as Pembaca):**
1. Navigate to /buku
2. Look for "Tambah Buku" link
3. Try to manually access: http://127.0.0.1:8000/buku/create

**Expected Result:**
```
❌ No "Tambah Buku" link visible (hidden by @can)
❌ Manual URL access → 403 Forbidden
❌ Cannot see form
```

**Evidence to Document:**
- [ ] Screenshot: no Tambah Buku link
- [ ] Screenshot: 403 error on direct URL access

---

## 🗑️ TEST SUITE 4: DELETE OPERATIONS

### Test 4.1: Admin - Delete Book

**Objective:** Verify admin can delete book

**Steps (as Admin):**
1. In /buku table, find the book `BK_PEER01`
2. Click "Hapus" button
3. Confirm if prompt appears

**Expected Result:**
```
✅ HTTP 302 Redirect to /buku
✅ Success message: "Buku berhasil dihapus"
✅ Book removed from table
✅ Database: row deleted
```

**Evidence to Document:**
- [ ] Screenshot: success message
- [ ] Screenshot: book gone from table
- [ ] Database: row deleted

---

### Test 4.2: Pembaca - Try to Delete Book

**Objective:** Verify pembaca cannot delete

**Steps (as Pembaca):**
1. Navigate to /buku
2. Look for "Hapus" button
3. Try to make DELETE request manually

**Expected Result:**
```
❌ No "Hapus" button visible (Aksi column hidden)
❌ Manual DELETE request → 403 Forbidden
❌ Database: no deletion
```

**Evidence to Document:**
- [ ] Screenshot: no Hapus button
- [ ] Screenshot: 403 response

---

## 📊 TEST SUITE 5: SESSION & LOGOUT

### Test 5.1: Session Invalidation on Logout

**Objective:** Verify session cleared after logout

**Steps:**
1. Login as Admin
2. Click "Keluar" button
3. Try to access /buku again (without logging in)

**Expected Result:**
```
❌ Redirect to /login
❌ Session token invalidated
❌ Cannot access protected routes
```

**Evidence to Document:**
- [ ] Screenshot: redirected to login
- [ ] Cannot access /buku without login

---

### Test 5.2: Session Regeneration on Login

**Objective:** Verify new session token on each login

**Steps:**
1. Open DevTools → Application → Cookies
2. Note the session cookie value
3. Logout
4. Login again
5. Check session cookie value

**Expected Result:**
```
✅ Session cookie value CHANGED after logout/login
✅ Old session invalidated
✅ New session token generated
```

**Evidence to Document:**
- [ ] Screenshot: old session cookie
- [ ] Screenshot: new session cookie (different value)

---

## 🔍 TEST SUITE 6: DATABASE VERIFICATION

### Test 6.1: Check Users Table

**Objective:** Verify role column exists and has correct values

**Steps:**
1. Open terminal
2. Run: `php artisan tinker`
3. Execute:
```php
User::all()->toArray();
```

**Expected Result:**
```
✅ 3 users visible
✅ mahasiswa@example.test: role = 'admin'
✅ pembaca@example.test: role = 'pembaca'
✅ test@example.com: role = 'pembaca' (default)
```

**Evidence to Document:**
- [ ] Screenshot: tinker output
- [ ] All roles correct

---

### Test 6.2: Check Gate Authorization

**Steps:**
```php
$admin = User::where('email', 'mahasiswa@example.test')->first();
$pembaca = User::where('email', 'pembaca@example.test')->first();

$admin->can('kelola-buku');   // Should be: true
$pembaca->can('kelola-buku'); // Should be: false
```

**Expected Result:**
```
✅ Admin can('kelola-buku'): true
✅ Pembaca can('kelola-buku'): false
```

**Evidence to Document:**
- [ ] Screenshot: tinker output

---

## 📋 SUMMARY TABLE

Fill in this table as you complete tests:

| Test # | Test Name | Status | Notes |
|--------|-----------|--------|-------|
| 1.1 | Admin - Full Dashboard | ☐ PASS ☐ FAIL | |
| 1.2 | Pembaca - Limited Dashboard | ☐ PASS ☐ FAIL | |
| 1.3 | Pembaca - Blocked from Create | ☐ PASS ☐ FAIL | |
| 1.4 | Pembaca - Blocked POST | ☐ PASS ☐ FAIL | |
| 2.1 | CSRF - Missing Token | ☐ PASS ☐ FAIL | |
| 2.2 | Validation - Duplicate Kode | ☐ PASS ☐ FAIL | |
| 2.3 | Validation - Missing Field | ☐ PASS ☐ FAIL | |
| 2.4 | XSS - HTML Tags | ☐ PASS ☐ FAIL | |
| 2.5 | XSS - Script Tag | ☐ PASS ☐ FAIL | |
| 3.1 | Admin - Create Book | ☐ PASS ☐ FAIL | |
| 3.2 | Admin - Update Book | ☐ PASS ☐ FAIL | |
| 3.3 | Pembaca - Blocked Create | ☐ PASS ☐ FAIL | |
| 4.1 | Admin - Delete Book | ☐ PASS ☐ FAIL | |
| 4.2 | Pembaca - Blocked Delete | ☐ PASS ☐ FAIL | |
| 5.1 | Session - Logout | ☐ PASS ☐ FAIL | |
| 5.2 | Session - Regeneration | ☐ PASS ☐ FAIL | |
| 6.1 | Database - Users Table | ☐ PASS ☐ FAIL | |
| 6.2 | Database - Gate Logic | ☐ PASS ☐ FAIL | |

---

## 🎯 CRITICAL PATH (If Pressed for Time)

If you only have 15 minutes, test these critical items:

**MUST TEST (5 min):**
- [ ] 1.1 Admin full dashboard
- [ ] 1.2 Pembaca limited dashboard
- [ ] 1.3 Pembaca blocked from create

**SHOULD TEST (5 min):**
- [ ] 2.2 Duplicate kode validation
- [ ] 2.4 XSS HTML tags

**NICE TO TEST (5 min):**
- [ ] 3.1 Admin create book
- [ ] 4.1 Admin delete book

---

## 📸 DOCUMENTATION TIPS

For each test:

1. **Take Screenshot** - Show what user sees
2. **Note URL** - Verify correct endpoint
3. **Check Network Tab** - Verify HTTP status codes
4. **Check Database** - Verify data inserted/updated/deleted
5. **Document Result** - PASS or FAIL with reason

---

## ❓ COMMON ISSUES & TROUBLESHOOTING

### Issue: Can't login as pembaca
**Solution:** Check password is `BacaWeb123!` (case sensitive)

### Issue: Getting 500 error instead of 403
**Solution:** Check Laravel logs: `storage/logs/laravel.log`

### Issue: Can see create form as pembaca
**Solution:** Server needs restart: `php artisan serve` (stop and restart)

### Issue: CSRF token mismatch error
**Solution:** Make sure @csrf is in form - check HTML source (F12)

### Issue: Can't find test users
**Solution:** Run tinker: `User::all()` to see all users, verify emails

---

## 🏁 TESTING SIGN-OFF

**Reviewer Name:** ____________________________

**Reviewed Date:** ____________________________

**Total Tests:** 18

**Passed:** _____ / 18

**Failed:** _____ / 18

**Critical Issues:** ☐ None ☐ Found (describe below):

```
Issues Found:
1. 
2. 
3. 
```

**Overall Assessment:**
☐ PASS - All tests passed, production ready
☐ FAIL - Issues found, needs fixing
☐ CONDITIONAL - Some issues but minor

**Comments:**

```
(Space for reviewer notes)




```

---

**Testing Guide Version:** 1.0.0  
**Last Updated:** 16 Desember 2026  
**Author:** Kiro AI Development Agent

