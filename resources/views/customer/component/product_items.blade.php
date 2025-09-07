<div class="product-items">
    <div class="product-items-thumbnail">
        <a href="/{{$product->slug}}.html">
            <img class="product-items-img product-primary-img" src="{{ $product->image_1}}"
                alt="{{$product->productname}}">
            <img class="product-items-img product-secondary-img" src="{{$product->image_2}}"
                alt="{{$product->productname}}">
        </a>
        <div class="product-badge">
            <span class="product-badge-items text-white color-main">Sale</span>
        </div>
    </div>
    <div class="product-items-content">
        <span class="product-items-content-subtitle ">{{$product->brand->brandname}}</span>
        <div class="product-items-content-title">
            <a href="/{{$product->slug}}.html">{{$product->productname}}</a>
        </div>
        <div class="product-items-price">
            @if ($product->price_sale != 0)
            <span style="color: #070002; font-size: 18px" class="current-price">${{number_format($product->price_sale,
                2)}}</span>
            <span class="price-divided"></span>
            <span class="old-price">${{number_format($product->price, 2)}}</span>
            @else
            <span style="color: #0a0003; font-size: 18px" class="current-price">${{number_format($product->price_sale,
                2)}}</span>
            @endif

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



        <ul class="product-items-action d-flex">
            <li class="product-items-action-list col-5">
                <a href="/{{$product->slug}}.html">
                    <svg xmlns="http://www.w3.org/2000/svg" width="25.51" height="23.443" viewBox="0 0 512 512">
                        <path
                            d="M255.66 112c-77.94 0-157.89 45.11-220.83 135.33a16 16 0 00-.27 17.77C82.92 340.8 161.8 400 255.66 400c92.84 0 173.34-59.38 221.79-135.25a16.14 16.14 0 000-17.47C428.89 172.28 347.8 112 255.66 112z"
                            fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="32"></path>
                        <circle cx="256" cy="256" r="80" fill="none" stroke="currentColor" stroke-miterlimit="10"
                            stroke-width="32"></circle>
                    </svg>
                    <span>View</span>
                </a>
            </li>

            <li class="product-items-action-list col-7">
            @if(Auth::check())    
                @if(in_array($product->id, array_column(Auth::user()->wishListItems->toArray(), 'product_id')))
                    <button type="button" class="add-to-wishlist {{$product->id}} added" onclick="removeWishList({{$product->id}})" >
                        <svg xmlns="http://www.w3.org/2000/svg" width="25.51" height="23.443" viewBox="0 0 512 512">
                            <path
                                d="M352.92 80C288 80 256 144 256 144s-32-64-96.92-64c-52.76 0-94.54 44.14-95.08 96.81-1.1 109.33 86.73 187.08 183 252.42a16 16 0 0018 0c96.26-65.34 184.09-143.09 183-252.42-.54-52.67-42.32-96.81-95.08-96.81z"
                                fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="32"></path>
                        </svg>
                        <span>Added to wishlist</span>
                    </button>
                @else
                    <button type="button" class="add-to-wishlist {{$product->id}}" onclick="addWishList({{$product->id}})" >
                        <svg xmlns="http://www.w3.org/2000/svg" width="25.51" height="23.443" viewBox="0 0 512 512">
                            <path
                                d="M352.92 80C288 80 256 144 256 144s-32-64-96.92-64c-52.76 0-94.54 44.14-95.08 96.81-1.1 109.33 86.73 187.08 183 252.42a16 16 0 0018 0c96.26-65.34 184.09-143.09 183-252.42-.54-52.67-42.32-96.81-95.08-96.81z"
                                fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="32"></path>
                        </svg>
                        <span>Add to wishlist</span>
                    </button>
                @endif
            @else
                    <button type="button" class="add-to-wishlist {{$product->id}}" onclick="addWishList({{$product->id}})" >
                        <svg xmlns="http://www.w3.org/2000/svg" width="25.51" height="23.443" viewBox="0 0 512 512">
                            <path
                                d="M352.92 80C288 80 256 144 256 144s-32-64-96.92-64c-52.76 0-94.54 44.14-95.08 96.81-1.1 109.33 86.73 187.08 183 252.42a16 16 0 0018 0c96.26-65.34 184.09-143.09 183-252.42-.54-52.67-42.32-96.81-95.08-96.81z"
                                fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="32"></path>
                        </svg>
                        <span>Add to wishlist</span>
                    </button>
            @endif    
            </li>
        </ul>
    </div>
</div>