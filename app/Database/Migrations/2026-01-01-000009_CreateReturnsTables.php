<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateReturnsTables extends Migration
{
    public function up(): void
    {
        // returns
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'return_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'return_type' => [
                'type'       => 'ENUM',
                'constraint' => ['sale', 'purchase'],
            ],
            'reference_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'reference_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'return_date' => [
                'type' => 'DATE',
            ],
            'requested_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'processed_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'approved_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'settlement_method' => [
                'type'       => 'ENUM',
                'constraint' => ['cash', 'reduce_debt'],
                'default'    => 'cash',
            ],
            'total_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'total_cogs_reversed' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'processed', 'approved', 'rejected'],
                'default'    => 'pending',
            ],
            'reason' => [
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
        $this->forge->addUniqueKey('return_no');
        $this->forge->addKey(['return_type', 'reference_id']);
        $this->forge->addKey('status');
        $this->forge->addForeignKey('requested_by', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('processed_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('returns', true, ['ENGINE' => 'InnoDB']);

        // return_items
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'return_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'reference_item_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'product_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'unit_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'qty' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
            ],
            'conversion_factor' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
                'default'    => 1.0000,
            ],
            'base_qty' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
            ],
            'item_condition' => [
                'type'       => 'ENUM',
                'constraint' => ['resellable', 'damaged'],
                'default'    => 'resellable',
            ],
            'unit_price' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'unit_cost' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,4',
                'default'    => 0.0000,
            ],
            'subtotal' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'cogs_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('return_id', 'returns', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('unit_id', 'units', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('return_items', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('return_items', true);
        $this->forge->dropTable('returns', true);
    }
}
