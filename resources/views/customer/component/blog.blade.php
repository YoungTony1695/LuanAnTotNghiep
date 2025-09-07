<section class="blog-section section-padding pt-0">
  <div class="my-container">
    <div class="section-heading text-center">
      <h2 class="section-heading-title">From The Blog</h2>
    </div>

    <div class="blog-section-inner blog-swiper swiper">
      @php
        // Dùng tối đa 6 bài cho slider
        $__blogs = isset($blogs) ? $blogs->take(6) : collect();
      @endphp

      <div class="swiper-wrapper">
        @if($__blogs->count())
          @foreach($__blogs as $b)
            <div class="swiper-slide">
              <div class="blog-items">
                <div class="blog-thumbnail">
                  <a class="blog-thumbnail-link" href="{{ route('blog.show', $b->slug) }}">
                    <img
                      class="blog-thumbnail-img"
                      src="{{ $b->thumb_url ?? $b->image ?? asset('customer/assets/img/blog1.png') }}"
                      alt="{{ $b->title }}"
                      loading="lazy">
                  </a>
                </div>
                <div class="blog-content">
                  <span class="blog-content-meta">
                    {{ optional($b->created_at)->format('F d, Y') }}
                  </span>
                  <h3 class="blog-content-title">
                    <a href="{{ route('blog.show', $b->slug) }}">{{ $b->title }}</a>
                  </h3>
                  <a class="blog-content-btn" href="{{ route('blog.show', $b->slug) }}">Read more</a>
                </div>
              </div>
            </div>
          @endforeach
        @else
          {{-- Fallback khi chưa có dữ liệu: giữ nguyên layout mẫu của bạn --}}
          <div class="swiper-slide">
            <div class="blog-items">
              <div class="blog-thumbnail">
                <a class="blog-thumbnail-link" href="{{ route('blog.index') }}">
                  <img class="blog-thumbnail-img" src="{{ asset('customer/assets/img/blog1.png') }}" alt="blog-img">
                </a>
              </div>
              <div class="blog-content">
                <span class="blog-content-meta">February 03, 2025</span>
                <h3 class="blog-content-title">
                  <a href="{{ route('blog.index') }}">Machine Coffee Trend , Colors, Accessories</a>
                </h3>
                <a class="blog-content-btn" href="{{ route('blog.index') }}">Read more</a>
              </div>
            </div>
          </div>
          <div class="swiper-slide">
            <div class="blog-items">
              <div class="blog-thumbnail">
                <a class="blog-thumbnail-link" href="{{ route('blog.index') }}">
                  <img class="blog-thumbnail-img" src="{{ asset('customer/assets/img/blog2.png') }}" alt="blog-img">
                </a>
              </div>
              <div class="blog-content">
                <span class="blog-content-meta">February 03, 2025</span>
                <h3 class="blog-content-title">
                  <a href="{{ route('blog.index') }}">Machine Coffee Trend , Colors, Accessories</a>
                </h3>
                <a class="blog-content-btn" href="{{ route('blog.index') }}">Read more</a>
              </div>
            </div>
          </div>
          {{-- ... bạn có thể giữ các slide mẫu khác nếu muốn --}}
        @endif
      </div>

      <div class="swiper-nav-btn swiper-button-next color-main"></div>
      <div class="swiper-nav-btn swiper-button-prev color-main"></div>
    </div>
  </div>
</section>
