@php
  $guideLinks = collect($categories)
      ->filter(fn ($category) => (int) ($category['count'] ?? 0) > 0
          && !empty($category['label']) && !empty($category['slug'])
          && !in_array($category['slug'], ['ne-viznaceno', 'ne-opredeleno'], true))
      ->sortByDesc(fn ($category) => (int) $category['count'])
      ->take(5);
  $relatedModel = $guide['related'] ? collect($models)->firstWhere('slug', $guide['related']) : null;
@endphp
<section class="parts-model-intro" aria-labelledby="parts-fitment-heading">
  <h2 id="parts-fitment-heading">{{ $isRu ? 'Подбор деталей для' : 'Підбір деталей для' }} Tesla {{ $guide['name'] }} ({{ $guide['period'] }})</h2>
  @if($guideLinks->isNotEmpty())
    <nav class="parts-model-links" aria-label="{{ $isRu ? 'Разделы с наибольшим выбором деталей' : 'Розділи з найбільшим вибором деталей' }}">
      @foreach($guideLinks as $link)
        <a href="{{ $sectionUrl($selectedModelSlug, $link['slug']) }}">{{ $link['label'] }}</a>
      @endforeach
    </nav>
  @endif
  <details>
    <summary>{{ $guide['question'] }}</summary>
    <p>{{ $guide['answer'] }}</p>
  </details>
  <details>
    <summary>{{ $isRu ? 'Достаточно ли знать год выпуска?' : 'Чи достатньо знати рік випуску?' }}</summary>
    <p>{{ $isRu ? 'В пределах одного года детали могут отличаться. Сверьте месяц выпуска и полный номер детали. Если маркировка не читается, сообщите менеджеру VIN и пришлите фото старой детали.' : 'У межах одного року деталі можуть відрізнятися. Звірте місяць випуску й повний номер деталі. Якщо маркування не читається, повідомте менеджеру VIN та надішліть фото старої деталі.' }}</p>
  </details>
  @if($relatedModel && (int) ($relatedModel['count'] ?? 0) > 0)
    <p class="parts-model-generation">{{ $isRu ? 'Другой период выпуска' : 'Інший період випуску' }} — <a href="{{ $sectionUrl($relatedModel['slug']) }}">{{ $relatedModel['label'] }}</a></p>
  @endif
</section>
