<?php

namespace Tests\Feature;

use App\Enums\AnimalStatus;
use App\Enums\AnimalType;
use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Animal;
use App\Models\FeeRule;
use App\Models\Order;
use App\Models\PaymentInvoice;
use App\Models\PeternakProfile;
use App\Models\PriceTier;
use App\Models\Region;
use App\Models\SavingsPlan;
use App\Models\ServiceZone;
use App\Models\Setting;
use App\Models\SlaughterQuota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AllFeaturesSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('min_age_months', ['kambing' => 12, 'domba' => 12, 'sapi' => 24]);
        Setting::set('reservation_hours', 24);
        Setting::set('invoice_expiry_hours', 24);
        Setting::set('report_deadline_hours', 48);
        Setting::set('auto_confirm_hours', 48);
        Setting::set('idul_adha_date', '2027-06-16');
        Setting::set('purchase_window_sembelih_tim', [
            'open_at' => now()->subDay()->toIso8601String(),
            'close_at' => now()->addDays(30)->toIso8601String(),
        ]);
        Setting::set('purchase_window_kirim_hidup', [
            'open_at' => now()->subDay()->toIso8601String(),
            'close_at' => now()->addDays(30)->toIso8601String(),
        ]);
    }

    public function test_all_public_and_pwa_routes_work(): void
    {
        $this->get('/')->assertOk();
        $this->get('/katalog')->assertOk();
        $this->get('/faq')->assertOk();
        $this->get('/ketentuan')->assertOk();
        $this->get('/hubungi')->assertOk();
        $this->get('/masuk')->assertOk();
        $this->get('/daftar')->assertOk();

        // Ziggy URL must stay HTTP in non-secure local/testing env so php artisan serve login/register works
        $this->get('/masuk')
            ->assertSee('http:\/\/localhost', false)
            ->assertDontSee('https:\/\/localhost', false);
    }

    public function test_penabung_end_to_end_pages_and_flows(): void
    {
        Storage::fake('public');

        $region = Region::create(['province' => 'Jawa Barat', 'city' => 'Kabupaten Garut', 'is_active' => true]);
        ServiceZone::create([
            'region_id' => $region->id,
            'supports_sembelih_tim' => true,
            'supports_kirim_hidup' => true,
            'delivery_fee' => 100000,
            'is_active' => true,
        ]);
        FeeRule::create([
            'animal_type' => AnimalType::DOMBA,
            'fee_slaughter' => 250000,
            'fee_distribution' => 150000,
            'commission_peternak' => 100000,
        ]);
        $tier = PriceTier::create([
            'name' => 'standar',
            'min_price' => 3000000,
            'max_price' => 6000000,
            'sort_order' => 1,
        ]);

        $peternakUser = User::factory()->create(['role' => Role::PETERNAK, 'is_active' => true]);
        $profile = PeternakProfile::create([
            'user_id' => $peternakUser->id,
            'farm_name' => 'Kandang Smoke Test',
            'address' => 'Jl. Smoke Test',
            'region_id' => $region->id,
            'status' => 'terverifikasi',
        ]);
        $animal = Animal::create([
            'peternak_profile_id' => $profile->id,
            'title' => 'Domba Garut Smoke Test',
            'type' => AnimalType::DOMBA,
            'age_months' => 15,
            'weight_kg' => 35.0,
            'health_notes' => 'Sehat sempurna.',
            'price' => 3000000,
            'region_id' => $region->id,
            'status' => AnimalStatus::TAYANG,
        ]);

        $penabung = User::factory()->create(['role' => Role::PENABUNG, 'is_active' => true]);

        // Visit all main penabung pages including /notifikasi
        $this->actingAs($penabung)->get('/beranda')->assertOk();
        $this->actingAs($penabung)->get('/rencana')->assertOk();
        $this->actingAs($penabung)->get('/rencana/buat')->assertOk();
        $this->actingAs($penabung)->get('/katalog')->assertOk();
        $this->actingAs($penabung)->get("/katalog/{$animal->id}")->assertOk();
        $this->actingAs($penabung)->get('/pesanan')->assertOk();
        $this->actingAs($penabung)->get('/tiket')->assertOk();
        $this->actingAs($penabung)->get('/tiket/buat')->assertOk();
        $this->actingAs($penabung)->get('/pengumuman')->assertOk();
        $this->actingAs($penabung)->get('/notifikasi')->assertOk();
        $this->actingAs($penabung)->get('/akun')->assertOk();

        // Create savings plan
        $this->actingAs($penabung)->post('/rencana', [
            'name' => 'Rencana Domba Smoke',
            'tier_id' => $tier->id,
            'target_amount' => 4000000,
            'target_year' => (int) date('Y'),
            'monthly_amount' => 500000,
            'autodebet_enabled' => true,
            'autodebet_day' => 10,
        ])->assertRedirect();

        $plan = SavingsPlan::where('user_id', $penabung->id)->firstOrFail();

        // Visit plan detail, deposit page, withdraw page
        $this->actingAs($penabung)->get("/rencana/{$plan->id}")->assertOk();
        $this->actingAs($penabung)->get("/rencana/{$plan->id}/setor")->assertOk();
        $this->actingAs($penabung)->get("/rencana/{$plan->id}/tarik")->assertOk();

        // Create deposit invoice & simulate pay
        $this->actingAs($penabung)->post("/rencana/{$plan->id}/setor", [
            'amount' => 4500000,
        ])->assertRedirect();

        $invoice = PaymentInvoice::where('savings_plan_id', $plan->id)->firstOrFail();
        $this->actingAs($penabung)->get("/tagihan/{$invoice->id}")->assertOk();
        $this->actingAs($penabung)->post("/tagihan/{$invoice->id}/simulasi-berhasil")->assertRedirect();

        $plan->refresh();
        $this->assertEquals(4500000, $plan->balance_cached);

        // Withdraw small amount
        $this->actingAs($penabung)->post("/rencana/{$plan->id}/tarik", [
            'amount' => 100000,
            'reason' => 'Uji tarik dana',
        ])->assertRedirect();

        $plan->refresh();
        $this->assertEquals(4400000, $plan->balance_cached);

        // Reserve & confirm order
        $this->actingAs($penabung)->get("/beli/{$animal->id}")->assertOk();
        $this->actingAs($penabung)->post("/beli/{$animal->id}/reservasi", [
            'savings_plan_id' => $plan->id,
            'region_id' => $region->id,
            'method' => OrderMethod::SEMBELIH_TIM->value,
        ])->assertRedirect();

        $order = Order::where('user_id', $penabung->id)->firstOrFail();
        $this->actingAs($penabung)->get("/pesanan/{$order->id}")->assertOk();

        $this->actingAs($penabung)->post("/pesanan/{$order->id}/konfirmasi", [
            'wakalah_agreed' => true,
            'distribution_note' => 'Untuk fakir miskin sekitar',
        ])->assertRedirect();

        $order->refresh();
        $this->assertEquals(OrderStatus::DIKONFIRMASI, $order->status);
    }

    public function test_peternak_end_to_end_pages_and_flows(): void
    {
        Storage::fake('public');

        $region = Region::create(['province' => 'Jawa Barat', 'city' => 'Kabupaten Garut', 'is_active' => true]);
        $peternak = User::factory()->create(['role' => Role::PETERNAK, 'is_active' => true]);
        PeternakProfile::create([
            'user_id' => $peternak->id,
            'farm_name' => 'Peternakan Uji',
            'address' => 'Jl. Kandang 1',
            'region_id' => $region->id,
            'status' => 'terverifikasi',
        ]);

        $this->actingAs($peternak)->get('/peternak/beranda')->assertOk();
        $this->actingAs($peternak)->get('/peternak/profil')->assertOk();
        $this->actingAs($peternak)->get('/peternak/hewan')->assertOk();
        $this->actingAs($peternak)->get('/peternak/hewan/buat')->assertOk();
        $this->actingAs($peternak)->get('/peternak/pesanan')->assertOk();
        $this->actingAs($peternak)->get('/peternak/payout')->assertOk();
        $this->actingAs($peternak)->get('/peternak/pembayaran')->assertOk();
        $this->actingAs($peternak)->get('/peternak/bantuan')->assertOk();
        $this->actingAs($peternak)->get('/peternak/pengumuman')->assertOk();

        // Create animal
        $this->actingAs($peternak)->post('/peternak/hewan', [
            'title' => 'Kambing Etawa Uji',
            'type' => AnimalType::KAMBING->value,
            'age_months' => 14,
            'weight_kg' => 32.5,
            'price' => 3200000,
            'region_id' => $region->id,
            'health_notes' => 'Sehat sempurna',
            'photos' => [
                UploadedFile::fake()->image('p1.jpg'),
                UploadedFile::fake()->image('p2.jpg'),
                UploadedFile::fake()->image('p3.jpg'),
            ],
            'video' => UploadedFile::fake()->create('video.mp4', 500, 'video/mp4'),
        ])->assertRedirect('/peternak/hewan');

        $animal = Animal::where('title', 'Kambing Etawa Uji')->firstOrFail();
        $this->actingAs($peternak)->get("/peternak/hewan/{$animal->id}/edit")->assertOk();
    }

    public function test_admin_panel_all_resources_are_accessible(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN, 'is_active' => true]);

        $routes = [
            '/admin',
            '/admin/service-zones',
            '/admin/fee-rules',
            '/admin/slaughter-quotas',
            '/admin/peternak-profiles',
            '/admin/animals',
            '/admin/settings',
            '/admin/orders',
            '/admin/tickets',
            '/admin/announcements',
            '/admin/payouts',
            '/admin/ledger-entries',
            '/admin/contact-messages',
            '/admin/audit-logs',
            '/admin/report-page',
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin)->get($url)->assertSuccessful();
        }
    }
}
