@extends('customer.layout.master')

@section('title',  'Product Detail Perfetto VN' )

@section('body')
    <section class="breadcrumb-section breadcrumb-bg">
        <div class="my-container2 w-100">
            <div class="row row-cols-1">
            <div class="col">
                <div class="breadcrumb-content text-center">
                <h1 class="breadcrumb-content-title text-white">Product Details</h1>
                <ul class="breadcrumb-content-menu d-flex justify-content-center mb-0">
                    <li class="breadcrumb-content-menu-items"><a class="text-white" href="/">Home</a></li>
                    <div class="breadcrumb-divider"></div>
                    <li class="breadcrumb-content-menu-items"><a href="{{$product->category->slug}}.htm" class="text-white">{{$product->category->categoryname}}</a></li>
                </ul>
                </div>
            </div>
            </div>
        </div>
    </section>

    <section class="product-details-section section-padding">
        <div class="my-container2">
            <div class="row row-cols-lg-2 row-cols-md-2">
                <div class="col">
                    <div class="product-details-media">
                        <div class="product-media-preview swiper">
                            <div class="swiper-wrapper">
                                @foreach($productDetails as $productDetail)
                                <div class="swiper-slide">
                                    <div class="product-media-preview-items">
                                        <img src="{{$productDetail['colorImg_1']}}" alt="{{$product->productname}}">
                                    </div>
                                </div>
                                <div class="swiper-slide">
                                    <div class="product-media-preview-items">
                                        <img src="{{$productDetail['colorImg_2']}}" alt="{{$product->productname}}">
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="product-media-nav swiper" thumbsSlider="">
                            <div class="swiper-wrapper">
                                @foreach($productDetails as $productDetail)
                                    <div class="swiper-slide">
                                        <div class="product-media-nav-items">
                                            <img src="{{$productDetail['colorImg_1']}}" alt="{{$product->productname}}">
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="product-media-nav-items">
                                            <img src="{{$productDetail['colorImg_2']}}" alt="{{$product->productname}}">
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <form action="/buy-now" method="POST">
                        @csrf
                        <div class="product-details-info">
                            <input type="hidden" class="product_id" name="product_id" value="{{$product->id}}">
                            <input type="hidden" class="price" name="price" value="{{$product->price_sale}}">
                            <h2 class="product-details-info-title mb-15">{{$product->productname}}</h2>
                            <div class="product-details-info-price mb-10">
                                <span class="current-price">${{number_format($product->price_sale,2)}}</span>
                                <span class="price-divided"></span>
                                <span class="old-price">${{number_format($product->price, 2)}}</span>
                            </div>

                                                       
                                                    {{-- ⭐ Rating động: full + half + empty, luôn thẳng hàng, màu #bda107de --}}
                        @php
                            $avg    = (float) ($product->rating_avg ?? 0);
                            $full   = floor($avg);
                            $half   = ($avg - $full) >= 0.5;
                            $empty  = 5 - $full - ($half ? 1 : 0);
                            $count  = (int) ($product->rating_count ?? 0);
                        @endphp

                        <div class="product-details-info-rating d-flex align-items-center mb-15">
                            <ul class="rating d-flex" style="gap:6px; padding:0; margin:0; list-style:none;">
                                {{-- sao đầy --}}
                                @for ($i = 0; $i < $full; $i++)
                                <li class="rating-list" style="width:14px;height:14px;display:inline-flex;align-items:center;justify-content:center;">
                                    <span class="rating-list-icon" style="position:relative;width:14px;height:14px;display:block;color:#bda107de;">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10.105 9.732"
                                        style="width:14px;height:14px;display:block;fill:#bda107de;">
                                        <path d="M9.837,3.5,6.73,3.039,5.338.179a.335.335,0,0,0-.571,0L3.375,3.039.268,3.5a.3.3,0,0,0-.178.514L2.347,6.242,1.813,9.4a.314.314,0,0,0,.464.316L5.052,8.232,7.827,9.712A.314.314,0,0,0,8.292,9.4L7.758,6.242l2.257-2.231A.3.3,0,0,0,9.837,3.5Z"/>
                                    </svg>
                                    </span>
                                </li>
                                @endfor

                                {{-- nửa sao --}}
                                @if ($half)
                                <li class="rating-list" style="width:14px;height:14px;display:inline-flex;align-items:center;justify-content:center;">
                                    <span class="rating-list-icon" style="position:relative;width:14px;height:14px;display:block;color:#bda107de;">
                                    {{-- nửa trái đậm --}}
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10.105 9.732"
                                        style="position:absolute;inset:0;width:14px;height:14px;clip-path:inset(0 50% 0 0);fill:#bda107de;">
                                        <path d="M9.837,3.5,6.73,3.039,5.338.179a.335.335,0,0,0-.571,0L3.375,3.039.268,3.5a.3.3,0,0,0-.178.514L2.347,6.242,1.813,9.4a.314.314,0,0,0,.464.316L5.052,8.232,7.827,9.712A.314.314,0,0,0,8.292,9.4L7.758,6.242l2.257-2.231A.3.3,0,0,0,9.837,3.5Z"/>
                                    </svg>
                                    {{-- nửa phải nhạt --}}
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10.105 9.732"
                                        style="position:absolute;inset:0;width:14px;height:14px;clip-path:inset(0 0 0 50%);fill:#bda107de;opacity:.3;">
                                        <path d="M9.837,3.5,6.73,3.039,5.338.179a.335.335,0,0,0-.571,0L3.375,3.039.268,3.5a.3.3,0,0,0-.178.514L2.347,6.242,1.813,9.4a.314.314,0,0,0,.464.316L5.052,8.232,7.827,9.712A.314.314,0,0,0,8.292,9.4L7.758,6.242l2.257-2.231A.3.3,0,0,0,9.837,3.5Z"/>
                                    </svg>
                                    <svg aria-hidden="true" viewBox="0 0 10.105 9.732" style="visibility:hidden;width:14px;height:14px;"></svg>
                                    </span>
                                </li>
                                @endif

                                {{-- sao rỗng --}}
                                @for ($i = 0; $i < $empty; $i++)
                                <li class="rating-list" style="width:14px;height:14px;display:inline-flex;align-items:center;justify-content:center;">
                                    <span class="rating-list-icon" style="width:14px;height:14px;display:block;color:#bda107de;opacity:.3;">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10.105 9.732"
                                        style="width:14px;height:14px;display:block;fill:#bda107de;">
                                        <path d="M9.837,3.5,6.73,3.039,5.338.179a.335.335,0,0,0-.571,0L3.375,3.039.268,3.5a.3.3,0,0,0-.178.514L2.347,6.242,1.813,9.4a.314.314,0,0,0,.464.316L5.052,8.232,7.827,9.712A.314.314,0,0,0,8.292,9.4L7.758,6.242l2.257-2.231A.3.3,0,0,0,9.837,3.5Z"/>
                                    </svg>
                                    </span>
                                </li>
                                @endfor
                            </ul>

                            <span class="product-items-rating-count-number ms-2">
                                ({{ $count }} review{{ $count !== 1 ? 's' : '' }})
                            </span>
                        </div>



                            <div class="product-variant">
                                {{-- COLOR --}}
                                <div class="product-variant-list mb-10">
                                    <fieldset id="color-fieldset" class="variant-input-fieldset">
                                        <legend class="product-variant-title mb-8">Color: </legend>
                                        <div class="d-flex">
                                            @foreach($productDetails as $productDetail)
                                                <input class="getColor" value="{{$productDetail['color']}}" type="radio" name="color" id="{{$productDetail['color']}}-color" hidden>
                                                <label class="variant-color-value" for="{{$productDetail['color']}}-color" title="{{$productDetail['color']}}">
                                                    <span style="background: {{$productDetail['color']}}"></span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @error('color')
                                            <p class="text-danger">{{ $message }}</p>
                                        @enderror
                                    </fieldset>
                                    {{-- inline error cho Color --}}
                                    <p id="color-error" class="text-danger d-none" style="margin-top:6px;"></p>
                                </div>

                                {{-- TIER / SIZE --}}
                                <div class="product-variant-list mb-15">
                                    <fieldset id="test" class="variant-input-fieldset">
                                        <legend class="product-variant-title mb-8">Select {{ config('shop.size_label') }} :</legend>
                                        @if($product->quantity != 0)
                                            @foreach(config('shop.sizes') as $sz)
                                                @php $sid = 'size-'. $loop->index; @endphp
                                                <input class="product-size" value="{{ $sz }}" type="radio" name="size" id="{{ $sid }}" {{ old('size') === $sz ? 'checked' : '' }} hidden>
                                                <label class="variant-size-value" for="{{ $sid }}">{{ $sz }}</label>
                                            @endforeach
                                        @else
                                            <span class="text-danger text-uppercase"><strong>Sold Out</strong></span>
                                        @endif
                                        @error('size')
                                            <p class="text-danger">{{ $message }}</p>
                                        @enderror
                                    </fieldset>
                                    {{-- inline error cho Size/Tier --}}
                                    <p id="size-error" class="text-danger d-none" style="margin-top:6px;"></p>
                                </div>

                                <p id="instock" class="mb-8">Available {{$product->quantity}} products in stock</p>

                                <div class="product-variant-list d-flex align-items-center mb-20">
                                    <div class="quantity-box">
                                        <button type="button" class="quantity-value decrease" value="Decrease Value">-</button>
                                        <input type="number" name="quantity" class="quantity-number text-center" value="1">
                                        <button type="button" class="quantity-value increase" value="Increase Value">+</button>
                                    </div>
                                    <button class="quickview-cart-btn primary-btn" type="button">Add To Cart</button>
                                </div>

                                <div class="product-variant-list mb-15">
                                @if(Auth::check())
                                    @if(in_array($product->id, array_column(Auth::user()->wishListItems->toArray(), 'product_id')))
                                        <button type="button" class="variant-wishlist-btn {{$product->id}} added" onclick="removeWishList({{$product->id}})">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                                <path d="M352.92 80C288 80 256 144 256 144s-32-64-96.92-64c-52.76 0-94.54 44.14-95.08 96.81-1.1 109.33 86.73 187.08 183 252.42a16 16 0 0018 0c96.26-65.34 184.09-143.09 183-252.42-.54-52.67-42.32-96.81-95.08-96.81z" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="32"></path>
                                            </svg>
                                            <span>Added to Wishlist</span>
                                        </button>
                                    @else
                                        <button type="button" class="variant-wishlist-btn {{$product->id}}" onclick="addWishList({{$product->id}})">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                                <path d="M352.92 80C288 80 256 144 256 144s-32-64-96.92-64c-52.76 0-94.54 44.14-95.08 96.81-1.1 109.33 86.73 187.08 183 252.42a16 16 0 0018 0c96.26-65.34 184.09-143.09 183-252.42-.54-52.67-42.32-96.81-95.08-96.81z" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="32"></path>
                                            </svg>
                                            <span>Add to Wishlist</span>
                                        </button>
                                    @endif
                                @else
                                    <button type="button" class="variant-wishlist-btn {{$product->id}}" onclick="addWishList({{$product->id}})">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                            <path d="M352.92 80C288 80 256 144 256 144s-32-64-96.92-64c-52.76 0-94.54 44.14-95.08 96.81-1.1 109.33 86.73 187.08 183 252.42a16 16 0 0018 0c96.26-65.34 184.09-143.09 183-252.42-.54-52.67-42.32-96.81-95.08-96.81z" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="32"></path>
                                        </svg>
                                        <span>Add to Wishlist</span>
                                    </button>
                                @endif
                                    <button id="btn-buy-now" class="variant-buy-now-btn primary-btn" type="button">Buy Now</button>
                                </div>

                            </div>

                            <div>
                                <p class="mb-10"><strong>Brand: </strong>{{$product->brand->brandname}}</p>
                                {{-- <p class="mb-10"><strong>Color: </strong>
                                @foreach($productDetails as $productDetail)
                                    {{$productDetail['color']}}
                                @endforeach
                                </p> --}}
                                <p class="mb-10"><strong>Style code: </strong>{{$product->sku}}</p>
                                <p class="mb-10"><strong>Type: </strong>{{$product->category->categoryname}}</p>
                            </div>

                            <div class="quickview-social d-flex align-items-center mb-15">
                                <label class="quickview-social-title">Social Share :</label>
                                <ul class="quickview-social-wrapper d-flex">
                                    <li class="quickview-social-list">
                                        <a href="fb.com" class="quickview-social-icon color-main">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="7.667" height="16.524" viewBox="0 0 7.667 16.524">
                                                <path data-name="Path 237" d="M967.495,353.678h-2.3v8.253h-3.437v-8.253H960.13V350.77h1.624v-1.888a4.087,4.087,0,0,1,.264-1.492,2.9,2.9,0,0,1,1.039-1.379,3.626,3.626,0,0,1,2.153-.6l2.549.019v2.833h-1.851a.732.732,0,0,0-.472.151.8.8,0,0,0-.246.642v1.719H967.8Z" transform="translate(-960.13 -345.407)" fill="currentColor"></path>
                                            </svg>
                                            <span class="visually-hidden">Facebook</span>
                                        </a>
                                    </li>
                                    <li class="quickview-social-list">
                                        <a href="twitter.com" class="quickview-social-icon color-main">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16.489" height="13.384" viewBox="0 0 16.489 13.384">
                                                <path data-name="Path 303" d="M966.025,1144.2v.433a9.783,9.783,0,0,1-.621,3.388,10.1,10.1,0,0,1-1.845,3.087,9.153,9.153,0,0,1-3.012,2.259,9.825,9.825,0,0,1-4.122.866,9.632,9.632,0,0,1-2.748-.4,9.346,9.346,0,0,1-2.447-1.11q.4.038.809.038a6.723,6.723,0,0,0,2.24-.376,7.022,7.022,0,0,0,1.958-1.054,3.379,3.379,0,0,1-1.958-.687,3.259,3.259,0,0,1-1.186-1.666,3.364,3.364,0,0,0,.621.056,3.488,3.488,0,0,0,.885-.113,3.267,3.267,0,0,1-1.374-.631,3.356,3.356,0,0,1-.969-1.186,3.524,3.524,0,0,1-.367-1.5v-.057a3.172,3.172,0,0,0,1.544.433,3.407,3.407,0,0,1-1.1-1.214,3.308,3.308,0,0,1-.4-1.609,3.362,3.362,0,0,1,.452-1.694,9.652,9.652,0,0,0,6.964,3.538,3.911,3.911,0,0,1-.075-.772,3.293,3.293,0,0,1,.452-1.694,3.409,3.409,0,0,1,1.233-1.233,3.257,3.257,0,0,1,1.685-.461,3.351,3.351,0,0,1,2.466,1.073,6.572,6.572,0,0,0,2.146-.828,3.272,3.272,0,0,1-.574,1.083,3.477,3.477,0,0,1-.913.8,6.869,6.869,0,0,0,1.958-.546A7.074,7.074,0,0,1,966.025,1144.2Z" transform="translate(-951.23 -1140.849)" fill="currentColor"></path>
                                            </svg>
                                            <span class="visually-hidden">Twitter</span>
                                        </a>
                                    </li>
                                    <li class="quickview-social-list">
                                        <a href="instagram.com" class="quickview-social-icon color-main">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16.497" height="16.492" viewBox="0 0 19.497 19.492">
                                                <path data-name="Icon awesome-instagram" d="M9.747,6.24a5,5,0,1,0,5,5A4.99,4.99,0,0,0,9.747,6.24Zm0,8.247A3.249,3.249,0,1,1,13,11.238a3.255,3.255,0,0,1-3.249,3.249Zm6.368-8.451A1.166,1.166,0,1,1,14.949,4.87,1.163,1.163,0,0,1,16.115,6.036Zm3.31,1.183A5.769,5.769,0,0,0,17.85,3.135,5.807,5.807,0,0,0,13.766,1.56c-1.609-.091-6.433-.091-8.042,0A5.8,5.8,0,0,0,1.64,3.13,5.788,5.788,0,0,0,.065,7.215c-.091,1.609-.091,6.433,0,8.042A5.769,5.769,0,0,0,1.64,19.341a5.814,5.814,0,0,0,4.084,1.575c1.609.091,6.433.091,8.042,0a5.769,5.769,0,0,0,4.084-1.575,5.807,5.807,0,0,0,1.575-4.084c.091-1.609.091-6.429,0-8.038Zm-2.079,9.765a3.289,3.289,0,0,1-1.853,1.853c-1.283.509-4.328.391-5.746.391S5.28,19.341,4,18.837a3.289,3.289,0,0,1-1.853-1.853c-.509-1.283-.391-4.328-.391-5.746s-.113-4.467.391-5.746A3.289,3.289,0,0,1,4,3.639c1.283-.509,4.328-.391,5.746-.391s4.467-.113,5.746.391a3.289,3.289,0,0,1,1.853,1.853c.509,1.283.391,4.328.391,5.746S17.855,15.705,17.346,16.984Z" transform="translate(0.004 -1.492)" fill="currentColor"></path>
                                            </svg>
                                            <span class="visually-hidden">Instagram</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                            <div class="guarantee-safe-checkout">
                                <label>Guaranteed Safe Checkout : </label>
                                <img src="./customer/assets/img/safe-checkout.png" alt="Payment Image">
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <section class="product-details-tab-section section-padding">
        <div class="my-container2">
            <div class="row row-cols-1">
                <div class="col">
                    <ul class="product-details-tab nav d-flex mb-30">
                        <li class="product-details-tab-list">
                            <button class="product-details-tab-list-btn active" data-bs-toggle="tab" data-bs-target="#description" type="button">Description</button>
                        </li>
                        <li class="product-details-tab-list">
                            <button class="product-details-tab-list-btn" data-bs-toggle="tab" data-bs-target="#warrantypolicy" type="button">Warranty Policy</button>
                        </li>
                        <li class="product-details-tab-list">
                            <button class="product-details-tab-list-btn" data-bs-toggle="tab" data-bs-target="#preserveguide" type="button">Preserve Guide</button>
                        </li>
                        <li class="product-details-tab-list">
                            <button class="product-details-tab-list-btn" data-bs-toggle="tab" data-bs-target="#sizeguide" type="button">Tier Guide</button>
                        </li>
                    </ul>
                    <div class="product-details-tab-inner">
                        <div class="tab-content">
                            <div class="tab-pane fade active show" id="description">
                                <div class="product-tab-content">
                                    <div class="product-tab-content-step mb-30">
                                        <p class="product-tab-content-desc">{!! $product->description !!}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="warrantypolicy">
                                <div class="product-tab-content">
                                    <div class="product-tab-content-step mb-30">
                                        <h2 class="product-tab-content-title mb-10">Please contact us directly via Email: Baothanhnguyen1695@gmail.com or Phone: 0788 940 940.</h2>
                                        <p class="product-tab-content-desc"></p>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="preserveguide">
                                <div class="product-tab-content">
                                    <div class="product-tab-content-step mb-30">
                                        <h2 class="product-tab-content-title mb-10">Please contact us directly via Email: Baothanhnguyen1695@gmail.com or Phone: 0788 940 940.</h2>
                                        <p class="product-tab-content-desc"></p>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="sizeguide">
                                <div class="product-tab-content">
                                    <div class="product-tab-content-step mb-30">
                                        <h2 class="product-tab-content-title mb-10">Please contact us directly via Email: Baothanhnguyen1695@gmail.com or Phone: 0788 940 940.</h2>
                                        <p class="product-tab-content-desc"></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                   {{-- ========== REVIEWS (Đánh giá) ========== --}}
                    <div class="reviews-ui">
                    <div class="mt-5" id="reviews">

                        {{-- Tóm tắt điểm --}}
                        <div class="mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rating-pill">
                            <span style="font-size:26px; font-weight:bold; color:#111;">
                                {{ number_format($product->rating_avg ?? 0, 1) }}
                            </span>
                            <span style="font-size:28px; font-weight:700; color:#111;">/5</span>
                            </div>

                            <div class="d-flex align-items-center">
                            @for ($i = 1; $i <= 5; $i++)
                                <span class="star {{ $i <= round($product->rating_avg ?? 0) ? 'star-fill' : '' }}"></span>
                            @endfor
                            <span style="font-size:18px; font-weight:bold; color:#333;" class="ms-2">
                                ({{ $product->rating_count ?? 0 }} review{{ ($product->rating_count ?? 0) > 1 ? 's' : '' }})
                            </span>
                            </div>
                        </div>
                        </div>

                        {{-- Alerts --}}
                        @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                        @endif

                        {{-- Form gửi đánh giá --}}
                        <form method="POST" action="{{ route('products.reviews.store', $product->id) }}" class="card reviews-card mb-4">
                        @csrf
                        <div class="card-body">
                           <h6 style="font-size:20px; font-weight:bold; margin-top:20px; margin-bottom:12px; color:#222;">  Choose Star Rating </h6>

                            {{-- dãy radio 0..5đ --}}
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                            @for ($i = 0; $i <= 5; $i++)
                                <label class="d-inline-flex align-items-center gap-1 mb-0">
                                <input type="radio" name="rating" value="{{ $i }}" required>
                                <span>{{ $i }}</span>
                                <span class="star {{ $i > 0 ? 'star-fill' : '' }}"></span>
                                </label>
                            @endfor
                            </div>

                            @guest
                            <div class="row g-2">
                                <div class="col-md-6">
                                <input name="author_name" class="form-control" placeholder="Your name" value="{{ old('author_name') }}">
                                </div>
                                <div class="col-md-6">
                                <input name="author_email" type="email" class="form-control" placeholder="Email" value="{{ old('author_email') }}">
                                </div>
                            </div>
                            @endguest

                            <textarea name="comment" class="form-control mt-2" rows="3" placeholder="Share your feelings..." required>{{ old('comment') }}</textarea>

                            <div class="mt-3 d-flex justify-content-end gap-2">
                            <button class="btn btn-primary">Submit Review</button>
                            </div>
                        </div>
                        </form>

                        {{-- Danh sách đánh giá --}}
                        <h3 class="mb-3">Latest Review</h3>

                        @forelse ($reviews as $rv)
                        <div class="review-item">
                            <div class="review-item__head">
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar-circle">
                                {{ Str::of($rv->author_name ?? optional($rv->user)->fullname ?? 'G')->substr(0,1)->upper() }}
                                </div>
                                <div>
                                <div class="fw-600">
                                    {{ $rv->author_name ?? optional($rv->user)->fullname ?? 'Guest' }}
                                </div>
                                <div class="text-muted small">
                                    {{ optional($rv->created_at)->format('d/m/Y H:i') }}
                                </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center">
                                @for ($i = 1; $i <= 5; $i++)
                                <span class="star {{ $i <= (int) $rv->rating ? 'star-fill' : '' }}"></span>
                                @endfor
                            </div>
                            </div>

                            <div class="review-item__body">
                            {{ $rv->comment }}
                            </div>

                            @if ($rv->admin_reply)
                            <div class="admin-reply">
                                <small class="text-muted d-block mb-1">Response from Admin</small>
                                <div>{{ $rv->admin_reply }}</div>
                            </div>
                            @endif
                        </div>
                        @empty
                        <p class="text-muted">No reviews yet. Be the first to review!</p>
                        @endforelse

                        {{-- Phân trang --}}
                        <div class="mt-3">
                        {{ $reviews->withQueryString()->links() }}
                        </div>
                    </div>
                    </div>
                    {{-- ========== END REVIEWS ========== --}}

                </div>
            </div>
        </div>
    </section>

    <!-- Slide Product -->
    <section class="product-section section-padding">
        <div class="my-container2">
            <div class="section-heading text-center">
                <h2 class="section-heading-title">Related Products</h2>
            </div>
            <div class="product-section-inner product-swiper2 swiper">
                <div class="swiper-wrapper">
                    @foreach ($relatedProducts as $product)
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

                    @include('customer.component.shipping_banner')

                    @php
                        $tierLabel   = config('shop.size_label', 'Tier');
                        $tierOptions = config('shop.sizes', ['Signature','High-Class','Limited','500g','1000g']);
                    @endphp
                    <script>
                    window.SHOP_SIZE_LABEL = @json($tierLabel);
                    window.SHOP_DEFAULT_SIZES = @json($tierOptions);
                    </script>
                    {{-- Wishlist actions on product detail --}}
                <script>
                const WL_ADD_URL    = "{{ route('wishlist.add') }}";
                const WL_REMOVE_URL = "{{ route('wishlist.remove') }}";
                const CSRF          = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                function addWishList(productId) {
                    $.post(WL_ADD_URL, { _token: CSRF, product_id: productId })
                    .done(function (res) {
                        // đổi nút -> trạng thái "added"
                        const $btn = $(".variant-wishlist-btn." + productId);
                        $btn.addClass('added').off('click').on('click', function(){ removeWishList(productId); });
                        $btn.find('span').text('Added to Wishlist');

                        // tăng badge đếm (nếu có)
                        const $badge = $(".wish-list");
                        if ($badge.length) {
                        const n = parseInt($badge.text(), 10) + 1;
                        $badge.text(n);
                        }

                        new Notify({ status: 'success', title: 'Wishlist', text: 'Added to wishlist!' });
                    })
                    .fail(function () {
                        new Notify({ status: 'error', title: 'Wishlist', text: 'Add failed. Please login or try again!' });
                    });
                }

                function removeWishList(productId) {
                    $.post(WL_REMOVE_URL, { _token: CSRF, product_id: productId })
                    .done(function (res) {
                        const $btn = $(".variant-wishlist-btn." + productId);
                        $btn.removeClass('added').off('click').on('click', function(){ addWishList(productId); });
                        $btn.find('span').text('Add to Wishlist');

                        const $badge = $(".wish-list");
                        if ($badge.length) {
                        const n = Math.max(0, parseInt($badge.text(), 10) - 1);
                        $badge.text(n);
                        }

                        new Notify({ status: 'success', title: 'Wishlist', text: 'Removed from wishlist!' });
                    })
                    .fail(function () {
                        new Notify({ status: 'error', title: 'Wishlist', text: 'Remove failed. Try again!' });
                    });
                }
                </script>

@endsection
