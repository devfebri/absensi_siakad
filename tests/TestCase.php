<?php

namespace Tests;

use App\Providers\AppServiceProvider;
use App\Support\SekolahSaatIni;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pengaman terpenting: test menghapus seluruh tabel database, jadi hanya boleh berjalan di database test.
     * Dicek sebelum RefreshDatabase bekerja (juga melindungi bila konfigurasi ter-cache mengarah ke database SIAKAD).
     */
    public function createApplication()
    {
        $app = parent::createApplication();
        $koneksi = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$koneksi}.database");

        if ($database !== AppServiceProvider::DATABASE_TEST) {
            throw new RuntimeException("Test dibatalkan: database aktif '{$database}', seharusnya ".AppServiceProvider::DATABASE_TEST.'. Jalankan "php artisan config:clear".');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        SekolahSaatIni::set(null);
    }
}
