# NewsTech Security Checklist (ECS303)

| Control | Implementation in CodeIgniter 4 Build | Status |
|---|---|---|
| **SQL Injection Prevention** | All database queries use CodeIgniter 4 Models & Query Builder bound parameters. | Verified |
| **Cross-Site Scripting (XSS)** | Dynamic output in views uses `esc(...)`; jQuery DOM rendering escapes via `$('<div>').text(...).html()`. | Verified |
| **CSRF Protection** | Global `csrf` filter enabled in `app/Config/Filters.php` for web POST forms (exempting stateless `/api/*` routes). | Verified |
| **Password Storage** | Passwords hashed with `password_hash(..., PASSWORD_DEFAULT)` and verified via `password_verify()`. | Verified |
| **Session Security** | `session()->regenerate(true)` on login; session destroyed on logout; `secureheaders` after-filter enabled. | Verified |
| **Authentication & RBAC** | `AuthFilter` and `RoleFilter` protect `/admin/*` across 4 roles (`reader`, `reporter`, `editor`, `admin`). | Verified |
| **IDOR Prevention** | `AdminController` and `ApiController` verify `author_id === user_id` before allowing `reporter` edits or deletes, returning `403`. | Verified |
| **Stateless API Auth** | `/api/v1` uses 256-bit Bearer tokens stored as SHA-256 hashes in `api_tokens` with expiry and revocation. | Verified |
| **File Upload Safety** | Image uploads validate `uploaded`, `max_size[image,2048]`, `is_image`, and `mime_in` (`jpg/jpeg/png/webp`), storing random filenames under `public/uploads/`. | Verified |
| **Environment Secrets** | `.env` is excluded via `.gitignore`; `.env.example` provides template defaults. | Verified |
