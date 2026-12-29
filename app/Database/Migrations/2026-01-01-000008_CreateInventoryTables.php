<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInventoryTables extends Migration
{
    public function up(): void
    {
        // stock_movements
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'product_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'movement_date' => [
                'type' => 'DATETIME',
            ],
            'movement_type' => [
                'type'       => 'ENUM',
                'constraint' => ['opening', 'purchase', 'sale', 'sales_return', 'purchase_return', 'opname_adjustment', 'void_reversal'],
            ],
            'direction' => [
                'type'       => 'ENUM',
                'constraint' => ['in', 'out'],
            ],
            'reference_table' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'reference_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'reference_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'qty_change' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
            ],
            'unit_cost' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,4',
                'default'    => 0.0000,
            ],
            'value_change' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'balance_qty' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
                'default'    => 0.0000,
            ],
            'balance_avg_cost' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,4',
                'default'    => 0.0000,
            ],
            'balance_value' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'notes' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['product_id', 'movement_date']);
        $this->forge->addKey(['reference_table', 'reference_id']);
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('stock_movements', true, ['ENGINE' => 'InnoDB']);

        // stock_opnames
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'opname_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'opname_date' => [
                'type' => 'DATE',
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'approved_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'approved', 'rejected'],
                'default'    => 'pending',
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'approved_at' => [
                'type' => 'DATETIME',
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
        $this->forge->addUniqueKey('opname_no');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('stock_opnames', true, ['ENGINE' => 'InnoDB']);

        // stock_opname_items
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'stock_opname_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'product_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'system_qty' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
                'default'    => 0.0000,
            ],
            'physical_qty' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
                'default'    => 0.0000,
            ],
            'diff_qty' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
                'default'    => 0.0000,
            ],
            'unit_cost' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,4',
                'default'    => 0.0000,
            ],
            'diff_value' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'reason' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('stock_opname_id', 'stock_opnames', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('stock_opname_items', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('stock_opname_items', true);
        $this->forge->dropTable('stock_opnames', true);
        $this->forge->dropTable('stock_movements', true);
    }
}
