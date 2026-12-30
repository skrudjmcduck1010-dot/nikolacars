@extends('layouts.parts')

@section('partsStyles', 'assets/css/parts-catalog.css')
@section('content')
@include('parts._cart_icon')
@php
  $isRu = $locale === 'ru';
  $apiPrefix = $isRu ? '/ru/parts/api' : '/parts/api';
  $catalogBase = $isRu ? '/ru/parts' : '/parts';
  $models = $initialCatalog['models'] ?? [];
  $categories = $initialCatalog['categories'] ?? [];
  $products = $initialCatalog['products'] ?? [];
  $pagination = $initialCatalog['pagination'] ?? [];
  $selection = $initialCatalog['selection'] ?? [];
  $selectedModel = $selection['model'] ?? '';
  $selectedCategory = $selection['category'] ?? '';
  $selectedModelSlug = $selection['model_slug'] ?? '';
  $selectedCategorySlug = $selection['category_slug'] ?? '';
  $selectedCategoryPathSlug = $selection['category_path_slug'] ?? '';
  $selectedCategoryPathLabel = data_get(collect($selection['category_breadcrumbs'] ?? [])->last(), 'label', '');
  $currentPage = (int) ($pagination['page'] ?? 1);
  $lastPage = (int) ($pagination['last_page'] ?? 1);
  $selectedSort = request('sort', 'newest');
  $sectionUrl = static function (string $model = '', string $category = '') use ($catalogBase): string {
    if ($model !== '' && $category !== '') return $catalogBase.'/'.$model.'/'.$category.'/';
    if ($model !== '') return $catalogBase.'/'.$model.'/';
    if ($category !== '') return $catalogBase.'/'.$category.'/';
    return $catalogBase.'/';
  };
  $subcategoryUrl = static function (string $model = '', string $categoryPath = '') use ($catalogBase): string {
    if ($categoryPath === '') return $model !== '' ? $catalogBase.'/'.$model.'/' : $catalogBase.'/';
    $categoryPath = \App\Services\CatalogPath::preferred($categoryPath, $model);
    return $model !== ''
      ? $catalogBase.'/'.$model.'/'.$categoryPath.'/'
      : $catalogBase.'/'.$categoryPath.'/';
  };
  $modelLabelParts = static function (string $label): array {
    $label = trim($label);
    if (preg_match('/^(.*?)(\d{2}\.\d{4}\s*-\s*(?:\d{2}\.\d{4})?)$/u', $label, $matches) !== 1) {
      return [$label, ''];
    }

    return [
      trim($matches[1]),
      preg_replace('/\s*-\s*/u', '-', trim($matches[2])),
    ];
  };
  $pageBase = $categoryPathSlug !== ''
    ? $subcategoryUrl($selectedModelSlug, $categoryPathSlug)
    : $sectionUrl($selectedModelSlug, $categorySlug);
  $pageUrl = static fn (int $page): string => $page > 1 ? $pageBase.'?page='.$page : $pageBase;
  $pageNumbers = collect([1, $lastPage, $currentPage - 50, $currentPage - 10,
    $currentPage - 2, $currentPage - 1, $currentPage, $currentPage + 1, $currentPage + 2,
    $currentPage + 10, $currentPage + 50])
    ->filter(fn (int $page): bool => $page >= 1 && $page <= $lastPage)
    ->unique()
    ->sort()
    ->values();
@endphp
<main class="parts-main" id="partsCatalog"
      data-locale="{{ $locale }}"
      data-product-base="{{ $isRu ? '/ru/parts' : '/parts' }}"
      data-catalog-base="{{ $isRu ? '/ru/parts' : '/parts' }}"
      data-model-slug="{{ $modelSlug }}"
      data-category-slug="{{ $categorySlug }}"
      data-category-path-slug="{{ $categoryPathSlug }}"
      data-catalog-url="{{ $apiPrefix }}/catalog/"
      data-cities-url="{{ $apiPrefix }}/nova-poshta/cities/"
      data-warehouses-url="{{ $apiPrefix }}/nova-poshta/warehouses/"
      data-order-url="{{ $apiPrefix }}/orders">
  <div class="parts-container">
    <div class="parts-title-row">
      <div class="parts-title-copy">
        <h1 data-page-title>{{ $catalogTitle }}</h1>
      </div>
      <form class="parts-toolbar parts-title-search" id="partsFilterForm" data-filter-form role="search">
        <div class="parts-search-field">
          <input type="search" role="combobox" name="q" value="{{ request('q') }}" autocomplete="off"
                 placeholder="{{ $isRu ? 'Название, Артикул' : 'Назва, Артикул' }}"
                 aria-label="{{ $isRu ? 'Поиск запчастей' : 'Пошук запчастин' }}"
                 aria-autocomplete="list" aria-controls="partsSearchSuggestions" aria-expanded="false"
                 data-search-input>
          <div class="parts-search-suggestions" id="partsSearchSuggestions" aria-label="{{ $isRu ? 'Подсказки поиска' : 'Підказки пошуку' }}" data-search-suggestions role="listbox" hidden></div>
        </div>
        <button type="submit" class="parts-search-submit" aria-label="{{ $isRu ? 'Найти' : 'Знайти' }}" title="{{ $isRu ? 'Найти' : 'Знайти' }}">
          <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <circle cx="11" cy="11" r="6.5"></circle>
            <path d="m16 16 4.5 4.5"></path>
          </svg>
        </button>
      </form>
    </div>

    <div class="parts-model-tabs" data-models>
      <a href="{{ $selectedCategoryPathSlug !== '' ? $subcategoryUrl('', $selectedCategoryPathSlug) : $sectionUrl('', $selectedCategorySlug) }}" class="parts-model-tab {{ $selectedModel === '' ? 'active' : '' }}"><span class="parts-model-copy"><span class="parts-model-name">{{ $isRu ? 'Все модели' : 'Усі моделі' }}</span></span></a>
      @foreach($models as $model)
        @php [$modelName, $modelYears] = $modelLabelParts($model['label']); @endphp
        <a href="{{ $selectedCategoryPathSlug !== '' ? $subcategoryUrl($model['slug'], $selectedCategoryPathSlug) : $sectionUrl($model['slug'], $selectedCategorySlug) }}" class="parts-model-tab {{ $selectedModel === $model['value'] ? 'active' : '' }}">
          <span class="parts-model-copy">
            <span class="parts-model-name">{{ $modelName }}</span>
            @if($modelYears !== '')<span class="parts-model-years">{{ $modelYears }}</span>@endif
          </span>
          <span class="parts-model-count">{{ $model['count'] }}</span>
        </a>
      @endforeach
    </div>

    <div class="parts-layout">
      <aside class="parts-sidebar">
        <div class="parts-sidebar-title" data-sidebar-title>{{ $selectedModel ?: 'Каталог' }}</div>
        <a href="{{ $sectionUrl($selectedModelSlug) }}" class="parts-category {{ $selectedCategory === '' ? 'active' : '' }}" data-all-parts @if($selectedCategory === '') aria-current="page" @endif><span>{{ $selectedModelSlug !== '' ? ($isRu ? 'Все запчасти модели' : 'Усі запчастини моделі') : ($isRu ? 'Все запчасти' : 'Усі запчастини') }}</span><b data-model-total>{{ collect($categories)->sum('count') }}</b></a>
        @include('parts._catalog_navigation')
      </aside>

      <section class="parts-results">
        <div class="parts-results-head">
          <h2 data-results-title>{{ $selectedCategoryPathLabel ?: ($selectedCategory ?: ($selectedModel ?: ($isRu ? 'Все запчасти' : 'Усі запчастини'))) }}</h2>
          <div class="parts-results-controls">
            <select class="parts-sort" name="sort" form="partsFilterForm" data-sort aria-label="{{ $isRu ? 'Сортировка' : 'Сортування' }}">
              <option value="newest" @selected($selectedSort === 'newest')>{{ $isRu ? 'Сначала новые' : 'Спочатку нові' }}</option>
              <option value="price_asc" @selected($selectedSort === 'price_asc')>{{ $isRu ? 'Цена: по возрастанию' : 'Ціна: за зростанням' }}</option>
              <option value="price_desc" @selected($selectedSort === 'price_desc')>{{ $isRu ? 'Цена: по убыванию' : 'Ціна: за спаданням' }}</option>
              <option value="name" @selected($selectedSort === 'name')>{{ $isRu ? 'По названию' : 'За назвою' }}</option>
            </select>
          </div>
        </div>
        <div class="parts-products" data-products>
          @php $hasPhoto = false; @endphp
          @foreach($products as $product)
            @php
              $cardImage = ($product['thumbnail_url'] ?? '') ?: ($product['image_url'] ?? null);
              $firstPhoto = !$hasPhoto && !empty($cardImage);
              $hasPhoto = $hasPhoto || $firstPhoto;
              $hasPreview = !empty($product['thumbnail_url']) && $cardImage !== ($product['image_url'] ?? null);
              $hasPrice = (float) ($product['price_uah'] ?? 0) > 0;
              $isSold = ($product['availability_status'] ?? '') === 'sold';
              $productSegment = trim((string) ($product['url_slug'] ?? ''));
              if ($productSegment === '') {
                $productSource = trim((string) ($product['part_number'] ?? '')) ?: trim((string) ($product['sku'] ?? ''));
                $productSlug = \Illuminate\Support\Str::slug($productSource);
                $productSegment = ($productSlug !== '' ? $productSlug : 'part').'-'.(int) $product['id'];
              }
              $productUrl = $catalogBase.'/'.$productSegment.'/';
            @endphp
            @if($firstPhoto)
              @push('catalog-image')
                <link rel="preload" as="image" href="{{ $cardImage }}" fetchpriority="high">
              @endpush
            @elseif($loop->iteration <= 3 && $hasPreview)
              {{-- Match the first row of .parts-products without preloading extra originals. --}}
              @push('catalog-image')
                <link rel="preload" as="image" href="{{ $cardImage }}" media="(min-width: {{ $loop->iteration === 2 ? 621 : 901 }}px)">
              @endpush
            @endif
            <article class="part-card{{ $isSold ? ' is-sold' : '' }}">
              <a href="{{ $productUrl }}" class="part-image {{ empty($cardImage) ? 'no-image' : '' }}">
                @if(!empty($cardImage))<img src="{{ $cardImage }}" alt="{{ \App\Services\PublicCatalogProducts::imageAlt($product) }}" width="{{ $product['thumbnail_width'] ?? 360 }}" height="{{ $product['thumbnail_height'] ?? 300 }}" loading="{{ $firstPhoto ? 'eager' : 'lazy' }}" decoding="async" @if($firstPhoto) fetchpriority="high" @elseif($loop->iteration > 3 || !$hasPreview) fetchpriority="low" @endif>@endif
                <span>NIKOLACARS</span>
                @if($isSold)<b class="part-sold-badge">{{ $isRu ? 'Продано' : 'Продано' }}</b>@endif
              </a>
              <div class="part-card-body">
                <h3><a href="{{ $productUrl }}">{{ $product['name'] }}</a></h3>
                <div class="part-codes">{{ $product['display_part_number'] ?? $product['part_number'] ?? '' }}</div>
                <div class="part-purchase-row">
                  <div class="part-purchase-info">
                    @if(!$isSold)
                      <div class="part-price{{ $hasPrice ? '' : ' part-price-on-request' }}">
                        @if($hasPrice)
                          {{ number_format((float) $product['price_uah'], 0, '.', ' ') }} грн
                        @else
                          <strong>{{ $isRu ? 'Цену уточняйте по телефону' : 'Ціну уточнюйте за телефоном' }}</strong>
                          <span><a href="tel:+380501753084">(050) 175 30 84</a></span>
                        @endif
                      </div>
                    @endif
                    <div class="part-stock{{ $isSold ? ' is-sold' : '' }}">{{ $isSold ? 'Продано' : (($isRu ? 'В наличии' : 'В наявності').': '.$product['quantity']) }}</div>
                  </div>
                  @if($hasPrice && !$isSold)<button type="button" class="add-cart" data-add-cart="{{ $product['id'] }}"
                          aria-label="{{ $isRu ? 'В корзину' : 'У кошик' }}" title="{{ $isRu ? 'В корзину' : 'У кошик' }}">
                    <svg width="25" height="25" aria-hidden="true" focusable="false"><use href="#nc-parts-cart"/></svg>
                  </button>@endif
                </div>
              </div>
            </article>
          @endforeach
        </div>
        <div class="parts-empty" data-empty @if(count($products)) hidden @endif>{{ $isRu ? 'По выбранным фильтрам запчастей не найдено.' : 'За вибраними фільтрами запчастин не знайдено.' }}</div>
        <button type="button" class="parts-more" data-catalog-retry hidden>{{ $isRu ? 'Повторить загрузку' : 'Повторити завантаження' }}</button>
        <button type="button" class="parts-more" data-more @if(($pagination['page'] ?? 1) >= ($pagination['last_page'] ?? 1)) hidden @endif>{{ $isRu ? 'Показать ещё' : 'Показати ще' }}</button>
        <nav class="parts-pagination" data-pagination aria-label="{{ $isRu ? 'Страницы каталога' : 'Сторінки каталогу' }}" @if($lastPage <= 1) hidden @endif>
          @if($currentPage > 1)<a href="{{ $pageUrl($currentPage - 1) }}" rel="prev">← {{ $isRu ? 'Назад' : 'Назад' }}</a>@endif
          @php $previousPageNumber = null; @endphp
          @foreach($pageNumbers as $pageNumber)
            @if($previousPageNumber !== null && $pageNumber > $previousPageNumber + 1)<span class="parts-pagination-gap">…</span>@endif
            @if($pageNumber === $currentPage)
              <span class="active" aria-current="page">{{ $pageNumber }}</span>
            @else
              <a href="{{ $pageUrl($pageNumber) }}">{{ $pageNumber }}</a>
            @endif
            @php $previousPageNumber = $pageNumber; @endphp
          @endforeach
          @if($currentPage < $lastPage)<a href="{{ $pageUrl($currentPage + 1) }}" rel="next">{{ $isRu ? 'Далее' : 'Далі' }} →</a>@endif
        </nav>
      </section>
    </div>
    @if($currentPage === 1 && !($seoNoindex ?? false) && $categorySlug === '' && $categoryPathSlug === '' && $selectedCategory === '' && $selectedCategoryPathSlug === '')
      @php $guide = \App\Services\ModelCatalogSeo::guide($selectedModelSlug, $locale); @endphp
      @if($guide)
        @include('parts._model_guide')
      @endif
    @endif
  </div>
</main>

<div class="parts-overlay" data-overlay hidden></div>
<aside class="cart-drawer" data-cart-drawer inert aria-hidden="true">
  <div class="cart-head">
    <h2>{{ $isRu ? 'Корзина' : 'Кошик' }}</h2>
    <button type="button" data-close-cart aria-label="{{ $isRu ? 'Закрыть' : 'Закрити' }}">×</button>
  </div>
  <div class="cart-lines" data-cart-lines></div>
  <div class="cart-empty" data-cart-empty>{{ $isRu ? 'Корзина пока пуста.' : 'Кошик поки порожній.' }}</div>
  <div class="cart-checkout" data-checkout hidden>
    <div class="cart-total"><span>{{ $isRu ? 'Итого' : 'Разом' }}</span><b data-cart-total>0 грн</b></div>
    <form data-order-form novalidate>
      <div class="checkout-grid">
        <label><span>{{ $isRu ? 'Имя' : 'Ім’я' }} *</span><input name="client_first_name" required maxlength="255" autocomplete="given-name"></label>
        <label><span>{{ $isRu ? 'Фамилия' : 'Прізвище' }} *</span><input name="client_last_name" required maxlength="255" autocomplete="family-name"></label>
      </div>
      <label><span>{{ $isRu ? 'Телефон' : 'Телефон' }} *</span><input name="client_phone" type="tel" required placeholder="+380 XX XXX XX XX" autocomplete="tel"></label>
      <fieldset class="delivery-methods">
        <legend>{{ $isRu ? 'Способ доставки' : 'Спосіб доставки' }}</legend>
        <label><input type="radio" name="delivery_method" value="pickup" checked> {{ $isRu ? 'Самовывоз' : 'Самовивіз' }}</label>
        <label><input type="radio" name="delivery_method" value="nova_poshta"> {{ $isRu ? 'Новая почта' : 'Нова пошта' }}</label>
      </fieldset>
      <div class="nova-poshta-fields" data-np-fields hidden>
        <label class="suggest-field"><span>{{ $isRu ? 'Город' : 'Місто' }} *</span><input name="nova_poshta_city" autocomplete="off"><input type="hidden" name="nova_poshta_city_ref"><div class="suggestions" data-city-suggestions></div></label>
        <label class="suggest-field"><span>{{ $isRu ? 'Отделение или почтомат' : 'Відділення або поштомат' }} *</span><input name="nova_poshta_warehouse" autocomplete="off" disabled><input type="hidden" name="nova_poshta_warehouse_ref"><div class="suggestions" data-warehouse-suggestions></div></label>
      </div>
      <label><span>{{ $isRu ? 'Комментарий' : 'Коментар' }}</span><textarea name="note" rows="3" maxlength="2000"></textarea></label>
      <div class="checkout-error" data-order-error hidden></div>
      <button type="submit" class="checkout-submit">{{ $isRu ? 'Оформить заказ' : 'Оформити замовлення' }}</button>
    </form>
  </div>
</aside>

<div class="order-success" data-success hidden>
  <div class="order-success-card">
    <div class="order-success-icon">✓</div>
    <h2>{{ $isRu ? 'Заказ оформлен' : 'Замовлення оформлено' }}</h2>
    <p data-success-text></p>
    <p data-success-after-hours hidden>{{ $isRu ? 'Заказ создан в нерабочее время. Мы обработаем его в ближайшее рабочее время. График работы: пн–пт, 10:00–18:00.' : 'Замовлення створено в неробочий час. Ми опрацюємо його в найближчий робочий час. Графік роботи: пн–пт, 10:00–18:00.' }}</p>
    <button type="button" data-success-close>{{ $isRu ? 'Вернуться в каталог' : 'Повернутися до каталогу' }}</button>
  </div>
</div>
@endsection

@push('scripts')
@php
  $partsI18n = [
    'allModels' => $isRu ? 'Все модели' : 'Усі моделі',
    'allParts' => $isRu ? 'Все запчасти модели' : 'Усі запчастини моделі',
    'allProducts' => $isRu ? 'Все запчасти' : 'Усі запчастини',
    'catalog' => 'Каталог',
    'inStock' => $isRu ? 'В наличии' : 'В наявності',
    'sold' => 'Продано',
    'toCart' => $isRu ? 'В корзину' : 'У кошик',
    'priceOnRequest' => $isRu ? 'Цену уточняйте' : 'Ціну уточнюйте',
    'byPhone' => $isRu ? 'по телефону' : 'за телефоном',
    'pricePhone' => '(050) 175 30 84',
    'inCart' => $isRu ? 'В корзине' : 'У кошику',
    'empty' => $isRu ? 'По выбранным фильтрам запчастей не найдено.' : 'За вибраними фільтрами запчастин не знайдено.',
    'loadError' => $isRu ? 'Не удалось загрузить каталог. Попробуйте ещё раз.' : 'Не вдалося завантажити каталог. Спробуйте ще раз.',
    'searchEmpty' => $isRu ? 'Ничего не найдено' : 'Нічого не знайдено',
    'retrySuggestions' => $isRu ? 'Повторить загрузку подсказок' : 'Повторити завантаження підказок',
    'orderError' => $isRu ? 'Не удалось оформить заказ.' : 'Не вдалося оформити замовлення.',
    'required' => $isRu ? 'Заполните обязательные поля.' : 'Заповніть обов’язкові поля.',
    'success' => $isRu ? 'Номер вашего заказа: :number. Мы свяжемся с вами для подтверждения.' : 'Номер вашого замовлення: :number. Ми зв’яжемося з вами для підтвердження.',
    'uah' => 'грн',
    'seoBase' => $isRu ? 'Запчасти Tesla' : 'Запчастини Tesla',
    'seoSuffix' => 'NikolaCars',
    'pagePrefix' => $isRu ? 'Страница' : 'Сторінка',
  ];
@endphp
<script>
window.partsI18n = @json($partsI18n);
window.initialPartsCatalog = @json($initialCatalog, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
window.partsPreferredCategoryPaths = @json(\App\Services\CatalogPath::preferredPaths(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
window.partsModelLanding = @json($catalogLanding ?? $modelLanding ?? null);
</script>
@endpush
@push('catalog-scripts')
<script src="{{ \App\Services\VersionedAsset::url('assets/js/parts-order.min.js') }}" defer></script>
<script src="{{ \App\Services\VersionedAsset::url('assets/js/parts.min.js') }}" defer></script>
@endpush
