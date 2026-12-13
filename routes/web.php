<?php

use App\Http\Controllers\KatalogController;
use App\Http\Controllers\Penabung\BerandaController;
use App\Http\Controllers\Penabung\InvoiceController;
use App\Http\Controllers\Penabung\OrderController as PenabungOrderController;
use App\Http\Controllers\Penabung\PlanController;
use App\Http\Controllers\Penabung\TicketController as PenabungTicketController;
use App\Http\Controllers\Peternak\HewanController;
use App\Http\Controllers\Peternak\OrderController as PeternakOrderController;
use App\Http\Controllers\Peternak\ProfilController;
use App\Http\Controllers\Peternak\TicketController as PeternakTicketController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| PWA Manifest & Service Worker
|--------------------------------------------------------------------------
*/
Route::get('/manifest.webmanifest', function () {
    $path = public_path('build/manifest.webmanifest');
    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/manifest+json; charset=utf-8',
        'Cache-Control' => 'no-cache',
    ]);
})->name('pwa.manifest');

Route::get('/sw.js', function () {
    $path = public_path('build/sw.js');
    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
        'Service-Worker-Allowed' => '/',
    ]);
})->name('pwa.sw');

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicController::class, 'landing'])->name('landing');
Route::get('/faq', [PublicController::class, 'faq'])->name('faq');
Route::get('/ketentuan', [PublicController::class, 'ketentuan'])->name('ketentuan');
Route::get('/hubungi', [PublicController::class, 'hubungi'])->name('hubungi');
Route::post('/hubungi', [PublicController::class, 'storeContact'])->name('hubungi.store');

Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
Route::get('/katalog/{animal}', [KatalogController::class, 'show'])->name('katalog.show');

/*
|--------------------------------------------------------------------------
| Dashboard Redirect Route
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', function (Request $request) {
    $user = $request->user();
    if ($user->isPeternak()) {
        return redirect()->route('peternak.beranda');
    }
    if ($user->isAdmin()) {
        return redirect('/admin');
    }

    return redirect()->route('beranda');
})->middleware(['auth'])->name('dashboard');

/*
|--------------------------------------------------------------------------
| Penabung Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:penabung'])->group(function () {
    Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');

    Route::get('/rencana', [PlanController::class, 'index'])->name('rencana.index');
    Route::get('/rencana/buat', [PlanController::class, 'create'])->name('rencana.create');
    Route::post('/rencana', [PlanController::class, 'store'])->name('rencana.store');
    Route::get('/rencana/{plan}', [PlanController::class, 'show'])->name('rencana.show');
    Route::get('/rencana/{plan}/setor', [PlanController::class, 'setor'])->name('rencana.setor');
    Route::post('/rencana/{plan}/setor', [PlanController::class, 'processSetor'])->name('rencana.setor.process');
    Route::get('/rencana/{plan}/tarik', [PlanController::class, 'tarik'])->name('rencana.tarik');
    Route::post('/rencana/{plan}/tarik', [PlanController::class, 'processTarik'])->name('rencana.tarik.process');
    Route::post('/rencana/{plan}/autodebet', [PlanController::class, 'updateAutodebet'])->name('rencana.autodebet');

    Route::get('/tagihan/{invoice}', [InvoiceController::class, 'show'])->name('tagihan.show');
    Route::post('/tagihan/{invoice}/simulasi-berhasil', [InvoiceController::class, 'simulatePay'])->name('tagihan.simulasi.berhasil');
    Route::post('/tagihan/{invoice}/simulasi-gagal', [InvoiceController::class, 'simulateFail'])->name('tagihan.simulasi.gagal');

    // Alur Pemesanan & Pembelian (Fase 5 & Fase 6)
    Route::get('/beli/{animal}', [PenabungOrderController::class, 'create'])->name('order.create');
    Route::post('/beli/{animal}/reservasi', [PenabungOrderController::class, 'reserve'])->name('order.reserve');
    Route::get('/pesanan', [PenabungOrderController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/{order}', [PenabungOrderController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan/{order}/konfirmasi', [PenabungOrderController::class, 'confirm'])->name('pesanan.confirm');
    Route::get('/pesanan/{order}/sukses', [PenabungOrderController::class, 'sukses'])->name('pesanan.sukses');
    Route::post('/pesanan/{order}/batal', [PenabungOrderController::class, 'cancel'])->name('pesanan.cancel');
    Route::post('/pesanan/{order}/selesai', [PenabungOrderController::class, 'complete'])->name('pesanan.complete');

    // Tiket & Pusat Bantuan (Fase 7)
    Route::get('/tiket', [PenabungTicketController::class, 'index'])->name('tiket.index');
    Route::get('/tiket/buat', [PenabungTicketController::class, 'create'])->name('tiket.create');
    Route::post('/tiket', [PenabungTicketController::class, 'store'])->name('tiket.store');
    Route::get('/tiket/{ticket}', [PenabungTicketController::class, 'show'])->name('tiket.show');
    Route::post('/tiket/{ticket}/balas', [PenabungTicketController::class, 'reply'])->name('tiket.reply');

    // Pengumuman Musim Penabung (Fase 7)
    Route::get('/pengumuman', function () {
        $announcements = Announcement::forAudience('penabung')->latest()->paginate(10);
        return Inertia::render('Penabung/Pengumuman', ['announcements' => $announcements]);
    })->name('pengumuman');

    Route::get('/akun', function (Request $request) {
        return Inertia::render('Penabung/Akun');
    })->name('akun');

    Route::get('/notifikasi', function (Request $request) {
        $notifications = $request->user()->notifications()->latest()->limit(50)->get()->map(function ($n) {
            return [
                'id' => $n->id,
                'title' => $n->data['title'] ?? 'Pemberitahuan',
                'body' => $n->data['body'] ?? ($n->data['message'] ?? ''),
                'url' => $n->data['url'] ?? null,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at->format('d M Y H:i'),
            ];
        });

        return Inertia::render('Penabung/Notifikasi', [
            'notifications' => $notifications,
        ]);
    })->name('notifikasi');

    Route::post('/notifikasi/baca-semua', function (Request $request) {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    })->name('notifikasi.read-all');

    Route::post('/notifikasi/{id}/baca', function (Request $request, string $id) {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return back();
    })->name('notifikasi.read');
});

/*
|--------------------------------------------------------------------------
| Peternak Routes
|--------------------------------------------------------------------------
*/
Route::prefix('peternak')->name('peternak.')->middleware(['auth', 'role:peternak'])->group(function () {
    Route::get('/beranda', function () {
        return Inertia::render('Peternak/Beranda');
    })->name('beranda');

    Route::get('/profil', [ProfilController::class, 'show'])->name('profil');
    Route::post('/profil', [ProfilController::class, 'update'])->name('profil.update');

    Route::get('/hewan', [HewanController::class, 'index'])->name('hewan.index');
    Route::get('/hewan/buat', [HewanController::class, 'create'])->name('hewan.create');
    Route::post('/hewan', [HewanController::class, 'store'])->name('hewan.store');
    Route::get('/hewan/{animal}/edit', [HewanController::class, 'edit'])->name('hewan.edit');
    Route::match(['put', 'patch'], '/hewan/{animal}', [HewanController::class, 'update'])->name('hewan.update');

    // Pesanan & Payout Peternak (Fase 5 & Fase 6 - BR-10, BR-13)
    Route::get('/pesanan', [PeternakOrderController::class, 'index'])->name('pesanan.index');
    Route::post('/pesanan/{order}/siap', [PeternakOrderController::class, 'markReady'])->name('pesanan.ready');
    Route::post('/pesanan/{order}/catatan', [PeternakOrderController::class, 'addNote'])->name('pesanan.note');
    Route::get('/payout', [PeternakOrderController::class, 'payoutIndex'])->name('payout.index');
    Route::get('/pembayaran', [PeternakOrderController::class, 'payoutIndex'])->name('pembayaran.index');

    // Bantuan & Pengumuman Peternak (Fase 7)
    Route::get('/bantuan', [PeternakTicketController::class, 'index'])->name('bantuan');
    Route::post('/bantuan', [PeternakTicketController::class, 'store'])->name('bantuan.store');
    Route::post('/bantuan/{ticket}/balas', [PeternakTicketController::class, 'reply'])->name('bantuan.reply');

    Route::get('/pengumuman', function () {
        $announcements = Announcement::forAudience('peternak')->latest()->paginate(10);
        return Inertia::render('Peternak/Pengumuman', ['announcements' => $announcements]);
    })->name('pengumuman');
});

/*
|--------------------------------------------------------------------------
| Profile Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
