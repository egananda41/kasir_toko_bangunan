<?php

namespace Tests\Feature;

use App\Services\SaleService;
use App\Services\ShiftService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

class AdvancedFeaturesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = 'App\Database\Seeds\InitialSeeder';

    public function testTieredPricingSplitPaymentAndShiftReconciliation(): void
    {
        $now      = date('Y-m-d H:i:s');
        $kasirId  = (int) $this->db->table('users')->where('username', 'kasir')->get()->getRowArray()['id'];
        $product  = $this->db->table('products')->where('code', 'BRG-001')->get()->getRowArray();
        $prodId   = (int) $product['id'];
        $unitId   = (int) $product['base_unit_id'];

        // Tambah harga grosir: beli >= 10 sak jadi Rp 65.000 (normal 68.000)
        $this->db->table('product_price_tiers')->insert([
            'product_id' => $prodId,
            'min_qty'    => 10,
            'price'      => 65000.00,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Buka shift kasir dengan modal awal Rp 200.000
        $shiftService = new ShiftService();
        $shiftId      = $shiftService->openShift($kasirId, 200000.00, 'Shift test');

        $cashAcc = $this->db->table('cash_accounts')->where('code', 'KAS-TUNAI')->get()->getRowArray();
        $bankAcc = $this->db->table('cash_accounts')->where('code', 'BANK-TRF')->get()->getRowArray();

        // Jual 10 sak (otomatis harga grosir Rp 65.000 x 10 = Rp 650.000) dengan split payment:
        // Tunai Rp 250.000 + Transfer Rp 400.000
        $saleService = new SaleService();
        $saleId      = $saleService->createSale([
            'payment_type' => 'tunai',
            'items'        => [
                [
                    'product_id' => $prodId,
                    'unit_id'    => $unitId,
                    'qty'        => 10,
                ],
            ],
            'payments'     => [
                [
                    'cash_account_id' => (int) $cashAcc['id'],
                    'method_label'    => 'Kas Laci (Tunai)',
                    'amount'          => 250000,
                ],
                [
                    'cash_account_id' => (int) $bankAcc['id'],
                    'method_label'    => 'Transfer Bank',
                    'amount'          => 400000,
                ],
            ],
        ], $kasirId);

        $sale = $this->db->table('sales')->where('id', $saleId)->get()->getRowArray();
        $this->assertEquals(650000.00, (float) $sale['total_amount']);
        $this->assertEquals('split', $sale['payment_method']);
        $this->assertEquals($shiftId, (int) $sale['shift_id']);

        $payments = $this->db->table('sale_payments')->where('sale_id', $saleId)->get()->getResultArray();
        $this->assertCount(2, $payments);

        // Tutup shift: expected cash = 200.000 (modal) + 250.000 (tunai) = 450.000
        $closed = $shiftService->closeShift($shiftId, $kasirId, 450000.00, 'Pas');
        $this->assertEquals(450000.00, (float) $closed['expected_cash']);
        $this->assertEquals(0.00, (float) $closed['shift']['diff_amount']);
        $this->assertEquals('closed', $closed['shift']['status']);
    }
}
