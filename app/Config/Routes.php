<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Root & Auth
$routes->get('/', 'DashboardController::index', ['filter' => 'auth']);
$routes->get('login', 'AuthController::loginForm', ['filter' => 'guest']);
$routes->post('login', 'AuthController::attemptLogin', ['filter' => 'guest']);
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

// F09 Dashboard
$routes->get('dashboard', 'DashboardController::index', ['filter' => 'auth']);

// F02 Master Data
$routes->get('master/produk', 'Master\ProductController::index', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->get('master/produk/tambah', 'Master\ProductController::create', ['filter' => ['auth', 'role:admin']]);
$routes->post('master/produk/simpan', 'Master\ProductController::store', ['filter' => ['auth', 'role:admin']]);
$routes->get('master/produk/edit/(:num)', 'Master\ProductController::edit/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('master/produk/update/(:num)', 'Master\ProductController::update/$1', ['filter' => ['auth', 'role:admin']]);

$routes->get('master/kategori', 'Master\CategoryController::index', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->post('master/kategori/simpan', 'Master\CategoryController::store', ['filter' => ['auth', 'role:admin']]);
$routes->post('master/kategori/simpan-ajax', 'Master\CategoryController::storeAjax', ['filter' => ['auth', 'role:admin']]);

$routes->get('master/satuan', 'Master\UnitController::index', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->post('master/satuan/simpan', 'Master\UnitController::store', ['filter' => ['auth', 'role:admin']]);
$routes->post('master/satuan/simpan-ajax', 'Master\UnitController::storeAjax', ['filter' => ['auth', 'role:admin']]);

$routes->get('master/pemasok', 'Master\SupplierController::index', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->post('master/pemasok/simpan', 'Master\SupplierController::store', ['filter' => ['auth', 'role:admin']]);

$routes->get('master/pelanggan', 'Master\CustomerController::index', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->post('master/pelanggan/simpan', 'Master\CustomerController::store', ['filter' => ['auth', 'role:admin']]);

// F03 Pembelian
$routes->get('pembelian', 'PurchaseController::index', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->get('pembelian/tambah', 'PurchaseController::create', ['filter' => ['auth', 'role:admin']]);
$routes->post('pembelian/simpan', 'PurchaseController::store', ['filter' => ['auth', 'role:admin']]);
$routes->get('pembelian/(:num)', 'PurchaseController::show/$1', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->post('pembelian/(:num)/setujui', 'PurchaseController::approve/$1', ['filter' => ['auth', 'role:pemilik']]);

// F04 Penjualan / POS
$routes->get('pos', 'PosController::index', ['filter' => ['auth', 'role:kasir,admin']]);
$routes->post('pos/simpan', 'PosController::store', ['filter' => ['auth', 'role:kasir']]);

$routes->get('kasir/shift', 'ShiftController::index', ['filter' => ['auth', 'role:kasir,admin,pemilik']]);
$routes->post('kasir/shift/buka', 'ShiftController::open', ['filter' => ['auth', 'role:kasir']]);
$routes->post('kasir/shift/(:num)/tutup', 'ShiftController::close/$1', ['filter' => ['auth', 'role:kasir,pemilik']]);

$routes->get('penjualan', 'SaleController::index', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->get('penjualan/(:num)', 'SaleController::show/$1', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->get('penjualan/(:num)/nota', 'SaleController::receipt/$1', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->get('penjualan/(:num)/faktur', 'SaleController::invoice/$1', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->get('penjualan/(:num)/surat-jalan', 'SaleController::deliveryNote/$1', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);

// F05 Persediaan
$routes->get('persediaan/stok', 'InventoryController::stocks', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->get('persediaan/mutasi', 'InventoryController::movements', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->get('persediaan/kartu-stok/(:num)', 'InventoryController::stockCard/$1', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->get('persediaan/opname', 'StockOpnameController::index', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->get('persediaan/opname/tambah', 'StockOpnameController::create', ['filter' => ['auth', 'role:admin']]);
$routes->post('persediaan/opname/simpan', 'StockOpnameController::store', ['filter' => ['auth', 'role:admin']]);
$routes->get('persediaan/opname/(:num)', 'StockOpnameController::show/$1', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->post('persediaan/opname/(:num)/setujui', 'StockOpnameController::approve/$1', ['filter' => ['auth', 'role:pemilik']]);

// Retur & Koreksi
$routes->get('retur', 'ReturnController::index', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->get('retur/tambah', 'ReturnController::create', ['filter' => ['auth', 'role:kasir,admin']]);
$routes->get('retur/transaksi-items', 'ReturnController::originItems', ['filter' => ['auth', 'role:kasir,admin']]);
$routes->post('retur/simpan', 'ReturnController::store', ['filter' => ['auth', 'role:kasir,admin']]);
$routes->get('retur/(:num)', 'ReturnController::show/$1', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->post('retur/(:num)/proses', 'ReturnController::process/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('retur/(:num)/setujui', 'ReturnController::approve/$1', ['filter' => ['auth', 'role:pemilik']]);

// F06 Utang & Piutang
$routes->get('piutang', 'ReceivableController::index', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->get('piutang/(:num)', 'ReceivableController::show/$1', ['filter' => ['auth', 'role:pemilik,admin,kasir']]);
$routes->post('piutang/(:num)/bayar', 'ReceivableController::pay/$1', ['filter' => ['auth', 'role:admin,kasir']]);

$routes->get('utang', 'PayableController::index', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->get('utang/(:num)', 'PayableController::show/$1', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->post('utang/(:num)/bayar', 'PayableController::pay/$1', ['filter' => ['auth', 'role:admin']]);

// F07 Pembukuan & Kas
$routes->get('keuangan/kas', 'Finance\CashController::index', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->post('keuangan/kas/simpan', 'Finance\CashController::store', ['filter' => ['auth', 'role:admin']]);
$routes->get('keuangan/biaya', 'Finance\ExpenseController::index', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->post('keuangan/biaya/simpan', 'Finance\ExpenseController::store', ['filter' => ['auth', 'role:admin']]);
$routes->get('keuangan/periode', 'Finance\PeriodController::index', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->post('keuangan/periode/(:num)/tutup', 'Finance\PeriodController::close/$1', ['filter' => ['auth', 'role:pemilik,admin']]);

// F08 Laporan
$routes->get('laporan/penjualan', 'ReportController::sales', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->get('laporan/pembelian', 'ReportController::purchases', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->get('laporan/stok', 'ReportController::inventory', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->get('laporan/utang-piutang', 'ReportController::debts', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->get('laporan/kas', 'ReportController::cash', ['filter' => ['auth', 'role:pemilik,admin']]);
$routes->get('laporan/laba-rugi', 'ReportController::profitLoss', ['filter' => ['auth', 'role:pemilik,admin']]);

// F01 Pengguna & Audit
$routes->get('pengguna', 'UserController::index', ['filter' => ['auth', 'role:pemilik']]);
$routes->get('pengguna/tambah', 'UserController::create', ['filter' => ['auth', 'role:pemilik']]);
$routes->post('pengguna/simpan', 'UserController::store', ['filter' => ['auth', 'role:pemilik']]);
$routes->get('pengguna/edit/(:num)', 'UserController::edit/$1', ['filter' => ['auth', 'role:pemilik']]);
$routes->post('pengguna/update/(:num)', 'UserController::update/$1', ['filter' => ['auth', 'role:pemilik']]);
$routes->get('audit-log', 'AuditLogController::index', ['filter' => ['auth', 'role:pemilik']]);
$routes->get('pengaturan/backup', 'BackupController::index', ['filter' => ['auth', 'role:pemilik']]);
$routes->get('pengaturan/backup/download', 'BackupController::download', ['filter' => ['auth', 'role:pemilik']]);
