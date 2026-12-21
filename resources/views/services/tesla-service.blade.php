@extends('layouts.app')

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

@section('title', $isTargetedPage ? $metaTitle : ($pageTitle ?? ($isRu ? 'Сервис Tesla в Киеве — диагностика и ремонт | NikolaCars' : 'Сервіс Tesla у Києві — діагностика та ремонт | NikolaCars')))

@section('description', $isTargetedPage ? $metaDescription : ($metaDescription ?? ($isRu ? 'СТО Tesla в Киеве: компьютерная диагностика, ремонт батарей, электромоторов, подвески и электроники. Запись на сервис NikolaCars.' : 'СТО Tesla у Києві: комп’ютерна діагностика, ремонт батарей, електромоторів, підвіски та електроніки. Запис на сервіс NikolaCars.')))
@section('content')
<section class="service-hero{{ $isTargetedPage ? ($hasLongHeroTitle ? ' service-hero--long-title' : '') : ' service-hero--tesla-main' }}">
  <div class="hero-wrap">
    <div class="service-hero-slider" aria-label="Hero">
      <div class="service-hero-slide" style="background: url('/assets/img/slider/tesla-service.webp') center/cover no-repeat, #000;">
        <div class="service-hero-inner">
          <div class="service-hero-content">

            {{-- LEFT TEXT --}}
            <div class="service-hero-left">
              <h1 class="service-hero-title">
                {{ $isTargetedPage
                  ? ($serviceData[$isRu ? 'h1_ru' : 'h1_uk'] ?? $serviceName)
                  : ($isRu ? 'Диагностика, ремонт и обслуживание Tesla в Киеве' : 'Діагностика, ремонт та обслуговування Tesla у Києві')
                }}
              </h1>
              <div class="service-hero-subtitle">
                {{ $isRu
                  ? ($isTargetedPage
                      ? ($serviceData['hero_subtitle_ru'] ?? ($serviceEditorial['summary_ru'] ?? ''))
                      : 'Диагностика, ремонт, техническое обслуживание и прошивки Tesla в Киеве.')
                  : ($isTargetedPage
                      ? ($serviceData['hero_subtitle_uk'] ?? ($serviceEditorial['summary_uk'] ?? ''))
                      : 'Діагностика, ремонт, технічне обслуговування та прошивки Tesla у Києві.')
                }}
              </div>
            </div>

            {{-- RIGHT FORM (как на скрине) --}}
            <form class="call-form" id="callForm" action="{{ route('lead.callback') }}" method="post" novalidate>
              @csrf

              <div class="call-form-title">{{ $isRu ? 'ЗАКАЗАТЬ ЗВОНОК' : 'ЗАМОВИТИ ДЗВІНОК' }}</div>
              <div class="call-form-desc">
                {{ $isRu
                  ? 'Оставьте свои контактные данные — наш менеджер свяжется с вами и ответит на все вопросы.'
                  : "Залиште свої контактні дані, після чого наш менеджер зв'яжеться з Вами і відповість на всі запитання."
                }}
              </div>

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

                <button class="call-submit" type="submit">{{ $isRu ? 'Перезвонить' : 'Передзвонити' }}</button>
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

      <h2 class="service-article-h1">
        {{ $isTargetedPage
          ? mb_strtoupper($serviceName)
          : ($isRu ? 'СЕРВИС TESLA В КИЕВЕ' : 'СЕРВІС TESLA У КИЄВІ')
        }}
      </h2>

      <div class="service-article-lines">
        <span></span><span></span>
      </div>

      <div class="service-article-text">
        @if($isTargetedPage)
          {!! $articleHtml !!}
        @else
          <p>
            {!! $isRu
              ? 'Нужно профессиональное <strong>обслуживание Tesla в Киеве</strong>? Сервисный центр NikolaCars с 2018 года специализируется на диагностике, ремонте и техническом обслуживании электромобилей Tesla. Мы работаем как с плановыми регламентными работами, так и с комплексным ремонтом после ДТП или неисправностями электроники.'
              : 'Потрібне професійне <strong>обслуговування Тесла у Києві</strong>? Сервісний центр NikolaCars з 2018 року спеціалізується на діагностиці, ремонті та технічному обслуговуванні електромобілів Tesla. Ми працюємо як із плановими регламентними роботами, так і з комплексним ремонтом після ДТП або несправностями електроніки.'
            !!}
          </p>
          <p>
            {!! $isRu
              ? 'Наш <strong>сервис Tesla</strong> охватывает типовые и сложные задачи: проверку подвески, тормозной системы, кондиционера, высоковольтной батареи и системы зарядки. Проводим компьютерную диагностику Tesla, проверяем авто перед покупкой и выполняем адаптацию, прошивку и подготовку электрокара к эксплуатации в Украине.'
              : 'Наш <strong>сервіс Tesla</strong> охоплює типові та складні задачі: перевірку підвіски, гальмівної системи, кондиціонера, високовольтної батареї та системи заряджання. Проводимо комп’ютерну діагностику Tesla, перевіряємо авто перед покупкою та виконуємо адаптацію, прошивку й підготовку електрокара до експлуатації в Україні.'
            !!}
          </p>
          <p>
            {!! $isRu
              ? 'Выбирая <strong>обслуживание автомобилей Tesla</strong> в NikolaCars, вы получаете прозрачный подход к работе: предварительная диагностика, детальная смета, согласование каждого этапа ремонта и четкие сроки выполнения. По запросу предоставляем фото- и видеоотчет процесса. Если нужны запчасти — оперативно подберем оригинальные или проверенные аналоги и организуем доставку.'
              : 'Обираючи <strong>обслуговування автомобілів Tesla</strong> в NikolaCars, ви отримуєте прозорий підхід до роботи: попередня діагностика, детальний кошторис, погодження кожного етапу ремонту та чіткі строки виконання. За запитом надаємо фото- та відеозвіт процесу. Якщо необхідні запчастини — оперативно підберемо оригінальні або перевірені аналоги та організуємо доставку.'
            !!}
          </p>
          <h3>{{ $isRu ? 'Что входит в обслуживание Tesla' : 'Що входить у обслуговування Тесла' }}</h3>
          <p>
            {!! $isRu
              ? 'Комплексное <strong>техническое обслуживание Tesla</strong> включает компьютерную диагностику, считывание и анализ ошибок, тестирование электронных систем, проверку ходовой части, тормозной системы и подвески, обслуживание кондиционера, контроль состояния АКБ и замену расходных материалов. При необходимости выполняем ремонт отдельных узлов и агрегатов по результатам диагностики.'
              : 'Комплексне <strong>технічне обслуговування Tesla</strong> включає комп’ютерну діагностику, зчитування та аналіз помилок, тестування електронних систем, перевірку ходової частини, гальмівної системи та підвіски, обслуговування кондиціонера, контроль стану АКБ та заміну витратних матеріалів. У разі потреби виконуємо ремонт окремих вузлів і агрегатів за результатами діагностики.'
            !!}
          </p>
          <p>
            {{ $isRu
              ? 'Ниже вы можете ознакомиться с нашим подходом к работе и узнать, как проходит запись на сервис Tesla в Киеве.'
              : 'Нижче ви можете ознайомитися з нашим підходом до роботи та дізнатися, як проходить запис на сервіс Tesla у Києві.'
            }}
          </p>
        @endif
      </div>

      @if(!$isTargetedPage)
        <div class="service-article-text">
          <h3>{{ $isRu ? 'Компьютерная диагностика Tesla: с чего начинается ремонт' : 'Комп’ютерна діагностика Tesla: з чого починається ремонт' }}</h3>
          <p>{{ $isRu
            ? 'Опишите симптомы, сообщения на экране и условия, в которых возникает неисправность. Диагностика помогает определить причину и необходимый объём работ: ошибки электронных систем, состояние батареи и зарядки, подвески или тормозов проверяются в зависимости от обращения. Считывание ошибок само по себе не заменяет проверку неисправного узла.'
            : 'Опишіть симптоми, повідомлення на екрані та умови, за яких виникає несправність. Діагностика допомагає визначити причину й необхідний обсяг робіт: помилки електронних систем, стан батареї та заряджання, підвіски або гальм перевіряються залежно від звернення. Зчитування помилок саме по собі не замінює перевірку несправного вузла.' }}</p>
          <p>{{ $isRu
            ? 'Для записи укажите модель Tesla, год выпуска и VIN, если он доступен. Стоимость диагностики и ремонта зависит от задачи, необходимых работ и запчастей; смету согласовываем до ремонта. Универсальную цену без проверки автомобиля не указываем.'
            : 'Для запису вкажіть модель Tesla, рік випуску та VIN, якщо він доступний. Вартість діагностики й ремонту залежить від завдання, необхідних робіт і запчастин; кошторис погоджуємо до ремонту. Універсальну ціну без перевірки автомобіля не вказуємо.' }}</p>
        </div>
        <div class="service-related">
          <h2 class="service-related-title">{{ $isRu ? 'Выберите услугу для вашей Tesla' : 'Оберіть послугу для вашої Tesla' }}</h2>
          <div class="service-related-grid">
            @foreach([
              ['tesla-computer-diagnostics', 'Комп’ютерна діагностика Tesla', 'Компьютерная диагностика Tesla'],
              ['tesla-battery-repair', 'Діагностика та ремонт батареї', 'Диагностика и ремонт батареи'],
              ['tesla-electricmotor-repair', 'Ремонт електромотора Tesla', 'Ремонт электромотора Tesla'],
              ['tesla-suspension-repair', 'Ремонт підвіски Tesla', 'Ремонт подвески Tesla'],
              ['tesla-charge-port-repair', 'Ремонт порту заряджання', 'Ремонт порта зарядки'],
              ['tesla-pre-purchase-inspection', 'Перевірка Tesla перед купівлею', 'Проверка Tesla перед покупкой'],
            ] as $serviceLink)
              <a class="service-related-link" href="{{ ($isRu ? '/ru/services/' : '/services/').$serviceLink[0].'/' }}"><span>{{ $serviceLink[$isRu ? 2 : 1] }}</span></a>
            @endforeach
          </div>
        </div>
        <div class="service-article-text">
          <h3>{{ $isRu ? 'Где находится СТО Tesla NikolaCars и как записаться' : 'Де знаходиться СТО Tesla NikolaCars і як записатися' }}</h3>
          <p>{{ $isRu ? 'Наш адрес: Киев, ул. Коллекторная, 30. Оставьте заявку в форме на этой странице или воспользуйтесь контактами СТО. Перед приездом согласуйте время и перечень работ.' : 'Наша адреса: Київ, вул. Колекторна, 30. Залиште заявку у формі на цій сторінці або скористайтеся контактами СТО. Перед приїздом погодьте час і перелік робіт.' }} <a href="{{ $isRu ? '/ru/contacts/' : '/contacts/' }}">{{ $isRu ? 'Контакты и расположение сервиса' : 'Контакти та розташування сервісу' }}</a>.</p>
        </div>
      @endif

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
                  <img src="/images/reviews/egor.jpg" alt="Егор Титов">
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
                  <img src="/images/reviews/yula.jpg" alt="Юла">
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
                  <img src="/images/reviews/yuriy.jpg" alt="Юрій">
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
                  <img src="/images/reviews/denis.jpg" alt="Денис Б">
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
          <iframe
            src="https://www.google.com/maps?q=Київ,+вулиця+Колекторна,+30&output=embed"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade">
          </iframe>
        </div>
      </div>
    </div>
  </section>

  @if(!$isTargetedPage || trim($isRu ? ($serviceData['final_html_ru'] ?? '') : ($serviceData['final_html_uk'] ?? '')) !== '')
  <section class="service-final">
    <div class="container">
      <div class="service-final-content">
        @if($isTargetedPage)
          @php
            $isRuFinalHeadingException = in_array(($serviceData['slug'] ?? ''), [
              'tesla-navigation-firmware',
              'tesla-drive-unit-oil-repair',
            ], true);
          @endphp
          @if(!$isRu || $isRuFinalHeadingException)
            <h2>{{ $isRu ? ($serviceData['final_title_ru'] ?? $serviceData['name_ru']) : ($serviceData['final_title_uk'] ?? $serviceData['name_uk']) }}</h2>
          @endif
          {!! $isRu ? ($serviceData['final_html_ru'] ?? '') : ($serviceData['final_html_uk'] ?? '') !!}
        @else

        <h2>{{ $isRu ? 'Обслуживание Tesla: инструкция и реальность' : 'Обслуговування Тесла: інструкція та реальність' }}</h2>

        <p>
          {{ $isRu
            ? 'Электрокары Tesla всё чаще появляются на наших дорогах, и статистика за первый квартал 2024 года подтверждает эту тенденцию. Одно из главных преимуществ этих машин для украинского потребителя — возможность экономить во время эксплуатации.'
            : 'Електрокари Тесла все частіше з’являються на наших дорогах, і статистика за перший квартал 2024 року зберігає цю тенденцію. Чи не найвагоміша перевага цих машин для українського споживача — можливість економити під час експлуатації.'
          }}
        </p>

        <p>
          {{ $isRu
            ? 'Во-первых, электроэнергия даже после повышения цены будет дешевле, чем бензин. Во-вторых, в конструкции нет топливных фильтров, свечей зажигания и другой «начинки», которую нужно регулярно чистить или менять — заметная статья расходов отпадает.'
            : 'По-перше, електроенергія, навіть після підвищення ціни, коштуватиме дешевше, ніж бензин. По-друге, у конструкції не передбачено паливних фільтрів, свічок запалювання та іншої «начинки», яку треба регулярно чистити або замінювати. Тобто, вагома стаття регулярних та суттєвих витрат відпадає.'
          }}
        </p>

        <p>
          {{ $isRu
            ? 'Однако любая машина — живой механизм: он изнашивается и требует своевременного внимания. Всё, что нужно знать о Tesla — обслуживание в Киеве, диагностика и ремонт — ниже.'
            : 'Однак будь-яка машина — живий механізм, який зношується, втомлюється і потребує своєчасної уваги. Все, що треба знати про Тесла — обслуговування в Києві, діагностику та ремонт — далі.'
          }}
        </p>

        <h3>{{ $isRu ? 'Обслуживание автомобилей TESLA' : 'Обслуговування автомобілів TESLA' }}</h3>
        <h3>{{ $isRu ? 'Три классических этапа обслуживания Tesla' : 'Три класичні етапи обслуговування машин Тесла' }}</h3>

        <p>
          {{ $isRu
            ? 'Они актуальны и для электромобилей Tesla — так же, как и для «электричек» любого другого производителя.'
            : 'Вони стосуються і електромобілів Tesla — так само як і «електричок» будь-якого іншого виробника.'
          }}
        </p>

        <h4>{{ $isRu ? 'Осмотр водителем' : 'Огляд водієм' }}</h4>

        <p>
          {{ $isRu
            ? 'Это один из первых уроков в любой автошколе и основа безопасности: перед каждой поездкой водитель должен убедиться, что всё исправно. Это колёса, тормоза, рулевое, освещение, очистка лобового стекла и т.д.'
            : 'Це один із найперших уроків у будь-якій школі водіння. І основа безпеки: перед кожним виїздом водій має переконатися, що все справне. Все — це колеса, гальма, системи кермування та зовнішнього освітлення, очищення лобового скла тощо.'
          }}
        </p>

        <p>
          {{ $isRu
            ? 'Единственное отличие — вместо «полного бака» должен быть достаточный заряд тяговой батареи. Чтобы пополнить запас хода, нужно 30–45 минут, но постоянно заряжать в скоростном режиме специалисты не рекомендуют, если не хотите чаще делать ремонт или менять АКБ.'
            : 'Єдина відмінність, в автокарі замість «повного бака» має бути достатній рівень заряду тягової батареї. Щоб поповнити запас ходу треба 30-45 хвилин, але постійно заряджати машину у швидкісному режимі фахівці все ж не рекомендують, — якщо не хочете робити зайвий ремонт Тесла, або замінювати АБК частіше, ніж це передбачено регламентом.'
          }}
        </p>

        <p>{{ $isRu ? 'Также задача водителя:' : 'Також задача водія:' }}</p>

        <ul class="service-final-list">
          <li>{{ $isRu ? 'вовремя пополнять уровень жидкости стеклоомывателя,' : 'вчасно поповнювати рівень рідини склоомивача,' }}</li>
          <li>{{ $isRu ? 'следить за стабильностью давления в шинах,' : 'слідкувати за стабільністю тиску у шинах,' }}</li>
          <li>{{ $isRu ? 'контролировать систему кондиционирования.' : 'контролювати систему кондиціонування.' }}</li>
        </ul>

        <h4>{{ $isRu ? 'Сезонное обслуживание Tesla' : 'Сезонне обслуговування Тесла' }}</h4>

        <p>
          {{ $isRu
            ? 'Предзимняя подготовка электрокара в основном связана со сменой резины. Делать это лучше на Tesla СТО. Есть мнение, что можно обойтись всесезонными шинами — да, но если вы зимой ездите только по городу и на короткие дистанции.'
            : 'Передзимова підготовка електрокара зосереджена на його «перевзуванні». Замінювати гуму треба в умовах Тесла СТО. Є думка, що можна обійтися чотирисезонними шинами. Так, можна, але якщо ви плануєте пересуватися взимку лише містом і лише на мінімальні відстані.'
          }}
        </p>

        <p>
          {{ $isRu
            ? 'Одновременно целесообразно обновить комплект датчиков давления: в холод давление падает чаще, а контролировать параметр важно.'
            : 'Одночасно доцільно оновити комплект датчиків тиску у шинах: під час холодів тиск у них падає частіше, а контролювати цей параметр вкрай важливо.'
          }}
        </p>

        <p>
          {{ $isRu
            ? 'Для авто, которые эксплуатируются в холодных регионах, производитель рекомендует чистить и смазывать тормозные суппорты ежегодно или каждые 20 тыс. км.'
            : 'Для автомобілів, що експлуатуються в холодних регіонах (а українські зими важко назвати лагідними), виробник рекомендує чистити та змащувати всі гальмівні супорти щороку, або через кожні 20 тис км пробігу.'
          }}
        </p>

        <p>
          {{ $isRu
            ? 'Весной забот чуть больше: кроме смены резины, важно проверить электрику, кондиционер и главное — аккумуляторную батарею (АКБ), ведь холод — дополнительная нагрузка для этих элементов.'
            : 'На початку весняно-літнього сезону клопотів трохи більше. Так, окрім заміни гуми на літню, необхідно перевірити електрику, систему кондиціонування, та головне, серце електроавтівки — акумуляторну батарею (АКБ). Для кожного із цих елементів холод є додатковим навантаженням.'
          }}
        </p>

        <h4>{{ $isRu ? 'Техническое обслуживание Tesla' : 'Технічне обслуговування Тесла' }}</h4>

        <p>
          {{ $isRu
            ? 'Tesla не устанавливает единое обязательное ежегодное ТО для всех автомобилей. Рекомендуемые проверки и интервалы зависят от модели, года выпуска и условий эксплуатации. План обслуживания сверяем с руководством именно вашего автомобиля и его фактическим состоянием.'
            : 'Tesla не встановлює єдине обов’язкове щорічне ТО для всіх автомобілів. Рекомендовані перевірки та інтервали залежать від моделі, року випуску й умов експлуатації. План обслуговування звіряємо з керівництвом саме вашого автомобіля та його фактичним станом.'
          }}
        </p>

        <p>
          {{ $isRu
            ? 'Во время визита специалисты NikolaCars в первую очередь проверят батарею, подвеску, тормозные колодки, диски, рулевое и амортизаторы. Отбалансируют колёса — иначе это влияет на управляемость и ресурс шин. Также проверят охлаждающую жидкость для АКБ и при необходимости заменят щётки стеклоочистителя.'
            : 'Під час візиту, фахівці NikolaCars в Києві у першу чергу перевірять стан батареї, підвіски, гальмівних колодок. А також дисків, рульового управління та амортизаторів. Збалансують та відцентрують колеса і шини, — в іншому разі це впливає на керованість, термін служби шин та компоненти рульового керування. А ще приділять увагу вимірам охолоджувальної рідини для АКБ і за необхідності замінять щіточки очищувача скла.'
          }}
        </p>

        <p>{{ $isRu ? 'Эти и другие работы укладываются в три этапа:' : 'Ці та інші роботи укладаються у три етапи:' }}</p>

        <ul class="service-final-list">
          <li>{{ $isRu ? 'Диагностика Tesla;' : 'Діагностика тесла;' }}</li>
          <li>{{ $isRu ? 'Адаптация систем и узлов;' : 'Адаптація систем та вузлів;' }}</li>
          <li>{{ $isRu ? 'Замена технических жидкостей и элементов.' : 'Заміна технічних рідин та елементів.' }}</li>
        </ul>

        <h3>{{ $isRu ? 'Правила от производителя' : 'Правила від виробника' }}</h3>

        <p>
          {{ $isRu
            ? 'Инструкция Tesla лаконична. В ней указана периодичность замены компонентов, важных для стабильной работы электроники. Основные пункты:'
            : 'Інструкція від автомобіля Тесла лаконічна. Із неї можна дізнатися про періодичність заміни складових, важливих для стабільної роботи всіх електронних механізмів. Ось основні пункти:'
          }}
        </p>

        <ul class="service-final-list">
          <li>{{ $isRu ? 'Тормозную жидкость Tesla рекомендует проверять на загрязнение каждые 4 года и заменять при необходимости. Условия эксплуатации могут требовать более частых проверок.' : 'Гальмівну рідину Tesla рекомендує перевіряти на забруднення кожні 4 роки та замінювати за потреби. Умови експлуатації можуть вимагати частіших перевірок.' }}</li>
          <li>{{ $isRu ? 'Сообщение «12V Battery Needs Service» относится к низковольтной батарее, а не к тяговой. Неисправности этих систем требуют разной диагностики. Работы с высоковольтными компонентами выполняют квалифицированные специалисты.' : 'Повідомлення «12V Battery Needs Service» стосується низьковольтної батареї, а не тягової. Несправності цих систем потребують різної діагностики. Роботи з високовольтними компонентами виконують кваліфіковані фахівці.' }}</li>
          <li>{{ $isRu ? 'Обслуживание системы охлаждения выполняют по руководству конкретной модели и результатам проверки, а не по универсальному пробегу для всех Tesla.' : 'Обслуговування системи охолодження виконують за керівництвом конкретної моделі та результатами перевірки, а не за універсальним пробігом для всіх Tesla.' }}</li>
          <li>{{ $isRu ? 'Тормозные колодки и диски проверяют на износ; необходимость замены определяют по состоянию, а не только по пробегу.' : 'Гальмівні колодки та диски перевіряють на зношення; потребу в заміні визначають за станом, а не лише за пробігом.' }}</li>
          <li>{{ $isRu ? 'Салонный фильтр рекомендуется менять раз в 2–3 года (в зависимости от модели).' : 'Повітряний фільтр салону. Він запобігає потраплянню пилку, промислових опадів, дорожнього пилу та інших частинок через вентиляційні отвори. Замінювати його рекомендується раз на 2 або на 3 роки (в залежності від моделі машини);' }}</li>
          <li>{{ $isRu ? 'Обслуживание кондиционера включает замену мешка с влагопоглотителем. Делать это нужно каждые 3–4 года (в зависимости от модели).' : 'Обслуговування кондиціонера передбачає заміну мішка з вологопоглиначем для кондиціонера. Це подовжує термін служби та підвищує ефективність системи кондиціонування. Проводити необхідні маніпуляції треба кожні 3 або 4 роки, в залежності від конкретної моделі Тесла.' }}</li>
          <li>{{ $isRu ? 'Перестановка колёс и замена шин — разные работы. Схему и интервал перестановки выбирают по руководству модели, а шины меняют по износу и состоянию.' : 'Перестановка коліс і заміна шин — різні роботи. Схему та інтервал перестановки обирають за керівництвом моделі, а шини замінюють за зношенням і станом.' }}</li>
        </ul>

        <p><a href="https://www.tesla.com/support/vehicle-maintenance">{{ $isRu ? 'Официальные рекомендации Tesla по обслуживанию' : 'Офіційні рекомендації Tesla щодо обслуговування' }}</a>. {{ $isRu ? 'Для точных интервалов используйте руководство вашей модели и года выпуска.' : 'Для точних інтервалів використовуйте керівництво вашої моделі та року випуску.' }}</p>

        <h3>{{ $isRu ? 'Выводы:' : 'Висновки:' }}</h3>

        <p>
          {{ $isRu
            ? 'Электромобили проще обслуживать, чем бензиновые авто, но есть нюанс: ТО нужно проводить только в профильных сервисных центрах. Сертифицированные специалисты NikolaCars — это квалифицированная компьютерная диагностика Tesla в Киеве и комплексное сервисное обслуживание электрокаров.'
            : '«Електрички» простіше обслуговувати, аніж звичайні бензинові машини, але є нюанс: ТО має проводитися лише у профільних сервісних центрах. Сертифіковані спеціалісти NikolaCars — це кваліфікована комп’ютерна діагностика Тесла в Києві та комплексне сервісне обслуговування електрокарів.'
          }}
        </p>

        <p>
          {{ $isRu
            ? 'Для качественной диагностики нужна специфическая аппаратура, которой на обычных станциях нет. Например, диагностический разъём OBD2 присутствует далеко не везде. А качественный сервис Tesla требует специнструментов и специалистов, которые умеют с ними работать.'
            : 'Адже для якісної діагностики потрібно щонайменше специфічна апаратура, якої на звичайних станціях немає. Приміром, — стандартний діагностичний роз’єм OBD2, який є далеко не в усіх сервісних центрах. А якісне обслуговування авто Тесла вимагає спеціальних інструментів і фахівців, які вміють їх використовувати.'
          }}
        </p>

        <p>
          {{ $isRu
            ? 'Специалисты СТО NikolaCars выполнят ремонт любой сложности: электроника, замена батареи, слесарные и кузовные работы, замена замков и т.д. Также при необходимости помогут:'
            : 'Фахівці СТО NikolaCars виконають ремонт будь-якої складності для електрокара Тесла. Зокрема, це ремонт електроніки, заміна батареї, слюсарні та кузовні роботи, заміна замків тощо. Також за необхідності тут допоможуть:'
          }}
        </p>

        <ul class="service-final-list">
          <li>{{ $isRu ? 'Обновить программное обеспечение Tesla,' : 'Оновити програмне забезпечення Тесла,' }}</li>
          <li>{{ $isRu ? 'Провести удалённую системную диагностику,' : 'Провести віддалену системну діагностику,' }}</li>
          <li>{{ $isRu ? 'Дооснастить авто и сделать тюнинг.' : 'Дооснастити автівку та зробити їй тюнінг.' }}</li>
        </ul>
        @endif

      </div>
    </div>
  </section>

  @endif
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
    const uaPhoneRegex = /^\+380(39|50|63|66|67|68|73|77|91|92|93|94|95|96|97|98|99)\d{7}$/;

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
