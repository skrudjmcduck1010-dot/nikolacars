@extends('layouts.parts')

@section('content')
<main class="parts-main">
  <div class="parts-container">
    <div class="parts-title-row"><div class="parts-title-copy"><h1>{{ $heading }}</h1></div></div>
    <section class="product-sold-empty">
      <h2>{{ $seoDescription }}</h2>
      <div class="product-sold-actions">
        <a href="{{ $parentUrl }}">{{ $parentLabel }}</a>
        <a href="{{ $modelUrl }}">{{ $locale === 'ru' ? 'Все запчасти для этой модели' : 'Усі запчастини для цієї моделі' }}</a>
      </div>
    </section>
  </div>
</main>
@endsection
