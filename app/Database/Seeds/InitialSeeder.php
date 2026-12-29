<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // 1. Roles
        $rolesData = [
            [
                'slug'        => 'pemilik',
                'name'        => 'Pemilik',
                'description' => 'Akses lihat seluruh operasional, setujui retur/koreksi/opname, lihat laba rugi, kelola pengguna & akses',
            ],
            [
                'slug'        => 'admin',
                'name'        => 'Admin',
                'description' => 'Kelola master data, pembelian, stok, proses retur, utang/piutang, pembukuan, laporan sesuai izin',
            ],
            [
                'slug'        => 'kasir',
                'name'        => 'Kasir',
                'description' => 'Lihat barang & stok, transaksi POS, ajukan retur, terima pembayaran piutang sesuai izin',
            ],
        ];

        $roleIds = [];
        foreach ($rolesData as $role) {
            $existing = $this->db->table('roles')->where('slug', $role['slug'])->get()->getRowArray();
            if (!$existing) {
                $role['created_at'] = $now;
                $role['updated_at'] = $now;
                $this->db->table('roles')->insert($role);
                $roleIds[$role['slug']] = (int) $this->db->insertID();
            } else {
                $roleIds[$role['slug']] = (int) $existing['id'];
            }
        }

        // 2. Users (default password: password123)
        $passwordHash = password_hash('password123', PASSWORD_DEFAULT);
        $usersData = [
            [
                'role_id'       => $roleIds['pemilik'],
                'username'      => 'pemilik',
                'full_name'     => 'Pemilik UD Sumber Rejeki',
                'email'         => 'pemilik@sumberrejeki.test',
                'password_hash' => $passwordHash,
                'is_active'     => 1,
            ],
            [
                'role_id'       => $roleIds['admin'],
                'username'      => 'admin',
                'full_name'     => 'Admin Toko',
                'email'         => 'admin@sumberrejeki.test',
                'password_hash' => $passwordHash,
                'is_active'     => 1,
            ],
            [
                'role_id'       => $roleIds['kasir'],
                'username'      => 'kasir',
                'full_name'     => 'Kasir Utama',
                'email'         => 'kasir@sumberrejeki.test',
                'password_hash' => $passwordHash,
                'is_active'     => 1,
            ],
        ];

        foreach ($usersData as $user) {
            $existing = $this->db->table('users')->where('username', $user['username'])->get()->getRowArray();
            if (!$existing) {
                $user['created_at'] = $now;
                $user['updated_at'] = $now;
                $this->db->table('users')->insert($user);
            }
        }

        // 3. Categories
        $categoriesData = [
            ['code' => 'CAT-01', 'name' => 'Semen & Perekat', 'description' => 'Semen, mortar, dan bahan perekat bangunan'],
            ['code' => 'CAT-02', 'name' => 'Besi & Baja', 'description' => 'Besi beton, hollow, kawat, dan baja ringan'],
            ['code' => 'CAT-03', 'name' => 'Cat & Pelapis', 'description' => 'Cat tembok, cat kayu/besi, dan pelapis anti bocor'],
            ['code' => 'CAT-04', 'name' => 'Pipa & Sanitasi', 'description' => 'Pipa PVC, fitting, kran, dan perlengkapan sanitasi'],
        ];

        $categoryIds = [];
        foreach ($categoriesData as $cat) {
            $existing = $this->db->table('categories')->where('code', $cat['code'])->get()->getRowArray();
            if (!$existing) {
                $cat['created_at'] = $now;
                $cat['updated_at'] = $now;
                $this->db->table('categories')->insert($cat);
                $categoryIds[$cat['code']] = (int) $this->db->insertID();
            } else {
                $categoryIds[$cat['code']] = (int) $existing['id'];
            }
        }

        // 4. Units
        $unitsData = [
            ['code' => 'pcs', 'name' => 'Buah'],
            ['code' => 'sak', 'name' => 'Sak'],
            ['code' => 'dus', 'name' => 'Dus'],
            ['code' => 'btg', 'name' => 'Batang'],
            ['code' => 'kaleng', 'name' => 'Kaleng'],
            ['code' => 'kg', 'name' => 'Kilogram'],
        ];

        $unitIds = [];
        foreach ($unitsData as $unit) {
            $existing = $this->db->table('units')->where('code', $unit['code'])->get()->getRowArray();
            if (!$existing) {
                $unit['created_at'] = $now;
                $unit['updated_at'] = $now;
                $this->db->table('units')->insert($unit);
                $unitIds[$unit['code']] = (int) $this->db->insertID();
            } else {
                $unitIds[$unit['code']] = (int) $existing['id'];
            }
        }

        // 5. Products + Conversions
        $productsData = [
            [
                'category_id'  => $categoryIds['CAT-01'],
                'base_unit_id' => $unitIds['sak'],
                'code'         => 'BRG-001',
                'name'         => 'Semen Tiga Roda 50kg',
                'sell_price'   => 68000.00,
                'avg_cost'     => 60000.0000,
                'stock_qty'    => 20.0000,
                'min_stock'    => 10.0000,
                'is_active'    => 1,
            ],
            [
                'category_id'  => $categoryIds['CAT-01'],
                'base_unit_id' => $unitIds['pcs'],
                'code'         => 'BRG-002',
                'name'         => 'Keramik Putih 40x40',
                'sell_price'   => 7500.00,
                'avg_cost'     => 5500.0000,
                'stock_qty'    => 120.0000,
                'min_stock'    => 24.0000,
                'is_active'    => 1,
            ],
            [
                'category_id'  => $categoryIds['CAT-03'],
                'base_unit_id' => $unitIds['kaleng'],
                'code'         => 'BRG-003',
                'name'         => 'Cat Tembok 5kg Putih',
                'sell_price'   => 135000.00,
                'avg_cost'     => 110000.0000,
                'stock_qty'    => 8.0000,
                'min_stock'    => 10.0000,
                'is_active'    => 1,
            ],
        ];

        $productIds = [];
        foreach ($productsData as $prod) {
            $existing = $this->db->table('products')->where('code', $prod['code'])->get()->getRowArray();
            if (!$existing) {
                $prod['created_at'] = $now;
                $prod['updated_at'] = $now;
                $this->db->table('products')->insert($prod);
                $productIds[$prod['code']] = (int) $this->db->insertID();
            } else {
                $productIds[$prod['code']] = (int) $existing['id'];
            }
        }

        // Conversion for BRG-002: 1 dus = 6 pcs
        $convExists = $this->db->table('product_unit_conversions')
            ->where('product_id', $productIds['BRG-002'])
            ->where('unit_id', $unitIds['dus'])
            ->get()
            ->getRowArray();
        if (!$convExists) {
            $this->db->table('product_unit_conversions')->insert([
                'product_id'          => $productIds['BRG-002'],
                'unit_id'             => $unitIds['dus'],
                'conversion_factor'   => 6.0000,
                'sell_price'          => 43000.00,
                'is_default_purchase' => 1,
                'is_default_sale'     => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
        }

        // 6. Suppliers
        $suppliersData = [
            [
                'code'      => 'SUP-01',
                'name'      => 'PT Bangunan Nusantara',
                'phone'     => '081234567890',
                'email'     => 'sales@bangunannusantara.test',
                'address'   => 'Jl. Raya Industri No. 10, Sidoarjo',
                'is_active' => 1,
            ],
            [
                'code'      => 'SUP-02',
                'name'      => 'CV Makmur Material',
                'phone'     => '081298765432',
                'email'     => 'order@makmurmaterial.test',
                'address'   => 'Jl. Ahmad Yani No. 45, Surabaya',
                'is_active' => 1,
            ],
        ];
        foreach ($suppliersData as $sup) {
            $existing = $this->db->table('suppliers')->where('code', $sup['code'])->get()->getRowArray();
            if (!$existing) {
                $sup['created_at'] = $now;
                $sup['updated_at'] = $now;
                $this->db->table('suppliers')->insert($sup);
            }
        }

        // 7. Customers
        $customersData = [
            [
                'code'         => 'CUS-00',
                'name'         => 'Pelanggan Umum (Tunai)',
                'phone'        => '-',
                'email'        => null,
                'address'      => '-',
                'credit_limit' => 0.00,
                'is_active'    => 1,
            ],
            [
                'code'         => 'CUS-01',
                'name'         => 'CV Karya Mandiri',
                'phone'        => '085612345678',
                'email'        => 'purchasing@karyamandiri.test',
                'address'      => 'Perum Graha Asri Blok B-12, Sidoarjo',
                'credit_limit' => 10000000.00,
                'is_active'    => 1,
            ],
        ];
        foreach ($customersData as $cus) {
            $existing = $this->db->table('customers')->where('code', $cus['code'])->get()->getRowArray();
            if (!$existing) {
                $cus['created_at'] = $now;
                $cus['updated_at'] = $now;
                $this->db->table('customers')->insert($cus);
            }
        }

        // 8. Expense Categories
        $expenseCategoriesData = [
            ['code' => 'EXP-01', 'name' => 'Listrik & Air', 'description' => 'Tagihan listrik PLN dan air PDAM toko'],
            ['code' => 'EXP-02', 'name' => 'Gaji Pegawai', 'description' => 'Upah dan gaji karyawan toko'],
            ['code' => 'EXP-03', 'name' => 'Transportasi & Bongkar Muat', 'description' => 'BBM kendaraan operasional dan ongkos kuli'],
            ['code' => 'EXP-04', 'name' => 'Perlengkapan Toko', 'description' => 'Kertas nota, plastik, ATK, dan kebersihan'],
        ];
        foreach ($expenseCategoriesData as $exp) {
            $existing = $this->db->table('expense_categories')->where('code', $exp['code'])->get()->getRowArray();
            if (!$existing) {
                $exp['created_at'] = $now;
                $exp['updated_at'] = $now;
                $this->db->table('expense_categories')->insert($exp);
            }
        }

        // 9. Active Accounting Period (current year & month)
        $year  = (int) date('Y');
        $month = (int) date('n');
        $existingPeriod = $this->db->table('accounting_periods')
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->get()
            ->getRowArray();
        if (!$existingPeriod) {
            $startDate = date('Y-m-01');
            $endDate   = date('Y-m-t');
            $this->db->table('accounting_periods')->insert([
                'period_year'  => $year,
                'period_month' => $month,
                'start_date'   => $startDate,
                'end_date'     => $endDate,
                'status'       => 'open',
                'closed_by'    => null,
                'closed_at'    => null,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }
    }
}
