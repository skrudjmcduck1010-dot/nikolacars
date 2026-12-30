@extends('layouts.app', ['inlineHomeStyles' => true])

@php
  $phoneHeroUrl = \App\Services\VersionedAsset::url('images/hero/service-phone.webp');
  $mobileHeroUrl = \App\Services\VersionedAsset::url('images/hero/service-mobile.webp');
  $desktopHeroUrl = \App\Services\VersionedAsset::url('images/hero/service.webp');
  $isRu = (($locale ?? 'uk') === 'ru');
@endphp

@push('heroPreload')
  <link rel="preload" as="image" type="image/webp" media="(max-width: 480px)" href="{{ $phoneHeroUrl }}" fetchpriority="high">
  <link rel="preload" as="image" type="image/webp" media="(480px < width < 768px)" href="{{ $mobileHeroUrl }}" fetchpriority="high">
  <link rel="preload" as="image" type="image/webp" media="(min-width: 768px)" href="{{ $desktopHeroUrl }}" fetchpriority="high">
@endpush

@push('head')
  <style>
    @media (min-width: 981px) {
      .hero .hero-slider { height: auto; }
      .hero .hero-inner {
        min-height: min(1080px, calc(90vh - 227px));
        padding: 12px 0;
      }
    }
    @media (min-width: 981px) and (max-height: 819px), (min-width: 981px) and (min-aspect-ratio: 11/5) {
      .hero .call-form { padding-block: 18px; }
      .hero .hero-title { margin-top: 0; }
      .hero .hero-subtitle { margin-top: 32px; }
    }
    .home-hero-links{display:flex;flex-wrap:wrap;gap:12px 24px;margin-top:24px}.home-hero-links a{color:#fff;font-weight:700;text-decoration:underline;text-underline-offset:4px}.home-hero-links a:focus-visible{outline:2px solid #fff;outline-offset:4px}
    .featured-parts{padding:72px 0;background:#f3f3f3}.featured-parts-head{display:flex;align-items:end;justify-content:space-between;gap:24px;margin-bottom:28px}.featured-parts-kicker{color:#6e6e6e;font-size:16px;margin-bottom:8px}.featured-parts-title{margin:0;color:#111;font-size:42px;line-height:1.05;font-weight:900;text-transform:uppercase}.featured-parts-all{color:#d62828;font-weight:800;text-decoration:none}.featured-parts-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}.featured-part{display:flex;min-width:0;flex-direction:column;overflow:hidden;border-radius:14px;background:#fff;color:#111;text-decoration:none;box-shadow:0 10px 28px rgba(0,0,0,.07);transition:transform .2s ease,box-shadow .2s ease}.featured-part:hover{transform:translateY(-4px);box-shadow:0 16px 36px rgba(0,0,0,.12)}.featured-part-image{aspect-ratio:1.35;background:#e7e7e7;overflow:hidden}.featured-part-image img{display:block;width:100%;height:100%;object-fit:cover}.featured-part-body{display:flex;flex:1;flex-direction:column;padding:16px}.featured-part-model{color:#757575;font-size:12px}.featured-part-name{margin:7px 0 14px;font-size:16px;line-height:1.3;font-weight:800}.featured-part-meta{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:auto}.featured-part-code{color:#757575;font-size:12px}.featured-part-price{white-space:nowrap;color:#d62828;font-size:18px;font-weight:900}@media(max-width:1000px){.featured-parts-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:620px){.featured-parts{padding:50px 0}.featured-parts-head{align-items:flex-start;flex-direction:column}.featured-parts-title{font-size:30px}.featured-parts-grid{grid-template-columns:1fr 1fr;gap:10px}.featured-part-body{padding:12px}.featured-part-name{font-size:14px}.featured-part-meta{align-items:flex-start;flex-direction:column;gap:5px}.featured-part-price{font-size:16px}}
    section.services { padding-top: 32px; }
    .services .services-head { margin-bottom: 14px; }
    .services .services-kicker { margin-bottom: 4px; }
    .services .services-lines { margin-top: 10px; }
    .services .service-card { padding: 22px 20px; min-height: 0; display: flex; flex-direction: column; overflow-wrap: anywhere; }
    .services .service-icon { margin-bottom: 12px; }
    .services .service-title { margin-bottom: 10px; }
    .services .service-text { line-height: 1.4; margin-bottom: 16px; }
    .services .service-more { margin-top: auto; }
    #callForm_0 { scroll-margin-top: 110px; }
    .service-final-content a.home-booking { display: block; width: fit-content; margin-inline: auto; text-align: center; padding: 14px 24px; border-radius: 10px; background: #bd352e; color: white; font-weight: 800; text-decoration: none; }
    .service-final-content a.home-booking:hover, .service-final-content a.home-booking:focus-visible { background: #982820; }
  </style>
@endpush

@section('title', $isRu
  ? 'СТО Tesla в Киеве — сервис и ремонт Tesla | NikolaCars'
  : 'СТО Tesla у Києві — сервіс та ремонт Tesla | NikolaCars'
)

@section('description', $isRu
  ? 'Сервис Tesla в Киеве: диагностика, ТО, ремонт батарей, электромоторов, подвески и электроники. СТО NikolaCars, ул. Коллекторная, 30. Запишитесь на ремонт Tesla.'
  : 'Сервіс Tesla у Києві: діагностика, ТО, ремонт батарей, електромоторів, підвіски та електроніки. СТО NikolaCars, вул. Колекторна, 30. Запишіться на ремонт Tesla.'
)

@section('content')

<section class="hero">
  <div class="hero-wrap">
    @php
      $serviceTitle = $isRu
        ? 'Сервис Tesla в Киеве — диагностика и ремонт'
        : 'Сервіс Tesla у Києві — діагностика та ремонт';
    @endphp
    <div class="hero-slider">
      <div class="hero-slide" data-service="service">
        <picture class="hero-picture">
          <source media="(max-width: 480px)" srcset="{{ $phoneHeroUrl }}" type="image/webp">
          <source media="(480px < width < 768px)" srcset="{{ $mobileHeroUrl }}" type="image/webp">
          <img class="hero-media"
               src="{{ $desktopHeroUrl }}"
               fetchpriority="high"
               loading="eager"
               width="1536"
               height="1024"
               decoding="sync"
               alt=""
               aria-hidden="true">
        </picture>
        <div class="hero-inner">
          <div class="hero-content">

            <div>
              <h1 class="hero-title">{{ $serviceTitle }}</h1>
              <div class="hero-subtitle">{{ $isRu ? 'СТО Tesla в Киеве — диагностика, ТО и ремонт' : 'СТО Tesla у Києві — діагностика, техобслуговування та ремонт' }}</div>
              <div class="home-hero-links">
                <a href="{{ $isRu ? '/ru/services/tesla-service/' : '/services/tesla-service/' }}">{{ $isRu ? 'Техническое обслуживание Tesla' : 'Технічне обслуговування Tesla' }}</a>
              </div>
            </div>

            {{-- FORM (как на prigon-usa) --}}
            <form class="call-form"
                  id="callForm_0" tabindex="-1"
                  action="{{ route('lead.callback') }}"
                  method="post"
                  novalidate
                  data-call-form="1">
              @csrf

              <input type="hidden" name="source_page" value="home">
              <input type="hidden" name="slide_title" value="{{ $serviceTitle }}">


              <div class="call-form-title">{{ $isRu ? 'ЗАКАЗАТЬ ЗВОНОК' : 'ЗАМОВИТИ ДЗВІНОК' }}</div>
              <div class="call-form-desc">
                {{ $isRu
                  ? 'Оставьте свои контактные данные — наш менеджер свяжется с вами и ответит на все вопросы.'
                  : "Залиште свої контактні дані, після чого наш менеджер зв'яжеться з Вами і відповість на всі запитання."
                }}
              </div>

              <div class="call-form-grid">
                <input class="call-input"
                       type="text"
                       name="name"
                       placeholder="{{ $isRu ? 'Ваше имя*' : "Ваше ім'я*" }}"
                       required>

                <div class="phone-field">
                  <span class="phone-prefix">+380</span>
                  <input
                    class="call-input phone-input"
                    type="tel"
                    name="phone_digits"
                    id="phoneInput_0"
                    maxlength="9"
                    inputmode="numeric"
                    placeholder="XXXXXXXXX"
                    required
                    autocomplete="tel"
                  >
                </div>

                <textarea class="call-textarea"
                          name="details"
                          rows="5"
                          placeholder="{{ $isRu ? 'Детали запроса' : 'Деталі запиту' }}"></textarea>

                <button class="call-submit" type="submit">{{ $isRu ? 'Перезвонить' : 'Передзвонити' }}</button>
              </div>

              <div class="call-success"
                   data-call-success
                   data-default-message="{{ $isRu ? 'Спасибо! Мы перезвоним вам в течение нескольких минут' : 'Дякуємо, ми Вам передзвонимо через декілька хвилин' }}">
                {{ $isRu ? 'Спасибо! Мы перезвоним вам в течение нескольких минут' : 'Дякуємо, ми Вам передзвонимо через декілька хвилин' }}
              </div>
            </form>

          </div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- дальше твой код без изменений --}}
<section class="about" id="about">
  <div class="container about-inner">
    <div class="about-left">
      <div class="about-kicker">{{ $isRu ? 'Идем в ногу со временем' : 'Йдемо в ногу з часом' }}</div>
      <h2 class="about-title">{{ $isRu ? 'NikolaCars — СТО Tesla в Киеве' : 'NikolaCars - СТО Тесла в Києві' }}</h2>
      <div class="about-lines">
        <span></span><span></span>
      </div>
    </div>

    <div class="about-right">
      <p>
        {{ $isRu
          ? 'Добро пожаловать в NikolaCars — вашего надежного партнёра в мире технологий и инноваций для электромобилей Tesla.'
          : 'Ласкаво просимо до Nikola Cars – вашого надійного партнера у світі технологій та інновацій для електричних автомобілів Tesla.'
        }}
      </p>

      <p>
        {{ $isRu
          ? 'NikolaCars предоставляет полный спектр услуг по обслуживанию и покупке Tesla в Украине. Наша миссия — сделать вашу эксплуатацию электромобиля максимально удобной, безопасной и приятной.'
          : 'NikolaCars надає всі можливі кваліфіковані послуги з обслуговування та продажу автомобілів Tesla в Україні. Наша місія – зробити вашу електромобільну подорож максимально зручною, безпечною і захопливою.'
        }}
      </p>

      <p>
        {{ $isRu
          ? 'У нас вы получите диагностику, техобслуживание, ремонт, дооснащение и индивидуальный подход к вашему автомобилю. Наши специалисты постоянно обновляют знания и используют современное оборудование.'
          : 'З NikolaCars ви отримаєте повний спектр послуг для автомобілів Tesla, включаючи технічне обслуговування, ремонт, модифікації та індивідуальний підхід до вашого транспортного засобу. Наші кваліфіковані та сертифіковані фахівці готові задовольнити навіть найвибагливіші потреби наших клієнтів.'
        }}
      </p>

      <p>
        {{ $isRu
          ? 'Мы гордимся глубокой экспертизой в сфере Tesla и вниманием к деталям. Обращайтесь к нам по любым вопросам — поможем и подскажем.'
          : 'Ми пишаємося нашою глибокою експертизою в галузі технологій Tesla. Наші фахівці постійно оновлюють свої знання, щоб бути в курсі останніх розробок та вдосконалень у світі електричних автомобілів.'
        }}
      </p>

      <p>
        {{ $isRu
          ? 'Спасибо, что выбираете NikolaCars — вместе мы делаем будущее электромобильности комфортным и безопасным!'
          : 'Дякуємо, що обрали Nikola Cars – разом ми робимо майбутнє електромобільності захопливим та безпечним!'
        }}
      </p>
    </div>
  </div>
</section>

<section class="services">
  <div class="container">

    <div class="services-head">
      <div class="services-kicker">{{ $isRu ? 'Перечень услуг нашей компании' : 'Перелік послуг нашої компанії' }}</div>
      <h2 class="services-title">{{ $isRu ? 'НАШИ УСЛУГИ' : 'НАШІ ПОСЛУГИ' }}</h2>
      <div class="services-lines">
        <span></span><span></span>
      </div>
    </div>

    @php
      $targetedServices = config('targeted_services', []);
    @endphp

    <div class="services-carousel" data-services-carousel>
      <button class="services-arrow prev" type="button" aria-label="{{ $isRu ? 'Предыдущие услуги' : 'Попередні послуги' }}">‹</button>
      <button class="services-arrow next" type="button" aria-label="{{ $isRu ? 'Следующие услуги' : 'Наступні послуги' }}">›</button>

      <div class="services-grid" data-services-track>
      <a href="{{ $isRu ? '/ru/services/prigon-tesla-usa/' : '/services/prigon-tesla-usa/' }}" class="service-card">
        <div class="service-icon">🚗</div>
        <div class="service-title">{{ $isRu ? 'ПРИГОН ИЗ США' : 'ПРИГІН З США' }}</div>
        <div class="service-text">
          {{ $isRu
            ? 'Компания NikolaCars поможет выбрать и привезти автомобиль Tesla из США под ключ.'
            : 'Наша компанія NikolaCars допоможе вибрати і привезти автомобіль Tesla з США під ключ.'
          }}
        </div>
        <div class="service-more">{{ $isRu ? 'Читать далее' : 'Читати далі' }}</div>
      </a>

      <a href="{{ $isRu ? '/ru/services/tesla-service/' : '/services/tesla-service/' }}" class="service-card">
        <div class="service-icon">🛠️</div>
        <div class="service-title">{{ $isRu ? 'ТЕХНИЧЕСКОЕ ОБСЛУЖИВАНИЕ TESLA' : 'ТЕХНІЧНЕ ОБСЛУГОВУВАННЯ TESLA' }}</div>
        <div class="service-text">
          {{ $isRu
            ? 'Проверка тормозов, шин и подвески, замена фильтров.'
            : 'Перевірка гальм, шин і підвіски, заміна фільтрів.'
          }}
        </div>
        <div class="service-more">{{ $isRu ? 'Читать далее' : 'Читати далі' }}</div>
      </a>

      <a href="{{ $isRu ? '/ru/services/firmware-auto/' : '/services/firmware-auto/' }}" class="service-card">
        <div class="service-icon">⚡</div>
        <div class="service-title">{{ $isRu ? 'ПРОШИВКА TESLA' : 'ПРОШИВКА АВТО' }}</div>
        <div class="service-text">
          {{ $isRu
            ? 'Обновление прошивки электрокара Tesla до актуальной версии — услуги в Киеве от наших специалистов.'
            : 'Оновлення прошивки електрокара Tesla до актуальної версії — послуги в Києві від наших фахівців.'
          }}
        </div>
        <div class="service-more">{{ $isRu ? 'Читать далее' : 'Читати далі' }}</div>
      </a>

      <a href="{{ $isRu ? '/ru/services/vidnovlennya-sertyfikativ-tesla/' : '/services/vidnovlennya-sertyfikativ-tesla/' }}" class="service-card">
        <div class="service-icon">📄</div>
        <div class="service-title">{{ $isRu ? 'ВОССТАНОВЛЕНИЕ СЕРТИФИКАТОВ' : 'ВІДНОВЛЕННЯ СЕРТИФІКАТІВ' }}</div>
        <div class="service-text">
          {{ $isRu
            ? 'Восстановление сертификатов Tesla: проверка статуса и доступных вариантов восстановления.'
            : 'Відновлення сертифікатів Tesla: перевірка статусу та доступних варіантів відновлення.'
          }}
        </div>
        <div class="service-more">{{ $isRu ? 'Читать далее' : 'Читати далі' }}</div>
      </a>

      <a href="{{ $isRu ? '/ru/services/tesla-battery-repair/' : '/services/tesla-battery-repair/' }}" class="service-card">
        <div class="service-icon">🔋</div>
        <div class="service-title">{{ $isRu ? 'РЕМОНТ БАТАРЕЙ TESLA' : 'РЕМОНТ БАТАРЕЙ TESLA' }}</div>
        <div class="service-text">
          {{ $isRu
            ? 'Диагностика и ремонт высоковольтной батареи Tesla: проверка модулей, балансировка и восстановление ресурса.'
            : 'Діагностика та ремонт високовольтної батареї Tesla: перевірка модулів, балансування та відновлення ресурсу.'
          }}
        </div>
        <div class="service-more">{{ $isRu ? 'Читать далее' : 'Читати далі' }}</div>
      </a>

      <a href="{{ $isRu ? '/ru/services/repair-tesla-door-handle/' : '/services/repair-tesla-door-handle/' }}" class="service-card">
        <div class="service-icon">🚪</div>
        <div class="service-title">{{ $isRu ? 'РЕМОНТ РУЧКИ TESLA' : 'РЕМОНТ РУЧКИ TESLA' }}</div>
        <div class="service-text">
          {{ $isRu
            ? 'Замена и ремонт ручки двери Tesla: устранение заеданий, восстановление привода и калибровка механизма.'
            : 'Заміна та ремонт ручки дверей Tesla: усунення заїдань, відновлення приводу та калібрування механізму.'
          }}
        </div>
        <div class="service-more">{{ $isRu ? 'Читать далее' : 'Читати далі' }}</div>
      </a>

      <a href="{{ $isRu ? '/ru/services/tesla-subframe-repair/' : '/services/tesla-subframe-repair/' }}" class="service-card">
        <div class="service-icon">🧰</div>
        <div class="service-title">{{ $isRu ? 'РЕМОНТ ПОДРАМНИКА TESLA' : 'РЕМОНТ ПІДРАМНИКА TESLA' }}</div>
        <div class="service-text">
          {{ $isRu
            ? 'Диагностика и ремонт подрамника Tesla после ударов и износа: проверка геометрии и восстановление ходовой.'
            : 'Діагностика та ремонт підрамника Tesla після ударів і зносу: перевірка геометрії та відновлення ходової.'
          }}
        </div>
        <div class="service-more">{{ $isRu ? 'Читать далее' : 'Читати далі' }}</div>
      </a>

      <a href="{{ $isRu ? '/ru/parts/' : '/parts/' }}" class="service-card">
        <div class="service-icon">🧩</div>
        <div class="service-title">{{ $isRu ? 'ЗАПЧАСТИ TESLA' : 'ЗАПЧАСТИНИ TESLA' }}</div>
        <div class="service-text">
          {{ $isRu
            ? 'Оригинальные и проверенные запчасти Tesla: быстрый подбор, консультация и доставка по Украине.'
            : 'Оригінальні та перевірені запчастини Tesla: швидкий підбір, консультація та доставка по Україні.'
          }}
        </div>
        <div class="service-more">{{ $isRu ? 'Перейти в каталог' : 'Перейти в каталог' }}</div>
      </a>

      @foreach($targetedServices as $service)
        <a href="{{ $isRu ? '/ru/services/' . $service['slug'] . '/' : '/services/' . $service['slug'] . '/' }}" class="service-card">
          <div class="service-icon">{{ $service['icon'] }}</div>
          <div class="service-title">{{ mb_strtoupper($isRu ? $service['name_ru'] : $service['name_uk']) }}</div>
          <div class="service-text">
            {{ $isRu
              ? $service['summary_ru']
              : $service['summary_uk']
            }}
          </div>
          <div class="service-more">{{ $isRu ? 'Читать далее' : 'Читати далі' }}</div>
        </a>
      @endforeach
      </div>
    </div>
  </div>
</section>

@if(!empty($featuredParts))
<section class="featured-parts" aria-labelledby="featuredPartsTitle">
  <div class="container">
    <div class="featured-parts-head">
      <div>
        <div class="featured-parts-kicker">{{ $isRu ? 'Последние поступления на склад' : 'Останні надходження на склад' }}</div>
        <h2 class="featured-parts-title" id="featuredPartsTitle">{{ $isRu ? 'Новые запчасти Tesla' : 'Нові запчастини Tesla' }}</h2>
      </div>
      <a class="featured-parts-all" href="{{ $isRu ? '/ru/parts/' : '/parts/' }}">{{ $isRu ? 'Все запчасти →' : 'Усі запчастини →' }}</a>
    </div>

    <div class="featured-parts-grid">
      @foreach($featuredParts as $part)
        @php
          $partSegment = trim((string) ($part['url_slug'] ?? ''));
          if ($partSegment === '') {
            $partSource = trim((string) ($part['part_number'] ?? '')) ?: trim((string) ($part['sku'] ?? ''));
            $partSlug = \Illuminate\Support\Str::slug($partSource);
            $partSegment = ($partSlug !== '' ? $partSlug : 'part').'-'.(int) $part['id'];
          }
          $partUrl = ($isRu ? '/ru/parts/' : '/parts/').$partSegment.'/';
          $partImage = $part['thumbnail_url'] ?? $part['image_url'] ?? null;
        @endphp
        <a class="featured-part" href="{{ $partUrl }}">
          <div class="featured-part-image">
            @if($partImage)
              <img src="{{ $partImage }}" width="360" height="267" loading="lazy" decoding="async" alt="{{ $part['name'] }}">
            @endif
          </div>
          <div class="featured-part-body">
            <div class="featured-part-model">{{ $part['model'] ?? 'Tesla' }}</div>
            <div class="featured-part-name">{{ $part['name'] }}</div>
            <div class="featured-part-meta">
              <span class="featured-part-code">{{ $part['part_number'] ?? '' }}</span>
              <strong class="featured-part-price">{{ (float) ($part['price_uah'] ?? 0) > 0 ? number_format((float) $part['price_uah'], 0, ',', ' ').' ₴' : ($isRu ? 'Цену уточняйте' : 'Ціну уточнюйте') }}</strong>
            </div>
          </div>
        </a>
      @endforeach
    </div>
  </div>
</section>
@endif

<section class="contacts">
  <div class="container">
    <div class="contacts-head">
      <div class="contacts-kicker">{{ $isRu ? 'Связь с нами' : 'Звʼязок з нами' }}</div>
      <h2 class="contacts-title">{{ $isRu ? 'НАШИ КОНТАКТЫ' : 'НАШІ КОНТАКТИ' }}</h2>
      <div class="contacts-lines">
        <span></span><span></span>
      </div>
    </div>

    <div class="contacts-grid">
      <div class="contacts-card">
        <div class="contact-item">
          <div class="contact-icon">📍</div>
          <div>
            <div class="contact-label">{{ $isRu ? 'АДРЕС' : 'АДРЕСА' }}</div>
            <div class="contact-value">м. Київ, вул. Колекторна, 30</div>
          </div>
        </div>

        <div class="contact-item">
          <div class="contact-icon">📞</div>
          <div>
            <div class="contact-label">{{ $isRu ? 'ТЕЛЕФОН' : 'ТЕЛЕФОН' }}</div>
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

      @php
        $mapUrl = 'https://www.google.com/maps?q=Київ,+вулиця+Колекторна,+30&output=embed';
        $mapTitle = ($locale ?? 'uk') === 'ru'
          ? 'Карта расположения NikolaCars в Киеве, улица Коллекторная, 30'
          : 'Карта розташування NikolaCars у Києві, вулиця Колекторна, 30';
      @endphp
      <div class="contacts-map">
        <template id="contactMap">
          <iframe src="{{ $mapUrl }}" referrerpolicy="no-referrer-when-downgrade"
                  allowfullscreen title="{{ $mapTitle }}"></iframe>
        </template>
        <noscript>
          <iframe src="{{ $mapUrl }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                  allowfullscreen title="{{ $mapTitle }}"></iframe>
        </noscript>
      </div>
    </div>
  </div>
</section>

<section class="service-final">
  <div class="container">
    <div class="service-final-content">
      <h2>{{ $isRu ? 'Ремонт электромобилей Тесла в Киеве' : 'Ремонт електромобілів Тесла у Києві' }}</h2>
      @if($isRu)
        <p>В сервис Тесла на Коллекторной, 30 можно обратиться, даже если вы не знаете, какой узел требует ремонта. Расскажите, что изменилось в работе Model 3, Y, S или X. Например, машина заряжается дома, но не начинает зарядку на быстрой станции. В таком случае укажите тип разъёма и текст сообщения на экране.</p>
        <h3>С чего начинается диагностика Тесла?</h3>
        <p>Если появилось предупреждение, <a href="/ru/services/tesla-computer-diagnostics/">компьютерная диагностика Тесла</a> поможет уточнить, какая система его вызвала. А если на неровностях слышен стук, опишите, с какой стороны он доносится и при какой скорости. Это поможет мастеру спланировать осмотр подвески.</p>
        <p>Сократился запас хода? Сравните расход на привычном маршруте и потери заряда на стоянке. Если нужна <a href="/ru/services/tesla-battery-repair/">проверка батареи Tesla</a>, сообщите, когда заметили изменения и при какой температуре.</p>
      @else
        <p>До сервісу Тесла на Колекторній, 30 можна звернутися, навіть якщо ви не знаєте, який вузол потребує ремонту. Розкажіть, що змінилося в роботі Model 3, Y, S або X. Наприклад, удома авто заряджається, а на швидкісній станції заряджання не починається. У такому разі вкажіть тип роз’єму й текст повідомлення на екрані.</p>
        <h3>З чого починається діагностика Тесли?</h3>
        <p>Якщо з’явилося попередження, <a href="/services/tesla-computer-diagnostics/">комп’ютерна діагностика автомобілів Тесла</a> допоможе з’ясувати, яка система його спричинила. Якщо на нерівностях чути стукіт, опишіть, з якого боку він лунає та на якій швидкості. Це допоможе майстру спланувати огляд підвіски.</p>
        <p>Зменшився запас ходу? Порівняйте витрати енергії на звичному маршруті й втрати заряду на стоянці. Якщо потрібна <a href="/services/tesla-battery-repair/">перевірка батареї Tesla</a>, повідомте, коли помітили зміни й за якої температури.</p>
      @endif

      <h3>{{ $isRu ? 'Что ещё можно сделать на СТО' : 'Що ще можна зробити на СТО' }}</h3>
      <ul class="service-final-list">
        <li>{{ $isRu ? 'Комплексная диагностика и проверка батареи' : 'Комплексна діагностика та перевірка батареї' }}</li>
        <li>{{ $isRu ? 'Обслуживание ходовой части' : 'Обслуговування ходової частини' }}</li>
        <li>{{ $isRu ? 'Восстановление сертификатов и программных функций' : 'Відновлення сертифікатів та програмних функцій' }}</li>
        <li>{{ $isRu ? 'Обновление и прошивка программного обеспечения' : 'Оновлення та прошивка програмного забезпечення' }}</li>
        <li>{{ $isRu ? 'Ремонт электроники и систем автопилота' : 'Ремонт електроніки та систем автопілоту' }}</li>
      </ul>

      <h3>{{ $isRu ? 'Почему выбирают наше СТО Tesla?' : 'Чому обирають наше СТО Tesla?' }}</h3>

      <p>
        {{ $isRu
          ? 'Мы работаем быстро и прозрачно: точная диагностика, понятная стоимость и ответственность за результат. NikolaCars — команда, которая специализируется на Tesla.'
          : 'Наш сервіс Tesla у Києві відрізняється індивідуальним підходом, точністю діагностики та відповідальністю за результат. NikolaCars — це команда експертів, яка спеціалізується виключно на електромобілях.'
        }}
      </p>

      <p>
        {{ $isRu
          ? 'Обращайтесь в NikolaCars, если нужен надежный ремонт Tesla или регулярное обслуживание. Мы позаботимся о вашем автомобиле так же внимательно, как и вы.'
          : 'Звертайтесь до NikolaCars, якщо вам потрібен надійний ремонт Tesla або комплексний Tesla сервіс. Ми подбаємо про ваш автомобіль так само уважно, як і ви.'
        }}
      </p>
      <a class="home-booking" href="#callForm_0">{{ $isRu ? 'Записаться на сервис' : 'Записатися на сервіс' }}</a>
    </div>
  </div>
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  // Keep Google Maps off the initial request path until the visitor nears contacts.
  const map = document.getElementById('contactMap');
  if (map) {
    const mount = () => map.replaceWith(map.content);
    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(entries => {
        if (!entries.some(entry => entry.isIntersecting)) return;
        observer.disconnect();
        mount();
      }, { rootMargin: '400px 0px' });
      observer.observe(map.parentElement);
    } else {
      mount();
    }
  }

  // ====== helper: utm ======
  function collectUtm() {
    const params = new URLSearchParams(window.location.search);
    const utmKeys = ['utm_source','utm_medium','utm_campaign','utm_term','utm_content','gclid','fbclid'];
    const pairs = [];
    utmKeys.forEach(k => { if (params.get(k)) pairs.push(`${k}=${params.get(k)}`); });
    return pairs.join('&');
  }

  // ====== PHONE validation (UA mobile) ======
  const uaPhoneRegex = /^\+380(39|50|63|66|67|68|73|75|77|91|92|93|94|95|96|97|98|99)\d{7}$/;

  // ====== Bind the service callback form ======
  document.querySelectorAll('form.call-form[data-call-form="1"]').forEach(form => {
    const submitBtn = form.querySelector('.call-submit');
    const successMessage = form.querySelector('[data-call-success]');
    const csrf = form.querySelector('input[name="_token"]')?.value || '';

    const phoneInput = form.querySelector('input[name="phone_digits"]');

    // digits only (9 digits after +380)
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

      const digits = (phoneInput.value || '').replace(/\D/g, '');
      const fullPhone = '+380' + digits;

      if (!uaPhoneRegex.test(fullPhone)) {
        alert(@json($isRu ? 'Введите корректный украинский номер (9 цифр после +380)' : 'Введіть коректний український номер (9 цифр після +380)'));
        phoneInput.focus();
        return;
      }

      // UI
      form.classList.remove('is-success');
      if (submitBtn) submitBtn.disabled = true;

      const fd = new FormData(form);

      // phone in full format
      fd.set('phone', fullPhone);
      fd.delete('phone_digits');

      // page + utm
      fd.set('page', window.location.href);
      fd.set('utm', collectUtm());

      try {
        const res = await (window.ncLeadRequest?.post ?? fetch)(form.action, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': csrf,
            'Accept': 'application/json'
          },
          body: fd
        }, 'home_callback');

        const json = await res.json().catch(() => ({}));

        if (!res.ok || !json.ok) {
          console.error('Lead send failed:', json);
          alert(@json($isRu ? 'Не удалось отправить заявку. Попробуйте ещё раз или позвоните нам.' : 'Не вдалося надіслати заявку. Спробуйте ще раз або зателефонуйте нам.'));
          return;
        }

        window.ncLeadRequest?.complete('home_callback', json);
        window.ncAnalytics?.lead('home_callback', json);
        if (successMessage) {
          successMessage.textContent = window.ncLeadSuccessMessage(json, successMessage.dataset.defaultMessage);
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

  // ====== Services carousel (4 visible cards on desktop) ======
  const servicesCarousel = document.querySelector('[data-services-carousel]');
  if (servicesCarousel) {
    const track = servicesCarousel.querySelector('[data-services-track]');
    const prevBtn = servicesCarousel.querySelector('.services-arrow.prev');
    const nextBtn = servicesCarousel.querySelector('.services-arrow.next');

    const getStep = () => {
      const firstCard = track?.querySelector('.service-card');
      if (!firstCard || !track) return 0;

      const cardStyles = window.getComputedStyle(firstCard);
      const marginRight = parseFloat(cardStyles.marginRight) || 0;
      const gap = parseFloat(window.getComputedStyle(track).columnGap || window.getComputedStyle(track).gap) || 0;
      return firstCard.getBoundingClientRect().width + marginRight + gap;
    };

    const updateArrowState = () => {
      if (!track || !prevBtn || !nextBtn) return;

      const maxScrollLeft = track.scrollWidth - track.clientWidth - 1;
      prevBtn.disabled = track.scrollLeft <= 0;
      nextBtn.disabled = track.scrollLeft >= maxScrollLeft;
    };

    const slideTrack = (direction) => {
      if (!track) return;

      const step = getStep();
      if (!step) return;

      track.scrollBy({
        left: direction * step,
        behavior: 'smooth',
      });
    };

    prevBtn?.addEventListener('click', () => slideTrack(-1));
    nextBtn?.addEventListener('click', () => slideTrack(1));
    track?.addEventListener('scroll', updateArrowState, { passive: true });
    window.addEventListener('resize', updateArrowState);

    updateArrowState();
  }
});
</script>
@endpush

@endsection
