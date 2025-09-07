<?php

use Illuminate\Support\Facades\Route;

// -------------------- ADMIN --------------------
use App\Http\Controllers\Admin\LoginController as AdminLoginController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductDetailController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\StatisticController;
use App\Http\Controllers\Admin\ContactController as AdminContactController;

// -------------------- CUSTOMER --------------------
use App\Http\Controllers\Customer\MainController;
use App\Http\Controllers\Customer\ShopController;
use App\Http\Controllers\Customer\CartController as CustomerCartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\CouponController;
use App\Http\Controllers\Customer\LoginController as CustomerLoginController;
use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\Customer\PaypalController;
use App\Http\Controllers\Customer\ProductReviewController;
use App\Http\Controllers\Customer\WishListController;
use App\Http\Controllers\Customer\ContactController as CustomerContactController;
use App\Http\Controllers\Customer\ResetPasswordController;
use App\Http\Controllers\Customer\BlogController as CustomerBlogController;
use App\Http\Controllers\Admin\PostController;

// ====================================================================
// =                         CUSTOMER (guard:web)                      =
// ====================================================================

// Trang chính & tĩnh
Route::get('/', [MainController::class, 'index'])->name('customer.home');
Route::get('/aboutus', [MainController::class, 'aboutUs']);
Route::get('/contact', [MainController::class, 'contact']);

// 🔁 Alias cũ: /home -> /
Route::get('/home', function () {
    return redirect()->route('customer.home');
})->name('customer.home.redirect');


// Blog (khách)
Route::get('/blog', [CustomerBlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [CustomerBlogController::class, 'show'])->name('blog.show');

// Shop & sản phẩm
Route::get('/shop', [ShopController::class, 'index']);
Route::post('/get-size', [ShopController::class, 'getSize']);
Route::post('/buy-now',  [ShopController::class, 'buyNow']);

// Cart
Route::get('/cart', [CustomerCartController::class, 'view']);
Route::post('/add-to-cart',    [CustomerCartController::class, 'addCart']);
Route::post('/remove-cart',    [CustomerCartController::class, 'removeCart']);
Route::post('/update-cart',    [CustomerCartController::class, 'updateCart']);
Route::post('/clear-cart',     [CustomerCartController::class, 'clearCart']);

// Wishlist (đÃ thêm lại đầy đủ)
Route::get('/wishlist',               [WishListController::class, 'index'])->name('wishlist.index');
Route::post('/add-to-wishlist',       [WishListController::class, 'addWishList'])->name('wishlist.add');
Route::post('/remove-wishlist',       [WishListController::class, 'removeWishList'])->name('wishlist.remove');

// Shipping & Coupon
Route::post('/cart/set-shipping',     [CheckoutController::class, 'setShipping'])->name('cart.set-shipping');
Route::post('/checkout/set-shipping', [CheckoutController::class, 'setShipping'])->name('checkout.set-shipping');

Route::post('/cart/apply-coupon',     [CouponController::class, 'apply'])->name('cart.apply-coupon');
Route::post('/cart/remove-coupon',    [CouponController::class, 'remove'])->name('cart.remove-coupon');

// Checkout
Route::prefix('checkout')->group(function () {
    Route::get('',                 [CheckoutController::class, 'index']);
    Route::post('',                [CheckoutController::class, 'addOrder'])->name('checkout.place');
    Route::get('/vnPayCheck',      [CheckoutController::class, 'vnPayCheck']);
    Route::get('/noti',            [CheckoutController::class, 'noti']);
        // Trang "Order Success" dùng chung cho COD & VietQR
    Route::get('/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::get('/cancel/{order}',  [CheckoutController::class, 'cancelTemp'])->name('checkout.cancel');
});

// Tài khoản (cần đăng nhập guard web)
Route::middleware('auth:web')->group(function () {
    Route::get('/my-account/profile',                    [AccountController::class, 'index']);
    Route::post('/my-account/profile',                   [AccountController::class, 'update']);
    Route::get('/my-account/order',                      [AccountController::class, 'orderHistory']);
    Route::get('/my-account/order/{id}',                 [AccountController::class, 'orderDetail'])->name('account.order.detail');
    Route::post('/my-account/order/updateOrderStatus',   [AccountController::class, 'updateOrderStatus']);
    Route::post('/payment/vietqr/confirm', [CheckoutController::class, 'vietqrConfirm'])->name('vietqr.confirm');

    // Logout customer
    Route::post('logout', [CustomerLoginController::class, 'logout'])->name('customer.logout');
});

// Paypal
Route::get('/create-transaction',                 [PaypalController::class, 'createTransaction']);
Route::get('/process-transaction',                [PaypalController::class, 'processTransaction']);
Route::get('/success-transaction/{order_id}',     [PaypalController::class, 'successTransaction']);
Route::get('/cancel-transaction/{order_id}',      [PaypalController::class, 'cancelTransaction']);

// Auth customer (guest:web)
Route::middleware('guest:web')->group(function () {
    Route::get('login',     [CustomerLoginController::class, 'login'])->name('customer.login');
    Route::post('login',    [CustomerLoginController::class, 'checkLogin'])->name('customer.login.submit');
    Route::get('register',  [CustomerLoginController::class, 'register'])->name('customer.register');
    Route::post('register', [CustomerLoginController::class, 'checkRegister'])->name('customer.register.submit');
});

// Reset Password customer
Route::get('/forgot-password',            [ResetPasswordController::class, 'forgotPassword'])->name('customer.password.request');
Route::post('/forgot-password',           [ResetPasswordController::class, 'forgotPasswordPost'])->name('customer.password.email');
Route::get('/reset-password/{token}',     [ResetPasswordController::class, 'resetPassword'])->name('customer.password.reset');
Route::post('/reset-password/{token}',    [ResetPasswordController::class, 'resetPasswordPost'])->name('customer.password.update');

// Reviews
Route::post('/product/{product}/reviews', [ProductReviewController::class, 'store'])->name('products.reviews.store');

// Contact từ khách
Route::post('/contact', [CustomerContactController::class, 'store'])->name('contact.store');

// Search suggest (khách)
Route::get('/search/suggest', [ShopController::class, 'suggest'])->name('site.search.suggest');

// Product detail & category
Route::get('/{slug}.html',        [ShopController::class, 'showProductDetail'])->where('slug', '[A-Za-z0-9\-]+');
Route::get('/{category_slug}.htm',[ShopController::class, 'showProductByCategory'])->where('category_slug', '[A-Za-z0-9\-]+');


// ====================================================================
// =                           ADMIN (guard:admin)                     =
// ====================================================================




// Auth admin (guest:admin)
Route::prefix('admin')->name('admin.')->middleware('guest:admin')->group(function () {
    Route::get('login',  [AdminLoginController::class, 'index'])->name('login');
    Route::post('login', [AdminLoginController::class, 'store'])->name('login.submit');

});

// Logout admin
Route::prefix('admin')->name('admin.')->group(function () {
    Route::post('logout', [AdminLoginController::class, 'logout'])->name('logout');
});

// Khu vực admin
Route::prefix('admin')->name('admin.')->middleware(['auth:admin','is_admin'])->group(function () {

    Route::prefix('post')->name('post.')->group(function () {
        Route::get('',                 [PostController::class, 'index'])->name('index');          // /admin/post
        Route::get('create',           [PostController::class, 'create'])->name('create');        // /admin/post/create
        Route::post('store',           [PostController::class, 'store'])->name('store');          // /admin/post/store
        Route::get('edit/{post}',      [PostController::class, 'edit'])->name('edit');            // /admin/post/edit/{post}
        Route::post('edit/{post}',     [PostController::class, 'update'])->name('update');        // /admin/post/edit/{post}
        Route::delete('delete/{post}', [PostController::class, 'destroy'])->name('destroy');      // /admin/post/delete/{post}
        
     
    });

    // Home
    Route::get('home', [HomeController::class, 'index'])->name('home');

    // Search
    Route::get('search',          [SearchController::class, 'index'])->name('search');
    Route::get('search/suggest',  [SearchController::class, 'suggest'])->name('search.suggest');

    // Product
    Route::prefix('product')->name('product.')->group(function () {
        Route::get('',                 [ProductController::class, 'index'])->name('index');
        Route::get('create',           [ProductController::class, 'create'])->name('create');
        Route::post('store',           [ProductController::class, 'store'])->name('store');
        Route::get('edit/{product}',   [ProductController::class, 'edit'])->name('edit');
        Route::post('edit/{product}',  [ProductController::class, 'update'])->name('update');
        Route::get('{product}',        [ProductController::class, 'show'])->name('show');
        Route::delete('delete/{product}', [ProductController::class, 'destroy'])->name('destroy');

        // Product detail
        Route::get('{product}/detail',                         [ProductDetailController::class, 'index'])->name('detail.index');
        Route::get('{product}/detail/create',                  [ProductDetailController::class, 'create'])->name('detail.create');
        Route::post('{product}/detail/create/store',           [ProductDetailController::class, 'store'])->name('detail.store');
        Route::get('{product}/detail/edit/{productDetail}',    [ProductDetailController::class, 'edit'])->name('detail.edit');
        Route::post('{product}/detail/edit/{productDetail}',   [ProductDetailController::class, 'update'])->name('detail.update');
        Route::delete('{product}/detail/delete/{productDetail}', [ProductDetailController::class, 'destroy'])->name('detail.destroy');
    });

    // Order
    Route::prefix('order')->name('order.')->group(function () {
        Route::get('',        [OrderController::class, 'index'])->name('index');
        Route::get('{id}',    [OrderController::class, 'show'])->name('show');
        Route::post('/confirm',                          [OrderController::class, 'confirmOrder'])->name('confirm');
        Route::post('{order}/shipment',                  [OrderController::class, 'createShipment'])->name('shipment');
        Route::post('{order}/approve-return',            [OrderController::class, 'approveReturn'])->name('approveReturn');
        Route::post('{order}/reject-return',             [OrderController::class, 'rejectReturn'])->name('rejectReturn');
        Route::get('{order}/export/pdf',                 [OrderController::class, 'exportPdf'])->name('export.pdf');
        Route::get('{order}/export/xlsx',                [OrderController::class, 'exportXlsx'])->name('export.xlsx');
    });

    // Customer
    Route::prefix('customer')->name('customer.')->group(function () {
        Route::get('',     [CustomerController::class, 'index'])->name('index');
        Route::get('{id}', [CustomerController::class, 'show'])->name('show');
        Route::post('action', [CustomerController::class, 'action'])->name('action');
    });

    // Profile
    Route::get('profile',  [ProfileController::class, 'index'])->name('profile');
    Route::post('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('password', [ProfileController::class, 'changePassword'])->name('password');
    Route::post('password',[ProfileController::class, 'changePasswordPost'])->name('password.update');

    // adminRole
    Route::middleware(['adminRole'])->group(function () {

        // User
        Route::prefix('user')->name('user.')->group(function () {
            Route::get('',        [UserController::class, 'index'])->name('index');
            Route::get('create',  [UserController::class, 'create'])->name('create');
            Route::post('store',  [UserController::class, 'store'])->name('store');
            Route::get('{id}',    [UserController::class, 'show'])->name('show');
            Route::delete('delete/{id}', [UserController::class, 'destroy'])->name('destroy');
        });

        // Contact (admin)
        Route::get('contact',             [AdminContactController::class, 'index'])->name('contact.index');
        Route::get('contact/{contact}',   [AdminContactController::class, 'show'])->name('contact.show');
        Route::delete('contact/{contact}',[AdminContactController::class, 'destroy'])->name('contact.destroy');

        // Brand
        Route::prefix('brand')->name('brand.')->group(function () {
            Route::get('',               [BrandController::class, 'index'])->name('index');
            Route::get('create',         [BrandController::class, 'create'])->name('create');
            Route::post('store',         [BrandController::class, 'store'])->name('store');
            Route::get('edit/{brand}',   [BrandController::class, 'show'])->name('edit');
            Route::post('edit/{brand}',  [BrandController::class, 'update'])->name('update');
            Route::delete('delete/{id}', [BrandController::class, 'destroy'])->name('destroy');
        });

        // Category
        Route::prefix('category')->name('category.')->group(function () {
            Route::get('',                 [CategoryController::class, 'index'])->name('index');
            Route::get('create',           [CategoryController::class, 'create'])->name('create');
            Route::post('store',           [CategoryController::class, 'store'])->name('store');
            Route::get('edit/{category}',  [CategoryController::class, 'show'])->name('edit');
            Route::post('edit/{category}', [CategoryController::class, 'update'])->name('update');
            Route::delete('delete/{id}',   [CategoryController::class, 'destroy'])->name('destroy');
        });

        // Statistic
        Route::get('statistic',                         [StatisticController::class, 'index'])->name('statistic.index');
        Route::post('statistic',                        [StatisticController::class, 'show'])->name('statistic.show');
        Route::get('statistics/revenue-widget',         [StatisticController::class, 'revenueWidget'])->name('statistics.revenueWidget');
    });

    Route::get('403', function () {
        return view('admin.403');
    })->name('403');
});
