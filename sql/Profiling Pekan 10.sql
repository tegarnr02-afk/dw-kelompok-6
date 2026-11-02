SELECT 'salesorderheader' AS nama_tabel, COUNT(*) AS jumlah_baris FROM sales.salesorderheader
UNION ALL
SELECT 'salespersonquotahistory', COUNT(*) FROM sales.salespersonquotahistory
UNION ALL
SELECT 'salesperson', COUNT(*) FROM sales.salesperson
UNION ALL
SELECT 'salesterritory', COUNT(*) FROM sales.salesterritory;

-- ===================================================
-- SKRIP DATA PROFILING PEKAN 10: KINERJA SALES VS TARGET
-- Database Source: PostgreSQL (adventureworks)
-- ===================================================

-- 1. Profiling Tabel Target Quota History (salespersonquotahistory)
SELECT 
    COUNT(*) AS total_baris_target,
    COUNT(businessentityid) AS non_null_salesperson,
    COUNT(quotadate) AS non_null_quotadate,
    COUNT(salesquota) AS non_null_salesquota,
    MIN(quotadate) AS periode_target_terawal,
    MAX(quotadate) AS periode_target_terakhir
FROM sales.salespersonquotahistory;

-- 2. Profiling Tabel Realisasi Transaksi Penjualan (salesorderheader)
SELECT 
    COUNT(*) AS total_transaksi,
    COUNT(salespersonid) AS transaksi_dengan_salesperson,
    COUNT(*) - COUNT(salespersonid) AS transaksi_online_tanpa_salesperson,
    MIN(orderdate) AS order_terawal,
    MAX(orderdate) AS order_terakhir,
    SUM(subtotal) AS total_nominal_penjualan
FROM sales.salesorderheader;

-- 3. Profiling Tabel Master Sales Person (salesperson)
SELECT 
    COUNT(*) AS total_salesperson,
    COUNT(territoryid) AS salesperson_dengan_wilayah,
    COUNT(*) - COUNT(territoryid) AS salesperson_tanpa_wilayah
FROM sales.salesperson;

-- 4. Profiling Tabel Wilayah Penjualan (salesterritory)
SELECT 
    COUNT(*) AS total_wilayah,
    COUNT(DISTINCT "group") AS total_kelompok_wilayah
FROM sales.salesterritory;

-- 5. Rekonsiliasi Jumlah Baris Data 4 Tabel Utama
SELECT 'salesorderheader' AS nama_tabel, COUNT(*) AS jumlah_baris FROM sales.salesorderheader
UNION ALL
SELECT 'salespersonquotahistory', COUNT(*) FROM sales.salespersonquotahistory
UNION ALL
SELECT 'salesperson', COUNT(*) FROM sales.salesperson
UNION ALL
SELECT 'salesterritory', COUNT(*) FROM sales.salesterritory;