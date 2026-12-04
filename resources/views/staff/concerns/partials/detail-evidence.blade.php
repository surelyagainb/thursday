<section class="card staff-detail-card staff-detail-evidence-card" aria-labelledby="concern-evidence-title">
  <h2 id="concern-evidence-title">Concern Description &amp; Evidence</h2>
  <div class="staff-detail-evidence-content{{ $concern->photo_path && $photoAvailable ? ' has-photo' : '' }}">
    @if($concern->photo_path)
      @if($photoAvailable)
        <figure class="staff-detail-photo">
          <a href="{{ route('staff.concerns.photo', $concern) }}" target="_blank" rel="noopener" aria-label="Open the full-size concern photo">
            <img src="{{ route('staff.concerns.photo', $concern) }}" alt="Photo evidence for concern {{ $concern->reference }}" loading="lazy" decoding="async">
          </a>
          <figcaption>Attached photo · Open full-size</figcaption>
        </figure>
      @else
        <p class="staff-detail-photo-unavailable" role="status">The attached concern photo is unavailable.</p>
      @endif
    @endif
    <div class="staff-detail-description">
      {!! \App\Support\Highlight::words($concern->description, $hits ?? []) !!}
    </div>
  </div>
</section>
