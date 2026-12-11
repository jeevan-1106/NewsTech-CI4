# Build Comparison Report — Plain PHP vs. CodeIgniter 4 MVC vs. REST API + jQuery

**Course:** ECS303 — Web Technologies  
**Product:** NewsTech News Application

## 1. Plain PHP & MySQL Build (`newstech-php-midsem`)
- **Architecture:** Simple page-per-URL PHP scripts (`index.php`, `category.php`, `search.php`, `article.php`, `admin.php`, `admin_form.php`) sharing `db.php`, `header.php`, and `footer.php`.
- **Strengths:** Minimal setup, direct visibility into HTTP request handling, PDO prepared statements, and server-side HTML rendering.
- **Limitations:** Repeated bootstrap/auth boilerplate across scripts, manual CSRF/validation wiring per file, no centralized router, and SQL mixed with HTML presentation.

## 2. CodeIgniter 4 MVC Build (`newstech-ci4-final`)
- **Architecture:** Front controller (`public/index.php`) -> `Routes.php` -> Filters (`csrf`, `auth`, `role`) -> Controllers (`HomeController`, `AuthController`, `AdminController`) -> Models/Query Builder -> Views/Layouts.
- **Improvements over Plain PHP:**
  - Centralized clean routing and route groups (`/admin/*`).
  - Repeatable schema management via `CreateNewsSchema` migration and `NewsSeeder`.
  - Built-in validation, flash sessions, pagination, file upload safety, and global CSRF + SecureHeaders filters.
  - Four-role RBAC (`reader`, `reporter`, `editor`, `admin`) with reporter IDOR ownership checks, draft-to-publish workflow, and comment moderation.

## 3. Versioned REST API + jQuery AJAX Client (`/api/v1` + `/live-feed`)
- **Architecture:** Stateless JSON endpoints (`ApiController`) protected by SHA-256 hashed Bearer tokens (`ApiAuthFilter`), consumed dynamically by jQuery (`public/assets/js/app.js`) and styled with a minimal black-and-white CSS3 stylesheet (`public/assets/css/style.css` using CSS variables, Flexbox, CSS Grid, and media queries).
- **Trade-offs & Gains:**
  - **Gains:** Decouples backend business rules from the UI so web, mobile, or Postman clients share one `/api/v1` contract; enables partial updates (live search, category tabs, load-more pagination) without full page reloads.
  - **Costs:** Requires managing CORS, stateless token lifecycle/revocation, consistent HTTP status codes (`200`, `201`, `401`, `403`, `422`), and both client-side and server-side error handling.
