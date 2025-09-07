@extends('customer.layout.master')

@section('title', $post->title)

@section('body')
@php
    // Ước lượng thời gian đọc (220 từ/phút)
    $plain = trim(preg_replace('/\s+/', ' ', strip_tags($post->content ?? '')));
    $words = $plain ? str_word_count($plain) : 0;
    $readMins = max(1, (int)ceil($words/220));
@endphp

<section class="section-padding">
  <div class="my-container2">
    <article class="blog-article">
      <!-- Breadcrumb / Back -->
      <div class="article-top">
        <a href="{{ route('blog.index') }}" class="back-link">← Back to Blog</a>
        <div class="meta">
          <span class="meta-item">{{ optional($post->created_at)->format('M d, Y') }}</span>
          <span class="sep">•</span>
          <span class="meta-item">{{ $readMins }} min read</span>
        </div>
      </div>

      <!-- Title -->
      <h1 class="post-title">{{ $post->title }}</h1>

      <!-- Share -->
      <div class="share">
        <button class="share-btn" data-action="copy">Copy link</button>
        <button class="share-btn" data-action="fb">Share Facebook</button>
      </div>

      <!-- Cover -->
      @if(!empty($post->thumbnail))
        <figure class="cover">
          <img src="{{ $post->thumb_url }}" alt="{{ $post->title }}">
        </figure>
      @endif

      <!-- Optional gallery (nếu bạn có thêm thuộc tính như image2_url / gallery) -->
      @if(!empty($post->image2_url) || (!empty($post->gallery) && is_iterable($post->gallery)))
        <div class="gallery-2">
          @if(!empty($post->image2_url))
            <figure><img src="{{ $post->image2_url }}" alt=""></figure>
          @endif
          @if(!empty($post->gallery) && is_iterable($post->gallery))
            @foreach($post->gallery as $g)
              <figure><img src="{{ $g }}" alt=""></figure>
            @endforeach
          @endif
        </div>
      @endif

      <!-- Content -->
      <div class="content prose">
        {!! $post->content !!}
      </div>

      <!-- Prev / Next (tùy chọn: truyền $prev, $next từ controller nếu muốn) -->
      @if(isset($prev) || isset($next))
        <div class="pn">
          @isset($prev)
            <a class="pn-link prev" href="{{ route('blog.show', $prev->slug) }}">← {{ $prev->title }}</a>
          @endisset
          @isset($next)
            <a class="pn-link next" href="{{ route('blog.show', $next->slug) }}">{{ $next->title }} →</a>
          @endisset
        </div>
      @endif

      <!-- Recent posts -->
      @if(!empty($recent) && $recent->isNotEmpty())
        <section class="recent">
          <div class="recent-head">
            <h3 class="recent-title">Recent posts</h3>
            <a class="recent-all" href="{{ route('blog.index') }}">View all</a>
          </div>
          <div class="recent-grid">
            @foreach($recent as $r)
              <a class="card" href="{{ route('blog.show', $r->slug) }}">
                <div class="card-thumb">
                  <img src="{{ $r->thumb_url ?? '/customer/assets/img/blog1.png' }}" alt="{{ $r->title }}">
                </div>
                <div class="card-body">
                  <div class="card-meta">{{ optional($r->created_at)->format('M d, Y') }}</div>
                  <h4 class="card-title">{{ $r->title }}</h4>
                </div>
              </a>
            @endforeach
          </div>
        </section>
      @endif
    </article>
  </div>
</section>

<style>
  .blog-article{max-width:920px;margin:0 auto}
  .article-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px}
  .back-link{color:#111;text-decoration:none;opacity:.8}
  .back-link:hover{opacity:1;text-decoration:underline}
  .meta{color:#6b7280;font-size:12px;display:flex;gap:8px;align-items:center}
  .meta .sep{opacity:.6}
  .post-title{margin:6px 0 10px;font-size:34px;line-height:1.2;letter-spacing:-.01em}
  @media (max-width:576px){.post-title{font-size:28px}}

  .share{display:flex;gap:8px;margin:6px 0 14px}
  .share-btn{border:1px solid #e5e7eb;background:#fff;border-radius:999px;padding:6px 10px;font-size:12px;cursor:pointer}
  .share-btn:hover{background:#111;color:#fff;border-color:#111}

  .cover{margin:8px 0 18px}
  .cover img{width:100%;height:auto;max-height:460px;border-radius:14px;object-fit:cover}
  @media (max-width:576px){.cover img{max-height:260px;border-radius:10px}}

  /* Optional 2-col gallery (ẩn nếu không có data) */
  .gallery-2{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:6px 0 18px}
  .gallery-2 figure{margin:0}
  .gallery-2 img{width:100%;height:100%;max-height:320px;object-fit:cover;border-radius:12px}
  @media (max-width:576px){.gallery-2{grid-template-columns:1fr}}

  /* Content typography */
  .content{font-size:16px;line-height:1.75;color:#111}
  .content p{margin:0 0 14px}
  .content h2{margin:22px 0 10px;font-size:22px}
  .content h3{margin:18px 0 8px;font-size:18px}
  .content img{max-width:100%;height:auto;border-radius:12px;margin:10px 0}
  .content blockquote{
    margin:14px 0;padding:12px 14px;border-left:3px solid #111;background:#fafafa;border-radius:8px}
  .content ul, .content ol{padding-left:18px;margin:0 0 12px}
  .content a{color:#111;text-decoration:underline}
  .content table{width:100%;border-collapse:collapse;margin:12px 0;border-radius:10px;overflow:hidden}
  .content th,.content td{border:1px solid #e5e7eb;padding:8px}
  .content code{background:#f3f4f6;border-radius:6px;padding:2px 6px}

  /* Prev/Next */
  .pn{display:flex;justify-content:space-between;gap:10px;margin:20px 0 6px}
  .pn-link{font-size:14px;text-decoration:none;color:#111;max-width:48%}
  .pn-link:hover{text-decoration:underline}
  .pn .prev{opacity:.85}
  .pn .next{opacity:.85;text-align:right}

  /* Recent */
  .recent{margin-top:24px}
  .recent-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px}
  .recent-title{font-size:20px;margin:0}
  .recent-all{font-size:13px;color:#111;text-decoration:none;opacity:.8}
  .recent-all:hover{opacity:1;text-decoration:underline}
  .recent-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
  @media (max-width:900px){.recent-grid{grid-template-columns:repeat(2,1fr)}}
  @media (max-width:576px){.recent-grid{grid-template-columns:1fr}}
  .card{display:flex;flex-direction:column;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;text-decoration:none;color:inherit;background:#fff;transition:transform .06s ease, box-shadow .2s}
  .card:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(0,0,0,.06)}
  .card-thumb img{width:100%;height:160px;object-fit:cover}
  .card-body{padding:10px 12px}
  .card-meta{font-size:12px;color:#6b7280;margin-bottom:4px}
  .card-title{font-size:15px;line-height:1.4;margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
</style>

<script>
  (function(){
    var wrap = document.currentScript.closest('.section-padding') || document;
    var btns = wrap.querySelectorAll('.share-btn');
    var url  = window.location.href;

    btns.forEach(function(b){
      b.addEventListener('click', function(){
        var act = this.getAttribute('data-action');
        if (act === 'copy') {
          navigator.clipboard?.writeText(url)
            .then(function(){ alert('Đã copy link bài viết'); })
            .catch(function(){ prompt('Copy link:', url); });
        } else if (act === 'fb') {
          var share = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url);
          window.open(share, '_blank', 'noopener,width=700,height=500');
        }
      });
    });
  })();
</script>
@endsection
