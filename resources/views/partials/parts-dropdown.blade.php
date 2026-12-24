@php
  $partsMenuLocale = ($locale ?? 'uk') === 'ru' ? 'ru' : 'uk';
  $partsMenuBase = $partsMenuLocale === 'ru' ? '/ru/parts' : '/parts';
  $partsMenuModels = \App\Services\PartsMenu::models($partsMenuLocale);
@endphp
@if(!$partsMenuModels)
  <a href="{{ $partsMenuBase }}/">{{ $partsMenuLocale === 'ru' ? 'Запчасти' : 'Запчастини' }}</a>
@else
<div class="dropdown parts-nav-dropdown">
  <a class="dropdown-toggle {{ ($active ?? false) ? 'active' : '' }}"
     href="{{ $partsMenuBase }}/"
     data-dd-toggle
     aria-haspopup="true">
    {{ $partsMenuLocale === 'ru' ? 'Запчасти' : 'Запчастини' }} <span class="chev">▾</span>
  </a>
  <div class="dropdown-menu">
    @foreach($partsMenuModels as $model)
      <a href="{{ $partsMenuBase }}/{{ $model['slug'] }}/">{{ $model['label'] }}</a>
    @endforeach
  </div>
</div>

@endif
