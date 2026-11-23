# Application Form Live PHP 8 HTTP 500 Fix

## Root Cause

1. **Obsolete Autoloader Directory (`PHPMailer/`)**:
   `application.php` was calling `require __DIR__ . '/PHPMailer/PHPMailerAutoload.php'`.
   The `PHPMailer/` directory is in `.gitignore`, so it was never updated via Git deployments on the live server.
   On the live server, `PHPMailer/PHPMailerAutoload.php` contained the legacy PHP 5/7 `__autoload()` function.
   In PHP 8.0+, `__autoload()` was completely removed from the PHP language. Calling or declaring `__autoload()` causes an unrecoverable fatal compile error:
   `Fatal error: __autoload() is no longer supported, use spl_autoload_register() instead`
   This immediately halts execution with an **HTTP 500 Internal Server Error** on live POST submissions.

2. **Uncaught PHP 8 `Throwable` / `Error` Types**:
   `application.php` was catching only `Exception` (`catch (Exception $mailEx)` and `catch (Exception $e)`).
   In PHP 8, internal errors (such as `TypeError`, `ValueError`, `ArgumentCountError`, fatal errors) implement `Throwable` rather than inheriting from `Exception`. Any fatal or type error bypassed the catch block, triggering an uncaught fatal error (HTTP 500).

3. **Unguarded `ApplicationFormPDF` Declaration & TCPDF Exit**:
   In `downloadOnlineApplication.php`, `class ApplicationFormPDF extends TCPDF` was not guarded with `if (!class_exists('ApplicationFormPDF', false))`.
   Furthermore, TCPDF's default `Error($msg)` calls `die()`, which abruptly terminates the request if an error occurs.
   Overriding `Error()` to throw `RuntimeException` allows PDF generation errors to be caught gracefully without crashing the submission.

4. **Query Parameter Stripping on Redirect**:
   In `.htaccess`, the canonical URL rewrite rule for `application.php` lacked the `QSA` flag. Redirecting to `application-form?submitted=1` directly avoids unnecessary 301 redirects and preserves the success notification.

---

## Changes Applied

- **`application.php`**:
  - Replaced `require __DIR__ . '/PHPMailer/PHPMailerAutoload.php'` with tracked `aitfLoadPHPMailer()` from `include/invoice_mail_helper.php`.
  - Wrapped PDF attachment generation in dedicated `try / catch (Throwable $pdfEx)`.
  - Updated all exception blocks from `catch (Exception $e)` to `catch (Throwable $e)` and added detailed error logging (`error_log`).
  - Updated redirection target to respect canonical `/application-form` URL.
- **`downloadOnlineApplication.php`**:
  - Added `if (!class_exists('ApplicationFormPDF', false))` guard.
  - Added custom `Error($msg)` method throwing `RuntimeException` instead of calling `die()`.
  - Updated `require_once` paths to use `__DIR__`.
  - Updated catch block to `Throwable`.
- **`class.phpmailer.php` & `class.smtp.php`**:
  - Fixed deprecated `(boolean)` and `(integer)` non-canonical casts for PHP 8.5 compatibility.
- **`tcpdf.php`**:
  - Added integer cast on character width calculation to prevent PHP 8.1+ float precision deprecation notices.
- **`sendCdcMail.php` & `include/job_mailer_helper.php`**:
  - Replaced stale `PHPMailerAutoload.php` references with `aitfLoadPHPMailer()`.
- **`.htaccess`**:
  - Added `QSA` flag to `application-form` canonical rewrite.

---

## Deployment to Live Server

Extract `tests/application-form-live-fix-20261123.zip` into the live server's `public_html` root (or deploy via Git).
Files included:
- `application.php`
- `downloadOnlineApplication.php`
- `class.phpmailer.php`
- `class.smtp.php`
- `tcpdf.php`
- `sendCdcMail.php`
- `include/job_mailer_helper.php`
- `.htaccess`
