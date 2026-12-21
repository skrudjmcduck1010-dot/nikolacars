@extends('layouts.app')

@php
  $isRu = (($locale ?? 'uk') === 'ru');
@endphp

@section('title', $isRu
  ? 'Пригон Tesla из США в Киев — расчёт стоимости под ключ'
  : 'Пригін Tesla зі США до Києва — розрахунок вартості під ключ'
)

@section('description', $isRu
  ? 'Подбор Tesla на аукционах США, расчёт ставки, доставка в Киев и ремонт. Как проверить лот по VIN, оценить повреждения батареи и учесть расходы до покупки.'
  : 'Підбір Tesla на аукціонах США, розрахунок ставки, доставка до Києва й ремонт. Як перевірити лот за VIN, оцінити пошкодження батареї та врахувати витрати.'
)

@section('content')
<section class="service-hero">
  <div class="hero-wrap">
    <div class="service-hero-slider" aria-label="Hero">
      <div class="service-hero-slide">
        <div class="service-hero-inner">
          <div class="service-hero-content">

            {{-- LEFT TEXT --}}
            <div class="service-hero-left">
              <h1 class="service-hero-title">{{ $isRu ? 'Сколько стоит пригнать Tesla из США в Киев?' : 'Скільки коштує пригнати Tesla зі США до Києва?' }}</h1>
              <div class="service-hero-subtitle">{{ $isRu ? 'До торгов рассчитаем расходы на доставку, растаможку, ремонт и регистрацию.' : 'До торгів розрахуємо витрати на доставку, розмитнення, ремонт і реєстрацію.' }}</div>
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
        {{ $isRu ? 'TESLA ИЗ США ПОД КЛЮЧ' : 'ТЕСЛА ЗІ США ПІД КЛЮЧ' }}
      </h2>

      <div class="service-article-lines">
        <span></span><span></span>
      </div>

      <div class="service-article-text">

        @if($isRu)
          <p>Пригон Tesla из США в Киев начинаем с бюджета на автомобиль после ремонта. Вычитаем доставку, оформление и ремонт. Оставляем резерв на скрытые повреждения. Считаем максимальную ставку с учётом комиссии аукциона.</p>
        @else
          <p>Пригін Tesla зі США до Києва починаємо з бюджету на автомобіль після ремонту. Віднімаємо витрати на доставку, оформлення й ремонт. Залишаємо резерв на приховані пошкодження. Рахуємо максимальну ставку з урахуванням комісії аукціону.</p>
        @endif

        @if($isRu)
          <p>Разделяем расходы на три группы. Сумма покупки и сборы зависят от ставки. Считаем весь путь от площадки до Киева. Включаем перевозку по США, морем и из порта. Отдельно считаем таможенные платежи и услуги брокера. Указываем примерную стоимость ремонта.</p>
        @else
          <p>Ділимо витрати на три групи. Сума купівлі та збори залежать від ставки. Рахуємо весь шлях від майданчика в США до Києва. Враховуємо перевезення в США, морем і з порту до Києва. Окремо рахуємо митні платежі та послуги брокера. Вказуємо орієнтовну ціну ремонту.</p>
        @endif

        <h3>{{ $isRu ? 'Tesla из США под ключ — что согласовать до покупки?' : 'Tesla зі США під ключ — що погодити до купівлі?' }}</h3>
        @if($isRu)
          <p>NikolaCars занимается пригоном Tesla из Америки с 2018 года. Сравните Model 3 и Model Y до торгов. Уточните, доступен ли тест-драйв в Киеве. Так вы сможете сравнить посадку, обзор и вместимость багажника. Доступность нужной версии согласуем заранее.</p>
        @else
          <p>NikolaCars займається пригоном Tesla з Америки з 2018 року. Обираєте між Model 3 та Model Y? До торгів уточніть, чи доступний тест-драйв у Києві. Так ви зможете порівняти посадку, огляд і місткість багажника. Наявність потрібної версії узгодимо заздалегідь.</p>
        @endif
        @if($isRu)
          <p>Назовите модель, год и допустимые повреждения. Укажите общий бюджет с доставкой и ремонтом. До торгов согласуем выбранный лот, предел ставки и состав расходов. По данным аукциона делаем предварительную оценку. Полный объём ремонта определим после осмотра.</p>
        @else
          <p>Назвіть модель, рік і допустимі пошкодження. Вкажіть загальний бюджет із доставкою та ремонтом. До торгів погодимо обраний лот, межу ставки та склад витрат. За даними аукціону робимо попередню оцінку. Повний обсяг ремонту визначимо після огляду.</p>
        @endif
        @if($isRu)
          <p>После осмотра согласуем <a href="/ru/services/tesla-service/">диагностику и ремонт Tesla</a>. При необходимости предложим <a href="/ru/services/tesla-navigation-firmware/">настройку навигации</a>. Составляем список работ для вашей Tesla.</p>
          <p>Перед выдачей проверяем их результат.</p>
        @else
          <p>Після огляду погодимо <a href="/services/tesla-service/">діагностику та ремонт Tesla</a>. За потреби запропонуємо <a href="/services/tesla-navigation-firmware/">налаштування навігації</a>. Складаємо перелік робіт для вашої Tesla.</p>
          <p>Перед видачею перевіряємо результат.</p>
        @endif

        <h3>{{ $isRu ? 'Где и как мы покупаем автомобиль' : 'Де і як ми купуємо автомобіль' }}</h3>

        @if($isRu)
          <p>Ищем лоты на Copart, IAA и Manheim. Сравниваем историю машин и характер повреждений. Даже у Model 3 и Model Y одного года цены на ремонт отличаются. Проверяем версии фар, бамперов, датчиков и других деталей. Подбор запчастей уточняем по VIN и комплектации.</p>
        @else
          <p>Шукаємо лоти на Copart, IAA та Manheim. Порівнюємо історію машин і характер пошкоджень. Навіть для Model 3 та Model Y одного року ціна ремонту різниться. Перевіряємо версії фар, бамперів, датчиків та інших деталей. Підбір запчастин уточнюємо за VIN і комплектацією.</p>
        @endif

        @if($isRu)
          <p>Сверяем VIN, пробег и фото салона и кузова. Уточняем, где стоит машина и есть ли ключи. Цена доставки зависит от расстояния до порта и погрузки.</p>
        @else
          <p>Звіряємо VIN, пробіг і фото салону та кузова. Уточнюємо, де стоїть авто й чи є ключі. Ціна доставки залежить від відстані до порту й завантаження.</p>
        @endif

      </div>
    </div>
  </div>

  <section class="steps">
    <div class="steps-bg" aria-hidden="true"></div>
    <div class="steps-overlay" aria-hidden="true"></div>

    <div class="steps-inner">
      <div class="steps-grid">

        {{-- I --}}
        <div class="step">
          <div class="step-ico">
            {{-- check --}}
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M9.2 16.6 4.8 12.2l1.4-1.4 3 3 8-8 1.4 1.4-9.4 9.4z"/>
            </svg>
          </div>
          <div class="step-body">
            <div class="step-title">
              {{ $isRu ? 'I ЭТАП: ОПРЕДЕЛЕНИЕ КРИТЕРИЕВ ПОКУПКИ' : 'I ЕТАП: ВИЗНАЧЕННЯ КРИТЕРІЇВ КУПІВЛІ' }}
            </div>
            <div class="step-line"></div>
            <div class="step-text">
              {{ $isRu
                ? 'На этом этапе мы определяем критерии покупки и подписываем договор.'
                : 'На даному етапі ми визначаємося з критеріями купівлі та підписуємо договір.'
              }}
            </div>
          </div>
        </div>

        {{-- II --}}
        <div class="step">
          <div class="step-ico">
            {{-- monitor --}}
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M4 5h16v10H4V5zm2 2v6h12V7H6zm3 12h6v-2H9v2z"/>
            </svg>
          </div>
          <div class="step-body">
            <div class="step-title">
              {{ $isRu ? 'II ЭТАП: ПОИСК АВТО И ТОРГИ' : 'II ЕТАП: ПОШУК АВТО І ТОРГИ' }}
            </div>
            <div class="step-line"></div>
            <div class="step-text">
              {{ $isRu
                ? 'Наши менеджеры ищут авто на аукционах и стараются выкупить автомобиль, который вас интересует (все варианты предварительно согласовываются с вами в мессенджере).'
                : 'Наші менеджери займаються пошуком авто на аукціонах і намагаються викупити автомобіль, який Вас цікавить (всі варіанти попередньо з Вами узгоджуються в месенджері).'
              }}
            </div>
          </div>
        </div>

        {{-- III --}}
        <div class="step">
          <div class="step-ico">
            {{-- card --}}
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M3 6h18v12H3V6zm2 2v1h14V8H5zm0 4v4h14v-4H5z"/>
            </svg>
          </div>
          <div class="step-body">
            <div class="step-title">
              {{ $isRu ? 'III ЭТАП: ОПЛАТА' : 'III ЕТАП: ОПЛАТА' }}
            </div>
            <div class="step-line"></div>
            <div class="step-text">
              {{ $isRu
                ? 'Делаем инвойс, и вы оплачиваете его через банк. Инвойс оформляется на сумму покупки + комиссия аукциона.'
                : 'Робимо інвойс і ви його оплачуєте через банк. Інвойс оформляється на суму покупки + комісія аукціону.'
              }}
            </div>
          </div>
        </div>

        {{-- IV --}}
        <div class="step">
          <div class="step-ico">
            {{-- ship/port --}}
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M3 17h18v2H3v-2zm2-9h10v6H5V8zm12 2h2l2 3v1h-4v-4z"/>
            </svg>
          </div>
          <div class="step-body">
            <div class="step-title">
              {{ $isRu ? 'IV ЭТАП: ДОСТАВКА АВТО В ПОРТ США' : 'IV ЕТАП: ДОСТАВКА АВТО В ПОРТ США' }}
            </div>
            <div class="step-line"></div>
            <div class="step-text">
              {{ $isRu
                ? 'Доставку с площадки аукциона в порт рассчитываем по местонахождению и состоянию автомобиля. Стоимость и срок включаем в согласуемую смету.'
                : 'Доставку з майданчика аукціону до порту розраховуємо за місцезнаходженням і станом автомобіля. Вартість та строк включаємо до погоджуваного кошторису.'
              }}
            </div>
          </div>
        </div>

        {{-- V --}}
        <div class="step">
          <div class="step-ico">
            {{-- globe --}}
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M12 2a10 10 0 100 20 10 10 0 000-20zm7.9 9h-3.2a15 15 0 00-1.2-5 8.1 8.1 0 014.4 5zM12 4c.9 1.3 1.8 3.5 2.2 7H9.8C10.2 7.5 11.1 5.3 12 4zM4.9 11a8.1 8.1 0 014.4-5 15 15 0 00-1.2 5H4.9zm0 2h3.2a15 15 0 001.2 5 8.1 8.1 0 01-4.4-5zm7.1 7c-.9-1.3-1.8-3.5-2.2-7h4.4c-.4 3.5-1.3 5.7-2.2 7zm3.1-.9a15 15 0 001.2-5h3.2a8.1 8.1 0 01-4.4 5z"/>
            </svg>
          </div>
          <div class="step-body">
            <div class="step-title">
              {{ $isRu ? 'V ЭТАП: ДОСТАВКА ИЗ ПОРТА США В УКРАИНУ' : 'V ЕТАП: ДОСТАВКА З ПОРТУ США ДО УКРАЇНИ' }}
            </div>
            <div class="step-line"></div>
            <div class="step-text">
              {{ $isRu
                ? 'Маршрут, порт прибытия, стоимость и ожидаемый срок перевозки уточняем для выбранного автомобиля перед отправкой. Условия зависят от доступной логистики.'
                : 'Маршрут, порт прибуття, вартість та очікуваний строк перевезення уточнюємо для обраного автомобіля перед відправленням. Умови залежать від доступної логістики.'
              }}
            </div>
          </div>
        </div>

        {{-- VI --}}
        <div class="step">
          <div class="step-ico">
            {{-- document --}}
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M6 2h9l3 3v17H6V2zm2 2v16h8V6h-3V4H8zm1 5h6v2H9V9zm0 4h6v2H9v-2z"/>
            </svg>
          </div>
          <div class="step-body">
            <div class="step-title">
              {{ $isRu ? 'VI ЭТАП: РАСТАМОЖКА И БРОКЕР' : 'VI ЕТАП: РОЗМИТНЕННЯ ТА БРОКЕР' }}
            </div>
            <div class="step-line"></div>
            <div class="step-text">
              {{ $isRu
                ? 'Таможенные платежи рассчитываются по документам конкретного автомобиля и правилам на дату оформления. Услуги брокера и экспедитора учитываем отдельными строками сметы.'
                : 'Митні платежі розраховуються за документами конкретного автомобіля та правилами на дату оформлення. Послуги брокера й експедитора враховуємо окремими рядками кошторису.'
              }}
            </div>
          </div>
        </div>

        {{-- VII --}}
        <div class="step">
          <div class="step-ico">
            {{-- truck --}}
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M3 7h11v9H3V7zm12 3h3l3 3v3h-6v-6zm-9 9a2 2 0 114 0H6zm10 0a2 2 0 114 0h-4z"/>
            </svg>
          </div>
          <div class="step-body">
            <div class="step-title">
              {{ $isRu ? 'VII ЭТАП: ДОСТАВКА АВТО В КИЕВ' : 'VII ЕТАП: ДОСТАВКА АВТО ДО КИЄВА' }}
            </div>
            <div class="step-line"></div>
            <div class="step-text">
              {{ $isRu
                ? 'После оформления организуем доставку автомобиля в Киев. Способ перевозки и стоимость согласуем с учётом маршрута и состояния машины.'
                : 'Після оформлення організовуємо доставку автомобіля до Києва. Спосіб перевезення та вартість погоджуємо з урахуванням маршруту й стану машини.'
              }}
            </div>
          </div>
        </div>

        {{-- VIII --}}
        <div class="step">
          <div class="step-ico">
            {{-- tools --}}
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M22 19l-6.2-6.2a5 5 0 01-6.6-6.6L12 9l2-2-2.8-2.8a5 5 0 016.6 6.6L22 17v2zM2 20l7-7 2 2-7 7H2v-2z"/>
            </svg>
          </div>
          <div class="step-body">
            <div class="step-title">
              {{ $isRu ? 'VIII ЭТАП: РЕМОНТ' : 'VIII ЕТАП: РЕМОНТ' }}
            </div>
            <div class="step-line"></div>
            <div class="step-text">
              {{ $isRu
                ? 'Наше СТО занимается ремонтом авто: восстановление, прошивка и навигация, сертификация и постановка на учет.'
                : 'Наше СТО займається ремонтом машини - відновлення, прошивка та навігація, сертифікація та постановка на облік.'
              }}
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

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
            {{-- отзывы оставляем как есть (они уже смешанные RU/UKR в исходнике) --}}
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

  <section class="service-final">
    <div class="container">
      <div class="service-final-content">

        <h2>{{ $isRu ? 'Как сравнить два лота Tesla до торгов' : 'Як порівняти два лоти Tesla до торгів' }}</h2>
        @if($isRu)
          <p>Представим две Model Y одного года. У первой повреждены бампер и фара, у второй колесо смещено назад. Вторая машина может обойтись дороже даже при меньшей ставке. Учитываем ремонт подвески и проверку точек крепления на кузове. Поэтому считаем каждый лот отдельно и отмечаем расходы, которые пока нельзя подтвердить.</p>
        @else
          <p>Уявімо дві Model Y одного року. У першої пошкоджені бампер і фара, у другої колесо зміщене назад. Друге авто може обійтися дорожче навіть за меншої ставки. Враховуємо ремонт підвіски й перевірку точок кріплення на кузові. Тому розраховуємо кожен лот окремо й позначаємо витрати, які поки неможливо підтвердити.</p>
        @endif

        <figure class="service-final-figure">
          <img
            src="{{ asset('assets/img/services/tesla-usa-1.jpg') }}"
            alt="{{ $isRu ? 'Пригон Tesla из США' : 'Пригін Тесла з США' }}"
            loading="lazy"
            decoding="async"
          >
        </figure>

        @if($isRu)
          <h3>Можно ли забрать Tesla с аукциона своим ходом при отметке Run and Drive?</h3>
          <p>По <a href="https://www.copart.com/Content/us/en/landing-page/copart-101">правилам Copart</a> при приёмке автомобиль включился, позволил выбрать передачу и проехал вперёд. К моменту выдачи состояние может измениться. Отметка не подтверждает исправность тормозов, рулевого управления или высоковольтной батареи.</p>
          <p>Перед ставкой уточните условия погрузки, если машина не сможет заехать на автовоз.</p>
          <h3>Как оценить повреждения Tesla по фотографиям аукциона?</h3>
          <p>После удара в колесо учитываем риск повреждения рычагов и подрамника. В смету закладываем и проверку рулевого управления. При ударе в порог ищем снимки днища и кромки корпуса батареи.</p>
          <p>Если их нет, состояние этой зоны остаётся неизвестным. Дополнительные фотографии особенно важны, когда на общих планах видна только повреждённая дверь.</p>
          <p>Есть следы затопления или повреждения корпуса батареи? Нужен осмотр специалиста по высоковольтным системам. Фото экрана не подтверждает безопасность машины и ёмкость батареи. Поддержку быстрой зарядки тоже нужно проверить отдельно.</p>
          <h3>Что означают BMS_a074 и BMS_a123 на фото лота?</h3>
          <p>В <a href="https://www.tesla.com/ownersmanual/model3/en_eu/GUID-9A3F0F72-71F4-433D-B68B-0A472A9359DF.html">руководстве Model 3</a> BMS_a074 означает, что система снизила предельный заряд. По этому коду нельзя рассчитать остаточную ёмкость.</p>
          <p>BMS_a123 сообщает о нарушении изоляции на стоянке. При таком предупреждении Tesla запрещает пытаться зарядить автомобиль. До ставки обсудите с менеджером стоимость перевозки без хода и отдельную диагностику батареи.</p>
          <h3>Как статус Salvage влияет на обслуживание и быструю зарядку?</h3>
          <p>Проверьте документ на автомобиль и статус конкретного VIN. <a href="https://www.tesla.com/legal/additional-resources">Tesla может ограничить обслуживание и быструю зарядку</a> после ДТП. Кузовной ремонт или замена разъёма сами по себе не гарантируют снятия ограничений.</p>
          <h3>Что проверить после доставки в Киев?</h3>
          <p>После осмотра сопоставляем фактические повреждения с предварительной сметой. Для Tesla из США проверяем тип порта и совместимость со станциями. Затем уточняем, нужна ли адаптация. Проверка медленной зарядки AC не подтверждает работу быстрой DC.</p>
          <p>Купили Tesla у третьего лица? Для доступа в приложении может понадобиться <a href="https://www.tesla.com/support/how-add-or-remove-vehicles-tesla-app">подтверждение покупки</a>. Сохраните документы о покупке. Привязка автомобиля к аккаунту и программирование ключей — разные процедуры.</p>
        @else
          <h3>Чи можна забрати Tesla з аукціону своїм ходом за наявності позначки Run and Drive?</h3>
          <p>За <a href="https://www.copart.com/Content/us/en/landing-page/copart-101">правилами Copart</a> під час приймання автомобіль увімкнувся, дозволив вибрати передачу й проїхав уперед. До моменту видачі стан може змінитися. Позначка не підтверджує справність гальм, кермового механізму чи високовольтної батареї.</p>
          <p>До ставки уточніть умови завантаження на випадок, якщо машина не зможе заїхати на автовоз.</p>
          <h3>Як оцінити пошкодження Tesla за фотографіями аукціону?</h3>
          <p>Після удару в колесо в кошторисі враховуємо можливі пошкодження важелів, підрамника та рульового механізму.</p>
          <p>Після удару в поріг шукаємо знімки днища й краю корпусу батареї. Без них стан цієї ділянки залишається невідомим. Додаткові фото особливо важливі, коли на загальних планах видно лише пошкоджені двері.</p>
          <p>Є сліди затоплення або пошкодження корпусу батареї? Потрібен огляд фахівця з високовольтних систем. Фото екрана не підтверджує безпечність авто та ємність батареї. Підтримку швидкого заряджання теж варто перевірити окремо.</p>
          <h3>Що означають BMS_a074 і BMS_a123 на фото лота?</h3>
          <p>У <a href="https://www.tesla.com/ownersmanual/model3/en_eu/GUID-9A3F0F72-71F4-433D-B68B-0A472A9359DF.html">посібнику Model 3</a> BMS_a074 означає, що система знизила граничний заряд. За цим кодом неможливо обчислити залишкову ємність.</p>
          <p>BMS_a123 повідомляє про порушення ізоляції на стоянці. За такого попередження Tesla забороняє намагатися зарядити автомобіль. Авто не на ходу? До торгів уточніть ціну перевезення й діагностики батареї.</p>
          <h3>Як статус Salvage впливає на обслуговування та швидке заряджання?</h3>
          <p>Перевірте документ на авто та статус конкретного VIN. <a href="https://www.tesla.com/legal/additional-resources">Tesla може обмежити обслуговування й швидке заряджання</a> після ДТП. Кузовний ремонт або заміна роз’єму самі по собі не гарантують зняття обмежень.</p>
          <h3>Що перевірити після доставки до Києва?</h3>
          <p>Після огляду порівнюємо фактичні пошкодження з попереднім кошторисом. Для Tesla зі США перевіряємо тип порту та сумісність зі станціями. Потім уточнюємо, чи потрібна адаптація. Перевірка повільного заряджання AC не підтверджує роботу швидкого DC.</p>
          <p>Купили авто в третьої особи? Для доступу в застосунку може знадобитися <a href="https://www.tesla.com/support/how-add-or-remove-vehicles-tesla-app">підтвердження купівлі</a>. Збережіть документи про купівлю. Додавання автомобіля до облікового запису та програмування ключів — різні процедури.</p>
        @endif

        <h3>{{ $isRu ? 'Этапы покупки автомобиля в США' : 'Етапи купівлі автомобіля в США' }}</h3>

        @if($isRu)
          <p>Рассмотрим пошаговый процесс покупки авто из США под ключ:</p>
        @else
          <p>Розглянемо покроковий процес покупки авто з США під ключ:</p>
        @endif

        <ul class="service-final-list">
          <li>@if($isRu) <strong>Договор.</strong> Уточняем модель, год, пробег, состояние и бюджет. Фиксируем договорённости в договоре. @else <strong>Договір.</strong> Уточнюємо модель, рік, пробіг, стан і бюджет. Записуємо умови в договорі. @endif</li>
          <li>@if($isRu) <strong>Торги.</strong> Присылаем лоты в мессенджер. Участвуем в торгах только после вашего согласия и в пределах выбранной ставки. @else <strong>Торги.</strong> Надсилаємо лоти в месенджер. Беремо участь у торгах лише за вашої згоди й у межах обраної ставки. @endif</li>
          <li>@if($isRu) <strong>Оплата.</strong> После торгов выдаём инвойс на сумму покупки и комиссию аукциона. Вы оплачиваете его через банк. @else <strong>Оплата.</strong> Після торгів надаємо інвойс на суму купівлі й комісію аукціону. Ви сплачуєте його через банк. @endif</li>
          <li>@if($isRu) <strong>Доставка в порт США.</strong> Цена и срок зависят от расстояния, состояния авто и условий перевозчика. @else <strong>Доставка до порту США.</strong> Ціна й термін залежать від відстані, стану авто та умов перевізника. @endif</li>
          <li>@if($isRu) <strong>Перевозка.</strong> Согласуем маршрут, порт прибытия, стоимость и ожидаемую дату доставки. @else <strong>Перевезення.</strong> Узгоджуємо маршрут, порт прибуття, ціну й очікувану дату доставки. @endif</li>
          <li>@if($isRu) <strong>Растаможка.</strong> По документам на авто и действующим правилам считаем платежи, услуги брокера и экспедитора. @else <strong>Розмитнення.</strong> За документами на авто й чинними правилами рахуємо платежі, послуги брокера та експедитора. @endif</li>
          <li>@if($isRu) <strong>Доставка в Киев.</strong> Везём машину на СТО для диагностики. Стоимость этой поездки считаем отдельно. @else <strong>Доставка до Києва.</strong> Веземо машину на СТО для діагностики. Вартість цієї поїздки рахуємо окремо. @endif</li>
          <li>@if($isRu) <strong>Подготовка.</strong> На <a href="/ru/services/tesla-service/">СТО в Киеве</a> согласуем ремонт, <a href="/ru/services/firmware-auto/">прошивку Tesla</a>, навигацию, сертификацию и регистрацию. @else <strong>Підготовка.</strong> На <a href="/services/tesla-service/">СТО в Києві</a> узгодимо ремонт, <a href="/services/firmware-auto/">прошивку Tesla</a>, навігацію, сертифікацію та реєстрацію. @endif</li>
        </ul>

        <figure class="service-final-figure">
          <img
            src="{{ asset('assets/img/services/tesla-usa-2.jpg') }}"
            alt="{{ $isRu ? 'Пригон Tesla из США в Киев' : 'Пригон Тесла з США в Київ' }}"
            loading="lazy"
            decoding="async"
          >
        </figure>

        @if($isRu)
          <h3>Что прислать для расчёта пригона Tesla?</h3>
          <p>Пришлите <a href="/ru/">NikolaCars</a> ссылку на лот, VIN, город доставки и бюджет с ремонтом. Если сравниваете два автомобиля, укажите, какие повреждения вы готовы рассматривать. Для расчёта без конкретного лота достаточно модели, года и желаемой версии привода.</p>
        @else
          <h3>Що надіслати для розрахунку пригону Tesla?</h3>
          <p>Надішліть <a href="/">NikolaCars</a> посилання на лот, VIN, місто доставки та бюджет із ремонтом. Якщо порівнюєте два автомобілі, уточніть, які пошкодження ви готові розглядати. Для розрахунку без конкретного лота достатньо моделі, року й бажаної версії привода.</p>
        @endif

      </div>
    </div>
  </section>

</section>

@include('partials.service-related', ['serviceSlug' => 'prigon-tesla-usa'])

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

    // ВАЖНО: перезаписываем phone в полном формате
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
