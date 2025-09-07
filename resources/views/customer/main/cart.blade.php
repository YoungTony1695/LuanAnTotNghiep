@extends('customer.layout.master')

@section('title', 'Cart')

@section('body')
@php
    // Tóm tắt giỏ hàng (an toàn với dữ liệu thiếu)
    $s = array_merge([
        'subtotal' => 0,
        'discount' => 0,    
        'grand'    => 0,
        'coupon'   => null,
    ], (isset($summary) && is_array($summary)) ? $summary : []);

    // Lấy mã coupon an toàn, tránh lỗi khi $s['coupon'] = null
    $couponCode = data_get($s, 'coupon.code', '');

    // Định dạng tiền
    $fmt = function ($v, $d = 2) {
        return number_format((float) $v, $d);
    };

    // Đảm bảo $cartItems là collection/array để count() không lỗi
    $cartItems = $cartItems ?? collect();
@endphp

<style>
    .btn-primary:hover { background: #ee2761; }
</style>

<section class="cart-section section-padding">
    <div class="my-container">
        <div class="cart-section-inner">
            <h2 class="cart-title mb-30">My Cart</h2>

            <div class="row">
                <div class="col-lg-8">
                    <div class="cart-table">
                        @if(count($cartItems) > 0)
                            <table class="cart-table-inner">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach($cartItems as $cartItem)
                                    @php
                                        // Quan hệ an toàn
                                        $pd   = optional($cartItem->productDetail);
                                        $prod = optional($pd->product);

                                        // Đơn giá (ưu tiên price_sale nếu có)
                                        $unit = (float) (data_get($prod, 'price_sale') ?? data_get($prod, 'price') ?? 0);

                                        // Số lượng
                                        $qty  = (int) ($cartItem->quantity ?? 0);

                                        // Thành tiền dòng
                                        $line = $qty * $unit;

                                        // Link & ảnh an toàn
                                        $slug = data_get($prod, 'slug', '');
                                        $name = data_get($prod, 'productname', 'N/A');
                                        $colorImg = data_get($pd, 'colorImg_1', '');
                                        $color = data_get($pd, 'color', 'N/A');
                                        $size  = data_get($pd, 'size', 'N/A');

                                        // URL chi tiết sản phẩm
                                        $productUrl = $slug ? "/{$slug}.html" : "javascript:void(0)";
                                    @endphp

                                    <tr class="cartItem_id-{{ $cartItem->id }}">
                                        <td>
                                            <div class="cart-product d-flex align-items-center">
                                                <button class="cart-remove-btn" data-bs-toggle="modal" data-bs-target="#modalDeleteCart{{ $cartItem->id }}" type="button" aria-label="Remove item">
                                                    <svg fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" role="img" aria-hidden="true">
                                                        <path d="M 4.7070312 3.2929688 L 3.2929688 4.7070312 L 10.585938 12 L 3.2929688 19.292969 L 4.7070312 20.707031 L 12 13.414062 L 19.292969 20.707031 L 20.707031 19.292969 L 13.414062 12 L 20.707031 4.7070312 L 19.292969 3.2929688 L 12 10.585938 L 4.7070312 3.2929688 z"></path>
                                                    </svg>
                                                </button>

                                                {{-- Modal confirm delete --}}
                                                <div class="modal fade" id="modalDeleteCart{{ $cartItem->id }}" aria-hidden="true" tabindex="-1">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title text-dark">Confirm</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body text-start text-dark">
                                                                <strong>Are you sure you want to delete this product?</strong>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary border-0" data-bs-dismiss="modal">No</button>
                                                                <button type="button" onclick="removeCart({{ $cartItem->id }})" data-bs-dismiss="modal" class="btn btn-primary color-main border-0">Yes</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="cart-thumbnail">
                                                    <a href="{{ $productUrl }}">
                                                        <img src="/{{ ltrim($colorImg, '/') }}" alt="{{ $name }}">
                                                    </a>
                                                </div>
                                                <div class="cart-content">
                                                    <h4 class="cart-content-title">
                                                        <a href="{{ $productUrl }}">{{ $name }}</a>
                                                    </h4>
                                                    <span class="cart-content-variant">Color: {{ $color }}</span>
                                                    <span class="cart-content-variant">Tier: {{ $size }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="cart-price">
                                                ${{ $fmt($unit) }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="quantity-box">
                                                <button type="button" class="quantity-value decrease cart" data-id="{{ $cartItem->id }}">-</button>
                                                <input type="number" class="quantity-number text-center" value="{{ $qty }}" readonly>
                                                <button type="button" class="quantity-value increase cart" data-id="{{ $cartItem->id }}">+</button>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="cart-price end">${{ $fmt($line) }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>

                            <div class="cart-table-footer d-flex justify-content-between">
                                <a class="continue-shopping" href="/shop">Browse More Products</a>
                                <button type="button" class="clear-cart" data-bs-toggle="modal" data-bs-target="#modalClearCart">Clear cart</button>
                            </div>
                        @else
                            <div class="empty-product section-padding text-center">
                                <div class="empty-product-img">
                                    <svg width="80" height="80" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Empty cart">
                                        <path d="M65.2622 22.5H14.7374C14.1222 22.5 13.5285 22.7269 13.0701 23.1372C12.6117 23.5475 12.3206 24.1124 12.2527 24.7239L7.80826 64.7239C7.76943 65.0734 7.80475 65.4271 7.91191 65.7619C8.01907 66.0968 8.19566 66.4053 8.43015 66.6673C8.66464 66.9293 8.95175 67.1389 9.27274 67.2824C9.59373 67.4258 9.94137 67.5 10.293 67.5H69.7066C70.0582 67.5 70.4059 67.4258 70.7269 67.2824C71.0479 67.1389 71.335 66.9293 71.5695 66.6673C71.8039 66.4053 71.9805 66.0968 72.0877 65.7619C72.1949 65.4271 72.2302 65.0734 72.1914 64.7239L67.7469 24.7239C67.679 24.1124 67.3879 23.5475 66.9295 23.1372C66.4711 22.7269 65.8774 22.5 65.2622 22.5Z" fill="#F7F8F9" stroke="#868D95" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                    </svg>
                                </div>
                                <div class="empty-product-content">
                                    <h3>No Product!</h3>
                                    <p>Browse More Products to enjoy great deals just for you.</p>
                                </div>
                                <div class="cart-table-footer">
                                    <a class="continue-shopping" href="/shop">Browse More Products</a>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Cart Summary --}}
                <div class="col-lg-4">
                    <div class="cart-summary">

  
                            {{-- Lưu ý: prefill mã đã áp dụng để người dùng thấy ngay --}}
                    <div class="coupon-code mb-30">
                        <h3 class="coupon-code-title">Coupon</h3>
                        <p class="coupon-code-desc">Enter your coupon code if you have one.</p>

                        {{-- Form nhập coupon --}}
                        <form action="{{ route('cart.apply-coupon') }}" method="POST" class="coupon-code-field d-flex" autocomplete="off" novalidate>
                            @csrf
                            <label class="flex-grow-1">
                                <input
                                    class="coupon-code-field-input w-100"
                                    placeholder="Coupon code"
                                    type="text"
                                    name="code"
                                       {{-- Nếu có lỗi: old('code') = '' -> ô trống; nếu không có lỗi: dùng $couponCode đang áp dụng --}}
                                    value="{{ old('code', '') !== '' ? old('code') : ($errors->has('code') ? '' : $couponCode) }}"
                                    required
                                >
                            </label>
                            <button class="coupon-code-field-btn primary-btn" type="submit">Apply Coupon</button>
                        </form>

                        {{-- ⬇️ THÊM 3 DÒNG NÀY NGAY SAU </form> --}}
                        @error('code')
                              <div class="text-danger small mt-2">Invalid Coupon Code</div>
                        @enderror

                        {{-- (Tuỳ chọn) Hiện badge khi đã áp mã đúng --}}
                        @if(!empty($couponCode))
                            <div class="mt-2 d-flex align-items-center gap-2">
                                <span class="badge" style="background:#080c09; color:#fff;">
                                    Coupon Applied: {{ e($couponCode) }}
                                </span>
                                <form action="{{ route('cart.remove-coupon') }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-link p-0 text-danger">Remove</button>
                                </form>
                            </div>
                        @endif
                    </div>

                     <div class="cart-summary-total mb-20">
                            {{-- SUBTOTAL --}}
                            <div class="cart-summary-total-list">
                                <span>SUBTOTAL</span>
                                <span>${{ $fmt($s['subtotal']) }}</span>
                            </div>

                            {{-- DISCOUNT --}}
                            <div class="cart-summary-total-list">
                                <span>
                                    DISCOUNT
                                    @if(!empty($s['coupon']['code']))
                                        ({{ e($s['coupon']['code']) }})
                                    @endif
                                </span>
                                <span>- ${{ $fmt($s['discount']) }}</span>
                            </div>

                            {{-- GRAND TOTAL --}}
                            <div class="cart-summary-total-list">
                                <strong>TOTAL</strong>
                                <strong class="grandTotal">${{ $fmt($s['grand']) }}</strong>
                            </div>
                        </div>



                        <div class="cart-summary-footer">
                            <p class="cart-summary-footer-desc">Shipping fees and Tax calculated at checkout</p>
                            <ul class="d-flex justify-content-between">
                                <li>
                                    <button class="cart-summary-footer-btn cart primary-btn" type="button">Update Cart</button>
                                </li>
                                <li>
                                    <button type="button" class="cart-summary-footer-btn checkout primary-btn" data-qty="{{ count($cartItems) }}">Check Out</button>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                {{-- End Cart Summary --}}
            </div>
        </div>
    </div>
</section>

{{-- Modal Clear Cart --}}
<div class="modal fade" id="modalClearCart" aria-hidden="true" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark">Confirm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-start text-dark">
                <strong>Are you sure you want to clear your cart? </strong>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary border-0" data-bs-dismiss="modal">No</button>
                <button type="button" onclick="clearCart()" data-bs-dismiss="modal" class="btn btn-primary color-main border-0">Yes</button>
            </div>
        </div>
    </div>
</div>

<section class="product-section section-padding pt-0">
    <div class="my-container">
        <div class="section-heading text-center">
            <h2 class="section-heading-title">Our Best Seller</h2>
        </div>
        <div class="product-section-inner product-swiper swiper">
            <div class="swiper-wrapper">
                @foreach($productBestSolds ?? [] as $product)
                    <div class="swiper-slide">
                        @include('customer.component.product_items')
                    </div>
                @endforeach
            </div>
            <div class="swiper-nav-btn swiper-button-next color-main"></div>
            <div class="swiper-nav-btn swiper-button-prev color-main"></div>
        </div>
    </div>
</section>
@endsection
