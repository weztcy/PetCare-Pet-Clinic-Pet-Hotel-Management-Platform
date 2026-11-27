<?php

namespace App\Database\Seeds;

use App\Services\Store;
use CodeIgniter\Database\Seeder;
use DateTimeImmutable;
use DateTimeZone;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;
use Throwable;

class OperationsSeeder extends Seeder
{
    private const BATCH = 'petcare-operations-v1';
    private const ACTIVE = ['draft', 'pending_confirmation', 'awaiting_payment', 'confirmed', 'checked_in', 'in_progress'];

    private Store $store;
    private Randomizer $random;
    private DateTimeImmutable $now;
    private DateTimeImmutable $today;
    private DateTimeZone $utc;
    private string $password;
    private array $names = [];
    private array $files = [];
    private array $counts = [];
    private array $reserved = [];
    private array $petReservations = [];
    private array $vaccinated = [];
    private int $admin;

    public function run()
    {
        if (ENVIRONMENT !== 'development' || getenv('APP_ORIGIN') !== 'http://localhost:5180'
            || getenv('PAYMENT_MODE') !== 'simulation') {
            throw new RuntimeException('Dataset ini hanya untuk instalasi lokal PetCare dalam mode simulasi.');
        }
        $this->store = new Store();
        $this->random = new Randomizer(new Mt19937(845126));
        $this->utc = new DateTimeZone('UTC');
        $this->now = new DateTimeImmutable('now', $this->utc);
        $this->today = $this->now->setTimezone(new DateTimeZone('Asia/Jakarta'))->setTime(0, 0);
        $this->password = password_hash('PetCare2026!', PASSWORD_DEFAULT);
        $lock = $this->db->query('SELECT GET_LOCK(?, 15) AS acquired', [self::BATCH])->getRowArray();
        if ((int) $lock['acquired'] !== 1) {
            throw new RuntimeException('Proses pengisian lain masih berjalan.');
        }
        try {
            if (!$this->hasMarker('dataset.imported')) {
                $this->store->transaction(fn () => $this->import());
                $this->files = [];
            }
            if (!$this->hasMarker('dataset.demo_care_imported')) {
                $this->store->transaction(fn () => $this->demoCare());
                $this->files = [];
            }
            if (!$this->hasMarker('dataset.inbox_imported')) {
                $this->store->transaction(fn () => $this->operationalInbox());
            }
            ksort($this->counts);
            echo ($this->counts ? $this->store->json($this->counts) : 'Dataset operasional sudah tersimpan.') . PHP_EOL;
        } catch (Throwable $error) {
            foreach ($this->files as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            throw $error;
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [self::BATCH]);
        }
    }

    private function hasMarker(string $action): bool
    {
        return $this->db->table('audit_logs')->where(['action' => $action, 'entity_type' => self::BATCH])->countAllResults() > 0;
    }

    private function import(): void
    {
        $this->admin = (int) ($this->db->table('users')->select('id')->whereIn('role', ['admin', 'super_admin'])
            ->where('status', 'active')->orderBy('id')->get(1)->getRowArray()['id'] ?? 0);
        if (!$this->admin) {
            $this->admin = $this->user('admin', 'Jakarta Selatan', $this->today->modify('-450 days'))['id'];
        }
        $existing = $this->db->query("SELECT * FROM providers WHERE status='verified' ORDER BY id FOR UPDATE")->getResultArray();
        $providers = $this->providers();
        $households = $this->households();
        foreach ($providers as $provider) {
            if ($provider['status'] !== 'verified') {
                continue;
            }
            $offsets = [];
            $historySize = $this->number(77, 93);
            for ($i = 0; $i < $historySize; $i++) {
                $offsets[] = $this->number(1, 100) <= 64 ? -$this->number(3, 395) : -$this->number(3, 65);
            }
            for ($i = 0; $i < 17; $i++) {
                $offsets[] = $this->number(0, 34);
            }
            sort($offsets);
            foreach ($offsets as $offset) {
                $this->placeBooking($provider, $households[$provider['city']], $offset);
            }
            $this->placeBooking($provider, $households[$provider['city']], 3, 'awaiting_payment');
            if ($provider['type'] === 'both') {
                $this->placeBooking($provider, $households[$provider['city']], 7, 'draft');
            }
            if (!$provider['auto_confirm']) {
                $this->placeBooking($provider, $households[$provider['city']], 5, 'pending_confirmation');
            }
            if ($provider['rooms']) {
                $this->placeBooking($provider, $households[$provider['city']], -1, 'checked_in');
            }
            if ($provider['services']) {
                $this->placeBooking($provider, $households[$provider['city']], 0, 'in_progress');
            }
            $rating = $this->db->table('reviews')->selectAvg('rating')->where('provider_id', $provider['id'])->get()->getRowArray();
            $this->store->change('providers', $provider['id'], ['rating' => $rating['rating'] ?? 0]);
        }
        $this->enrichExistingProviders($existing, $households);
        $this->supportTickets($households);
        $this->audit('dataset.imported', self::BATCH, 0, $this->admin, $this->now, $this->counts);
    }

    private function operationalInbox(): void
    {
        $since = $this->stamp($this->now->modify('-9 days'));
        $until = $this->stamp($this->now->modify('+7 days'));
        $rows = $this->db->query("
            SELECT b.id, b.code, b.kind, b.status, b.updated_at, p.name AS provider, pet.name AS pet, m.user_id, m.role
            FROM bookings b JOIN provider_members m ON m.provider_id=b.provider_id
            JOIN providers p ON p.id=b.provider_id JOIN pets pet ON pet.id=b.pet_id
            LEFT JOIN doctors d ON d.id=b.doctor_id
            WHERE b.idempotency_key LIKE ? AND b.status IN ('confirmed','checked_in','in_progress')
            AND b.start_at BETWEEN ? AND ? AND b.updated_at <= ?
            AND (m.role IN ('manager', 'staff') OR (m.role='doctor' AND d.user_id=m.user_id))
            ORDER BY b.start_at, b.id, m.user_id",
            [self::BATCH . '-%', $since, $until, $this->stamp($this->now)])->getResultArray();
        $perUser = [];
        foreach ($rows as $row) {
            $user = (int) $row['user_id'];
            $count = $perUser[$user] ?? 0;
            if ($count >= 6) {
                continue;
            }
            $title = match (true) {
                $row['role'] === 'doctor' => 'Kunjungan pada jadwal praktik',
                $row['status'] === 'checked_in' => 'Penitipan sedang berlangsung',
                $row['kind'] === 'hotel' => 'Reservasi hotel terkonfirmasi',
                default => 'Jadwal kunjungan terkonfirmasi',
            };
            $this->notification($user, $title, $row['code'] . ' · ' . $row['pet'] . ' · ' . $row['provider'],
                '/bookings/' . $row['id'], new DateTimeImmutable($row['updated_at'], $this->utc));
            $perUser[$user] = $count + 1;
        }
        $admins = $this->db->table('users')->select('id')->whereIn('role', ['admin', 'super_admin'])
            ->where('status', 'active')->orderBy('id')->get()->getResultArray();
        foreach ($admins as $admin) {
            $user = (int) $admin['id'];
            $this->notification($user, 'Dokumen penyedia masuk', 'Praktik Hewan Siliwangi dan Kamar Ekor Pekayon menunggu peninjauan.',
                '/admin/providers', $this->now->modify('-2 days'));
            $this->notification($user, 'Tiket layanan perlu tanggapan', 'Beberapa pemilik menunggu konfirmasi mengenai pembayaran dan serah terima hewan.',
                '/help', $this->now->modify('-4 hours'));
        }
        $this->audit('dataset.inbox_imported', self::BATCH, 0, null, $this->now);
    }

    private function demoCare(): void
    {
        $owner = $this->db->table('users')->where(['email' => 'customer@petcare.test', 'status' => 'active'])->get()->getRowArray();
        $provider = $this->db->query("SELECT * FROM providers WHERE name='Pawfect Veterinary Clinic' AND status='verified' ORDER BY id LIMIT 1 FOR UPDATE")->getRowArray();
        if ($owner && $owner['verified_at'] && $provider) {
            $members = $this->db->table('provider_members')->where('provider_id', $provider['id'])->get()->getResultArray();
            $members = array_column($members, 'user_id', 'role');
            if (isset($members['manager'])) {
                $provider = $this->prepare($provider + ['manager' => $members['manager'], 'staff' => $members['staff'] ?? $members['manager'], 'new' => false]);
                $pets = $this->db->table('pets')->where(['owner_id' => $owner['id'], 'archived' => 0])->orderBy('id')->get()->getResultArray();
                foreach ($pets as $pet) {
                    if (in_array($pet['species'], ['Kucing', 'Anjing'], true)
                        && !$this->db->table('medical_records')->where(['pet_id' => $pet['id'], 'visibility' => 'published'])->countAllResults()) {
                        $clinic = $provider;
                        $clinic['services'] = array_values(array_filter($provider['services'], fn ($service) => stripos($service['name'], 'vaksin') !== false));
                        $visits = $this->counts['bookings'] ?? 0;
                        foreach ([-3, -4, -2] as $offset) {
                            $this->placeBooking($clinic, [['user' => $owner, 'pets' => [$pet]]], $offset, 'completed');
                            if (($this->counts['bookings'] ?? 0) > $visits) {
                                break;
                            }
                        }
                    }
                    if (!$this->db->table('files')->where('pet_id', $pet['id'])->countAllResults()) {
                        $this->document((int) $owner['id'], (int) $pet['id'], null, 'Ringkasan-perawatan-' . $pet['name'] . '.pdf', 'Catatan Perawatan dari Pemilik', [
                            'Nama hewan: ' . $pet['name'], 'Spesies: ' . $pet['species'], 'Ras: ' . $pet['breed'], '',
                            'Ringkasan ini mendampingi buku kesehatan pada kunjungan berikutnya.',
                            'Catatan pemilik mencakup pola makan dan kebiasaan harian.', '', 'Dokumen simulasi internal PetCare.',
                        ], $this->now);
                    }
                }
            }
        }
        $this->audit('dataset.demo_care_imported', self::BATCH, 0, null, $this->now);
    }

    private function number(int $min, int $max): int
    {
        return $this->random->getInt($min, $max);
    }

    private function pick(array $values): mixed
    {
        return $values[$this->random->pickArrayKeys($values, 1)[0]];
    }

    private function stamp(DateTimeImmutable $date): string
    {
        return $date->setTimezone($this->utc)->format('Y-m-d H:i:s');
    }

    private function add(string $table, array $data): int
    {
        $id = $this->store->add($table, $data);
        $this->counts[$table] = ($this->counts[$table] ?? 0) + 1;
        return $id;
    }

    private function address(string $city): string
    {
        return $this->pick(OperationsCatalog::AREAS[$city]) . ' No. ' . $this->number(3, 127) . ', ' . $city;
    }

    private function user(string $role, string $city, DateTimeImmutable $date, bool $verified = true, bool $active = true): array
    {
        do {
            $name = $this->pick(OperationsCatalog::FIRST_NAMES) . ' ' . $this->pick(OperationsCatalog::FAMILY_NAMES);
            $email = strtolower(str_replace(' ', '.', $name)) . '@operasi.petcare.test';
        } while (isset($this->names[$email]) || $this->db->table('users')->where('email', $email)->countAllResults());
        $this->names[$email] = true;
        $data = [
            'name' => ($role === 'doctor' ? 'drh. ' : '') . $name,
            'email' => $email,
            'phone' => '000-555-' . $this->number(1000, 9999),
            'password_hash' => $this->password,
            'role' => $role,
            'status' => $active ? 'active' : 'inactive',
            'address' => $this->address($city),
            'preferences' => $this->store->json(['in_app' => true, 'push' => false, 'reminders' => $this->number(1, 12) !== 1]),
            'created_at' => $this->stamp($date),
            'verified_at' => $verified ? $this->stamp($date->modify('+12 minutes')) : null,
        ];
        return ['id' => $this->add('users', $data)] + $data;
    }

    private function households(): array
    {
        $households = [];
        foreach (array_keys(OperationsCatalog::AREAS) as $city) {
            $householdCount = $this->number(24, 29);
            for ($i = 0; $i < $householdCount; $i++) {
                $date = $this->today->modify('-' . $this->number(435, 590) . ' days')->setTime($this->number(8, 20), $this->number(0, 59));
                $user = $this->user('customer', $city, $date, $i !== 2, $i !== 1);
                $pets = [];
                $petNames = [];
                $petCount = $this->pick([1, 1, 1, 1, 1, 2, 2, 2, 3]);
                for ($n = 0; $n < $petCount; $n++) {
                    $species = $this->pick(['Kucing','Kucing','Kucing','Kucing','Kucing','Kucing','Anjing','Anjing','Anjing','Kelinci','Kelinci','Burung','Lainnya']);
                    [$breed, $min, $max] = $this->pick(OperationsCatalog::PETS[$species]);
                    do {
                        $name = $this->pick(OperationsCatalog::PET_NAMES);
                    } while (isset($petNames[$name]));
                    $petNames[$name] = true;
                    $image = match ($species) {
                        'Kucing' => '/assets/cat' . $this->number(1, 3) . '.jpg',
                        'Anjing' => '/assets/dog.jpg',
                        'Kelinci' => '/assets/rabbit.jpg',
                        default => null,
                    };
                    $data = [
                        'owner_id' => $user['id'], 'name' => $name, 'species' => $species, 'breed' => $breed,
                        'birth_date' => $this->today->modify('-' . $this->number(690, 3200) . ' days')->format('Y-m-d'),
                        'sex' => $this->pick(['female', 'male']), 'weight' => $this->number((int) round($min * 100), (int) round($max * 100)) / 100,
                        'image' => $image,
                        'allergies' => $this->pick(['', '', '', '', 'Pernah gatal setelah berganti pakan. Pemicu masih dipantau.']),
                        'conditions' => $this->pick(['', '', '', 'Riwayat stres saat pindah tempat.', 'Berat badan dipantau berkala.']),
                        'medications' => '',
                        'notes' => $this->pick(['Lebih tenang bila pemilik tetap di dekatnya saat pemeriksaan.', 'Tolong beri waktu untuk beradaptasi sebelum dipegang.', 'Catatan makan dan berat badan dibawa saat kontrol.', 'Paling tenang jika ditangani di atas alas dari rumah.', '']),
                        'archived' => $i === 1 ? 1 : 0, 'created_at' => $this->stamp($date->modify('+1 day')),
                    ];
                    $pets[] = ['id' => $this->add('pets', $data)] + $data;
                }
                $households[$city][] = ['user' => $user, 'pets' => $pets];
            }
        }
        return $households;
    }

    private function providers(): array
    {
        $all = [];
        foreach (OperationsCatalog::PROVIDERS as $index => [$name, $type, $city, $status, $description, $facilities]) {
            $created = $this->today->modify($status === 'verified' ? '-420 days' : '-16 days')->setTime(9, 20);
            $manager = $this->user('provider', $city, $created->modify('-4 days'));
            $data = [
                'name' => $name, 'type' => $type, 'city' => $city, 'status' => $status, 'description' => $description,
                'address' => $this->address($city), 'phone' => $manager['phone'],
                'image' => '/assets/' . ($type === 'hotel' ? 'hotel' : 'clinic') . '.jpg',
                'facilities' => $this->store->json($facilities),
                'hours' => $type === 'hotel' ? 'Setiap hari, check-in 14.00–19.00 dan check-out 08.00–12.00'
                    : 'Senin–Sabtu 09.00–18.30, Minggu dengan janji',
                'policy' => $type === 'clinic'
                    ? 'Datang 10 menit lebih awal dengan buku kesehatan. Perubahan atau pembatalan mandiri tersedia sampai 24 jam sebelum jadwal.'
                    : 'Satu hewan per kamar. Titipkan pakan dalam kemasan berlabel. Pembatalan mandiri tersedia hingga 24 jam sebelum jadwal. Biaya tambahan dikonfirmasi kepada pemilik.',
                'auto_confirm' => (int) !in_array($index, [1, 5, 7], true),
                'timezone' => $city === 'Denpasar' ? 'Asia/Makassar' : 'Asia/Jakarta',
                'created_at' => $this->stamp($created),
            ];
            $id = $this->add('providers', $data);
            $this->member($id, $manager['id'], 'manager');
            $staff = $this->user('staff', $city, $created->modify('+1 day'));
            $this->member($id, $staff['id'], 'staff');
            $provider = $data + ['id' => $id, 'manager' => $manager['id'], 'staff' => $staff['id'], 'new' => true];
            $this->audit('provider.saved', 'providers', $id, $manager['id'], $created, ['status' => 'pending', 'name' => $name]);
            if ($status !== 'pending') {
                $this->audit('provider.verified', 'providers', $id, $this->admin, $created->modify('+6 days'),
                    ['status' => $status, 'reason' => $status === 'rejected' ? 'Denah ruang isolasi dan keterangan penanggung jawab perlu dilengkapi.' : 'Dokumen pengelola dan alamat operasional telah diperiksa.'],
                    ['status' => 'pending']);
            }
            $this->document($manager['id'], null, $id, 'Ringkasan-operasional.pdf', 'Ringkasan Operasional', [
                $name, $data['address'], 'Penanggung jawab: ' . $manager['name'], '', 'Serah terima layanan dilakukan di meja penerimaan.',
                'Setiap perubahan jadwal dicatat oleh penanggung jawab shift.', '', 'Dokumen simulasi internal PetCare.',
            ], $created->modify('+2 days'));
            if ($type !== 'hotel') {
                foreach (OperationsCatalog::SERVICES as $key => [$service, $info, $duration, $price, $requirements]) {
                    $this->add('services', [
                        'provider_id' => $id, 'name' => $service, 'description' => $info, 'duration' => $duration,
                        'price' => $price + $this->pick([-5000, 0, 10000, 15000, 25000, 40000]), 'requirements' => $requirements,
                        'active' => (int) !($key === 5 && $index % 4 === 0),
                    ]);
                }
                foreach ([0, 1, 2] as $shift) {
                    $doctor = $this->user('doctor', $city, $created->modify('+2 days'));
                    $this->member($id, $doctor['id'], 'doctor');
                    $doctorId = $this->add('doctors', [
                        'provider_id' => $id, 'user_id' => $doctor['id'], 'name' => $doctor['name'], 'image' => '/assets/doctor.jpg',
                        'specialization' => ['Kesehatan preventif hewan kecil', 'Kulit dan kesehatan gigi', 'Penyakit dalam dan nutrisi'][$shift],
                        'bio' => [
                            'Berfokus pada pemeriksaan preventif kucing dan anjing serta peninjauan jadwal vaksin.',
                            'Menangani konsultasi keluhan kulit dan mulut dengan waktu pemeriksaan yang disesuaikan dengan kondisi hewan.',
                            'Mendampingi pemilik dalam kontrol lanjutan, terutama pemantauan berat badan dan keluhan berulang.',
                        ][$shift], 'active' => 1,
                    ]);
                    foreach ([[1, 2, 3, 4, 5, 6], [0, 2, 3, 4, 5, 6], [1, 3, 4, 5, 6]][$shift] as $weekday) {
                        $this->add('schedules', [
                            'provider_id' => $id, 'doctor_id' => $doctorId, 'weekday' => $weekday,
                            'start_time' => ['09:00', '12:00', '14:00'][$shift], 'end_time' => ['14:00', '18:30', '18:00'][$shift],
                            'slot_duration' => [30, 30, 45][$shift], 'capacity' => 1,
                        ]);
                    }
                    foreach ([-$this->number(16, 80), $this->number(4, 26)] as $offset) {
                        $this->add('schedule_exceptions', [
                            'provider_id' => $id, 'doctor_id' => $doctorId, 'date' => $this->today->modify("$offset days")->format('Y-m-d'),
                            'reason' => $this->pick(['Pertemuan ilmiah dokter hewan', 'Pemeliharaan ruang periksa', 'Cuti yang sudah dijadwalkan', 'Pelatihan penanganan hewan']),
                        ]);
                    }
                }
            }
            if ($type !== 'clinic') {
                foreach (OperationsCatalog::ROOMS as [$room, $species, $size, $capacity, $price, $features]) {
                    $this->add('kennels', [
                        'provider_id' => $id, 'name' => $room, 'species' => $species, 'size' => $size,
                        'capacity' => $capacity + $this->number(-1, 4), 'blocked_units' => $this->number(0, 1),
                        'price' => $price + $this->pick([-10000, 0, 15000, 25000, 35000]),
                        'facilities' => $this->store->json($features), 'minimum_age_months' => 5, 'requires_vaccine' => 0,
                    ]);
                }
                if ($index % 2 === 1) {
                    $this->add('kennels', [
                        'provider_id' => $id, 'name' => 'Suite Kucing dengan Rak Tinggi', 'species' => 'Kucing', 'size' => '150 × 110 cm',
                        'capacity' => 3, 'blocked_units' => 1, 'price' => 230000, 'facilities' => $this->store->json(['Rak tinggi', 'AC', 'CCTV']),
                        'minimum_age_months' => 8, 'requires_vaccine' => 1,
                    ]);
                }
                foreach (OperationsCatalog::ADDONS as [$addon, $price, $info]) {
                    $this->add('addons', ['provider_id' => $id, 'name' => $addon, 'price' => $price, 'description' => $info, 'active' => 1]);
                }
            }
            $all[] = $this->prepare($provider);
        }
        return $all;
    }

    private function member(int $provider, int $user, string $role): void
    {
        $this->add('provider_members', ['provider_id' => $provider, 'user_id' => $user, 'role' => $role]);
    }

    private function prepare(array $provider): array
    {
        $id = $provider['id'];
        foreach (['services' => 'services', 'rooms' => 'kennels', 'addons' => 'addons', 'doctors' => 'doctors', 'schedules' => 'schedules'] as $key => $table) {
            $provider[$key] = $this->db->table($table)->where(['provider_id' => $id, 'active' => 1])->orderBy('id')->get()->getResultArray();
        }
        $provider['doctors'] = array_column(array_filter($provider['doctors'], fn ($doctor) => $doctor['user_id']), null, 'id');
        $provider['closures'] = [];
        foreach ($this->db->table('schedule_exceptions')->where('provider_id', $id)->get()->getResultArray() as $row) {
            $provider['closures'][$row['doctor_id']][$row['date']] = true;
        }
        return $provider;
    }

    private function enrichExistingProviders(array $providers, array $households): void
    {
        $demo = $this->db->table('users')->where(['email' => 'customer@petcare.test', 'status' => 'active'])->get()->getRowArray();
        $demoPets = $demo ? $this->db->table('pets')->where(['owner_id' => $demo['id'], 'archived' => 0])->get()->getResultArray() : [];
        foreach ($providers as $row) {
            $members = $this->db->table('provider_members')->where('provider_id', $row['id'])->get()->getResultArray();
            $manager = array_column($members, 'user_id', 'role')['manager'] ?? null;
            if (!$manager) {
                continue;
            }
            $provider = $this->prepare($row + ['manager' => $manager, 'staff' => array_column($members, 'user_id', 'role')['staff'] ?? $manager, 'new' => false]);
            $city = $row['city'] ?? '';
            $city = str_starts_with($city, 'Tangerang') ? 'Tangerang Selatan' : $city;
            $locals = $households[$city] ?? $households['Jakarta Selatan'];
            $this->document($manager, null, (int) $row['id'], 'Panduan-serah-terima.pdf', 'Panduan Serah Terima Hewan', [
                $row['name'], $row['address'] ?? '', '', 'Cocokkan nama hewan dan pemilik saat kedatangan.',
                'Periksa kontak yang dapat dihubungi, catatan kesehatan, dan barang bawaan.', 'Catat waktu serah terima pada reservasi.',
                '', 'Dokumen simulasi internal PetCare.',
            ], $this->now);
            $startAt = (new DateTimeImmutable($row['created_at'], $this->utc))->setTimezone($this->today->getTimezone())->setTime(0, 0);
            $age = (int) $startAt->diff($this->today)->format('%r%a');
            for ($i = 0; $i < 18; $i++) {
                $offset = $i < 9 && $age >= 4 ? -$this->number(2, min(30, $age - 2)) : $this->number(1, 23);
                $this->placeBooking($provider, $locals, $offset);
            }
            if ($provider['rooms'] && $age >= 3) {
                $this->placeBooking($provider, $locals, -1, 'checked_in');
            }
            if ($demoPets && in_array($row['name'], ['Pawfect Veterinary Clinic', 'The Cat House Hotel', 'Klinik Hewan Sahabat'], true)) {
                $demoHousehold = [['user' => $demo, 'pets' => $demoPets]];
                if ($age >= 4) {
                    $this->placeBooking($provider, $demoHousehold, -2);
                }
                foreach ([2, 8, 17] as $offset) {
                    $this->placeBooking($provider, $demoHousehold, $offset, 'confirmed');
                }
                $this->placeBooking($provider, $demoHousehold, 4, $row['auto_confirm'] ? 'awaiting_payment' : 'pending_confirmation');
            }
        }
        if ($demoPets) {
            $pet = $demoPets[0];
            $this->document((int) $demo['id'], (int) $pet['id'], null, 'Catatan-kesehatan-' . $pet['name'] . '.pdf', 'Catatan dari Pemilik', [
                'Nama hewan: ' . $pet['name'], 'Spesies: ' . $pet['species'], '', 'Bawa catatan ini saat kontrol kesehatan.',
                'Pemilik menyiapkan riwayat pakan, perubahan perilaku, dan jadwal kunjungan.', '', 'Dokumen simulasi internal PetCare.',
            ], $this->now);
            $this->ticket($demo, 0, 1);
            $this->ticket($demo, 1, 2);
        }
    }

    private function placeBooking(array $provider, array $households, int $offset, ?string $state = null): void
    {
        $day = $this->today->setTimezone(new DateTimeZone($provider['timezone']))->setTime(0, 0)->modify("$offset days");
        $kind = match (true) {
            $state === 'checked_in' => 'hotel',
            $state === 'in_progress' => 'clinic',
            $provider['type'] === 'both' => $this->pick(['clinic', 'clinic', 'clinic', 'hotel', 'hotel']),
            default => $provider['type'],
        };
        $target = $state ?? $this->bookingState($provider, $kind, $offset);
        $eligible = array_values(array_filter($households, fn ($h) => $h['user']['status'] === 'active' && $h['user']['verified_at']));
        foreach ($this->random->shuffleArray($eligible) as $household) {
            foreach ($this->random->shuffleArray($household['pets']) as $pet) {
                if ($pet['archived'] || $pet['birth_date'] >= $day->format('Y-m-d')) {
                    continue;
                }
                $option = $kind === 'clinic'
                    ? $this->clinicOption($provider, $pet, $day, $target)
                    : $this->hotelOption($provider, $pet, $day, $offset, $target);
                if (!$option) {
                    continue;
                }
                [$resource, $start, $end, $details, $snapshot] = $option;
                $owner = $household['user'];
                $earliest = max($owner['verified_at'], $pet['created_at'], $provider['created_at']);
                $submitted = $start->modify('-' . $this->pick([1, 2, 2, 3, 4, 6, 9, 12, 18]) . ' days')
                    ->setTime($this->number(8, 20), $this->number(0, 59));
                if ($submitted > $this->now->modify('-90 minutes')) {
                    $submitted = $this->now->modify('-' . $this->number(90, 3200) . ' minutes');
                }
                $submitted = max($submitted, (new DateTimeImmutable($earliest, $this->utc))->modify('+15 minutes'));
                if (in_array($target, ['draft', 'awaiting_payment', 'pending_confirmation'], true)) {
                    $submitted = $this->now->modify('-4 minutes');
                }
                if ($submitted->modify('+90 minutes') > $start) {
                    continue;
                }
                $total = $snapshot['unit_price'] * $snapshot['quantity'] + array_sum(array_column($snapshot['addons'], 'price'));
                $code = 'PC-' . $submitted->format('ymd') . '-' . strtoupper(bin2hex($this->random->getBytes(5)));
                $snapshot += [
                    'policy' => $provider['policy'], 'auto_confirm' => (bool) $provider['auto_confirm'],
                    'timezone' => $provider['timezone'], 'cancellation_hours' => 24, 'refund_percent' => 100,
                ];
                $hold = in_array($target, ['draft', 'awaiting_payment', 'pending_confirmation'], true)
                    ? $submitted->modify('+' . max(5, (int) $this->store->config('hold_minutes', 15)) . ' minutes') : null;
                $b = $details + [
                    'code' => $code, 'kind' => $kind, 'customer_id' => $owner['id'], 'pet_id' => $pet['id'],
                    'provider_id' => $provider['id'], 'start_at' => $this->stamp($start), 'end_at' => $this->stamp($end),
                    'status' => $target, 'total' => $total, 'snapshot' => $this->store->json($snapshot),
                    'notes' => $this->bookingNote($pet, $kind), 'hold_until' => $hold ? $this->stamp($hold) : null,
                    'emergency_contact' => $kind === 'hotel' ? $owner['name'] . ' · ' . $owner['phone'] : null,
                    'idempotency_key' => self::BATCH . '-' . $code, 'created_at' => $this->stamp($submitted),
                ];
                $id = $this->add('bookings', $b);
                if (!in_array($target, ['cancelled', 'no_show', 'expired', 'rejected'], true)) {
                    $interval = [$start->getTimestamp(), $end->getTimestamp()];
                    $this->reserved[$kind][$resource][] = $interval;
                    $this->petReservations[$pet['id']][] = $interval;
                }
                $b += ['id' => $id];
                $this->bookingHistory($provider, $pet, $b, $snapshot, $submitted, $start, $end);
                return;
            }
        }
    }

    private function bookingState(array $provider, string $kind, int $offset): string
    {
        $roll = $this->number(1, 100);
        if ($offset >= 0) {
            return 'confirmed';
        }
        return match (true) {
            $roll <= 6 => 'cancelled',
            $roll <= 11 => 'expired',
            $roll <= 14 && !$provider['auto_confirm'] => 'rejected',
            $roll <= 18 => 'no_show',
            $kind === 'clinic' => 'completed',
            default => 'checked_out',
        };
    }

    private function clinicOption(array $p, array $pet, DateTimeImmutable $day, string $status): ?array
    {
        $weekday = (int) $day->format('w');
        $date = $day->format('Y-m-d');
        foreach ($this->random->shuffleArray($p['services']) as $service) {
            $name = strtolower($service['name']);
            if (!in_array($pet['species'], ['Kucing', 'Anjing'], true) && str_contains($name, 'vaksin')) {
                continue;
            }
            if ($pet['species'] === 'Burung' && (str_contains($name, 'gigi') || str_contains($name, 'dental'))) {
                continue;
            }
            foreach ($this->random->shuffleArray($p['schedules']) as $schedule) {
                $doctor = $p['doctors'][$schedule['doctor_id']] ?? null;
                if (!$doctor || (int) $schedule['weekday'] !== $weekday || isset($p['closures'][$doctor['id']][$date])) {
                    continue;
                }
                $open = new DateTimeImmutable($date . ' ' . $schedule['start_time'], $day->getTimezone());
                $close = new DateTimeImmutable($date . ' ' . $schedule['end_time'], $day->getTimezone());
                $duration = (int) $service['duration'];
                $step = (int) $schedule['slot_duration'];
                if ($step < 1 || $duration < 1) {
                    continue;
                }
                $slots = [];
                for ($start = $open; $start->modify("+$duration minutes") <= $close; $start = $start->modify("+$step minutes")) {
                    $slots[] = $start;
                }
                foreach ($this->random->shuffleArray($slots) as $start) {
                    $end = $start->modify("+$duration minutes");
                    if ($status === 'in_progress' && !($start <= $this->now && $end > $this->now)) {
                        continue;
                    }
                    if (in_array($status, ['draft', 'confirmed', 'awaiting_payment', 'pending_confirmation'], true) && $start <= $this->now) {
                        continue;
                    }
                    if ($this->space('clinic', (int) $doctor['id'], (int) $schedule['capacity'], $pet, $start, $end)) {
                        return [(int) $doctor['id'], $start, $end,
                            ['service_id' => $service['id'], 'doctor_id' => $doctor['id']],
                            ['name' => $service['name'], 'unit_price' => (int) $service['price'], 'quantity' => 1, 'doctor' => $doctor['name'], 'addons' => []]];
                    }
                }
            }
        }
        return null;
    }

    private function hotelOption(array $p, array $pet, DateTimeImmutable $start, int $offset, string $status): ?array
    {
        if ($status === 'confirmed' && $start < $this->now) {
            return null;
        }
        $nights = $status === 'checked_in' ? $this->number(3, 5) : $this->pick([1, 1, 2, 2, 3, 3, 4, 5, 7, 9]);
        if ($status === 'checked_out') {
            $nights = min($nights, -$offset - 1);
        }
        if ($nights < 1) {
            return null;
        }
        $end = $start->modify("+$nights days");
        foreach ($this->random->shuffleArray($p['rooms']) as $room) {
            $capacity = (int) $room['capacity'] - (int) $room['blocked_units'];
            if (!in_array($room['species'], ['Semua', $pet['species']], true)) {
                continue;
            }
            $age = (new DateTimeImmutable($pet['birth_date'], $start->getTimezone()))->diff($start);
            if ($age->y * 12 + $age->m < (int) $room['minimum_age_months']) {
                continue;
            }
            if ($room['requires_vaccine'] && !$this->db->table('vaccinations')->where('pet_id', $pet['id'])
                ->where('administered_at <=', $start->format('Y-m-d'))->where('next_due_at >=', $end->format('Y-m-d'))->countAllResults()) {
                continue;
            }
            if (!$this->space('hotel', (int) $room['id'], $capacity, $pet, $start, $end)) {
                continue;
            }
            $addons = [];
            if ($this->number(1, 100) <= 52 && $p['addons']) {
                foreach (array_slice($this->random->shuffleArray($p['addons']), 0, $this->pick([1, 1, 1, 2])) as $addon) {
                    if ($pet['species'] === 'Kelinci' && str_contains(strtolower($addon['name']), 'grooming')) {
                        continue;
                    }
                    $addons[] = ['id' => $addon['id'], 'name' => $addon['name'], 'price' => (int) $addon['price']];
                }
            }
            return [(int) $room['id'], $start, $end, ['kennel_id' => $room['id']],
                ['name' => $room['name'], 'unit_price' => (int) $room['price'], 'quantity' => $nights,
                    'check_in_time' => '14:00', 'check_out_time' => '12:00', 'addons' => $addons]];
        }
        return null;
    }

    private function intervals(string $field, int $id): array
    {
        $rows = $this->db->table('bookings')->select('start_at,end_at')->where($field, $id)
            ->whereIn('status', [...self::ACTIVE, 'completed', 'checked_out'])
            ->groupStart()->where('hold_until', null)->orWhere('hold_until >', $this->stamp($this->now))->groupEnd()
            ->get()->getResultArray();
        return array_map(fn ($row) => [strtotime($row['start_at'] . ' UTC'), strtotime($row['end_at'] . ' UTC')], $rows);
    }

    private function space(string $kind, int $id, int $capacity, array $pet, DateTimeImmutable $start, DateTimeImmutable $end): bool
    {
        $periods = $this->reserved[$kind][$id] ??= $this->intervals($kind === 'clinic' ? 'doctor_id' : 'kennel_id', $id);
        $petPeriods = $this->petReservations[$pet['id']] ??= $this->intervals('pet_id', (int) $pet['id']);
        foreach ($petPeriods as [$a, $b]) {
            if ($start->getTimestamp() < $b && $end->getTimestamp() > $a) {
                return false;
            }
        }
        for ($day = $start; $day < $end; $day = $next) {
            $next = $kind === 'hotel' ? $day->modify('+1 day') : $end;
            $used = 0;
            foreach ($periods as [$a, $b]) {
                if ($day->getTimestamp() < $b && $next->getTimestamp() > $a) {
                    $used++;
                }
            }
            if ($used >= $capacity) {
                return false;
            }
        }
        return true;
    }

    private function bookingNote(array $pet, string $kind): string
    {
        $name = $pet['name'];
        return $kind === 'clinic' ? $this->pick([
            '', 'Saya bawa catatan dari kunjungan sebelumnya.', "Kalau bisa periksa $name setelah dia tenang di ruang tunggu.",
            'Saya akan bawa foto label makanan yang sekarang dipakai.', 'Mohon kabari kalau jadwal pemeriksaan mundur lebih dari 15 menit.',
            'Saya akan tiba sedikit lebih awal untuk menenangkan hewan di carrier.', 'Saya ingin menanyakan jadwal kontrol berikutnya saat konsultasi.',
        ]) : $this->pick([
            'Mohon pakai mangkuk dan alas dari tas bawaan.', "Porsi makan $name sudah dipisah per hari dan diberi label.",
            'Kalau belum mau makan saat tiba, boleh dicoba lagi setelah ruangan tenang.', 'Penjemputan sekitar pukul 10.30. Saya akan kabari kalau ada perubahan.',
            'Tolong jangan campur dengan hewan lain saat sesi bermain pertama.', 'Saya titip dua wadah pakan dan satu alas tidur di meja depan.',
            'Hubungi saya lewat pesan jika tidak terangkat. Saya berada di luar kota sampai hari penjemputan.',
        ]);
    }

    private function bookingHistory(array $p, array $pet, array $b, array $snapshot, DateTimeImmutable $created, DateTimeImmutable $start, DateTimeImmutable $end): void
    {
        $status = $b['status'];
        $owner = (int) $b['customer_id'];
        $id = $b['id'];
        $code = $b['code'];
        $staff = (int) $p['staff'];
        $manager = (int) $p['manager'];
        $doctor = $b['kind'] === 'clinic' ? (int) $p['doctors'][$b['doctor_id']]['user_id'] : null;
        $success = in_array($status, ['confirmed', 'completed', 'in_progress', 'checked_in', 'checked_out', 'no_show'], true);
        $paid = $success || ($status === 'cancelled' && $this->number(1, 5) !== 1);
        $approvedAt = $created->modify($p['auto_confirm'] ? '+1 minute' : '+3 minutes');
        $paidAt = $approvedAt->modify('+' . $this->pick([2, 3, 4, 5, 6, 8, 10]) . ' minutes');
        $cancelAt = max($paidAt->modify('+9 minutes'), $start->modify('-' . $this->pick([7, 29, 51, 66]) . ' hours'));
        $refund = $paid && $status === 'cancelled'
            ? ($start->getTimestamp() - $cancelAt->getTimestamp() >= 86400 ? $b['total'] : (int) ($b['total'] * 0.75))
            : 0;
        $method = $paid ? $this->pick(['simulation', 'manual', 'manual', 'manual']) : 'manual';
        $paymentState = match (true) {
            $refund === $b['total'] => 'refunded',
            $refund > 0 => 'partially_refunded',
            $paid => 'paid',
            $status === 'expired' => 'expired',
            $status === 'awaiting_payment' => $this->pick(['unpaid', 'pending', 'failed']),
            default => 'unpaid',
        };
        if (in_array($paymentState, ['pending', 'failed', 'expired'], true)) {
            $method = 'gateway';
        }
        $reference = 'PAY-' . strtoupper(bin2hex($this->random->getBytes(8)));
        $payment = $this->add('payments', [
            'booking_id' => $id, 'amount' => $b['total'], 'refunded_amount' => $refund, 'currency' => 'IDR',
            'method' => $method, 'status' => $paymentState, 'reference' => $reference, 'created_at' => $this->stamp($created),
            'paid_at' => $paid ? $this->stamp($paidAt) : null,
        ]);
        $this->audit('booking.held', 'bookings', $id, $owner, $created, ['status' => 'draft', 'code' => $code, 'total' => $b['total']]);
        $previous = 'draft';
        $last = $created;
        if (!$p['auto_confirm'] && $status !== 'draft') {
            $this->transition($id, $owner, $last = $created->modify('+1 minute'), $previous, 'pending_confirmation');
        }
        if (!in_array($status, ['draft', 'rejected', 'pending_confirmation'], true) && !($status === 'expired' && !$p['auto_confirm'])
            && !($status === 'cancelled' && !$paid && !$p['auto_confirm'])) {
            $this->transition($id, $p['auto_confirm'] ? $owner : $manager, $last = $approvedAt, $previous, 'awaiting_payment');
        }
        if ($paid || in_array($paymentState, ['pending', 'failed', 'expired'], true)) {
            $eventTime = $paid ? $paidAt : ($status === 'expired' ? $created->modify('+15 minutes') : $created->modify('+90 seconds'));
            $this->add('payment_events', [
                'event_id' => strtoupper($method) . '-' . bin2hex($this->random->getBytes(12)), 'payment_id' => $payment,
                'payload' => $this->store->json([
                    'payment_id' => $payment, 'amount' => $b['total'], 'status' => $paid ? 'paid' : $paymentState, 'reference' => $reference,
                ] + ($method === 'manual' ? ['receipt' => 'Bukti transfer ' . substr($reference, -8)] : [])),
                'created_at' => $this->stamp($eventTime),
            ]);
            $this->audit('payment.' . ($paid ? 'paid' : $paymentState), 'payments', $payment, $paid ? ($method === 'manual' ? $staff : $owner) : null,
                $eventTime, ['amount' => $b['total'], 'method' => $method]);
        }
        if ($paid) {
            $this->transition($id, $method === 'manual' ? $staff : $owner, $last = $paidAt, $previous, 'confirmed');
            $this->notification($owner, 'Pembayaran sudah tercatat', "$code · " . $p['name'] . ' telah mengonfirmasi jadwal layanan.', "/bookings/$id", $paidAt);
        }
        if (in_array($status, ['checked_in', 'checked_out', 'in_progress', 'completed'], true)) {
            $arrival = $b['kind'] === 'hotel' ? $start->setTime(14, $this->number(0, 25)) : $start->modify('-8 minutes');
            $this->transition($id, $staff, $last = $arrival, $previous, 'checked_in');
            if ($b['kind'] === 'clinic') {
                $this->transition($id, $doctor, $last = $start, $previous, 'in_progress');
                if ($status === 'completed') {
                    $this->medical($p, $pet, $b, $snapshot, $doctor, $start, $end);
                    $this->transition($id, $doctor, $last = $end, $previous, 'completed');
                }
            } else {
                $checkout = $end->setTime(10, $this->number(0, 57));
                $last = $this->boarding($p, $pet, $b, $arrival, $checkout);
                if ($status === 'checked_out') {
                    $this->transition($id, $staff, $last = $checkout, $previous, 'checked_out');
                }
            }
        }
        if ($status === 'cancelled') {
            $reason = $this->pick(['Pemilik meminta pembatalan karena jadwal perjalanan berubah.', 'Pemilik telah menjadwalkan ulang kunjungan di hari lain.',
                'Jadwal kerja pemilik berubah dan tidak ada yang bisa mengantar.', 'Penjemputan dari perjalanan dimajukan. Penitipan tidak lagi diperlukan.']);
            $this->transition($id, $manager, $last = $cancelAt, $previous, $status, $reason);
            if ($refund) {
                $refundAt = $cancelAt->modify('+45 minutes');
                $this->add('refunds', [
                    'payment_id' => $payment, 'actor_id' => $manager, 'amount' => $refund, 'reason' => $reason,
                    'status' => 'processed', 'created_at' => $this->stamp($refundAt),
                ]);
                $this->audit('payment.refunded', 'payments', $payment, $manager, $refundAt, ['amount' => $refund, 'reason' => $reason]);
                $this->notification($owner, 'Pengembalian dana diproses', "$code · pengembalian dana dicatat oleh " . $p['name'] . '.', "/bookings/$id", $refundAt);
            }
        } elseif (in_array($status, ['expired', 'rejected', 'no_show'], true)) {
            [$actor, $last, $reason] = match ($status) {
                'expired' => [null, $created->modify('+15 minutes'), 'Batas pembayaran terlewati.'],
                'rejected' => [$manager, $created->modify('+9 minutes'), 'Penyedia menawarkan jadwal lain setelah mengonfirmasi instruksi perawatan.'],
                default => [$staff, $start->modify($b['kind'] === 'hotel' ? '+18 hours' : '+45 minutes'), 'Pemilik belum tiba setelah waktu toleransi.'],
            };
            $this->transition($id, $actor, $last, $previous, $status, $reason);
        }
        if ($status === 'pending_confirmation' || ($status === 'awaiting_payment' && $this->number(1, 3) === 1)) {
            $this->notification($manager, 'Pemesanan perlu ditinjau', "$code · " . $pet['name'] . ' · ' . $snapshot['name'], "/bookings/$id", $last);
        }
        if ($status === 'awaiting_payment') {
            $this->notification($owner, 'Pembayaran menunggu konfirmasi', "$code · selesaikan pembayaran sebelum batas waktu di detail pemesanan.", "/bookings/$id", $last);
        }
        if ($p['new'] && in_array($status, ['completed', 'checked_out'], true) && $this->number(1, 100) <= 46) {
            $this->review($p, $pet, $b, $last);
        }
        $this->store->change('bookings', $id, ['updated_at' => $this->stamp($last)]);
    }

    private function transition(int $id, ?int $actor, DateTimeImmutable $date, string &$previous, string $status, ?string $reason = null): void
    {
        $this->audit("booking.$status", 'bookings', $id, $actor, $date, ['status' => $status, 'reason' => $reason], ['status' => $previous]);
        $previous = $status;
    }

    private function medical(array $p, array $pet, array $b, array $snapshot, int $doctor, DateTimeImmutable $start, DateTimeImmutable $end): void
    {
        $name = $pet['name'];
        $service = strtolower($snapshot['name']);
        $category = match (true) {
            str_contains($service, 'vaksin') => 'vaccine',
            str_contains($service, 'kulit') => 'skin',
            str_contains($service, 'gigi') || str_contains($service, 'dental') => 'dental',
            str_contains($service, 'pencernaan') => 'digestion',
            str_contains($service, 'nutrisi') => 'nutrition',
            default => 'routine',
        };
        [$complaint, $findings, $diagnosis, $treatment, $instructions, $followUp] = match ($category) {
            'vaccine' => ["Datang untuk booster berkala $name.", 'Aktif, nafsu makan terjaga, pemeriksaan umum dalam batas wajar.',
                'Layak menerima booster setelah pemeriksaan.', 'Pemeriksaan awal, peninjauan riwayat, dan pemberian booster terjadwal.',
                'Catat bila muncul perubahan perilaku setelah kunjungan dan hubungi klinik bila ada keluhan.', null],
            'skin' => $this->pick([
                ["$name lebih sering menggaruk sekitar leher.", 'Kulit sekitar kalung kemerahan ringan, tanpa luka terbuka.', 'Iritasi kulit lokal ringan.',
                    'Pemeriksaan permukaan kulit dan peninjauan riwayat pemakaian kalung.', 'Pantau luas kemerahan dan bawa foto pembanding pada kontrol.', 14],
                ['Pemilik melaporkan bulu rontok setempat.', 'Bulu menipis di satu area. Pola makan dan aktivitas tidak berubah.', 'Kerontokan bulu lokal dalam pemantauan.',
                    'Dokumentasi area, pemeriksaan kulit, dan peninjauan produk perawatan.', 'Foto area yang sama setiap beberapa hari. Kembali jika meluas.', 21],
            ]),
            'dental' => $this->pick([
                ['Napas berbau saat makan.', 'Tampak plak di beberapa permukaan gigi, tanpa perdarahan aktif.', 'Penumpukan plak ringan.',
                    'Evaluasi mulut dan diskusi pilihan perawatan dengan pemilik.', 'Pantau kebiasaan mengunyah dan jadwalkan kontrol.', 30],
                ['Pemilik ingin memeriksa mulut karena hewan memilih pakan lunak.', 'Pemeriksaan mulut dapat dilakukan bertahap; tidak tampak luka terbuka.', 'Keluhan mengunyah, perlu observasi.',
                    'Pemeriksaan fisik dan pencatatan perubahan pola makan.', 'Buat catatan makanan yang dapat dihabiskan sampai kunjungan berikutnya.', 14],
            ]),
            'digestion' => ['Kontrol setelah perubahan pola makan.', 'Hidrasi baik. Pemilik menyampaikan frekuensi makan mulai kembali seperti biasa.',
                'Keluhan pencernaan membaik berdasarkan riwayat dan pemeriksaan.', 'Meninjau catatan makan dan toleransi pakan.',
                'Lanjutkan pencatatan jadwal makan dan perubahan feses. Hubungi klinik jika keluhan muncul kembali.', 14],
            'nutrition' => ["Ingin memastikan porsi harian $name sesuai dengan tingkat aktivitas.",
                'Berat saat pemeriksaan ' . $pet['weight'] . ' kg. Jenis pakan, camilan, dan aktivitas dibahas bersama pemilik.',
                'Berat badan memerlukan pemantauan berkala.', 'Meninjau label pakan dan menyepakati jadwal pemantauan dengan pemilik.',
                'Gunakan timbangan yang sama untuk pencatatan berat berikutnya.', 35],
            default => $this->pick([
                ['Pemeriksaan berkala tanpa keluhan khusus.', 'Nafsu makan dan aktivitas normal menurut pemilik. Pemeriksaan fisik dalam batas wajar.',
                    'Kondisi umum stabil.', 'Pemeriksaan fisik dan peninjauan catatan kesehatan.', 'Lanjutkan pemantauan aktivitas, makan, dan minum di rumah.', null],
                ["Kontrol adaptasi $name setelah pindah rumah.", 'Lebih tenang setelah diberi waktu beradaptasi di ruang periksa. Pemeriksaan umum stabil.',
                    'Adaptasi lingkungan dalam pemantauan.', 'Evaluasi kondisi umum dan diskusi kebiasaan di rumah baru.',
                    'Catat perubahan frekuensi makan atau perilaku sebelum kontrol berikutnya.', 28],
                ['Pemilik ingin mendiskusikan penurunan aktivitas pada sore hari.', 'Aktif saat periksa. Tidak tampak kelainan mencolok pada pemeriksaan singkat.',
                    'Keluhan aktivitas dalam observasi.', 'Pemeriksaan dasar dan tinjauan aktivitas harian.', 'Bawa catatan aktivitas dan istirahat pada kontrol berikutnya.', 21],
            ]),
        };
        $at = $end->modify('-3 minutes');
        $metadata = ['pet_id' => $pet['id'], 'booking_id' => $b['id'], 'provider_id' => $p['id'], 'author_id' => $doctor, 'created_at' => $this->stamp($at)];
        $record = $this->add('medical_records', $metadata + [
            'complaint' => $complaint, 'findings' => $findings, 'diagnosis' => $diagnosis, 'treatment' => $treatment,
            'instructions' => $instructions, 'follow_up' => $followUp ? $start->modify("+$followUp days")->format('Y-m-d') : null, 'visibility' => 'published',
        ]);
        $this->audit('medical.created', 'medical_records', $record, $doctor, $at, ['booking_id' => $b['id'], 'visibility' => 'published']);
        if ($this->number(1, 100) <= 13) {
            $revisionAt = $end->modify('+12 minutes');
            $this->add('medical_records', ['created_at' => $this->stamp($revisionAt)] + $metadata + [
                'revision_of' => $record, 'complaint' => $complaint, 'findings' => 'Pemilik menyerahkan catatan pakan dan riwayat berat setelah pemeriksaan.',
                'diagnosis' => $diagnosis, 'treatment' => 'Catatan anamnesis dilengkapi setelah konfirmasi dari pemilik.',
                'instructions' => $instructions, 'visibility' => $this->pick(['published', 'internal']),
            ]);
        }
        if ($category === 'vaccine') {
            $vaccine = $pet['species'] === 'Kucing' ? $this->pick(['FVRCP', 'Feline Tricat']) : $this->pick(['Rabies', 'DHPPi']);
            $key = $pet['id'] . '-' . ($pet['species'] === 'Kucing' ? 'FVRCP' : $vaccine);
            $previous = $this->vaccinated[$key] ?? [];
            $tooSoon = array_filter($previous, fn (int $at) => abs($start->getTimestamp() - $at) < 320 * 86400);
            if (!$tooSoon) {
                $this->vaccinated[$key][] = $start->getTimestamp();
                $this->add('vaccinations', $metadata + [
                    'vaccine_name' => $vaccine, 'batch' => $start->format('ym') . '-' . strtoupper(bin2hex($this->random->getBytes(3))),
                    'administered_at' => $start->format('Y-m-d'), 'next_due_at' => $start->modify('+1 year')->format('Y-m-d'),
                ]);
            } else {
                $this->store->change('medical_records', $record, [
                    'diagnosis' => 'Booster belum jatuh tempo berdasarkan pencatatan sebelumnya.',
                    'treatment' => 'Pemeriksaan berkala serta peninjauan kartu vaksin. Jadwal berikutnya dikonfirmasi bersama pemilik.',
                ]);
            }
        }
        $booking = $b['id'];
        $this->notification((int) $b['customer_id'], 'Ringkasan pemeriksaan tersedia', "$name · $complaint", '/pets/' . $pet['id'], $at);
        if ($this->number(1, 100) <= 22) {
            $this->document($doctor, (int) $pet['id'], null, "Ringkasan-pemeriksaan-$booking.pdf", 'Ringkasan Pemeriksaan', [
                $p['name'], $start->format('d/m/Y') . ' | ' . $b['code'], "$name | " . $pet['species'] . ' | ' . $pet['breed'],
                '', 'Keluhan: ' . $complaint, 'Temuan: ' . $findings, 'Catatan: ' . $instructions, '', 'Dokumen simulasi internal PetCare.',
            ], $end);
        }
    }

    private function boarding(array $p, array $pet, array $b, DateTimeImmutable $arrival, DateTimeImmutable $checkout): DateTimeImmutable
    {
        $staff = (int) $p['staff'];
        $name = $pet['name'];
        $id = $b['id'];
        $items = $this->pick(['wadah pakan dan alas tidur', 'tas pakan berlabel dan mainan', 'carrier serta perlengkapan makan']);
        $this->boardingNote($id, $staff, 'checked_in', "$name sudah diterima. Barang bawaan dicatat: $items.", $arrival);
        $last = $arrival;
        $notes = [
            "$name menghabiskan sebagian besar porsi pagi. Wadah minum sudah diisi ulang.",
            "Setelah area lebih tenang, $name keluar untuk melihat sekitar. Porsi sore disiapkan seperti catatan pemilik.",
            "$name beristirahat setelah sesi aktivitas. Alas sudah diganti dan barang dari rumah masih lengkap.",
            "$name merespons saat dipanggil staf giliran sore. Jadwal makan dilanjutkan sesuai pesan pemilik.",
            "Air minum dan perlengkapan $name diperiksa. Tidak ada perubahan dari catatan pagi.",
            "$name lebih santai saat staf datang. Sesi aktivitas berlangsung singkat dengan jeda sesuai responsnya.",
        ];
        foreach ($this->random->shuffleArray($notes) as $index => $note) {
            $at = $arrival->modify("+$index days")->setTime(17, $this->number(0, 50));
            if ($at >= $checkout || $at > $this->now) {
                break;
            }
            $this->boardingNote($id, $staff, 'daily', $note, $last = $at);
            if ($index < 2 || $b['status'] === 'checked_in') {
                $this->notification((int) $b['customer_id'], 'Kabar dari penitipan', $note, "/bookings/$id", $at);
            }
        }
        if ($this->number(1, 100) <= 26 || $b['status'] === 'checked_in') {
            $at = $arrival->modify('+30 minutes');
            [$amount, $reason] = $this->pick([
                [35000, 'Tambahan perlengkapan alas karena persediaan dari rumah tidak mencukupi.'],
                [50000, 'Tambahan satu porsi pakan yang diminta pemilik saat serah terima.'],
                [80000, 'Layanan antar pulang pada jam yang disepakati dengan pemilik.'],
                [45000, 'Penjemputan di luar jam reguler yang disepakati saat serah terima.'],
            ]);
            $status = $b['status'] === 'checked_in' ? $this->pick(['proposed', 'accepted']) : $this->pick(['paid', 'paid', 'accepted', 'rejected']);
            $accepted = in_array($status, ['accepted', 'paid'], true);
            $charge = $this->add('extra_charges', [
                'booking_id' => $id, 'author_id' => $staff, 'amount' => $amount, 'reason' => $reason, 'status' => $status,
                'accepted_at' => $accepted ? $this->stamp($at->modify('+15 minutes')) : null,
                'paid_at' => $status === 'paid' ? $this->stamp($checkout) : null, 'created_at' => $this->stamp($at),
            ]);
            $this->audit('charge.proposed', 'extra_charges', $charge, $staff, $at, ['amount' => $amount, 'reason' => $reason]);
            if ($status !== 'proposed') {
                $this->audit('charge.' . ($accepted ? 'accepted' : 'rejected'), 'extra_charges', $charge, (int) $b['customer_id'], $at->modify('+15 minutes'));
            }
            if ($status === 'paid') {
                $this->audit('charge.paid', 'extra_charges', $charge, $staff, $checkout, ['receipt' => 'Nota penitipan ' . substr($b['code'], -8)]);
            }
            if ($b['status'] === 'checked_in') {
                $this->notification((int) $b['customer_id'], 'Biaya tambahan penitipan', $reason, "/bookings/$id", $at);
            }
        }
        if ($b['status'] === 'checked_out') {
            $this->boardingNote($id, $staff, 'checked_out', "$name sudah dijemput. $items diserahkan kembali bersama ringkasan penitipan.", $checkout);
        }
        return $last;
    }

    private function boardingNote(int $booking, int $staff, string $type, string $text, DateTimeImmutable $date): void
    {
        $this->add('boarding_updates', ['booking_id' => $booking, 'author_id' => $staff, 'type' => $type, 'note' => $text, 'created_at' => $this->stamp($date)]);
    }

    private function notification(int $user, string $title, string $body, string $link, DateTimeImmutable $when): void
    {
        $read = $when < $this->now->modify('-3 days') && $this->number(1, 100) <= 83;
        $id = $this->add('notifications', [
            'user_id' => $user, 'title' => $title, 'body' => $body, 'link' => $link, 'type' => 'activity',
            'created_at' => $this->stamp($when), 'read_at' => $read ? $this->stamp($when->modify('+' . $this->number(9, 800) . ' minutes')) : null,
        ]);
        $this->add('outbox', ['notification_id' => $id, 'status' => 'skipped', 'updated_at' => $this->stamp($when)]);
    }

    private function review(array $p, array $pet, array $b, DateTimeImmutable $done): void
    {
        $name = $pet['name'];
        $rating = $this->pick([3, 4, 4, 4, 5, 5, 5, 5, 5, 5, 5, 5]);
        $comments = $b['kind'] === 'clinic' ? [
            "Dokter sabar menunggu $name tenang sebelum mulai periksa. Saya juga dapat catatan yang bisa dibaca lagi di rumah.",
            'Penjelasan hasil periksa jelas dan saya sempat bertanya. Datang sesuai jadwal, jadi tidak lama menunggu.',
            'Saya suka dokternya menjelaskan satu per satu. Sayang area parkir agak sempit menjelang sore.',
            'Tim resepsionis sigap mengecek jadwal saat saya datang. Saya cukup nyaman membawa hewan ke sini lagi.',
            "Hasil pemeriksaan $name dijelaskan dengan bahasa yang mudah dimengerti. Saya jadi tahu apa yang perlu dipantau sampai kontrol.",
        ] : [
            "Kabar tentang makan dan kondisi $name dikirim tanpa perlu saya tanya. Penjemputannya juga mudah.",
            'Saya membawa pakan dari rumah. Wadah dan sisa pakannya dikembalikan, semua barang lengkap.',
            "Saat jemput, $name sudah siap dengan carrier. Saya terbantu karena staf mencatat jam makan terakhir.",
            'Proses serah terimanya rapi, terutama daftar barang bawaan. Sayang area depan ramai saat jam jemput.',
            'Kamar cukup tenang dan terpisah. Staf menjelaskan apa yang terjadi selama hewan saya menginap.',
        ];
        $comment = $rating === 3 ? $this->pick([
            'Pelayanannya baik. Saya sempat menunggu lebih lama dari waktu yang dikabarkan dan perlu bertanya dua kali.',
            'Informasi dari staf saat datang cukup jelas. Akan membantu kalau perubahan jam juga dikirim lewat notifikasi.',
            'Secara umum berjalan lancar. Saat serah terima saya perlu meminta ringkasan karena informasi awal terlalu singkat.',
        ]) : $this->pick($comments);
        $created = min($this->now, $done->modify('+' . $this->number(3, 34) . ' hours'));
        $this->add('reviews', [
            'booking_id' => $b['id'], 'provider_id' => $p['id'], 'customer_id' => $b['customer_id'], 'rating' => $rating,
            'comment' => $comment, 'status' => 'published', 'created_at' => $this->stamp($created),
            'reply' => $rating === 3 ? 'Terima kasih sudah memberi rincian. Kami sampaikan masukan ini ke penanggung jawab jadwal.'
                : $this->pick([null, null, 'Terima kasih sudah mempercayakan perawatannya kepada tim kami.', "Senang bisa membantu $name. Terima kasih sudah meluangkan waktu menulis ulasan."]),
        ]);
    }

    private function supportTickets(array $households): void
    {
        foreach ($households as $group) {
            foreach (array_slice($this->random->shuffleArray($group), 0, 10) as $household) {
                $user = $household['user'];
                if ($user['status'] === 'active') {
                    $this->ticket($user, $this->number(0, 7), $this->pick([0, 1, 2, 2, 2, 2]));
                }
            }
        }
    }

    private function ticket(array $user, int $scenario, int $stage): void
    {
        [$subject, $message, $reply] = [
            ['Kartu vaksin untuk check-in', 'Saya punya foto kartu dari klinik sebelumnya. Apakah perlu membawa kartu fisik saat penitipan?',
                'Unggah foto yang terbaca pada profil hewan. Konfirmasikan kepada hotel apakah kartu asli juga perlu dibawa.'],
            ['Bukti pembayaran untuk arsip', 'Saya perlu salinan bukti pembayaran untuk arsip pribadi. Di menu mana file bisa diunduh?',
                'Buka detail pemesanan yang sudah lunas, lalu pilih unduh bukti pembayaran.'],
            ['Mengoreksi nomor kontak', 'Saya mengganti nomor telepon. Apakah penyedia mendapat nomor baru untuk reservasi yang sudah saya buat?',
                'Ubah nomor pada Pengaturan. Hubungi penyedia untuk memperbarui nomor darurat pada reservasi yang sudah tercatat.'],
            ['Pakan dari rumah', 'Saya ingin membawa wadah pakan yang porsinya sudah dibagi. Apakah perlu label lain selain nama?',
                'Cantumkan nama hewan, waktu pemberian dan jumlah porsi. Sampaikan instruksi ke petugas saat serah terima.'],
            ['Kontrol dengan dokter yang sama', 'Untuk kunjungan berikutnya, apakah saya bisa memilih dokter yang menangani sebelumnya?',
                'Pilih dokter di halaman jadwal klinik. Jika jadwal yang dibutuhkan belum terlihat, hubungi resepsionis penyedia.'],
            ['Memindahkan hari kunjungan', 'Hari yang saya pilih bentrok dengan jadwal kerja. Saya ingin tahu cara pindah ke tanggal lain.',
                'Buka detail pemesanan klinik dan pilih penjadwalan ulang jika statusnya mendukung. Hubungi penyedia untuk perubahan yang lebih dekat.'],
            ['Catatan penjemputan hotel', 'Anggota keluarga akan menjemput. Informasi apa yang perlu saya sampaikan ke staf hotel?',
                'Konfirmasikan nama dan nomor penjemput dengan hotel sebelum datang, lalu berikan kode reservasi kepada penjemput.'],
            ['Koreksi informasi hewan', 'Saya baru tahu perkiraan tanggal lahir dari pemilik sebelumnya. Bisakah profil diperbarui?',
                'Buka Hewan Saya, pilih profil yang sesuai, lalu simpan tanggal perkiraan yang baru pada formulir edit.'],
        ][$scenario];
        $at = $this->now->modify('-' . $this->number(1, $stage === 2 ? 48 : 6) . ' days');
        $at = max($at, (new DateTimeImmutable($user['created_at'], $this->utc))->modify('+1 hour'));
        $status = ['open', 'in_progress', 'resolved'][$stage];
        $updated = min($this->now, $at->modify('+' . $this->number(6, 40) . ' hours'));
        $ticket = $this->add('tickets', [
            'user_id' => $user['id'], 'subject' => $subject, 'message' => $message, 'status' => $status,
            'response' => match ($stage) { 2 => $reply, 1 => 'Pesan sudah kami terima. Tim sedang meninjau informasi yang Anda kirimkan.', default => null },
            'created_at' => $this->stamp($at), 'updated_at' => $stage ? $this->stamp($updated) : null,
        ]);
        if ($stage) {
            $this->audit('ticket.updated', 'tickets', $ticket, $this->admin, $updated, ['status' => $status], ['status' => 'open']);
        }
    }

    private function audit(string $action, string $table, int $entity, ?int $actor, DateTimeImmutable $date, ?array $after = null, ?array $before = null): void
    {
        $this->add('audit_logs', [
            'actor_id' => $actor, 'action' => $action, 'entity_type' => $table, 'entity_id' => $entity,
            'before_data' => $before === null ? null : $this->store->json($before),
            'after_data' => $after === null ? null : $this->store->json($after), 'created_at' => $this->stamp($date),
        ]);
    }

    private function document(int $owner, ?int $pet, ?int $provider, string $name, string $title, array $lines, DateTimeImmutable $date): void
    {
        $escape = static function (string $text): string {
            $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
            return strtr($encoded, ['\\' => '\\\\', '(' => '\(', ')' => '\)']);
        };
        $stream = "BT /F1 20 Tf 52 780 Td (" . $escape($title) . ") Tj /F1 11 Tf 17 TL 0 -36 Td\n";
        foreach ($lines as $line) {
            foreach (explode("\n", wordwrap($line, 82)) as $segment) {
                $stream .= '(' . $escape($segment) . ") Tj T*\n";
            }
        }
        $stream .= "ET\n";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . 'endstream',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = ['0000000000 65535 f '];
        foreach ($objects as $index => $object) {
            $offsets[] = sprintf('%010d 00000 n ', strlen($pdf));
            $pdf .= ($index + 1) . " 0 obj\n$object\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n" . implode("\n", $offsets) . "\ntrailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
        $key = bin2hex(random_bytes(24));
        $path = WRITEPATH . 'uploads/' . $key;
        $handle = fopen($path, 'xb');
        if (!$handle) {
            throw new RuntimeException('Lampiran operasional tidak dapat dibuat.');
        }
        $this->files[] = $path;
        try {
            if (fwrite($handle, $pdf) !== strlen($pdf)) {
                throw new RuntimeException('Lampiran operasional tidak tersimpan lengkap.');
            }
        } finally {
            fclose($handle);
        }
        $id = $this->add('files', [
            'owner_id' => $owner, 'pet_id' => $pet, 'provider_id' => $provider, 'filename' => $name,
            'storage_key' => $key, 'mime' => 'application/pdf', 'size' => strlen($pdf), 'created_at' => $this->stamp($date),
        ]);
        $this->audit('file.uploaded', 'files', $id, $owner, $date);
    }
}
