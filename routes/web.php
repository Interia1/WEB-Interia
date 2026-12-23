<?php

use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\LocalEmailVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Customer\HomeShortcutController;
use App\Http\Controllers\Customer\ShoppingController;
use App\Http\Controllers\Customer\ShoppingCartController;
use App\Http\Controllers\Internal\DashboardController;
use App\Http\Controllers\Internal\CatalogSettingsController;
use App\Http\Controllers\Internal\ProductController as InternalProductController;
use App\Http\Controllers\Internal\UserController as InternalUserController;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/assets/app.css', static function () {
    $path = public_path('css/app.css');

    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'text/css; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
})->name('assets.app-css');

Route::get('/assets/cookie-consent.js', static function () {
    $path = public_path('js/cookie-consent.js');

    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
})->name('assets.cookie-consent-js');

Route::get('/assets/site-notice.js', static function () {
    $path = public_path('js/site-notice.js');

    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
})->name('assets.site-notice-js');

Route::get('/assets/history-navigation.js', static function () {
    $path = public_path('js/history-navigation.js');

    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
})->name('assets.history-navigation-js');

Route::get('/assets/hero-media.js', static function () {
    $path = public_path('js/hero-media.js');

    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
})->name('assets.hero-media-js');

Route::get('/assets/quick-order.js', static function () {
    $path = public_path('js/quick-order.js');

    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
})->name('assets.quick-order-js');

Route::get('/assets/password-visibility.js', static function () {
    $path = public_path('js/password-visibility.js');

    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
})->name('assets.password-visibility-js');

Route::view('/', 'pages.home')->name('home');
Route::view('/o-nas', 'pages.about')->name('about');
Route::view('/galeria', 'pages.gallery')->name('gallery');
Route::view('/partneri', 'pages.partners')->name('partners');
Route::view('/i-zona', 'pages.customer.zone')->name('customer.zone');
Route::view('/akcie', 'pages.promotions')->name('promotions');
Route::view('/ceny-a-zlavy', 'pages.discounts')->name('discounts');
Route::view('/novinky', 'pages.news')->name('news');
Route::view('/sluzby', 'pages.services')->name('services');
Route::view('/katalogy', 'pages.catalogs')->name('catalogs.overview');
Route::view('/ochrana-osobnych-udajov', 'pages.legal.privacy')->name('legal.privacy');
Route::view('/obchodne-podmienky', 'pages.legal.terms')->name('legal.terms');

Route::get('/vyvoj/struktura', function () {
    return view('pages.project-structure');
})->middleware(['auth', 'verified', 'can:view-project-structure'])->name('dev.structure');

Route::middleware('guest')->group(function () {
    Route::get('/prihlasenie', [SessionController::class, 'create'])->name('login');
    Route::post('/prihlasenie', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/registracia', [RegistrationController::class, 'create'])->name('register');
    Route::post('/registracia', [RegistrationController::class, 'store'])->middleware('throttle:registration')->name('register.store');

    Route::get('/zabudnute-heslo', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/zabudnute-heslo', [PasswordResetLinkController::class, 'store'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/obnova-hesla/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/obnova-hesla', [NewPasswordController::class, 'store'])->name('password.update');
});

Route::post('/odhlasenie', [SessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/overenie-emailu', EmailVerificationPromptController::class)
    ->middleware('auth')
    ->name('verification.notice');

Route::get('/overenie-emailu/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['auth', 'signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::post('/overenie-emailu/odoslat', [EmailVerificationNotificationController::class, 'store'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

Route::post('/overenie-emailu/lokalne', LocalEmailVerificationController::class)
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.local');

// Tri časti podnikania - nové obchodné linky
Route::view('/materialy-eshop', 'pages.shop.materials')->name('materials-eshop');
Route::view('/polotovary', 'pages.shop.semifinished')->name('semifinished');
Route::view('/vyroba-na-mieru', 'pages.shop.custom-work')->name('custom-work');
Route::view('/vyroba-na-mieru/prezentacie-dielov', 'pages.shop.custom-presentations')->name('custom-work.presentations');

// Customer order summary
Route::view('/moje-objednavky', 'pages.customer.orders')
    ->middleware(['auth', 'verified'])
    ->name('customer.orders');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/moj-ucet', [AccountController::class, 'edit'])->name('customer.account.edit');
    Route::put('/moj-ucet', [AccountController::class, 'update'])->name('customer.account.update');
    Route::put('/moj-ucet/skratky', [HomeShortcutController::class, 'update'])->name('customer.home-shortcuts.update');
    Route::put('/moj-ucet/okno-galerie', [AccountController::class, 'saveGalleryWindow'])->name('customer.gallery-window.update');
    Route::delete('/moj-ucet/okno-galerie', [AccountController::class, 'resetGalleryWindow'])->name('customer.gallery-window.reset');
});

Route::prefix('interna')->name('internal.')->middleware(['auth', 'verified', 'can:access-internal'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::middleware('can:manage-catalog')->group(function () {
        Route::get('/kategorie', [CatalogSettingsController::class, 'index'])->name('catalog.index');
        Route::post('/kategorie', [CatalogSettingsController::class, 'storeCategory'])->name('catalog.store');
        Route::post('/kategorie/{category}/parametre', [CatalogSettingsController::class, 'storeParameter'])->name('catalog.parameters.store');
        Route::put('/parametre/{parameter}', [CatalogSettingsController::class, 'updateParameter'])->name('catalog.parameters.update');
    });
    Route::get('/produkty/hromadne-parametre', [InternalProductController::class, 'bulkEdit'])->middleware('can:manage-products')->name('products.bulk');
    Route::put('/produkty/hromadne-parametre', [InternalProductController::class, 'bulkUpdate'])->middleware('can:manage-products')->name('products.bulk-update');
    Route::resource('produkty', InternalProductController::class)
        ->parameters(['produkty' => 'product'])
        ->names('products')
        ->except('show')
        ->middleware('can:manage-products');
    Route::resource('pouzivatelia', InternalUserController::class)
        ->parameters(['pouzivatelia' => 'user'])
        ->names('users')
        ->except(['show', 'destroy'])
        ->middleware('can:manage-users');
});

Route::get('/admin/suhlasy/export', function () {
    $headers = [
        'Content-Type' => 'text/csv; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="suhlasy-export.csv"',
    ];

    $columns = [
        'id',
        'name',
        'email',
        'email_verified_at',
        'gdpr_consent_at',
        'gdpr_consent_ip',
        'terms_accepted_at',
        'terms_accepted_ip',
        'marketing_consent',
        'marketing_consent_at',
        'created_at',
    ];

    $callback = static function () use ($columns): void {
        $handle = fopen('php://output', 'wb');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $columns, ';');

        User::query()
            ->orderBy('id')
            ->chunk(200, static function ($users) use ($handle): void {
                foreach ($users as $user) {
                    fputcsv($handle, [
                        $user->id,
                        $user->name,
                        $user->email,
                        optional($user->email_verified_at)?->toDateTimeString(),
                        optional($user->gdpr_consent_at)?->toDateTimeString(),
                        $user->gdpr_consent_ip,
                        optional($user->terms_accepted_at)?->toDateTimeString(),
                        $user->terms_accepted_ip,
                        $user->marketing_consent ? '1' : '0',
                        optional($user->marketing_consent_at)?->toDateTimeString(),
                        optional($user->created_at)?->toDateTimeString(),
                    ], ';');
                }
            });

        fclose($handle);
    };

    return response()->stream($callback, 200, $headers);
})->middleware(['auth', 'verified', 'can:export-consents'])->name('admin.consents.export');

// Legacy routes
Route::view('/atypicka-vyroba', 'pages.custom-production')->name('custom-production');
Route::view('/materialy', 'pages.materials')->name('materials');
Route::view('/faq', 'pages.faq')->name('faq');
Route::redirect('/produkty-sluzby', '/sluzby', 301)->name('products');
Route::view('/kontakt', 'pages.contact')->name('contact');

$semifinishedCatalog = collect([
    [
        'code' => 'POL-R-001',
        'name' => 'Laserom rezaný plechový diel',
        'category' => 'rezanie',
        'category_label' => 'Rezanie',
        'material' => 'S355 oceľ / 3 mm',
        'finish' => 'Bez povrchovej úpravy',
        'lead_time' => '5-7 pracovných dní',
        'min_order' => '20 ks',
    ],
    [
        'code' => 'POL-R-002',
        'name' => 'Presný výpalok pre montážny prípravok',
        'category' => 'rezanie',
        'category_label' => 'Rezanie',
        'material' => 'Nerez 1.4301 / 4 mm',
        'finish' => 'Odstránenie otrepov',
        'lead_time' => '7 pracovných dní',
        'min_order' => '10 ks',
    ],
    [
        'code' => 'POL-O-001',
        'name' => 'Ohýbaný U-profil podľa výkresu',
        'category' => 'ohybanie',
        'category_label' => 'Ohýbanie',
        'material' => 'Hliník EN AW-5754',
        'finish' => 'Brúsenie hrán',
        'lead_time' => '6-8 pracovných dní',
        'min_order' => '30 ks',
    ],
    [
        'code' => 'POL-O-002',
        'name' => 'Ohýbaná konzola s výstuhou',
        'category' => 'ohybanie',
        'category_label' => 'Ohýbanie',
        'material' => 'DC01 oceľ / 2 mm',
        'finish' => 'Príprava na lakovanie',
        'lead_time' => '5 pracovných dní',
        'min_order' => '50 ks',
    ],
    [
        'code' => 'POL-Z-001',
        'name' => 'Zváraný rám predmontážnej jednotky',
        'category' => 'zvarence',
        'category_label' => 'Zvarence',
        'material' => 'S235 oceľové profily',
        'finish' => 'Kontrola zvarov + odhrotovanie',
        'lead_time' => '10-14 pracovných dní',
        'min_order' => '5 ks',
    ],
    [
        'code' => 'POL-P-001',
        'name' => 'Povrchovo upravený diel (komaxit)',
        'category' => 'povrch',
        'category_label' => 'Povrchová úprava',
        'material' => 'S355 oceľ / 2.5 mm',
        'finish' => 'Komaxit RAL podľa zadania',
        'lead_time' => '8-12 pracovných dní',
        'min_order' => '15 ks',
    ],
]);

Route::get('/eshop/katalog', CatalogController::class)->name('eshop.catalog.index');

Route::post('/eshop/kosik/{product:slug}', [ShoppingController::class, 'addToCart'])->name('eshop.cart.add');
Route::delete('/eshop/kosik/{product:slug}', [ShoppingController::class, 'removeFromCart'])->name('eshop.cart.remove');
Route::post('/eshop/kosik/{product:slug}/mnozstvo', [ShoppingController::class, 'adjustCartQuantity'])->name('eshop.cart.adjust');

Route::middleware('auth')->group(function () {
    Route::get('/eshop/oblubene', [ShoppingController::class, 'favorites'])->name('eshop.favorites');
    Route::post('/eshop/oblubene/{product:slug}', [ShoppingController::class, 'favorite'])->name('eshop.favorites.update');
    Route::get('/eshop/kosiky', [ShoppingCartController::class, 'index'])->name('eshop.carts.index');
    Route::post('/eshop/kosiky', [ShoppingCartController::class, 'store'])->name('eshop.carts.store');
    Route::put('/eshop/kosiky/{cart}', [ShoppingCartController::class, 'rename'])->whereNumber('cart')->name('eshop.carts.rename');
    Route::post('/eshop/kosiky/{cart}/predvoleny', [ShoppingCartController::class, 'setDefault'])->whereNumber('cart')->name('eshop.carts.default');
    Route::get('/eshop/kosiky/{cart}/odstranit', [ShoppingCartController::class, 'confirmDelete'])->whereNumber('cart')->name('eshop.carts.confirm-delete');
    Route::delete('/eshop/kosiky/{cart}', [ShoppingCartController::class, 'destroy'])->whereNumber('cart')->name('eshop.carts.destroy');
});

Route::get('/vyhladavanie/produkty', function (Request $request) {
    $search = trim((string) $request->query('q', ''));

    if (mb_strlen($search) < 2) {
        return response()->json(['products' => []]);
    }

    $products = Product::search(mb_substr($search, 0, 100))
        ->take(5)
        ->get()
        ->map(fn (Product $product) => [
            'name' => $product->name,
            'description' => $product->category_label.' · '.$product->availability,
            'url' => route('eshop.product.show', ['product' => $product], false),
        ]);

    return response()->json(['products' => $products]);
})->middleware('throttle:60,1')->name('search.products');

Route::get('/eshop/katalog/tlac', function () {
    $products = Product::query()
        ->orderBy('category_label')
        ->orderBy('name')
        ->get();

    return view('pages.catalog-print', [
        'products' => $products,
    ]);
})->name('eshop.catalog.print');

Route::get('/eshop/katalog/{category}', function (string $category) {
    $products = Product::query()
        ->where('category', $category)
        ->orderBy('name')
        ->get();

    abort_if($products->isEmpty(), 404);

    $categories = Product::query()
        ->select('category', 'category_label')
        ->orderBy('category_label')
        ->get()
        ->unique('category')
        ->values()
        ->map(fn (Product $product) => [
            'slug' => $product->category,
            'label' => $product->category_label,
        ]);

    return view('pages.catalog-category', [
        'products' => $products,
        'categories' => $categories,
        'activeCategory' => $category,
        'activeCategoryLabel' => $products->first()->category_label,
    ]);
})->name('eshop.catalog.category');

Route::get('/eshop/produkt/{product:slug}/subory/{group}/{id}', function (Product $product, string $group, string $id) {
    $file = $product->visibleFileGroups()[$group]['files'][$id] ?? null;
    abort_unless(isset($file['path']), 404);
    $disk = \Illuminate\Support\Facades\Storage::disk('local');
    abort_unless($disk->exists($file['path']), 404);
    $mime = $disk->mimeType($file['path']);
    $inline = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true);

    return $disk->response($file['path'], $file['name'], [
        'Content-Type' => $inline ? $mime : 'application/octet-stream',
        'X-Content-Type-Options' => 'nosniff',
        'Content-Security-Policy' => "sandbox; default-src 'none'",
        'Cache-Control' => 'private, no-store',
    ], $inline ? 'inline' : 'attachment');
})->whereUuid('id')->name('eshop.product.file');

Route::get('/eshop/produkt/{product:slug}', function (Product $product) {
    $relatedProducts = Product::query()
        ->where('category', $product->category)
        ->whereKeyNot($product->id)
        ->orderByDesc('is_featured')
        ->orderBy('name')
        ->limit(3)
        ->get();

    return view('pages.product-show', [
        'product' => $product,
        'relatedProducts' => $relatedProducts,
    ]);
})->name('eshop.product.show');

Route::get('/polotovary/katalog', function (Request $request) use ($semifinishedCatalog) {
    $activeCategory = trim((string) $request->query('typ', ''));
    $search = trim((string) $request->query('q', ''));

    $items = $semifinishedCatalog
        ->when($activeCategory !== '', fn ($collection) => $collection->where('category', $activeCategory))
        ->when($search !== '', fn ($collection) => $collection->filter(function (array $item) use ($search) {
            return str_contains(mb_strtolower($item['name']), mb_strtolower($search))
                || str_contains(mb_strtolower($item['material']), mb_strtolower($search))
                || str_contains(mb_strtolower($item['category_label']), mb_strtolower($search));
        }))
        ->values();

    $categories = $semifinishedCatalog
        ->map(fn (array $item) => ['slug' => $item['category'], 'label' => $item['category_label']])
        ->unique('slug')
        ->sortBy('label')
        ->values();

    return view('pages.shop.semifinished-catalog', [
        'items' => $items,
        'categories' => $categories,
        'activeCategory' => $activeCategory,
        'activeSearch' => $search,
    ]);
})->name('semifinished.catalog.index');

Route::get('/polotovary/katalog/tlac', function () use ($semifinishedCatalog) {
    return view('pages.shop.semifinished-catalog-print', [
        'items' => $semifinishedCatalog,
    ]);
})->name('semifinished.catalog.print');

// Legacy URL compatibility
Route::get('/katalog', function (Request $request) {
    $search = trim((string) $request->query('q', ''));

    $products = $search === ''
        ? Product::query()->orderByDesc('is_featured')->orderBy('name')->get()
        : Product::search($search)->get();

    $categories = $products
        ->map(fn (Product $product) => [
            'slug' => $product->category,
            'label' => $product->category_label,
        ])
        ->unique('slug')
        ->sortBy('label')
        ->values();

    return view('pages.catalog-index', [
        'products' => $products,
        'categories' => $categories,
        'activeSearch' => $search,
        'activeCategory' => '',
        'activeSort' => 'recommended',
        'activeFilters' => [],
        'assortment' => app(\App\Services\CatalogAssortment::class)->forCategories($categories),
    ]);
})->name('catalog.index');

Route::get('/katalog/{category}', function (string $category) {
    $products = Product::query()
        ->where('category', $category)
        ->orderBy('name')
        ->get();

    abort_if($products->isEmpty(), 404);

    $categories = Product::query()
        ->select('category', 'category_label')
        ->orderBy('category_label')
        ->get()
        ->unique('category')
        ->values()
        ->map(fn (Product $product) => [
            'slug' => $product->category,
            'label' => $product->category_label,
        ]);

    return view('pages.catalog-category', [
        'products' => $products,
        'categories' => $categories,
        'activeCategory' => $category,
        'activeCategoryLabel' => $products->first()->category_label,
    ]);
})->name('catalog.category');

Route::get('/produkt/{product:slug}', function (Product $product) {
    $relatedProducts = Product::query()
        ->where('category', $product->category)
        ->whereKeyNot($product->id)
        ->orderByDesc('is_featured')
        ->orderBy('name')
        ->limit(3)
        ->get();

    return view('pages.product-show', [
        'product' => $product,
        'relatedProducts' => $relatedProducts,
    ]);
})->name('product.show');

Route::post('/kontakt', function (Request $request) {
    $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
        'message' => ['required', 'string', 'max:2000'],
    ]);

    return redirect()->route('contact')->with('status', 'Ďakujeme za správu. Ozveme sa vám čo najskôr.');
})->name('contact.submit');
