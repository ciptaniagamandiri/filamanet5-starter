# Technical Specification

Dokumen ini menjadi acuan teknis umum untuk pengembangan project ini. Ikuti standar ini saat membuat fitur baru, migration, model, Filament resource, seeder, dan test.

## Stack Project

- PHP: 8.4 runtime, requirement Composer `^8.3`
- Laravel: 13.x
- Filament: 5.x
- Livewire: 4.x
- Filament Shield: 4.x
- Spatie Laravel Permission: 7.x
- Tailwind CSS: 4.x
- Vite: 8.x
- Pest: 4.x
- PHPUnit: 12.x
- Database development/testing saat ini: SQLite
- Formatter PHP: Laravel Pint preset `laravel`

## Prinsip Umum

- Ikuti struktur folder dan convention Laravel yang sudah ada.
- Buat file Laravel memakai Artisan jika tersedia, misalnya `php artisan make:model`, `php artisan make:migration`, `php artisan make:test --pest`, dan `php artisan make:filament-resource`.
- Gunakan nama class, method, dan variable yang deskriptif.
- Jangan menambah dependency tanpa kebutuhan jelas.
- Jangan menulis secret, token, password, atau credential ke repository.
- Jangan membuat dokumentasi tambahan kecuali memang dibutuhkan untuk fitur atau diminta secara eksplisit.

## PHP Standards

- Semua method harus memiliki return type eksplisit.
- Semua parameter method harus memiliki type hint.
- Gunakan curly braces untuk semua control structure, termasuk single-line body.
- Gunakan constructor property promotion jika membuat constructor dengan dependency.
- Gunakan PHPDoc untuk array shape atau generic collection jika tipe tidak bisa dijelaskan oleh type hint native.
- Hindari inline comment kecuali logic tidak self-explanatory.
- Jalankan formatter setelah mengubah file PHP:

```bash
vendor/bin/pint --dirty --format agent
```

## Laravel Standards

- Logic validasi request HTTP sebaiknya masuk Form Request jika kompleks atau dipakai ulang.
- Gunakan `$request->validated()`, bukan `$request->all()`.
- Gunakan Eloquent relationship dengan return type yang sesuai.
- Hindari query database dari Blade.
- Gunakan eager loading untuk mencegah N+1 query.
- Gunakan `config()` untuk nilai konfigurasi. Jangan memakai `env()` di luar file config.
- Gunakan named route dan helper `route()` saat membuat URL internal.
- Untuk API baru, default ke Eloquent API Resource dan versioning kecuali convention project sudah berbeda.

## Model Standards

- Model harus mendefinisikan mass assignment secara eksplisit.
- Project ini sudah memakai attribute Laravel seperti `#[Fillable]` dan `#[Hidden]` pada `App\Models\User`; ikuti style tersebut untuk model baru jika sesuai.
- Definisikan casts melalui method `casts()`.
- Hindari hardcoded table name di query. Gunakan model atau relationship.
- Model yang memakai ULID primary key wajib memakai trait `HasUlids`.

Contoh model ULID:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name'])]
class Project extends Model
{
    use HasFactory, HasUlids;
}
```

## Migration Standards

- Buat migration dengan Artisan:

```bash
php artisan make:migration create_projects_table
```

- Satu migration harus fokus pada satu concern.
- Migration harus reversible melalui method `down()`.
- Jangan mengubah migration yang sudah berjalan di environment bersama/production. Buat migration baru untuk perubahan schema.
- Tambahkan index langsung di migration yang membuat atau mengubah kolom terkait.
- Gunakan foreign key constraint untuk relasi penting.
- Tentukan action delete/update secara eksplisit saat relevan, misalnya `cascadeOnDelete()`, `restrictOnDelete()`, atau `nullOnDelete()`.
- Untuk SQLite, pastikan constraint behavior diuji karena SQLite punya perbedaan implementasi dibanding MySQL/PostgreSQL.

## ULID Migration Rules

Semua tabel domain baru milik aplikasi wajib memakai ULID untuk primary key `id`.

Gunakan:

```php
$table->ulid('id')->primary();
```

Jangan gunakan untuk tabel domain baru:

```php
$table->id();
```

Contoh migration tabel domain baru:

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
```

Foreign key ke tabel ULID wajib memakai `foreignUlid()`:

```php
$table->foreignUlid('project_id')
    ->constrained()
    ->cascadeOnDelete();
```

Jika nama tabel tidak mengikuti convention Laravel, tentukan table tujuan:

```php
$table->foreignUlid('owner_id')
    ->constrained(table: 'users')
    ->cascadeOnDelete();
```

Untuk polymorphic relationship yang menargetkan model ULID, gunakan `ulidMorphs()`:

```php
$table->ulidMorphs('commentable');
```

Jika nullable:

```php
$table->nullableUlidMorphs('commentable');
```

Untuk validasi input ULID, gunakan rule Laravel `ulid`:

```php
'project_id' => ['required', 'ulid', 'exists:projects,id'],
```

## ULID Exceptions

- Tabel bawaan Laravel dan package boleh mengikuti migration default package.
- Saat dokumen ini dibuat, tabel `users`, `roles`, `permissions`, dan pivot Spatie Permission masih memakai integer ID.
- Jangan retrofit tabel bawaan/package ke ULID tanpa task khusus karena berdampak ke auth, sessions, Spatie Permission pivot, factory, seeder, policy, dan test.
- Aturan ULID ini berlaku untuk tabel domain baru milik aplikasi.

## Filament Standards

- Resource aplikasi diletakkan di `app/Filament/Resources`.
- Gunakan `php artisan make:filament-resource` untuk membuat resource baru.
- Admin panel berada di path `/admin`.
- Navigasi untuk modul pengaturan memakai group `Pengaturan`.
- Resource User berada di group `Pengaturan`.
- Role management memakai RoleResource bawaan Filament Shield dan berada di group `Pengaturan`.
- Setiap resource yang mengelola data sensitif harus dilindungi policy atau permission Shield.
- Gunakan form schema, infolist schema, dan table class terpisah jika generator Filament membuat struktur tersebut.

## Access Control Standards

- Access control admin memakai Filament Shield dan Spatie Laravel Permission.
- Role dasar:
  - `super_admin`
  - `panel_user`
- `super_admin` harus memiliki semua permission.
- `panel_user` hanya berarti user boleh login ke panel admin; role ini tidak otomatis mendapat akses resource.
- `App\Models\User::canAccessPanel()` membatasi admin panel hanya untuk role `super_admin` dan `panel_user`.
- Permission resource mengikuti format Shield saat ini:
  - `ViewAny:User`
  - `View:User`
  - `Create:User`
  - `Update:User`
  - `Delete:User`
- Setelah membuat resource baru, generate permission Shield:

```bash
php artisan shield:generate --all --panel=admin --no-interaction
```

- Setelah permission berubah, jalankan seeder akses dasar jika diperlukan:

```bash
php artisan db:seed --class=AccessControlSeeder --no-interaction
```

## Seeder Standards

- Seeder harus idempotent.
- Seeder role/permission dasar berada di `database/seeders/AccessControlSeeder.php`.
- Seeder tidak boleh menghapus data user kecuali memang dibuat khusus untuk refresh local development.
- Untuk role/permission, clear cache permission sebelum dan sesudah perubahan:

```php
app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
```

## Testing Standards

- Project memakai Pest untuk testing.
- Buat feature test dengan:

```bash
php artisan make:test --pest FeatureNameTest
```

- Buat unit test dengan:

```bash
php artisan make:test --pest --unit ServiceNameTest
```

- Gunakan factory untuk membuat model dalam test.
- Test akses panel/resource wajib ditambahkan jika menambah resource admin baru atau mengubah permission.
- Gunakan assertion spesifik seperti `assertSuccessful()`, `assertForbidden()`, dan `assertNotFound()`.
- Jalankan test spesifik selama development:

```bash
php artisan test --compact --filter=FilamentAccessTest
```

- Jalankan full test sebelum finalisasi:

```bash
php artisan test --compact
```

## Frontend Standards

- Styling memakai Tailwind CSS 4.
- Build frontend memakai Vite.
- Entry CSS: `resources/css/app.css`.
- Entry JS: `resources/js/app.js`.
- Jangan menambahkan framework frontend baru tanpa kebutuhan jelas.
- Build asset sebelum finalisasi jika ada perubahan frontend:

```bash
npm run build
```

## Local Development Commands

- Setup project:

```bash
composer setup
```

- Development server/tooling:

```bash
composer dev
```

- Build frontend:

```bash
npm run build
```

- Run tests:

```bash
php artisan test --compact
```

## Verification Checklist

Jalankan checklist yang relevan sebelum menyelesaikan task:

- PHP formatting:

```bash
vendor/bin/pint --dirty --format agent
```

- Test suite:

```bash
php artisan test --compact
```

- Frontend build jika ada perubahan asset/view/frontend:

```bash
npm run build
```

- Route admin jika ada perubahan Filament:

```bash
php artisan route:list --path=admin
```

## Retrofit Users To ULID

Jika di masa depan `users.id` ingin diubah ke ULID, buat task khusus. Perubahan itu harus mencakup minimal:

- Migration `users` dari integer ID ke ULID atau strategi migration data baru.
- Kolom `sessions.user_id`.
- Konfigurasi dan migration Spatie Permission untuk `model_morph_key`.
- Pivot `model_has_roles` dan `model_has_permissions`.
- Factory, seeder, dan test.
- Validasi login dan Filament Shield.
- Data migration untuk environment yang sudah punya data.

Jangan melakukan retrofit ini sebagai bagian dari fitur biasa.
