# SISKEDO Progress Log

## Phase: Security Permission Gaps & Test Suite (Pushed)

### Completed
- Pest v3.8.7 installed and operational.
- CoreLogicTest: 7 tests, 21 assertions – all pass (ReferenceResolver label/alias/kode resolution, UUID generation on Siswa create).
- phpunit.xml restored to original config; test files updated with proper Laravel testing traits.

### Security Bugs Fixed (8/8) — COMMITTED & PUSHED
| # | Bug | Fix Summary |
|---|-----|-------------|
| 1 | Installer can create new Super Admin when `installed.lock` missing | Added `User::query()->exists()` guard + self-heal lock in `InstallerController@index`; reject in `@store` if users exist |
| 2 | Siswa create/edit bypass permission checks | Added `can:siswa.view/edit/delete` middleware to routes + Livewire `mount()` + `save()` authorization in `SiswaForm` |
| 3 | Dokumen/foto siswa accessible without permission check | Added `can:dokumen.view/download` and `can:siswa.view` checks in `DokumenController` + route middleware |
| 4 | Daftar/Buku Induk/Arsip open without permission | Added `can:siswa.view` to `/siswa`, `/buku-induk`, `/arsip-dokumen` routes |
| 5 | Import siswa & download log without permission check | Added `can:importer.run` to import routes + `ImportSiswa` mount + import method checks |
| 6 | Izin lihat Bantuan apparently sufficient for edit/delete | All bantuan mutation methods now require only `bantuan.verify` — removed `bantuan.view` fallback |
| 7 | Login reveals registered email | Unified error message to "Email atau kata sandi salah." |
| 8 | Lupa password unusable because forced login | Moved `/pengaturan/lupa-password` + `/reset-password/{token}/{email}` to guest group; removed duplicate |

### Test Results (Pushed Commit)
- **Pest suite**: 12 passed, 2 skipped (no test data), 29 assertions — all green.
- All 12 modified source files pass `php -l` syntax validation.

### Reset Password via Email (Implemented)
- Created `app/Notifications/ResetPasswordNotification.php`: Indonesian-branded reset email with action button to `route('password.reset', ['token' => ..., 'email' => ...])`.
- `app/Models/User.php`: added `sendPasswordResetNotification($token): void` override to use the custom branded notification.
- `app/Livewire/Auth/ForgotPassword.php`: rewritten — `required|email` validation (no `exists` rule to avoid enumeration), calls `Password::broker()->sendResetLink()` which looks up the user in DB, generic success message regardless of email existence, rate limiting (5/email+IP).
- End-to-end flow: guest visits `/pengaturan/lupa-password` → enters email → broker finds user in DB → token stored in `password_reset_tokens` → branded email sent → user opens `/reset-password/{token}/{email}` → sets new password → redirect to login.
- Mail config: `MAIL_MAILER=log` for local; set `smtp` + creds in `.env` for real delivery. Reset link uses `APP_URL`.

### Still Unstaged (for follow-up commit)
- `ReferenceResolver.php` alias-splitting improvement
- `composer.json` / `composer.lock` (Pest v3.8.7 install)
- `phpunit.xml` (SQLite `:memory:` config)
- `tests/Feature/BukuIndukTest.php`, `ExampleTest.php`, `SecurityAuditTest.php` (already updated with `RefreshDatabase`)
- `app/Notifications/ResetPasswordNotification.php` (new)
- `app/Models/User.php` (sendPasswordResetNotification override)
- `app/Livewire/Auth/ForgotPassword.php` (rewritten)
- `docs/PROGRESS.md` (full log including this phase)
- Untracked: `tests/Feature/CoreLogicTest.php` (kept), `CoreLogic.pest.php` (duplicate — can be cleaned)