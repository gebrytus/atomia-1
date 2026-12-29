<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## API Organisasi (RZ-05)

Semua endpoint berikut memakai prefix `/api/v1`, token Sanctum (`Authorization: Bearer <token>`), dan permission RBAC. Jalankan `php artisan db:seed --class=OrganizationPermissionSeeder` setelah migrasi untuk menyiapkan permission dan role `super_admin`, `hrd`, serta `dept_head`. Akun dengan role tersebut mendapat `role_id` saat dibuat lewat `chronodesk:create-user`.

| Resource | Endpoint | Permission |
| --- | --- | --- |
| Perusahaan dan kebijakan | `GET/POST /companies`, `GET/PUT/PATCH/DELETE /companies/{company}` | `companies.view/create/update/delete` |
| Cabang | `GET/POST /branches`, `GET/PUT/PATCH/DELETE /branches/{branch}` | `branches.view/create/update/delete` |
| Departemen | `GET/POST /departments`, `GET/PUT/PATCH/DELETE /departments/{department}` | `departments.view/create/update/delete` |

Endpoint daftar mendukung `page`, `per_page` (1–100), `search`, dan filter resource. Response daftar mencakup metadata pagination. HRD dan kepala departemen dibatasi ke `company_id` miliknya; super admin dapat melihat semua perusahaan.

API selalu mengirim JSON. `200` menandakan request berhasil, `201` data berhasil dibuat, `401` token tidak valid atau tidak ada, `403` izin ditolak, `404` resource/route tidak ditemukan, `405` method tidak didukung, `409` konflik data, `413` request terlalu besar, `415` format request tidak didukung, `422` validasi gagal, `429` batas request tercapai, `500` error server, `502` kegagalan layanan eksternal, dan `503` layanan sementara tidak tersedia. Error memakai bentuk `{ "status": false, "message": "...", "errors": { ... } }` bila ada rincian validasi. Detail exception internal tidak dikirim ke client.

Data kebijakan perusahaan mencakup `timezone`, `dispatch_time`, `pull_ahead_cutoff_time`, `report_deadline_time`, dan `dispute_window_hours`. Cabang memakai kode unik dalam perusahaan serta data alamat dan geofence. Departemen memakai `company_id`, `branch_id` opsional, `parent_id` opsional, dan `head_user_id` opsional; relasi cabang, induk, dan kepala harus berasal dari perusahaan yang sama. Perubahan dicatat ke `security_audit_logs`.
