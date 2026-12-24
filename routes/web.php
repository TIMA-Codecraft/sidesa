<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BudgetController as AdminBudgetController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FamilyController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\LetterRequestController;
use App\Http\Controllers\Admin\LetterTemplateController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PopulationReportController;
use App\Http\Controllers\Admin\PpidDocumentController;
use App\Http\Controllers\Admin\PpidObjectionController;
use App\Http\Controllers\Admin\PpidRequestController;
use App\Http\Controllers\Admin\PpidSettingController;
use App\Http\Controllers\Admin\ResidentController;
use App\Http\Controllers\Admin\ResidentMutationController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\ThemeSettingController as AdminThemeSettingController;
use App\Http\Controllers\Admin\TteSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VillageBoundaryController as AdminVillageBoundaryController;
use App\Http\Controllers\Admin\VillageFacilityController as AdminVillageFacilityController;
use App\Http\Controllers\Admin\WilayahApiController;
use App\Http\Controllers\Auth\CitizenRegisterController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Citizen\CitizenLetterController;
use App\Http\Controllers\InstallerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\ArticleController as PublicArticleController;
use App\Http\Controllers\Public\BudgetController as PublicBudgetController;
use App\Http\Controllers\Public\GalleryController as PublicGalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\LetterVerificationController;
use App\Http\Controllers\Public\MapController as PublicMapController;
use App\Http\Controllers\Public\PageController as PublicPageController;
use App\Http\Controllers\Public\PpidController as PublicPpidController;
use App\Http\Controllers\Public\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - SiDesa (Sistem Informasi Desa)
|--------------------------------------------------------------------------
*/

// --- Rute Wizard Instalasi Sistem (Mirip WordPress Installer) ---
Route::prefix('install')->name('installer.')->middleware('redirect.installed')->group(function (): void {
    Route::get('/', [InstallerController::class, 'index'])->name('index');
    Route::get('/database', [InstallerController::class, 'database'])->name('database');
    Route::post('/database', [InstallerController::class, 'storeDatabase'])->name('database.store');
    Route::get('/setup', [InstallerController::class, 'setup'])->name('setup');
    Route::post('/process', [InstallerController::class, 'process'])->name('process');
    Route::get('/completed', [InstallerController::class, 'completed'])->name('completed');

    // API Wilayah untuk Wizard Installer
    Route::prefix('wilayah')->name('wilayah.')->group(function (): void {
        Route::get('/provinces', [InstallerController::class, 'wilayahProvinces'])->name('provinces');
        Route::get('/regencies/{provinceCode}', [InstallerController::class, 'wilayahRegencies'])->name('regencies');
        Route::get('/districts/{regencyCode}', [InstallerController::class, 'wilayahDistricts'])->name('districts');
        Route::get('/villages/{districtCode}', [InstallerController::class, 'wilayahVillages'])->name('villages');
    });
});

// --- Rute Publik (Portal Desa, Berita CMS, Halaman Profil, Galeri & Verifikasi Dokumen) ---
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/berita', [PublicArticleController::class, 'index'])->name('articles.index');
Route::get('/berita/{slug}', [PublicArticleController::class, 'show'])->name('articles.show');
Route::get('/pengumuman', [PublicArticleController::class, 'announcements'])->name('articles.announcements');
Route::get('/kategori/{slug}', [PublicArticleController::class, 'category'])->name('articles.category');
Route::get('/halaman/{slug}', [PublicPageController::class, 'show'])->name('pages.show');
Route::get('/galeri', [PublicGalleryController::class, 'index'])->name('galleries.index');
Route::get('/galeri/{slug}', [PublicGalleryController::class, 'show'])->name('galleries.show');
Route::get('/apbdes', [PublicBudgetController::class, 'index'])->name('budgets.index');
Route::get('/peta', [PublicMapController::class, 'index'])->name('map.index');
Route::get('/verify/letter/{qrToken}', [LetterVerificationController::class, 'verify'])->name('verify.letter');

// --- Layanan PPID Desa (Keterbukaan Informasi Publik - UU 14/2008 & Perki 1/2018) ---
Route::prefix('ppid')->name('public.ppid.')->group(function (): void {
    Route::get('/', [PublicPpidController::class, 'index'])->name('index');
    Route::get('/dokumen', [PublicPpidController::class, 'documents'])->name('documents');
    Route::get('/dokumen/{publicDocument}/download', [PublicPpidController::class, 'downloadDocument'])->name('documents.download');
    Route::get('/permohonan', [PublicPpidController::class, 'createRequest'])->name('requests.create');
    Route::post('/permohonan', [PublicPpidController::class, 'storeRequest'])->name('requests.store');
    Route::get('/tracking', [PublicPpidController::class, 'tracking'])->name('tracking');
    Route::post('/tracking', [PublicPpidController::class, 'checkTracking'])->name('tracking.check');
    Route::get('/tracking/{ticket}', [PublicPpidController::class, 'showTracking'])->name('tracking.show');
    Route::get('/keberatan/{ticket}', [PublicPpidController::class, 'createObjection'])->name('objections.create');
    Route::post('/keberatan/{ticket}', [PublicPpidController::class, 'storeObjection'])->name('objections.store');
});

// --- Rute Otentikasi ---
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
    Route::get('/register', [CitizenRegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [CitizenRegisterController::class, 'register'])->name('register.post');
});
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// --- Rute Profil Pengguna (Semua Akun Terotentikasi) ---
Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// --- Rute Layanan Mandiri Warga ---
Route::prefix('citizen')
    ->name('citizen.')
    ->middleware(['auth'])
    ->group(function (): void {
        Route::get('/letters', [CitizenLetterController::class, 'index'])->name('letters.index');
        Route::get('/letters/create', [CitizenLetterController::class, 'create'])->name('letters.create');
        Route::post('/letters', [CitizenLetterController::class, 'store'])->name('letters.store');
        Route::get('/letters/{letterRequest}', [CitizenLetterController::class, 'show'])->name('letters.show');
        Route::get('/letters/{letterRequest}/pdf', [CitizenLetterController::class, 'downloadPdf'])->name('letters.pdf');
    });

// --- Rute Khusus Admin / Aparatur Desa / RT ---
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function (): void {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');

        // Manajemen Kependudukan (Buku Induk)
        Route::get('/families/{family}/pdf', [FamilyController::class, 'downloadPdf'])->name('families.pdf');
        Route::resource('families', FamilyController::class);
        Route::post('/residents/{resident}/create-account', [ResidentController::class, 'createAccount'])->name('residents.create-account');
        Route::resource('residents', ResidentController::class);

        // Mutasi Penduduk
        Route::get('/mutations', [ResidentMutationController::class, 'index'])->name('mutations.index');
        Route::get('/mutations/create', [ResidentMutationController::class, 'create'])->name('mutations.create');
        Route::post('/mutations', [ResidentMutationController::class, 'store'])->name('mutations.store');

        // Laporan & Statistik Kependudukan
        Route::get('/reports/population', [PopulationReportController::class, 'index'])->name('reports.population');

        // Layanan E-Surat Desa
        Route::get('/letter-templates/{letterTemplate}/preview', [LetterTemplateController::class, 'preview'])->name('letter-templates.preview');
        Route::resource('letter-templates', LetterTemplateController::class);
        Route::get('/letter-requests', [LetterRequestController::class, 'index'])->name('letter-requests.index');
        Route::get('/letter-requests/{letterRequest}', [LetterRequestController::class, 'show'])->name('letter-requests.show');
        Route::post('/letter-requests/{letterRequest}/verify-rt', [LetterRequestController::class, 'verifyRt'])->name('letter-requests.verify-rt');
        Route::post('/letter-requests/{letterRequest}/bypass-rt', [LetterRequestController::class, 'bypassRt'])->name('letter-requests.bypass-rt');
        Route::post('/letter-requests/{letterRequest}/verify-staff', [LetterRequestController::class, 'verifyStaff'])->name('letter-requests.verify-staff');
        Route::post('/letter-requests/{letterRequest}/approve-kades', [LetterRequestController::class, 'approveKades'])->name('letter-requests.approve-kades');
        Route::post('/letter-requests/{letterRequest}/reject', [LetterRequestController::class, 'reject'])->name('letter-requests.reject');
        Route::get('/letter-requests/{letterRequest}/pdf', [LetterRequestController::class, 'downloadPdf'])->name('letter-requests.pdf');

        // Audit Trail System (Audit Engine)
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');

        // CMS & Portal Publik (Berita, Kategori, Halaman Statis, Galeri, Menu & Tema)
        Route::resource('articles', AdminArticleController::class)->except(['show']);
        Route::resource('categories', AdminCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('pages', AdminPageController::class)->except(['show']);
        Route::resource('galleries', AdminGalleryController::class)->only(['index', 'store', 'show', 'destroy']);
        Route::post('/galleries/{gallery}/photos', [AdminGalleryController::class, 'storePhoto'])->name('galleries.photos.store');
        Route::delete('/galleries/{gallery}/photos/{photo}', [AdminGalleryController::class, 'destroyPhoto'])->name('galleries.photos.destroy');
        Route::resource('menus', AdminMenuController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/themes', [AdminThemeSettingController::class, 'index'])->name('themes.index');
        Route::post('/themes', [AdminThemeSettingController::class, 'update'])->name('themes.update');

        // Transparansi APBDes & Keuangan Desa
        Route::resource('budgets', AdminBudgetController::class);
        Route::post('/budgets/{budget}/items', [AdminBudgetController::class, 'storeItem'])->name('budgets.items.store');
        Route::put('/budgets/{budget}/items/{item}', [AdminBudgetController::class, 'updateItem'])->name('budgets.items.update');
        Route::delete('/budgets/{budget}/items/{item}', [AdminBudgetController::class, 'destroyItem'])->name('budgets.items.destroy');

        // Web GIS & Pemetaan Wilayah Desa
        Route::resource('boundaries', AdminVillageBoundaryController::class)->except(['create', 'show', 'edit']);
        Route::resource('facilities', AdminVillageFacilityController::class)->except(['create', 'show', 'edit']);

        // Keterbukaan Informasi Publik (PPID Desa)
        Route::resource('ppid-documents', PpidDocumentController::class)->except(['show']);
        Route::get('/ppid-requests', [PpidRequestController::class, 'index'])->name('ppid-requests.index');
        Route::get('/ppid-requests/{ppidRequest}', [PpidRequestController::class, 'show'])->name('ppid-requests.show');
        Route::post('/ppid-requests/{ppidRequest}/process', [PpidRequestController::class, 'process'])->name('ppid-requests.process');
        Route::post('/ppid-requests/{ppidRequest}/approve', [PpidRequestController::class, 'approve'])->name('ppid-requests.approve');
        Route::post('/ppid-requests/{ppidRequest}/reject', [PpidRequestController::class, 'reject'])->name('ppid-requests.reject');

        Route::get('/ppid-objections', [PpidObjectionController::class, 'index'])->name('ppid-objections.index');
        Route::get('/ppid-objections/{ppidObjection}', [PpidObjectionController::class, 'show'])->name('ppid-objections.show');
        Route::post('/ppid-objections/{ppidObjection}/respond', [PpidObjectionController::class, 'respond'])->name('ppid-objections.respond');

        Route::get('/ppid-settings', [PpidSettingController::class, 'index'])->name('ppid-settings.index');
        Route::post('/ppid-settings', [PpidSettingController::class, 'update'])->name('ppid-settings.update');

        // Pengaturan Tanda Tangan Elektronik Tersertifikasi (PSrE / BSrE BSSN)
        Route::get('/tte-settings', [TteSettingController::class, 'index'])->name('tte-settings.index');
        Route::post('/tte-settings', [TteSettingController::class, 'update'])->name('tte-settings.update');

        // Pengaturan Situs & Profil Desa
        Route::get('/settings', [SiteSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SiteSettingController::class, 'update'])->name('settings.update');

        // API Wilayah Indonesia (wilayah.id proxy & cache)
        Route::prefix('api/wilayah')->name('api.wilayah.')->group(function (): void {
            Route::get('/provinces', [WilayahApiController::class, 'provinces'])->name('provinces');
            Route::get('/regencies/{provinceCode}', [WilayahApiController::class, 'regencies'])->name('regencies');
            Route::get('/districts/{regencyCode}', [WilayahApiController::class, 'districts'])->name('districts');
            Route::get('/villages/{districtCode}', [WilayahApiController::class, 'villages'])->name('villages');
            Route::get('/all-regencies', [WilayahApiController::class, 'allRegencies'])->name('all-regencies');
        });

        // Konfigurasi Pengguna & Role (Khusus Superadmin)
        Route::middleware('role:superadmin')->group(function (): void {
            Route::patch('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
            Route::resource('users', AdminUserController::class);
            Route::get('/roles', [AdminRoleController::class, 'index'])->name('roles.index');
            Route::get('/roles/{role}', [AdminRoleController::class, 'show'])->name('roles.show');
            Route::put('/roles/{role}/permissions', [AdminRoleController::class, 'updatePermissions'])->name('roles.permissions.update');
        });
    });
