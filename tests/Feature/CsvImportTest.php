<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use Livewire\Livewire;
use App\Livewire\Admin\InventoryManagement;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CsvImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
    }

    public function test_csv_import()
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);

        $uploadedFile = UploadedFile::fake()->createWithContent('sample_products.csv',
            "name,sku,barcode,category,cost_price,selling_price,stock_quantity,unit\nTest Apples,TEST-CSV,1234567890123,Fruit,5,10,20,pcs\n"
        );
        // Test the Livewire component
        Livewire::test(InventoryManagement::class)
            ->set('csvFile', $uploadedFile)
            ->call('importCsv')
            ->assertHasNoErrors()
            ;
        $this->assertNull(session('error'), (string)session('error'));

        // Check if products were actually imported
        $this->assertTrue(Product::where('sku', 'TEST-CSV')->exists());
    }
}
