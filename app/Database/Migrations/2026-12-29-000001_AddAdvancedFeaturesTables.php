<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAdvancedFeaturesTables extends Migration
{
    public function up(): void
    {
        // 1. cash_accounts (Multi-Akun Kas / Metode Pembayaran)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'account_type' => [
                'type'       => 'ENUM',
                'constraint' => ['cash', 'bank', 'ewallet'],
                'default'    => 'cash',
            ],
            'is_default' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('cash_accounts', true, ['ENGINE' => 'InnoDB']);

        // Seed default cash accounts if empty
        $now = date('Y-m-d H:i:s');
        $existingAccounts = $this->db->table('cash_accounts')->countAllResults();
        if ($existingAccounts === 0) {
            $this->db->table('cash_accounts')->insertBatch([
                [
                    'code'         => 'KAS-TUNAI',
                    'name'         => 'Kas Laci (Tunai)',
                    'account_type' => 'cash',
                    'is_default'   => 1,
                    'is_active'    => 1,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ],
                [
                    'code'         => 'BANK-TRF',
                    'name'         => 'Transfer Bank',
                    'account_type' => 'bank',
                    'is_default'   => 0,
                    'is_active'    => 1,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ],
                [
                    'code'         => 'QRIS',
                    'name'         => 'QRIS / E-Wallet',
                    'account_type' => 'ewallet',
                    'is_default'   => 0,
                    'is_active'    => 1,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ],
            ]);
        }

        // 2. cashier_shifts (Buka / Tutup Shift Kasir)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'shift_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'opened_at' => [
                'type' => 'DATETIME',
            ],
            'closed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'opening_cash' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'expected_cash' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'actual_cash' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => true,
            ],
            'diff_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['open', 'closed'],
                'default'    => 'open',
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('shift_no');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('cashier_shifts', true, ['ENGINE' => 'InnoDB']);

        // 3. product_price_tiers (Harga Bertingkat / Grosir)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'product_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'min_qty' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
            ],
            'price' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['product_id', 'min_qty']);
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_price_tiers', true, ['ENGINE' => 'InnoDB']);

        // 5. sale_payments (Multi-Metode Pembayaran & Split Payment)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'sale_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'cash_account_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'method_label' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
            ],
            'reference_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('sale_id', 'sales', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('cash_account_id', 'cash_accounts', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('sale_payments', true, ['ENGINE' => 'InnoDB']);

        // 6. Alter existing tables safely
        $this->db->resetDataCache();
        if (!$this->db->fieldExists('cash_account_id', 'cash_entries')) {
            $this->forge->addColumn('cash_entries', [
                'cash_account_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'category',
                ],
            ]);
        }

        if (!$this->db->fieldExists('payment_method', 'sales')) {
            $this->forge->addColumn('sales', [
                'payment_method' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'default'    => 'tunai',
                    'after'      => 'payment_type',
                ],
                'shift_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'user_id',
                ],
            ]);
        }

        if (!$this->db->fieldExists('customer_type', 'customers')) {
            $this->forge->addColumn('customers', [
                'customer_type' => [
                    'type'       => 'ENUM',
                    'constraint' => ['umum', 'reguler', 'kontraktor', 'grosir'],
                    'default'    => 'umum',
                    'after'      => 'address',
                ],
                'discount_percent' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '5,2',
                    'default'    => 0.00,
                    'after'      => 'customer_type',
                ],
            ]);
        }
    }

    public function down(): void
    {
        $this->db->resetDataCache();
        if ($this->db->fieldExists('discount_percent', 'customers')) {
            $this->forge->dropColumn('customers', ['customer_type', 'discount_percent']);
        }
        if ($this->db->fieldExists('shift_id', 'sales')) {
            $this->forge->dropColumn('sales', ['payment_method', 'shift_id']);
        }
        if ($this->db->fieldExists('cash_account_id', 'cash_entries')) {
            $this->forge->dropColumn('cash_entries', 'cash_account_id');
        }
        $this->forge->dropTable('sale_payments', true);
        $this->forge->dropTable('product_price_tiers', true);
        $this->forge->dropTable('cashier_shifts', true);
        $this->forge->dropTable('cash_accounts', true);
    }
}
