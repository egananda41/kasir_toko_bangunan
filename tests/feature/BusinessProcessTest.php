<?php

namespace Tests\Feature;

use App\Services\FinanceService;
use App\Services\PaymentService;
use App\Services\PeriodService;
use App\Services\PurchaseService;
use App\Services\ReturnService;
use App\Services\SaleService;
use App\Services\StockOpnameService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

class BusinessProcessTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = 'App\Database\Seeds\InitialSeeder';

    private int $pemilikId;
    private int $adminId;
    private int $kasirId;
    private int $supplierId;
    private int $customerId;
    private int $unitPcsId;
    private int $unitDusId;
    private int $categoryId;
    private int $expCatId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemilikId  = (int) $this->db->table('users')->where('username', 'pemilik')->get()->getRowArray()['id'];
        $this->adminId    = (int) $this->db->table('users')->where('username', 'admin')->get()->getRowArray()['id'];
        $this->kasirId    = (int) $this->db->table('users')->where('username', 'kasir')->get()->getRowArray()['id'];
        $this->supplierId = (int) $this->db->table('suppliers')->where('code', 'SUP-01')->get()->getRowArray()['id'];
        $this->customerId = (int) $this->db->table('customers')->where('code', 'CUS-01')->get()->getRowArray()['id'];
        $this->unitPcsId  = (int) $this->db->table('units')->where('code', 'pcs')->get()->getRowArray()['id'];
        $this->unitDusId  = (int) $this->db->table('units')->where('code', 'dus')->get()->getRowArray()['id'];
        $this->categoryId = (int) $this->db->table('categories')->where('code', 'CAT-01')->get()->getRowArray()['id'];
        $this->expCatId   = (int) $this->db->table('expense_categories')->where('code', 'EXP-01')->get()->getRowArray()['id'];
    }

    public function testReconciliationTable48Proposal(): void
    {
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');

        // Produk uji: stok awal 10 unit @ Rp50.000 = Rp500.000
        $this->db->table('products')->insert([
            'category_id'  => $this->categoryId,
            'base_unit_id' => $this->unitPcsId,
            'code'         => 'TEST-48',
            'name'         => 'Barang Simulasi Tabel 4.8',
            'sell_price'   => 80000.00,
            'avg_cost'     => 50000.0000,
            'stock_qty'    => 10.0000,
            'min_stock'    => 2.0000,
            'is_active'    => 1,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $productId = (int) $this->db->insertID();

        // 1. Pembelian tunai 10 x Rp60.000 = Rp600.000 -> Stok 20, Avg Cost = Rp55.000
        $purchaseService = new PurchaseService();
        $purchaseService->createPurchase([
            'supplier_id'   => $this->supplierId,
            'purchase_date' => $today,
            'payment_type'  => 'tunai',
            'items'         => [
                [
                    'product_id' => $productId,
                    'unit_id'    => $this->unitPcsId,
                    'qty'        => 10,
                    'unit_cost'  => 60000,
                ],
            ],
        ], $this->adminId);

        $prodAfterPurchase = $this->db->table('products')->where('id', $productId)->get()->getRowArray();
        $this->assertEqualsWithDelta(20.0, (float) $prodAfterPurchase['stock_qty'], 0.0001);
        $this->assertEqualsWithDelta(55000.0, (float) $prodAfterPurchase['avg_cost'], 0.0001);

        // 2. Penjualan kredit 5 x Rp80.000 = Rp400.000 -> HPP = Rp275.000, Piutang = Rp400.000, Stok = 15
        $saleService = new SaleService();
        $saleId = $saleService->createSale([
            'customer_id'  => $this->customerId,
            'sale_date'    => $today . ' 10:00:00',
            'payment_type' => 'kredit',
            'due_date'     => date('Y-m-d', strtotime('+14 days')),
            'paid_amount'  => 0,
            'items'        => [
                [
                    'product_id' => $productId,
                    'unit_id'    => $this->unitPcsId,
                    'qty'        => 5,
                    'unit_price' => 80000,
                ],
            ],
        ], $this->kasirId);

        $sale = $this->db->table('sales')->where('id', $saleId)->get()->getRowArray();
        $this->assertEqualsWithDelta(400000.0, (float) $sale['total_amount'], 0.01);
        $this->assertEqualsWithDelta(275000.0, (float) $sale['total_cogs'], 0.01);

        $rec = $this->db->table('receivables')->where('sale_id', $saleId)->get()->getRowArray();
        $this->assertNotNull($rec);
        $this->assertEqualsWithDelta(400000.0, (float) $rec['remaining_amount'], 0.01);

        // 3. Pelunasan sebagian Rp100.000 -> Piutang tersisa Rp300.000, status partial
        $paymentService = new PaymentService();
        $paymentService->payReceivable((int) $rec['id'], [
            'payment_date'   => $today,
            'amount'         => 100000,
            'payment_method' => 'tunai',
        ], $this->kasirId);

        $recAfter = $this->db->table('receivables')->where('id', $rec['id'])->get()->getRowArray();
        $this->assertEqualsWithDelta(300000.0, (float) $recAfter['remaining_amount'], 0.01);
        $this->assertSame('partial', $recAfter['status']);

        // 4. Biaya operasional tunai Rp50.000
        $financeService = new FinanceService();
        $financeService->createExpense([
            'expense_date'        => $today,
            'expense_category_id' => $this->expCatId,
            'amount'              => 50000,
            'payment_status'      => 'paid',
            'description'         => 'Biaya listrik uji',
        ], $this->adminId);

        // 5. Verifikasi Rekonsiliasi Laba Rugi & Persediaan Akhir (Selisih = Rp 0)
        $prodFinal = $this->db->table('products')->where('id', $productId)->get()->getRowArray();
        $finalQty   = (float) $prodFinal['stock_qty'];
        $finalValue = round($finalQty * (float) $prodFinal['avg_cost'], 2);

        $netSales        = (float) $sale['total_amount'];
        $netCogs         = (float) $sale['total_cogs'];
        $grossProfit     = $netSales - $netCogs;
        $totalExpenses   = (float) $this->db->table('expenses')->selectSum('amount')->get()->getRowArray()['amount'];
        $profitBeforeTax = $grossProfit - $totalExpenses;

        $this->assertEqualsWithDelta(15.0, $finalQty, 0.0001);
        $this->assertEqualsWithDelta(825000.0, $finalValue, 0.01);
        $this->assertEqualsWithDelta(125000.0, $grossProfit, 0.01);
        $this->assertEqualsWithDelta(75000.0, $profitBeforeTax, 0.01);
    }

    public function testT04PreventNegativeStockAndRollback(): void
    {
        $brg003      = $this->db->table('products')->where('code', 'BRG-003')->get()->getRowArray(); // stock = 8
        $salesBefore = $this->db->table('sales')->countAllResults();

        $saleService = new SaleService();
        $threw       = false;
        try {
            $saleService->createSale([
                'payment_type' => 'tunai',
                'paid_amount'  => 5000000,
                'items'        => [
                    [
                        'product_id' => (int) $brg003['id'],
                        'unit_id'    => (int) $brg003['base_unit_id'],
                        'qty'        => 20, // melebihi stok 8
                    ],
                ],
            ], $this->kasirId);
        } catch (\RuntimeException $e) {
            $threw = true;
            $this->assertStringContainsString('Stok tidak mencukupi', $e->getMessage());
        }

        $this->assertTrue($threw);
        $this->assertSame($salesBefore, $this->db->table('sales')->countAllResults());
        $brg003After = $this->db->table('products')->where('id', $brg003['id'])->get()->getRowArray();
        $this->assertEqualsWithDelta(8.0, (float) $brg003After['stock_qty'], 0.0001);
    }

    public function testT11UnitConversionAndT06T07SalesReturn(): void
    {
        $brg002    = $this->db->table('products')->where('code', 'BRG-002')->get()->getRowArray(); // 120 pcs, 1 dus = 6 pcs
        $today     = date('Y-m-d');
        $saleSvc   = new SaleService();
        $purchSvc  = new PurchaseService();
        $returnSvc = new ReturnService();

        // Pembelian 2 dus -> menambah 12 pcs (stok 120 -> 132)
        $purchSvc->createPurchase([
            'supplier_id'   => $this->supplierId,
            'purchase_date' => $today,
            'payment_type'  => 'tunai',
            'items'         => [
                [
                    'product_id' => (int) $brg002['id'],
                    'unit_id'    => $this->unitDusId,
                    'qty'        => 2,
                    'unit_cost'  => 33000,
                ],
            ],
        ], $this->adminId);

        $afterPurch = $this->db->table('products')->where('id', $brg002['id'])->get()->getRowArray();
        $this->assertEqualsWithDelta(132.0, (float) $afterPurch['stock_qty'], 0.0001);

        // Penjualan 1 dus -> mengurangi 6 pcs (stok 132 -> 126)
        $saleId = $saleSvc->createSale([
            'payment_type' => 'tunai',
            'paid_amount'  => 50000,
            'items'        => [
                [
                    'product_id' => (int) $brg002['id'],
                    'unit_id'    => $this->unitDusId,
                    'qty'        => 1,
                ],
            ],
        ], $this->kasirId);

        $afterSale = $this->db->table('products')->where('id', $brg002['id'])->get()->getRowArray();
        $this->assertEqualsWithDelta(126.0, (float) $afterSale['stock_qty'], 0.0001);

        $saleItem = $this->db->table('sale_items')->where('sale_id', $saleId)->get()->getRowArray();

        // T07: Retur melebihi jumlah asal (2 dus > 1 dus) -> ditolak
        $rejectedExcess = false;
        try {
            $returnSvc->createReturn([
                'return_type'       => 'sale',
                'reference_id'      => $saleId,
                'return_date'       => $today,
                'settlement_method' => 'cash',
                'reason'            => 'Uji T07',
                'items'             => [
                    [
                        'reference_item_id' => (int) $saleItem['id'],
                        'qty'               => 2,
                        'item_condition'    => 'resellable',
                    ],
                ],
            ], $this->kasirId);
        } catch (\RuntimeException $e) {
            $rejectedExcess = true;
        }
        $this->assertTrue($rejectedExcess);

        // T06: Retur 1 dus layak jual -> proses Admin -> setujui Pemilik -> stok kembali 132
        $retId = $returnSvc->createReturn([
            'return_type'       => 'sale',
            'reference_id'      => $saleId,
            'return_date'       => $today,
            'settlement_method' => 'cash',
            'reason'            => 'Barang salah ukuran',
            'items'             => [
                [
                    'reference_item_id' => (int) $saleItem['id'],
                    'qty'               => 1,
                    'item_condition'    => 'resellable',
                ],
            ],
        ], $this->kasirId);

        $returnSvc->processReturn($retId, $this->adminId);
        $returnSvc->approveReturn($retId, $this->pemilikId);

        $afterRet = $this->db->table('products')->where('id', $brg002['id'])->get()->getRowArray();
        $this->assertEqualsWithDelta(132.0, (float) $afterRet['stock_qty'], 0.0001);
        $retRow = $this->db->table('returns')->where('id', $retId)->get()->getRowArray();
        $this->assertSame('approved', $retRow['status']);
        $this->assertGreaterThan(0.0, (float) $retRow['total_cogs_reversed']);
    }

    public function testT12PurchaseReturnPayableAndClosedPeriod(): void
    {
        $brg001    = $this->db->table('products')->where('code', 'BRG-001')->get()->getRowArray(); // 20 sak @ 60000
        $today     = date('Y-m-d');
        $purchSvc  = new PurchaseService();
        $returnSvc = new ReturnService();
        $paySvc    = new PaymentService();
        $opnameSvc = new StockOpnameService();
        $periodSvc = new PeriodService();

        // Pembelian kredit 10 sak @ 60.000 = 600.000 -> stok 30
        $purchId = $purchSvc->createPurchase([
            'supplier_id'   => $this->supplierId,
            'purchase_date' => $today,
            'payment_type'  => 'kredit',
            'due_date'      => date('Y-m-d', strtotime('+30 days')),
            'items'         => [
                [
                    'product_id' => (int) $brg001['id'],
                    'unit_id'    => (int) $brg001['base_unit_id'],
                    'qty'        => 10,
                    'unit_cost'  => 60000,
                ],
            ],
        ], $this->adminId);

        $purchItem = $this->db->table('purchase_items')->where('purchase_id', $purchId)->get()->getRowArray();

        // Retur pembelian 2 sak (potong utang = 120.000) -> stok 28, sisa utang = 480.000
        $retId = $returnSvc->createReturn([
            'return_type'       => 'purchase',
            'reference_id'      => $purchId,
            'return_date'       => $today,
            'settlement_method' => 'reduce_debt',
            'reason'            => 'Sak sobek',
            'items'             => [
                [
                    'reference_item_id' => (int) $purchItem['id'],
                    'qty'               => 2,
                    'item_condition'    => 'damaged',
                ],
            ],
        ], $this->adminId);
        $returnSvc->approveReturn($retId, $this->pemilikId);

        $afterRet = $this->db->table('products')->where('id', $brg001['id'])->get()->getRowArray();
        $this->assertEqualsWithDelta(28.0, (float) $afterRet['stock_qty'], 0.0001);

        $payable = $this->db->table('payables')->where('purchase_id', $purchId)->get()->getRowArray();
        $this->assertEqualsWithDelta(480000.0, (float) $payable['remaining_amount'], 0.01);

        // Bayar utang Rp480.000 -> status paid
        $paySvc->payPayable((int) $payable['id'], [
            'payment_date'   => $today,
            'amount'         => 480000,
            'payment_method' => 'transfer',
        ], $this->adminId);

        $payablePaid = $this->db->table('payables')->where('id', $payable['id'])->get()->getRowArray();
        $this->assertSame('paid', $payablePaid['status']);
        $this->assertEqualsWithDelta(0.0, (float) $payablePaid['remaining_amount'], 0.01);

        // Stok opname: fisik 27 (selisih -1) -> setelah approve stok menjadi 27
        $opnameId = $opnameSvc->createOpname([
            'opname_date' => $today,
            'items'       => [
                [
                    'product_id'   => (int) $brg001['id'],
                    'physical_qty' => 27,
                    'reason'       => 'Semen mengeras 1 sak',
                ],
            ],
        ], $this->adminId);
        $opnameSvc->approveOpname($opnameId, $this->pemilikId);

        $afterOpname = $this->db->table('products')->where('id', $brg001['id'])->get()->getRowArray();
        $this->assertEqualsWithDelta(27.0, (float) $afterOpname['stock_qty'], 0.0001);

        // Tutup periode akuntansi -> transaksi berikutnya di tanggal yang sama harus ditolak
        $period = $this->db->table('accounting_periods')->where('status', 'open')->get()->getRowArray();
        $periodSvc->closePeriod((int) $period['id'], $this->pemilikId);

        $closedBlocked = false;
        try {
            (new FinanceService())->createCashEntry([
                'entry_date'  => $today,
                'category'    => 'capital',
                'amount'      => 100000,
                'description' => 'Harus ditolak',
            ], $this->adminId);
        } catch (\RuntimeException $e) {
            $closedBlocked = true;
            $this->assertStringContainsString('sudah ditutup', $e->getMessage());
        }
        $this->assertTrue($closedBlocked);
    }
}
