@extends('layouts.app')

@php
  $isRu = (($locale ?? 'uk') === 'ru');
@endphp

@section('title', $isRu
  ? 'Восстановление сертификатов Tesla в Киеве — Tesla App и OTA'
  : 'Відновлення сертифікатів Tesla у Києві — Tesla App та OTA'
)

@section('description', $isRu
  ? 'Tesla App не видит автомобиль или зависла загрузка OTA? Проверим связь, доступ и сертификаты Tesla в Киеве. Уточним возможность восстановления через сервис Tesla.'
  : 'Tesla App не бачить автомобіль або зависло завантаження OTA? Перевіримо зв’язок, доступ і сертифікати Tesla у Києві. Уточнимо умови відновлення через сервіс Tesla.'
)

@section('content')
<section class="service-hero service-hero--long-title">
  <div class="hero-wrap">
    <div class="service-hero-slider" aria-label="Hero">
      <div class="service-hero-slide" style="background: url('/assets/img/slider/vidnovlennya-sertyfikativ.webp') center/cover no-repeat, #000;">
        <div class="service-hero-inner">
          <div class="service-hero-content">

            {{-- LEFT TEXT --}}
            <div class="service-hero-left">
              <h1 class="service-hero-title">{{ $isRu ? 'Tesla не на связи? Проверка и восстановление сертификатов' : 'Tesla поза мережею? Перевірка й відновлення сертифікатів' }}</h1>
              <div class="service-hero-subtitle">{{ $isRu ? 'Проверим связь с серверами Tesla и доступ к машине в приложении.' : 'Перевіримо зв’язок із серверами Tesla й доступ до авто в застосунку.' }}</div>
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
        {{ $isRu ? 'ВОССТАНОВЛЕНИЕ СЕРТИФИКАТОВ TESLA' : 'ВІДНОВЛЕННЯ СЕРТИФІКАТІВ TESLA' }}
      </h2>

      <div class="service-article-lines">
        <span></span><span></span>
      </div>

      <div class="service-article-text">

        <h3>{{ $isRu ? 'Как понять, что Tesla нужна проверка сертификатов?' : 'Як зрозуміти, що Tesla потребує перевірки сертифікатів?' }}</h3>
        @if($isRu)
          <p>В Tesla App остался вчерашний заряд? Не работают команды и обновления? Сначала выясняем, видит ли машина сеть и есть ли у владельца доступ. Затем проверяем, может ли сервер Tesla распознать автомобиль.</p>
          <p>Проверяем связь и сертификаты Model S, 3, X и Y. Если сертификаты нужно восстановить, уточняем, доступна ли услуга в сервисе Tesla.</p>
        @else
          <p>У Tesla App досі вчорашній заряд? Не працюють команди й оновлення? Спершу з’ясовуємо, чи бачить авто мережу та чи має власник доступ. Далі перевіряємо, чи може сервер Tesla розпізнати автомобіль.</p>
          <p>Перевіряємо зв’язок і сертифікати Model S, 3, X та Y. Якщо сертифікати треба відновити, уточнюємо, чи доступна послуга в сервісі Tesla.</p>
        @endif
        <h3>{{ $isRu ? 'Что прислать перед визитом?' : 'Що надіслати до візиту?' }}</h3>
        @if($isRu)
          <p>Пришлите модель, год и текст ошибки. Когда в последний раз работали обновления и Tesla App? Меняли ли блоки или прошивку? Проверим связь и сертификаты. Скажем, возможно ли восстановление. Затем согласуем стоимость и срок.</p>
        @else
          <p>Надішліть модель, рік і текст помилки. Коли востаннє працювали оновлення й Tesla App? Чи змінювали блоки або прошивку? Перевіримо зв’язок і сертифікати. Скажемо, чи можливе відновлення. Потім узгодимо ціну й термін.</p>
        @endif
        @if($isRu)
          <p>В конце проверяем связь и доступные функции. Сертификаты не исправят поломку оборудования. Платные пакеты Tesla подключаются отдельно. Проблема с картами или GPS? См. <a href="/ru/services/tesla-navigation-firmware/">настройку навигации Tesla</a>. При сбоях мультимедиа может понадобиться <a href="/ru/services/tesla-mcu-repair/">диагностика MCU</a>.</p>
        @else
          <p>Після виконання робіт перевіряємо підключення автомобіля та доступні йому функції. Відновлення сертифікатів не замінює ремонт обладнання й не додає платні пакети Tesla. Проблема з картами чи GPS? Дивіться <a href="/services/tesla-navigation-firmware/">налаштування навігації Tesla</a>. У разі збоїв мультимедіа може знадобитися <a href="/services/tesla-mcu-repair/">діагностика MCU</a>.</p>
        @endif

        <h3>{{ $isRu ? 'Что проверяем при выдаче автомобиля' : 'Що перевіряємо під час видачі автомобіля' }}</h3>
        @if($isRu)
          <p>С владельцем проверяем данные в Tesla App и отправляем команду. Смотрим на экране статус обновлений. Объясняем, что зависит от региона и подписки. Уточняем доступные функции и гарантию на работы.</p>
        @else
          <p>З власником перевіряємо дані в Tesla App і надсилаємо команду. Дивимося на екрані стан оновлень. Пояснюємо, що залежить від регіону й підписки. Уточнюємо доступні функції та гарантію на роботи.</p>
        @endif
        <h3>{{ $isRu ? 'Как восстанавливаем сертификаты' : 'Як відновлюємо сертифікати' }}</h3>

        <ul class="service-final-list">
          <li>@if($isRu) <strong>Запрос.</strong> Заказываем сертификаты для вашей Tesla. @else <strong>Запит.</strong> Замовляємо сертифікати для вашої Tesla. @endif</li>
          <li>@if($isRu) <strong>Срок.</strong> Уточняем его после проверки и отправки запроса. @else <strong>Термін.</strong> Уточнюємо його після перевірки й надсилання запиту. @endif</li>
          <li>@if($isRu) <strong>Связь.</strong> В день восстановления лучше приехать на СТО, где есть стабильный интернет. @else <strong>Зв’язок.</strong> У день відновлення краще приїхати на СТО, де є стабільний інтернет. @endif</li>
          <li>@if($isRu) <strong>Адрес.</strong> Киев, ул. Коллекторная, 30. @else <strong>Адреса.</strong> Київ, вул. Колекторна, 30. @endif</li>
          <li>@if($isRu) <strong>Проверка.</strong> Получив ответ, выполняем согласованные работы и проверяем связь с Tesla. @else <strong>Перевірка.</strong> Отримавши відповідь, виконуємо узгоджені роботи та перевіряємо зв’язок із Tesla. @endif</li>
          <li>@if($isRu) <strong>Оборудование.</strong> Если нужен ремонт модема или другого блока, заранее согласуем цену и срок. @else <strong>Обладнання.</strong> Якщо потрібен ремонт модема чи іншого блока, заздалегідь узгодимо ціну й термін. @endif</li>
        </ul>
        <p>{{ $isRu ? 'Запись на проверку сертификатов по телефону' : 'Запис на перевірку за телефоном' }} <a href="tel:+380975120255">+38 (097) 512 02 55</a>.</p>
      </div>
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

  <section class="service-final">
    <div class="container">
      <div class="service-final-content">

        <h2>{{ $isRu ? 'Официальное восстановление сертификатов Tesla через сервис Tesla' : 'Відновлення сертифікатів Tesla офіційно через сервіс Tesla' }}</h2>

        @if($isRu)
          <h3>Как понять, что в Tesla «слетели» сертификаты?</h3>
          <p>Нет спутниковых карт или пробок, но маршрут строится и приложение работает? Проверьте доступность <a href="https://www.tesla.com/support/connectivity">Premium Connectivity</a> для машины и региона. Эти функции зависят от пакета подключения. Их исчезновение само по себе не подтверждает потерю сертификатов.</p>
          <p>Для проверки связи с серверами Tesla полезно сопоставить два случая. Команды работают только через Wi-Fi? Проверим сотовую связь. Команды не проходят в обеих сетях? Проверьте, видна ли машина в аккаунте владельца. Сообщите, когда Tesla в последний раз получала обновления по воздуху.</p>
          <h3>Почему Tesla App пишет Mobile Access Disabled?</h3>
          <p>Такое сообщение появляется при отключённом мобильном доступе или в сервисном режиме. На автомобиле владельца проверьте, разрешён ли доступ в Controls → Safety → Allow Mobile Access. В некоторых версиях меню называется Safety &amp; Security.</p>
          <p>Если Tesla ещё в сервисе, уточните, завершены ли работы.</p>
          <h3>В приложении нет автомобиля после покупки. Поможет ли восстановление сертификатов?</h3>
          <p>Сначала проверьте, в какой аккаунт вы вошли и оформлена ли передача автомобиля новому владельцу. У владельца есть доступ, а у водителя нет? Проверьте приглашение и права. Переоформление автомобиля и восстановление сертификатов решают разные задачи.</p>
          <h3>Телефон открывает Tesla, но не запускает климат удалённо</h3>
          <p>На моделях с Phone Key дверь может открываться по Bluetooth без интернета. Для проверки удалённой связи посмотрите, обновляется ли статус автомобиля в приложении вдали от него.</p>
          <p>Если данные появляются только при подключении машины к Wi-Fi, проверяем <a href="/ru/services/tesla-sim-card-repair/">мобильную связь и SIM-карту</a>.</p>
          <h3>Обновление Tesla зависло на 0%, 50% или 100%. Это сертификаты?</h3>
          <p>Сам процент и скорость 0 B/s не указывают на причину. Запишите время, статус сети и точную надпись рядом с индикатором.</p>
          <p>Если файл уже загружен и ошибка возникла при установке, проверяем <a href="/ru/services/firmware-auto/">прошивку и совместимость блоков</a>. Не прерывайте начавшуюся установку ради проверки сети.</p>
          <h3>Что означают ошибки после импорта или замены MCU?</h3>
          <p>Важно знать, работали ли приложение и обновления после ввоза и в какой момент пропала связь. Сбой после замены MCU или модема? Проверим связь с блоком и его настройки. Пригон из США и перерыв в обновлениях не доказывают сбой сертификатов.</p>
          <h3>Нужно ли разбирать машину для восстановления сертификатов Tesla?</h3>
          <p>Если проблема только в сертификатах, разборка блока и пайка не нужны. При отсутствии связи с модемом или MCU сначала определяем, доступен ли сам узел для проверки. Ремонт электроники не входит в программное восстановление.</p>
          <h3>Сколько времени займёт официальный запрос?</h3>
          <p>Для Model S, 3, X и Y из Европы и США уточняем срок ответа Tesla. Отдельно оцениваем время на СТО. До запроса согласуем цену, гарантию и список функций для проверки. Не планируйте поездку на СТО только по дате подачи запроса, дождитесь подтверждения готовности.</p>
          <h3>Если машина долго была без связи, как проверить синхронизацию?</h3>
          <p>Сравните время последнего обновления данных в приложении с моментом подключения машины к сети. Старая цифра заряда в телефоне может относиться к предыдущему сеансу. Сообщите, обновились ли сведения после восстановления сети и работает ли хотя бы одна удалённая команда.</p>
          <p>Пароль от аккаунта и коды подтверждения для такой консультации не нужны.</p>
          <h3>Как проверить результат перед покупкой Tesla?</h3>
          <p>Попросите владельца показать время обновления статуса и отправить команду из приложения. Затем вместе откройте раздел Software на экране автомобиля. Уточните, какие блоки меняли.</p>
          <p>Если сомнения остаются, согласуйте диагностику до сделки. Наличие конкретного OTA-релиза зависит от автомобиля и этапа распространения версии.</p>
        @else
          <h3>Як зрозуміти, що в Tesla «злетіли» сертифікати?</h3>
          <p>Немає супутникових карт чи заторів, але маршрут і застосунок працюють? Перевірте доступність <a href="https://www.tesla.com/support/connectivity">Premium Connectivity</a> для авто й регіону. Ці функції залежать від пакета підключення. Їх зникнення саме по собі не підтверджує втрату сертифікатів.</p>
          <p>Для перевірки зв’язку із серверами Tesla корисно порівняти дві ситуації. Команди працюють лише через Wi-Fi? Перевіримо мобільний зв’язок. Команди не працюють в обох мережах? Перевірте, чи видно авто в акаунті власника. Повідомте, коли Tesla востаннє отримувала бездротові оновлення.</p>
          <h3>Чому Tesla App показує Mobile Access Disabled?</h3>
          <p>Таке повідомлення з’являється, коли мобільний доступ вимкнено або автомобіль перебуває в сервісному режимі. На автомобілі власника перевірте, чи дозволено доступ у Controls → Safety → Allow Mobile Access.</p>
          <p>У деяких версіях меню має назву Safety &amp; Security. Якщо Tesla ще в сервісі, уточніть, чи завершено роботи.</p>
          <h3>Після купівлі в застосунку немає автомобіля. Чи допоможе відновлення сертифікатів?</h3>
          <p>Спершу перевірте, у який обліковий запис ви ввійшли та чи оформлено передачу автомобіля новому власнику.</p>
          <p>Якщо основний власник бачить машину, а другий водій ні, перевірте запрошення та права доступу. Переоформлення автомобіля й відновлення сертифікатів вирішують різні завдання.</p>
          <h3>Телефон відкриває Tesla, але не вмикає клімат дистанційно</h3>
          <p>На моделях із Phone Key двері можуть відчинятися через Bluetooth без інтернету. Відійдіть від авто й перевірте, чи оновлюються дані в застосунку.</p>
          <p>Якщо дані з’являються лише після підключення машини до Wi-Fi, перевіряємо <a href="/services/tesla-sim-card-repair/">мобільний зв’язок і SIM-картку</a>.</p>
          <h3>Оновлення Tesla зависло на 0%, 50% або 100%. Це сертифікати?</h3>
          <p>Сам відсоток і швидкість 0 B/s не вказують на причину. Запишіть час, стан мережі й точний напис поруч з індикатором. Файл завантажився, але не встановлюється? Перевіримо <a href="/services/firmware-auto/">прошивку й сумісність блоків</a>. Не переривайте розпочате встановлення заради перевірки мережі.</p>
          <h3>Що означають помилки після імпорту або заміни MCU?</h3>
          <p>Важливо знати, чи працювали застосунок та оновлення після ввезення і в який момент зник зв’язок. Збій після заміни MCU чи модема? Перевіримо зв’язок із блоком і налаштування. Сам факт імпорту зі США чи тривала перерва між оновленнями не підтверджує несправність сертифікатів.</p>
          <h3>Чи потрібно розбирати машину для відновлення сертифікатів Tesla?</h3>
          <p>Якщо проблема лише в сертифікатах, розбирати блок і паяти не потрібно. За відсутності зв’язку з модемом чи MCU спочатку визначаємо, чи доступний сам вузол для перевірки. Ремонт електроніки не входить до програмного відновлення.</p>
          <h3>Скільки часу займе офіційний запит?</h3>
          <p>Для Model S, 3, X і Y з Європи та США уточнюємо термін відповіді Tesla. Окремо оцінюємо час на СТО.</p>
          <p>Перед оформленням запиту узгоджуємо вартість, умови гарантії та перелік функцій, які зможемо перевірити. Не плануйте поїздку на СТО лише за датою подання запиту, дочекайтеся підтвердження готовності.</p>
          <h3>Якщо машина довго була без зв’язку, як перевірити синхронізацію?</h3>
          <p>Порівняйте час останнього оновлення даних у застосунку з моментом підключення машини до мережі. Застарілий показник заряду в телефоні може стосуватися попереднього сеансу. Повідомте, чи оновилися дані після відновлення мережі та чи працює хоча б одна дистанційна команда.</p>
          <p>Пароль від облікового запису та коди підтвердження для такої консультації не потрібні.</p>
          <h3>Як перевірити результат перед купівлею Tesla?</h3>
          <p>Попросіть власника показати час оновлення стану й надіслати команду із застосунку. Далі разом відкрийте розділ Software на екрані автомобіля. Уточніть, які блоки замінювали.</p>
          <p>Якщо сумніви залишаються, узгодьте діагностику до угоди. Доступність конкретного OTA-релізу залежить від автомобіля й етапу поширення версії.</p>
        @endif
      </div>
    </div>
  </section>
</section>

@include('partials.service-related', ['serviceSlug' => 'vidnovlennya-sertyfikativ-tesla'])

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
        alert(@json($isRu ? 'Не удалось отправить заявку. Попробуйте ещё раз или позвоните нам.' : 'Не вдалося відправити заявку. Спробуйте ще раз або зателефонуйте нам.'));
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
