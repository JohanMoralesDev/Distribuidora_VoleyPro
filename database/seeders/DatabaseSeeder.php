<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\Customer;
use App\Models\Product;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@volleypro.com'],
            ['name'=>'Administrador VolleyPro','password'=>Hash::make('password'),'role'=>'administrador','is_active'=>true,'email_verified_at'=>now()]
        );

        $category = Category::firstOrCreate(['name'=>'Balones'], ['description'=>'Balones deportivos','is_active'=>true]);
        $supplier = Supplier::firstOrCreate(['email'=>'ventas@deportesco.com'], [
            'name'=>'Deportes Colombia S.A.S.',
            'document'=>'900123456',
            'phone'=>'6015551000',
            'address'=>'Bogota',
            'is_active'=>true,
        ]);

        Customer::firstOrCreate(['document'=>'10203040'], [
            'name'=>'Club Deportivo Central',
            'email'=>'compras@clubcentral.com',
            'phone'=>'3005550101',
            'address'=>'Calle 10 #20-30',
            'is_active'=>true,
        ]);

        Product::updateOrCreate(['sku'=>'BAL-VOL-001'], [
            'category_id'=>$category->id,'supplier_id'=>$supplier->id,
            'name'=>'Balon de voleibol profesional','description'=>'Balon oficial de entrenamiento',
            'price'=>180000,'sale_price'=>165000,'stock'=>25,'minimum_stock'=>5,'is_active'=>true,
        ]);
    }
}
