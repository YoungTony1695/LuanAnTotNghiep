@extends('customer.layout.master')

@section('title','Blog')

@section('body')
<section class="section-padding">
  <div class="my-container2">
    <h2 class="mb-30">From The Blog</h2>

    @if($posts->isEmpty())
      <p>No posts yet.</p>
    @else
      <div class="row">
        @foreach($posts as $p)
          <div class="col-lg-3 col-md-4 col-sm-6 mb-30">
            <article class="card h-100" style="border:1px solid #eee;border-radius:10px;overflow:hidden;">
              <a href="{{ route('blog.show', $p->slug) }}" style="display:block;">
                <img src="{{ $p->thumb_url }}"
                     alt="{{ $p->title }}"
                     style="width:100%;height:100%;object-fit:cover;">
              </a>
              <div style="padding:12px;">
                <div class="text-muted" style="font-size:12px;">
                  {{ optional($p->created_at)->format('M d, Y') }}
                </div>

                <h5 style="margin:6px 0 8px;">
                  <a href="{{ route('blog.show', $p->slug) }}" style="color:#111">{{ $p->title }}</a>
                </h5>

                <p class="text-muted" style="font-size:14px;line-height:1.5;">
                  {{ $p->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($p->content), 110) }}
                </p>
              </div>
            </article>
          </div>
        @endforeach
      </div>

      <div class="mt-3">
        {{ $posts->links() }}
      </div>
    @endif
  </div>
</section>
@endsection
