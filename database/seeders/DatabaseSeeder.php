<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\SupplyRequest;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seedAdmin();
        $this->seedDemoNetwork();
    }

    /**
     * حساب الإدارة: كلمة المرور تُقرأ من .env، وإن لم توجد تُولَّد عشوائيًا.
     */
    private function seedAdmin(): void
    {
        /** @var array{name: string, email: string, password: ?string} $admin */
        $admin = config('dawalink.admin');

        $password = $admin['password'];
        $generated = false;

        if ($password === null || $password === '') {
            $password = Str::password(16);
            $generated = true;
        }

        User::updateOrCreate(
            ['email' => $admin['email']],
            [
                'name' => $admin['name'],
                'password' => $password,
                'role' => User::ROLE_ADMIN,
                'pharmacy_id' => null,
                'is_active' => true,
            ],
        );

        if ($generated) {
            $this->command?->warn(sprintf(
                'تم توليد كلمة مرور للإدارة (%s): %s — احفظها الآن أو اضبط DAWALINK_ADMIN_PASSWORD في .env',
                $admin['email'],
                $password,
            ));
        }
    }

    /**
     * شبكة تجريبية: صيدليات وأدوية وطلبات توريد وحسابات لكل دور.
     */
    private function seedDemoNetwork(): void
    {
        $password = (string) config('dawalink.demo_password');
        $generated = false;

        if ($password === '') {
            $password = Str::password(16);
            $generated = true;
        }

        $pharmacies = [
            [
                'name' => 'صيدلية الشفاء',
                'address' => 'السويس - شارع الجيش',
                'phone' => '01000000001',
                'medicines' => [
                    ['name' => 'باراسيتامول', 'active' => 'باراسيتامول', 'quantity' => 30, 'price' => 25],
                    ['name' => 'سيتريزين', 'active' => 'سيتريزين', 'quantity' => 4, 'price' => 35],
                    ['name' => 'فيتامين C', 'active' => 'فيتامين سي', 'quantity' => 15, 'price' => 50],
                    ['name' => 'إيبوبروفين', 'active' => 'إيبوبروفين', 'quantity' => 2, 'price' => 40],
                ],
            ],
            [
                'name' => 'صيدلية الأمل',
                'address' => 'السويس - الأربعين',
                'phone' => '01000000002',
                'medicines' => [
                    ['name' => 'باراسيتامول', 'active' => 'باراسيتامول', 'quantity' => 12, 'price' => 25],
                    ['name' => 'سيتريزين', 'active' => 'سيتريزين', 'quantity' => 20, 'price' => 35],
                    ['name' => 'فيتامين D', 'active' => 'فيتامين د', 'quantity' => 8, 'price' => 60],
                ],
            ],
            [
                'name' => 'صيدلية الحياة',
                'address' => 'السويس - فيصل',
                'phone' => '01000000003',
                'medicines' => [
                    ['name' => 'فيتامين C', 'active' => 'فيتامين سي', 'quantity' => 3, 'price' => 50],
                    ['name' => 'باراسيتامول', 'active' => 'باراسيتامول', 'quantity' => 25, 'price' => 25],
                ],
            ],
            [
                'name' => 'صيدلية النور',
                'address' => 'السويس - السلام',
                'phone' => '01000000004',
                'medicines' => [
                    ['name' => 'أموكسيسيلين', 'active' => 'أموكسيسيلين', 'quantity' => 18, 'price' => 70],
                ],
            ],
        ];

        $created = [];

        foreach ($pharmacies as $data) {
            $pharmacy = Pharmacy::updateOrCreate(
                ['name' => $data['name']],
                ['address' => $data['address'], 'phone' => $data['phone']],
            );

            foreach ($data['medicines'] as $medicine) {
                Medicine::updateOrCreate(
                    ['pharmacy_id' => $pharmacy->id, 'name' => $medicine['name']],
                    [
                        'active' => $medicine['active'],
                        'quantity' => $medicine['quantity'],
                        'price' => $medicine['price'],
                    ],
                );
            }

            $created[$data['name']] = $pharmacy;
        }

        $accounts = [
            [
                'name' => 'مسؤول صيدلية الشفاء',
                'email' => 'pharmacy@dawalink.test',
                'role' => User::ROLE_PHARMACY,
                'pharmacy' => 'صيدلية الشفاء',
                'is_active' => true,
            ],
            [
                'name' => 'مسؤول صيدلية النور',
                'email' => 'pending@dawalink.test',
                'role' => User::ROLE_PHARMACY,
                'pharmacy' => 'صيدلية النور',
                'is_active' => false,
            ],
            [
                'name' => 'شركة توزيع الدلتا',
                'email' => 'supplier@dawalink.test',
                'role' => User::ROLE_SUPPLIER,
                'pharmacy' => null,
                'is_active' => true,
            ],
            [
                'name' => 'مستخدم تجريبي',
                'email' => 'user@dawalink.test',
                'role' => User::ROLE_USER,
                'pharmacy' => null,
                'is_active' => true,
            ],
        ];

        if ($generated) {
            $this->command?->warn(sprintf(
                'تم توليد كلمة مرور للحسابات التجريبية: %s — اضبط DAWALINK_DEMO_PASSWORD في .env لتثبيتها',
                $password,
            ));
        }

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => $password,
                    'role' => $account['role'],
                    'pharmacy_id' => $account['pharmacy'] === null ? null : $created[$account['pharmacy']]->id,
                    'is_active' => $account['is_active'],
                ],
            );
        }

        if (SupplyRequest::query()->exists()) {
            return;
        }

        $demoRequests = [
            ['pharmacy' => 'صيدلية الشفاء', 'medicine' => 'سيتريزين', 'quantity' => 20, 'status' => SupplyRequest::STATUS_PENDING],
            ['pharmacy' => 'صيدلية الشفاء', 'medicine' => 'إيبوبروفين', 'quantity' => 30, 'status' => SupplyRequest::STATUS_ACCEPTED],
            ['pharmacy' => 'صيدلية الحياة', 'medicine' => 'فيتامين C', 'quantity' => 15, 'status' => SupplyRequest::STATUS_PENDING],
        ];

        foreach ($demoRequests as $request) {
            $pharmacy = $created[$request['pharmacy']];

            $medicine = Medicine::query()
                ->where('pharmacy_id', $pharmacy->id)
                ->where('name', $request['medicine'])
                ->first();

            if ($medicine === null) {
                continue;
            }

            SupplyRequest::create([
                'pharmacy_id' => $pharmacy->id,
                'medicine_id' => $medicine->id,
                'quantity' => $request['quantity'],
                'status' => $request['status'],
                'request_date' => now()->toDateString(),
            ]);
        }
    }
}
