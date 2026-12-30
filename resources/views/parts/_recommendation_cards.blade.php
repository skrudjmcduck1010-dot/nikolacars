@once
  @include('parts._cart_icon')
  @push('catalog-image')
    <noscript><style>.product-recommendations .part-image[data-photo]{background-image:var(--part-photo)}</style></noscript>
  @endpush
@endonce
<div class="{{ !empty($carousel) ? 'product-recommendations-track' : 'product-recommendations-grid' }}" @if(!empty($carousel)) data-recommendations-track @endif>
  @foreach($products as $item)
    @php
      $cardImage = ($item['thumbnail_url'] ?? '') ?: ($item['image_url'] ?? null);
      // A sold item has a compact gallery, so the first recommendation can be visible at paint.
      $earlyPreview = $isSold && empty($carousel) && $loop->first && !empty($item['thumbnail_url'])
          && $cardImage !== ($item['image_url'] ?? null);
      // CSS string escaping happens before Blade's HTML attribute escaping.
      $cssImageUrl = strtr((string) $cardImage, [
          "\\" => "\\\\", '"' => '\\"', "\n" => '\\a ', "\r" => '\\d ', "\f" => '\\c ',
      ]);
      $productSegment = trim((string) ($item['url_slug'] ?? ''));
      if ($productSegment === '') {
        $productSource = trim((string) ($item['part_number'] ?? '')) ?: trim((string) ($item['sku'] ?? ''));
        $productSlug = \Illuminate\Support\Str::slug($productSource);
        $productSegment = ($productSlug !== '' ? $productSlug : 'part').'-'.(int) $item['id'];
      }
      $productUrl = rtrim($catalogUrl, '/').'/'.$productSegment.'/';
      $hasPrice = (float) ($item['price_uah'] ?? 0) > 0;
    @endphp
    <article class="part-card">
      <a href="{{ $productUrl }}" class="part-image {{ empty($cardImage) ? 'no-image' : '' }}" aria-label="{{ empty($cardImage) ? 'NIKOLACARS — ' : '' }}{{ $item['name'] }}" @if($earlyPreview) style='background-image:url("{{ $cssImageUrl }}")' @elseif(!empty($cardImage)) data-photo style='--part-photo:url("{{ $cssImageUrl }}")' @endif>
        <span aria-hidden="true">NIKOLACARS</span>
      </a>
      <div class="part-card-body">
        <h3><a href="{{ $productUrl }}">{{ $item['name'] }}</a></h3>
        <div class="part-codes">{{ collect([$item['display_part_number'] ?? $item['part_number'] ?? null, $item['sku'] ?? null])->filter()->implode(' · ') }}</div>
        <div class="part-purchase-row">
          <div class="part-purchase-info">
            @if(($item['availability_status'] ?? '') !== 'sold')
              <div class="part-price{{ $hasPrice ? '' : ' part-price-on-request' }}">
                @if($hasPrice)
                  {{ number_format((float) $item['price_uah'], 0, '.', ' ') }} грн
                @else
                  <strong>{{ $isRu ? 'Цену уточняйте' : 'Ціну уточнюйте' }}</strong>
                  <span>{{ $isRu ? 'по телефонам' : 'за телефонами' }}</span>
                  <span><a href="tel:+380990698380" class="binct-phone-number-1">+38 (099) 069 83 80</a></span>
                  <span><a href="tel:+380634730819" class="binct-phone-number-2">+38 (063) 473 08 19</a></span>
                @endif
              </div>
            @endif
            <div class="part-stock">{{ $isRu ? 'В наличии' : 'В наявності' }}: {{ $item['quantity'] }}</div>
          </div>
          @if($hasPrice)<button
            type="button"
            class="add-cart"
            data-recommendation-add="{{ $item['id'] }}"
            data-default-label="{{ $isRu ? 'В корзину' : 'У кошик' }}"
            data-added-label="{{ $isRu ? 'В корзине' : 'У кошику' }}"
            aria-label="{{ $isRu ? 'В корзину' : 'У кошик' }}"
            title="{{ $isRu ? 'В корзину' : 'У кошик' }}"
          >
            <svg width="25" height="25" aria-hidden="true" focusable="false"><use href="#nc-parts-cart"/></svg>
          </button>@endif
        </div>
      </div>
    </article>
  @endforeach
</div>
