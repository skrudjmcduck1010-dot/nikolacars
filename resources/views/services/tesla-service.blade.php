@extends('layouts.app')
@section('serviceHero', '/assets/img/slider/tesla-service.webp')

@php
  $isRu = (($locale ?? 'uk') === 'ru');
  $serviceData = $serviceData ?? null;
  $serviceDefinitions = collect(config('targeted_services', []))->keyBy('slug');
  $serviceEditorial = is_array($serviceData) ? ($serviceDefinitions->get($serviceData['slug']) ?? []) : [];
  if (is_array($serviceData)) {
    $serviceData = array_replace($serviceData, $serviceEditorial['overrides'] ?? []);
  }
  $isTargetedPage = is_array($serviceData);
  $hasLongHeroTitle = $isTargetedPage && in_array($serviceData['slug'] ?? '', [
    'tesla-air-strut-repair',
    'tesla-ccs-charge-port-repair',
    'tesla-model-s-battery-fuse',
    'tesla-headlight-drl-repair',
  ], true);
  $serviceName = $isTargetedPage ? ($isRu ? $serviceData['name_ru'] : $serviceData['name_uk']) : null;
  $metaTitle = $isTargetedPage ? ($isRu ? ($serviceData['meta_title_ru'] ?? ($serviceData['name_ru'] . ' — NikolaCars')) : ($serviceData['meta_title_uk'] ?? ($serviceData['name_uk'] . ' — NikolaCars'))) : null;
  $metaDescription = $isTargetedPage ? ($isRu ? ($serviceData['meta_description_ru'] ?? ($serviceData['name_ru'] . ' в Киеве. Профильный сервис Tesla для Tesla Model 3, Tesla Model Y, Tesla Model X и Tesla Model S.')) : ($serviceData['meta_description_uk'] ?? ($serviceData['name_uk'] . ' у Києві. Профільний сервіс Tesla для Tesla Model 3, Tesla Model Y, Tesla Model X та Tesla Model S.'))) : null;
  $articleHtml = $isTargetedPage ? ($isRu ? ($serviceData['article_html_ru'] ?? '') : ($serviceData['article_html_uk'] ?? '')) : '';
  $articleHtml = preg_replace('#<h1(\s[^>]*)?>(.*?)</h1>#is', '<h2$1>$2</h2>', $articleHtml);
  $relatedServices = collect();
  if ($isTargetedPage) {
    $serviceContent = config('service_content', []);
    foreach ($serviceDefinitions as $slug => $definition) {
      $serviceContent[$slug] = array_merge($serviceContent[$slug] ?? [], $definition);
    }
    foreach (($serviceContent[$serviceData['slug']]['related'] ?? []) as $relatedSlug) {
      if (isset($serviceContent[$relatedSlug])) {
        $relatedServices->push(array_merge($serviceContent[$relatedSlug], ['slug' => $relatedSlug]));
      }
    }
  }
@endphp

@php
  $landingPages = require app_path('Services/ServiceLandingCopy.php');
  $landing = $landingPages['/' . trim(request()->path(), '/') . '/'];
  unset($landingPages);
@endphp
@section('title', $landing['title'])
@section('description', $landing['description'])
@section('content')
<style>.service-hero .service-hero-left{margin-top:0;text-align:left;min-width:0}.service-hero .service-hero-title{font-size:clamp(32px,3.3vw,58px);overflow-wrap:anywhere}.service-hero .service-hero-subtitle{font-size:clamp(17px,1.55vw,24px);line-height:1.42;max-width:540px}.ncjump{display:inline-block;color:white;border-bottom:1px solid #ffffff99;margin-top:22px;text-decoration:none;font-weight:600;padding-bottom:3px}.service-hero .call-submit{height:auto;min-height:48px;padding:12px;white-space:normal;line-height:1.3}.service-hero .call-form-desc{line-height:1.4}.service-article .service-article-text{color:#42474f;font-size:17px;line-height:1.7}.service-article-text h2,.service-article-text h3{color:#222;line-height:1.25;margin:32px 0 15px;font-weight:750}.service-article-text h2{font-size:28px}.service-article-text h3{font-size:23px}.service-article-text a{overflow-wrap:anywhere;color:#ad1726;text-decoration:underline;text-underline-offset:3px}.service-article-text ul{list-style:disc;padding-left:24px}.service-article-text li{margin-bottom:7px}.service-article-text .warn,.alt,.bmsList{padding:20px;background:#f4f5f7;border-radius:10px;margin:22px 0}.service-article-text .warn{border-left:4px solid #d92632}.service-article-text details{border-bottom:1px solid #d8dce0;padding:0}.service-article-text summary{cursor:pointer;list-style:none;padding:17px 32px 17px 0;position:relative;color:#202124;font-weight:650;line-height:1.4}.service-article-text summary:after{content:'+';position:absolute;right:4px;color:#c71e30;font-size:24px;top:11px}.service-article-text details[open]>summary:after{content:'−'}.service-article-text summary::-webkit-details-marker{display:none}.bmsList h2{margin-top:0}.bmsList details.danger summary{color:#ac192a}.ncend{display:flex;align-items:center;gap:22px;flex-wrap:wrap;margin:30px 0 10px}.ncend a:first-child{background:#d82130;color:white;padding:13px 21px;border-radius:8px;font-weight:bold;text-decoration:none}.ncaddress{display:grid;align-content:center;background:#23262b;color:white;border-radius:18px;padding:30px;font-size:20px}.ncaddress b{font-size:32px}.ncfaq,#callForm{scroll-margin-top:100px}.reviews-track{transition:transform .35s}.service-box h3{overflow-wrap:anywhere}.service-box{height:auto!important}
@media(max-width:900px){.service-hero .service-hero-slider,.service-hero .service-hero-slide,.service-hero .service-hero-inner{height:auto!important;min-height:0!important;position:relative!important}.service-hero .service-hero-content{display:grid;grid-template-columns:minmax(0,1fr);gap:26px;padding:40px 16px 24px}.service-hero .service-hero-left{margin:0!important}.service-hero .service-hero-title{font-size:clamp(26px,7vw,38px)}.service-hero .call-form{margin:0 auto;width:100%;min-width:0}.service-article .service-article-card{padding:24px 18px}.service-article .service-article-text{font-size:16px;overflow-wrap:anywhere}.service-article-text h3{font-size:21px}.service-article-text h2{font-size:24px}.bmsList{padding:14px}.ncjump{margin-top:12px}}
</style>
<section class="service-hero{{ $isTargetedPage ? ($hasLongHeroTitle ? ' service-hero--long-title' : '') : ' service-hero--tesla-main' }}">
  <div class="hero-wrap">
    <div class="service-hero-slider" aria-label="Hero">
      <div class="service-hero-slide" style="background: url('@yield('serviceHero')') center/cover no-repeat, #000;">
        <div class="service-hero-inner">
          <div class="service-hero-content">

            {{-- LEFT TEXT --}}
            <div class="service-hero-left">
              <h1 class="service-hero-title">{{ $landing['h1'] }}</h1>
              <div class="service-hero-subtitle">{{ $landing['lead'] }}</div>
              <a class="ncjump" href="#faq">{{ $isRu ? 'Вопросы владельцев' : 'Запитання власників' }} ↓</a>
            </div>

            {{-- RIGHT FORM (как на скрине) --}}
            <form class="call-form" id="callForm" action="{{ route('lead.callback') }}" method="post" novalidate>
              @csrf

              <div class="call-form-title">{{ $isTargetedPage ? ($isRu ? 'ЗАКАЗАТЬ ЗВОНОК' : 'ЗАМОВИТИ ДЗВІНОК') : ($isRu ? 'ЗАПИСЬ НА ТО' : 'ЗАПИС НА ТО') }}</div>
              <div class="call-form-desc">{{ $landing['hint'] }}</div>

              <div class="call-form-grid">
                <input class="call-input" type="text" name="name" placeholder="{{ $isRu ? 'Ваше имя*' : "Ваше ім'я*" }}" required>

                <div class="phone-field">
                  <span class="phone-prefix">+380</span>
                  <input
                    class="call-input phone-input"
                    type="tel"
                    name="phone_digits"
                    id="phoneInput"
                    maxlength="9"
                    inputmode="numeric"
                    placeholder="XXXXXXXXX"
                    required
                  >
                </div>

                <textarea class="call-textarea" name="details" rows="5" placeholder="{{ $isRu ? 'Детали запроса' : 'Деталі запиту' }}"></textarea>

                <button class="call-submit" type="submit">{{ $landing['cta'] }}</button>
              </div>

              <div class="call-success">
                {{ $isRu ? 'Спасибо! Мы перезвоним вам в течение нескольких минут' : 'Дякуємо, ми Вам передзвонимо через декілька хвилин' }}
              </div>
            </form>

          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="service-article">
  <div class="container">
    <div class="service-article-card">
      <div class="service-article-kicker">NikolaCars</div>

      <h2 class="service-article-h1">{{ $isTargetedPage ? ($isRu ? 'Об услуге' : 'Про послугу') : ($isRu ? 'Как подготовиться к ТО' : 'Як підготуватися до ТО') }}</h2>
      <div class="service-article-lines"><span></span><span></span></div>
      <div class="service-article-text">
        {!! $landing['html'] !!}
        <div class="ncend">
          <a href="#callForm">{{ $landing['cta'] }}</a>
          <a href="{{ $isRu ? '/ru/services/' : '/services/' }}">{{ $isRu ? 'Все услуги' : 'Усі послуги' }} →</a>
        </div>
      </div>
      @if($isTargetedPage && $relatedServices->isNotEmpty())
        <div class="service-related">
          <h2 class="service-related-title">{{ $isRu ? 'Похожие услуги Tesla' : 'Схожі послуги Tesla' }}</h2>
          <div class="service-related-grid">
            @foreach($relatedServices as $relatedService)
              <a class="service-related-link" href="{{ ($isRu ? '/ru/services/' : '/services/') . $relatedService['slug'] . '/' }}">
                <span class="service-related-icon">{{ $relatedService['icon'] ?? 'Tesla' }}</span>
                <span>{{ $isRu ? $relatedService['name_ru'] : $relatedService['name_uk'] }}</span>
              </a>
            @endforeach
          </div>
        </div>
      @endif
    </div>
  </div>

  <section class="reviews">
    <div class="container">
      <div class="reviews-head">
        <div class="reviews-kicker">{{ $isRu ? 'Что говорят о нас наши счастливые клиенты' : 'Що говорять про нас наші щасливі клієнти' }}</div>
        <h2 class="reviews-title">{{ $isRu ? 'ОТЗЫВЫ' : 'ВІДГУКИ' }}</h2>
        <div class="reviews-lines"><span></span><span></span></div>
      </div>

      <div class="reviews-slider" id="reviewsSlider" aria-label="{{ $isRu ? 'Отзывы' : 'Відгуки' }}">
        <button class="reviews-arrow prev" type="button" aria-label="Previous">‹</button>
        <button class="reviews-arrow next" type="button" aria-label="Next">›</button>

        <div class="reviews-viewport">
          <div class="reviews-track">
            {{-- отзывы оставляем как есть --}}
            {{-- 1 --}}
            <article class="review">
              <div class="review-bubble">
                <div class="review-quote" aria-hidden="true">“</div>
                <div class="review-text">
                  В марте 2020 года заказал машину TESLA Model S из Америки. Ранее не имел дела с американскими авто,
                  потому не рискнул выбирать машину самостоятельно. Мои требования к машине были минимальны, так как все
                  упиралось в цену. Остановил выбор на 60ке 2014 года. Ребята скинули несколько вариантов и мы определились.
                  Уже в начале мая машина была в Киеве. Ремонт занял около месяца, повреждения были незначительные. Готовую
                  машину мне передали в эксплуатацию в июне. С выбором явно не ошибся, тесла это нереальный автомобиль.
                  Спасибо nikolacars за то что помогли мне с пригоном, ремонтом и прошивками и уложились в мой бюджет.
                  Следующую теслу буду заказывать только с вами.
                </div>
              </div>

              <div class="review-person">
                <div class="review-avatar">
                  @include('partials.service-avatar', ['avatar' => 'egor', 'alt' => 'Егор Титов'])
                </div>
                <div class="review-meta">
                  <div class="review-name">ЕГОР ТИТОВ</div>
                  <div class="review-car">Tesla Model S</div>
                </div>
              </div>
            </article>

            {{-- 2 --}}
            <article class="review">
              <div class="review-bubble">
                <div class="review-quote" aria-hidden="true">“</div>
                <div class="review-text">
                  Спасибо сервису НИКОЛАКАРЗ за то что помогли осуществить мою давнюю мечту, и мужественно выдержали мою
                  дотошность и внимание к мелочам. Теперь я счастливая обладательница лучшего автомобиля в мире TESLA model 3
                </div>
              </div>

              <div class="review-person">
                <div class="review-avatar">
                  @include('partials.service-avatar', ['avatar' => 'yula', 'alt' => 'Юла'])
                </div>
                <div class="review-meta">
                  <div class="review-name">ЮЛА</div>
                  <div class="review-car">Tesla Model 3</div>
                </div>
              </div>
            </article>

            {{-- 3 --}}
            <article class="review">
              <div class="review-bubble">
                <div class="review-quote" aria-hidden="true">“</div>
                <div class="review-text">
                  Давно хотів Tesla. Але ціна БУ автомобіля в Україні мене не втомлювала зовсім. Вирішив подивитися на
                  аукціонах в Америці, і знайшов кілька варіантів 3-ки які сподобалися. Досвіду пригону машин у мене немає,
                  і я почав пошуки компанії які цим займаються. Порадили nikolacars, зідзвонились, прикинули вартість і
                  вирішив працювати з ними. Загалом готовий автомобіль був у мене вже через 4 місяці з дати покупки на
                  аукціоні. Вибором машини і посередником задоволений на всі 100. Рекомендую!
                </div>
              </div>

              <div class="review-person">
                <div class="review-avatar">
                  @include('partials.service-avatar', ['avatar' => 'yuriy', 'alt' => 'Юрій'])
                </div>
                <div class="review-meta">
                  <div class="review-name">ЮРІЙ</div>
                  <div class="review-car">Tesla Model S</div>
                </div>
              </div>
            </article>

            {{-- 4 --}}
            <article class="review">
              <div class="review-bubble">
                <div class="review-quote" aria-hidden="true">“</div>
                <div class="review-text">
                  Тесла це автомобіль, який спробувавши одного разу полюбиш назавжди. Прискорення за 4,6 секунди до 100,
                  відмінно тримає дорогу, дуже тиха, шикарний дизайн і якість матеріалів на вищому рівні. На одному заряді
                  спокійно катаюся по Києву тиждень. Мінусів поки що не побачив. Машину замовляв через Nikolacars, вони самі
                  підібрали машину в Америці, пригнали в Україну, повністю займалися ремонтом і встановили всі прошивки.
                  Все швидко, якісно і не дорого. Сервісом залишився дуже задоволений, всім рекомендую NIKOLACARS.
                </div>
              </div>

              <div class="review-person">
                <div class="review-avatar">
                  @include('partials.service-avatar', ['avatar' => 'denis', 'alt' => 'Денис Б'])
                </div>
                <div class="review-meta">
                  <div class="review-name">ДЕНИС Б</div>
                  <div class="review-car">Tesla Model S</div>
                </div>
              </div>
            </article>
          </div>
        </div>

        <div class="reviews-dots" aria-label="Pagination"></div>
      </div>
    </div>
  </section>

  <section class="contacts">
    <div class="container">
      <div class="contacts-head">
        <div class="contacts-kicker">{{ $isRu ? 'Связь с нами' : "Звʼязок з нами" }}</div>
        <h2 class="contacts-title">{{ $isRu ? 'НАШИ КОНТАКТЫ' : 'НАШІ КОНТАКТИ' }}</h2>
        <div class="contacts-lines"><span></span><span></span></div>
      </div>

      <div class="contacts-grid">
        {{-- LEFT --}}
        <div class="contacts-card">
          <div class="contact-item">
            <div class="contact-icon">📍</div>
            <div>
              <div class="contact-label">{{ $isRu ? 'АДРЕС' : 'АДРЕСА' }}</div>
              <div class="contact-value">{{ $isRu ? 'г. Киев, ул. Коллекторная, 30' : 'м. Київ, вул. Колекторна, 30' }}</div>
            </div>
          </div>

          <div class="contact-item">
            <div class="contact-icon">📞</div>
            <div>
              <div class="contact-label">ТЕЛЕФОН</div>
              <div class="contact-value">
                <a href="tel:+380975120255">+38 (097) 512 02 55</a>
              </div>
            </div>
          </div>

          <div class="contact-item">
            <div class="contact-icon">✉️</div>
            <div>
              <div class="contact-label">EMAIL</div>
              <div class="contact-value">
                <a href="mailto:nikola.carsua@gmail.com">nikola.carsua@gmail.com</a>
              </div>
            </div>
          </div>
        </div>

        {{-- RIGHT --}}
        <div class="contacts-map">
          <iframe title="{{ $isRu ? 'Расположение СТО NikolaCars на карте Киева' : 'Розташування СТО NikolaCars на карті Києва' }}"
            src="https://www.google.com/maps?q=Київ,+вулиця+Колекторна,+30&output=embed"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade">
          </iframe>
        </div>
      </div>
    </div>
  </section>

  
</section>

@if(!$isTargetedPage)
  @include('partials.service-related', ['serviceSlug' => 'tesla-service'])
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('callForm');
  if (!form) return;

  const submitBtn = form.querySelector('.call-submit');
  const successMessage = form.querySelector('.call-success');
  const defaultSuccessMessage = successMessage?.textContent.trim() || '';
  const csrf = form.querySelector('input[name="_token"]')?.value || '';

  const phoneInput = document.getElementById('phoneInput');

  // Ввод только цифр (9 цифр после +380)
  if (phoneInput) {
    phoneInput.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 9);
    });
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    if (!form.checkValidity()) {
      form.reportValidity();
      return;
    }

    if (!phoneInput) {
      alert(@json($isRu ? 'Поле телефона не найдено' : 'Поле телефону не знайдено'));
      return;
    }

    const digits = phoneInput.value.replace(/\D/g, '');
    const fullPhone = '+380' + digits;

    // Только украинские мобильные коды
    const uaPhoneRegex = /^\+380(39|50|63|66|67|68|73|75|77|91|92|93|94|95|96|97|98|99)\d{7}$/;

    if (!uaPhoneRegex.test(fullPhone)) {
      alert(@json($isRu ? 'Введите корректный украинский номер (9 цифр после +380)' : 'Введіть коректний український номер (9 цифр після +380)'));
      phoneInput.focus();
      return;
    }

    // UI
    form.classList.remove('is-success');
    if (submitBtn) submitBtn.disabled = true;

    const fd = new FormData(form);
    fd.set('phone', fullPhone);
    fd.delete('phone_digits');
    fd.set('service_title', (document.querySelector('h1')?.textContent || document.title).replace(/\s+/g, ' ').trim());

    // page + utm
    fd.append('page', window.location.href);

    const params = new URLSearchParams(window.location.search);
    const utmKeys = ['utm_source','utm_medium','utm_campaign','utm_term','utm_content','gclid','fbclid'];
    const utmPairs = [];
    utmKeys.forEach(k => { if (params.get(k)) utmPairs.push(`${k}=${params.get(k)}`); });
    fd.append('utm', utmPairs.join('&'));

    try {
      const res = await (window.ncLeadRequest?.post ?? fetch)(form.action, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': csrf,
          'Accept': 'application/json'
        },
        body: fd
      }, 'service_callback');

      const json = await res.json().catch(() => ({}));

      if (!res.ok || !json.ok) {
        console.error('Lead send failed:', json);
        alert(@json($isRu ? 'Не удалось отправить заявку. Попробуйте ещё раз или позвоните нам.' : 'Не удалось отправить заявку. Попробуйте ещё раз или позвоните нам.'));
        return;
      }

      window.ncLeadRequest?.complete('service_callback', json);
      window.ncAnalytics?.lead('service_callback', json);
      if (successMessage) {
        successMessage.textContent = window.ncLeadSuccessMessage(json, defaultSuccessMessage);
      }
          form.reset();
      form.classList.add('is-success');
    } catch (err) {
      console.error(err);
      alert(@json($isRu ? 'Ошибка сети. Попробуйте ещё раз.' : 'Помилка мережі. Спробуйте ще раз.'));
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });
});
</script>

<script src="/assets/js/reviews.js" defer></script>
@endpush
@endsection
