<div class="product-detail{{ $isSold ? ' is-sold' : '' }}">
  <div class="product-visual">
    <section class="product-gallery">
    @if($images->isNotEmpty())
      <button type="button" class="product-main-image" data-gallery-open aria-label="{{ $isSold ? 'Продано. ' : '' }}{{ $isRu ? 'Открыть фото в полном размере' : 'Відкрити фото у повному розмірі' }}">
        <picture data-product-main-picture>
          <img src="{{ $mainDisplayUrl }}"
               @if($mainSrcset !== '') srcset="{{ $mainSrcset }}" sizes="{{ $gallerySizes }}" @endif
               alt="{{ \App\Services\PublicCatalogProducts::imageAlt($product) }}"
               @if(!empty($mainDisplayVariant['width'])) width="{{ $mainDisplayVariant['width'] }}" height="{{ $mainDisplayVariant['height'] }}" @endif
               decoding="async"
               fetchpriority="high"
               data-product-main-image data-gallery-sizes="{{ $gallerySizes }}">
        </picture>
        @if($isSold)<b class="product-sold-badge">Продано</b>@endif
      </button>
    @else
      <div class="product-main-image no-image"><span>NIKOLACARS</span>@if($isSold)<b class="product-sold-badge">Продано</b>@endif</div>
    @endif
    @if($images->count() > 1)
      <div class="product-thumbnails">
        @foreach($imageItems as $imageItem)
          @php
            $thumb = ($imageItem['thumbnail_url'] ?? '') ?: $imageItem['url'];
            $deferOriginal = $thumb === $imageItem['url'] && (!$loop->first || $mainSrcset !== '');
          @endphp
          <button type="button" class="{{ $loop->first ? 'active' : '' }}"
                  aria-label="{{ $isRu ? 'Показать фото' : 'Показати фото' }} {{ $loop->iteration }}"
                  aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                  data-product-image="{{ $imageItem['url'] }}" data-product-image-index="{{ $loop->index }}">
            @if($deferOriginal)
              <span data-gallery-placeholder>{{ $loop->iteration }}</span>
              <noscript><img src="{{ $thumb }}" alt="" width="78" height="65" loading="lazy"></noscript>
            @else
              <img src="{{ $thumb }}" alt="" width="{{ $imageItem['thumbnail_width'] ?? 360 }}"
                   height="{{ $imageItem['thumbnail_height'] ?? 300 }}" loading="lazy" fetchpriority="low" decoding="async">
            @endif
          </button>
        @endforeach
      </div>
    @endif
    </section>

    @if(!$isSold && !empty($product['description']))
      <section class="product-description"><h2>{{ $isRu ? 'Описание' : 'Опис' }}</h2><p>{{ $product['description'] }}</p></section>
    @endif
  </div>

  @include('parts._product_info')
</div>

@if(!$isSold && !$outOfStock)
  @include('parts._delivery_and_returns')
@endif
