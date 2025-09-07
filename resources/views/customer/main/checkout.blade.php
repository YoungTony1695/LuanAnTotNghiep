@extends('customer.layout.master')

@section('title', 'Check Out')

@section('body')
    @php
        $user = Auth::user();
        $s = array_merge([
            'province' => null,
            'subtotal' => 0,
            'discount' => 0,
            'vat'      => 0,
            'ship_fee' => 0,
            'grand'    => 0,
            'coupon'   => null,
        ], isset($summary) && is_array($summary) ? $summary : []);

        $fmt = function ($v, $dec = 2) { return number_format((float)$v, $dec); };
        $items = isset($cartItems) ? $cartItems : collect();
    @endphp

    <section class="checkout-section section-padding">
        <div class="my-container2">

            {{-- ====== CHỈ 1 FORM DUY NHẤT (PLACE ORDER) ====== --}}
            <form action="/checkout" method="POST" class="mt-3" id="checkout-form">
                @csrf
                <div class="row">
                    {{-- =============== LEFT: SHIPPING INFO =============== --}}
                    <div class="col-lg-6">
                        <h3 class="mb-30">Shipping Information</h3>

                        <div class="shipping-wrapper">
                            <div class="form-group">
                                <label for="fullname">Full Name <span class="text-danger">*</span></label>
                                <input class="form-control" name="user_fullname" id="fullname" type="text"
                                       value="{{ old('user_fullname', optional($user)->fullname) }}"
                                       placeholder="Full Name" required>
                            </div>

                            <div class="form-group">
                                <label for="phonenumber">Phone Number <span class="text-danger">*</span></label>
                                <input class="form-control" id="phonenumber" name="user_phonenumber" type="tel"
                                       value="{{ old('user_phonenumber', optional($user)->phonenumber) }}"
                                       placeholder="Phone Number" required>
                            </div>

                            <div class="form-group">
                                <label for="email">Email <span class="text-danger">*</span></label>
                                <input class="form-control" id="email" name="user_email" type="email"
                                       value="{{ old('user_email', optional($user)->email) }}"
                                       placeholder="Email" required>
                            </div>

                            <div class="form-group">
                                <label for="address">Address <span class="text-danger">*</span></label>
                                <input class="form-control" id="address" name="user_address" type="text"
                                       value="{{ old('user_address', optional($user)->address) }}"
                                       placeholder="Address" required>
                            </div>

                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label for="country">Country <span class="text-danger">*</span></label>
                                        <input class="form-control" id="country" name="user_country" type="text"
                                               value="{{ old('user_country', optional($user)->country) }}"
                                               placeholder="Country" required>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label for="postcode">Postcode <span class="text-danger">*</span></label>
                                        <input class="form-control" id="postcode" name="user_postcode" type="text"
                                               value="{{ old('user_postcode', optional($user)->postcode) }}"
                                               placeholder="Postcode" required>
                                    </div>
                                </div>
                            </div>

                            {{-- ====== Shipping Province (TỰ APPLY – KHÔNG CÓ NÚT) ====== --}}
                            <div class="form-group mt-3">
                                <label class="mb-1 fw-600" for="shipping-province">Province Shipping Fee</label>

                                <div class="d-flex w-100">
                                    <select id="shipping-province" name="__ignore" class="form-control" required>
                                        <option value="" disabled {{ empty($s['province']) ? 'selected' : '' }}>-- Select province --</option>
                                        @isset($shippingRates)
                                            @foreach($shippingRates as $rate)
                                                <option value="{{ $rate->province }}"
                                                    {{ ($s['province'] ?? '') === $rate->province ? 'selected' : '' }}>
                                                    {{ $rate->province }} (+${{ number_format($rate->fee, 2) }})
                                                </option>
                                            @endforeach
                                        @endisset
                                    </select>
                                </div>

                                @if(session('ship_ok'))  <div class="text-success small mt-2">{{ session('ship_ok') }}</div>  @endif
                                @if(session('ship_err')) <div class="text-danger small mt-2">{{ session('ship_err') }}</div> @endif
                            </div>
                            {{-- ====== /Shipping Province ====== --}}

                            {{-- ====== Order Message (đổi xuống SAU province) ====== --}}
                            <div class="form-group mt-3">
                                <label for="order_message">Message (Order Note)</label>
                                <textarea id="order_message" name="message" class="form-control" rows="3"
                                          placeholder="E.g: Delivery time, special requests, color/model preference…"
                                          style="transition: border-color .2s, box-shadow .2s;"
                                >{{ old('message') }}</textarea>
                                @error('message')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Style nội tuyến cho hover/focus --}}
                            <style>
                                #order_message:hover,
                                #order_message:focus {
                                    border-color: #ff4e74 !important;
                                    box-shadow: 0 0 0 2px rgba(255, 78, 116, 0.08);
                                }
                            </style>
                            {{-- ====== /Order Message ====== --}}
                        </div>

                        <a class="return-cart mt-3 d-inline-flex align-items-center" href="/cart">
                            <ion-icon name="arrow-back-outline"></ion-icon>
                            <div class="title ms-1">Return to cart</div>
                        </a>
                    </div>

                    {{-- =============== RIGHT: ORDER SUMMARY =============== --}}
                    <div class="col-lg-6">
                        <h3 class="mb-30">Your Order</h3>
                        <div class="order-total">
                            <ul class="order-table">
                                <li class="text-uppercase">Product <span>Total</span></li>
                                @forelse($items as $cartItem)
                                    @php
                                        $pd = optional($cartItem->productDetail);
                                        $p  = optional($pd->product);
                                        $price = (float) ($p->price_sale ?? $p->price);
                                        $lineTotal = (float) $cartItem->quantity * $price;
                                    @endphp
                                    <li class="fw-normal">
                                        <div class="d-flex align-items-center">
                                            <div class="product-thumbnail_checkout">
                                                <a href="/{{ $p->slug }}.html">
                                                    <img src="/{{ $pd->colorImg_1 }}" alt="{{ $p->productname }}">
                                                </a>
                                                <span>{{ $cartItem->quantity }}</span>
                                            </div>
                                            <div class="product-detail_checkout">
                                                <a href="/{{ $p->slug }}.html">{{ $p->productname }}</a>
                                                <div class="d-flex">
                                                    <p>Color: {{ $pd->color }}</p>
                                                    <p class="ms-2">Tier: {{ $pd->size }}</p>
                                                </div>
                                            </div>
                                        </div>
                                        <span>${{ $fmt($lineTotal) }}</span>
                                    </li>
                                @empty
                                    <li class="fw-normal"><em>Your cart is empty.</em><span>$0.00</span></li>
                                @endforelse
                            </ul>

                            <div class="mt-3 p-3 border rounded">
                                <ul class="order-table">
                                    <li class="fw-normal text-uppercase">Subtotal
                                        <span>${{ $fmt($s['subtotal']) }}</span>
                                    </li>
                                    @if(($s['discount'] ?? 0) > 0)
                                        <li class="fw-normal">
                                            Discount {{ isset($s['coupon']['code']) ? '(' . $s['coupon']['code'] . ')' : '' }}
                                            <span>- ${{ $fmt($s['discount']) }}</span>
                                        </li>
                                    @endif
                                    <li class="fw-normal">VAT (10%)
                                        <span>${{ $fmt($s['vat']) }}</span>
                                    </li>
                                    <li class="fw-normal">
                                        Shipping {{ $s['province'] ? '(' . $s['province'] . ')' : '' }}
                                        <span>${{ number_format($s['ship_fee'], 2) }}</span>
                                    </li>
                                    <li class="total-price text-uppercase">Total
                                        <span>${{ $fmt($s['grand']) }}</span>
                                    </li>
                                </ul>
                            </div>

                            <div class="payment-method-wrapper mt-3">
                                <h4 class="mb-15">Payment Methods</h4>
                                <ul class="d-flex justify-content-between">
                                    {{-- VNPAY --}}
                                    <li class="payment-method vnpay">
                                        <label for="vnpay">
                                            <input type="radio" name="payment" id="vnpay" value="vnpay">
                                            <span><img src="/customer/assets/img/vnpay.jpg" alt="VNPAY"></span>
                                        </label>
                                    </li>

                                    {{-- VietQR --}}
                                    <li class="payment-method vietqr">
                                        <label for="vietqr">
                                            <input type="radio" name="payment" id="vietqr" value="vietqr">
                                            <span><img src="/customer/assets/img/vietqr.png" alt="VietQR"></span>
                                        </label>
                                    </li>

                                    {{-- COD --}}
                                    <li class="payment-method cod">
                                        <label for="cod">
                                            <input type="radio" name="payment" id="cod" value="cod" checked>
                                            <span><img src="/customer/assets/img/cod.jpg" alt="COD"></span>
                                        </label>
                                    </li>
                                </ul>
                            </div>

                            <input value="{{ $s['grand'] }}" name="total_price" type="hidden">

                            @if(\Session::has('error'))
                                <div class="alert alert-danger">{{ \Session::get('error') }}</div>
                                @php \Session::forget('error'); @endphp
                            @endif

                            <div class="order-btn">
                                <button type="submit" class="primary-btn">Place Order</button>
                            </div>
                        </div>
                    </div>
                    {{-- =============== /RIGHT =============== --}}
                </div>
            </form>

        </div>
    </section>

    {{-- ====== JS: Giữ nguyên Message + Payment khi đổi province ====== --}}
    <script>
        (function () {
            const MSG_KEY = 'ck_msg';
            const PAY_KEY = 'ck_pay';

            const msgEl   = document.getElementById('order_message');
            const payEls  = document.querySelectorAll('input[name="payment"]');
            const form    = document.getElementById('checkout-form');

            // Restore từ sessionStorage khi load lại
            const savedMsg = sessionStorage.getItem(MSG_KEY);
            if (msgEl && savedMsg !== null) msgEl.value = savedMsg;

            const savedPay = sessionStorage.getItem(PAY_KEY);
            if (savedPay) {
                const payEl = document.querySelector('input[name="payment"][value="'+savedPay+'"]');
                if (payEl) payEl.checked = true;
            }

            // Lưu khi người dùng gõ/chọn
            if (msgEl) {
                msgEl.addEventListener('input', e => sessionStorage.setItem(MSG_KEY, e.target.value));
            }
            payEls.forEach(r => r.addEventListener('change', e => sessionStorage.setItem(PAY_KEY, e.target.value)));

            // Xoá cache tạm sau khi Place Order
            if (form) {
                form.addEventListener('submit', () => {
                    sessionStorage.removeItem(MSG_KEY);
                    sessionStorage.removeItem(PAY_KEY);
                });
            }
        })();
    </script>

    {{-- ====== JS: Auto-apply shipping khi chọn dropdown (không cần nút) ====== --}}
   <script>
(function () {
  // ===== Keys dùng để lưu tạm qua reload/đi – về =====
  const KEYS = {
    province: 'checkout_province',
    payment : 'checkout_payment',
    message : 'checkout_message',
  };

  const $province = document.getElementById('shipping-province');
  const $msg      = document.getElementById('order_message');
  const $form     = document.getElementById('checkout-form');

  const getLS = (k) => window.localStorage.getItem(k) || '';
  const setLS = (k,v) => window.localStorage.setItem(k, v ?? '');
  const delLS = (k) => window.localStorage.removeItem(k);

  // ========== 1) Khôi phục trạng thái lúc mở trang ==========
  function restore() {
    // Order note
    const savedMsg = getLS(KEYS.message);
    if ($msg && savedMsg) $msg.value = savedMsg;

    // Payment method
    const savedPay = getLS(KEYS.payment);
    if (savedPay) {
      const r = document.querySelector(`[name="payment"][value="${savedPay}"]`);
      if (r) r.checked = true;
    }

    // Province (chỉ set dropdown – việc “apply” sẽ làm ở bước 3)
    const savedProvince = getLS(KEYS.province);
    if ($province && savedProvince) {
      const opt = Array.from($province.options).find(o => o.value === savedProvince);
      if (opt) $province.value = savedProvince;
    }
  }

  // ========== 2) Bắt sự kiện để luôn lưu trước khi reload ==========
  // Province: lưu ngay khi user đổi; server sẽ tính lại rồi reload
  async function applyProvince(province) {
    if (!province) return;

    // LƯU LẠI payment + message + province TRƯỚC khi gọi API (để sau reload còn giữ)
    const checked = document.querySelector('[name="payment"]:checked');
    if (checked) setLS(KEYS.payment, checked.value);
    if ($msg)     setLS(KEYS.message, $msg.value || '');
    setLS(KEYS.province, province);

    try {
      const res = await fetch(`{{ route('cart.set-shipping') }}`, {
        method: 'POST',
        headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': `{{ csrf_token() }}` },
        body: JSON.stringify({ province })
      });
      // reload để tóm tắt (VAT/Ship/Total) cập nhật ngay
      window.location.reload();
    } catch (e) {
      console.error(e);
      alert('Failed to apply shipping. Please try again.');
    }
  }

  if ($province) {
    $province.addEventListener('change', e => applyProvince(e.target.value));
  }

  // Payment
  document.querySelectorAll('[name="payment"]').forEach(radio => {
    radio.addEventListener('change', e => setLS(KEYS.payment, e.target.value));
  });

  // Order note (debounce nhẹ)
  let t;
  if ($msg) {
    $msg.addEventListener('input', e => {
      clearTimeout(t);
      t = setTimeout(() => setLS(KEYS.message, e.target.value || ''), 200);
    });
  }

  // ========== 3) Tự apply province nếu: chưa có session nhưng có lựa chọn (LS/DOM) ==========
  const hasSessionProvince = {{ !empty($s['province']) ? 'true' : 'false' }};
  function autoApplyProvinceIfNeeded() {
    if (!$province) return;
    if (hasSessionProvince) return;           // server đã có phí ship -> thôi
    const chosen = $province.value || getLS(KEYS.province);
    if (chosen) applyProvince(chosen);        // sẽ reload, nhưng dữ liệu đã được lưu ở 2)
  }

  // ========== 4) Khi submit Place Order: đảm bảo đã lưu trước khi rời trang ==========
  if ($form) {
    $form.addEventListener('submit', () => {
      const checked = document.querySelector('[name="payment"]:checked');
      if (checked) setLS(KEYS.payment, checked.value);
      if ($msg)     setLS(KEYS.message, $msg.value || '');
      if ($province) setLS(KEYS.province, $province.value || '');
    });
  }

  // Chạy
  restore();
  autoApplyProvinceIfNeeded();
})();
</script>

@endsection
