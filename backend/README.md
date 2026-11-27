# PetCare Backend

Backend memakai CodeIgniter 4 appstarter resmi. Dokumentasi produk/operasi ada pada `docs/`, source domain pada `app/Services/`, migration/seeder pada `app/Database/`.

Jalankan dari root proyek dengan Docker Compose agar PHP intl/mysqli dan MySQL tersedia. Composer.lock dikunci; Docker melakukan `composer install --no-dev`. Tidak perlu PHP/Composer di host Windows.

```powershell
docker compose exec backend php spark migrate --all
docker compose exec backend php spark db:seed DemoSeeder
docker compose exec backend php spark db:seed DemoExtrasSeeder
docker compose exec backend php spark petcare:reminders
python backend/tests/integration.py
```

Seeder melewati dataset yang sudah ada. Jangan menggunakan rollback migration atau reset volume untuk sekadar restart aplikasi. Lihat dokumen operasi untuk backup, restore dan prosedur rollout.
