@extends('layouts.app')

@php
  $isRu = (($locale ?? 'uk') === 'ru');
@endphp

@section('title', $isRu
  ? 'Прошивка Tesla в Киеве — обновление ПО и настройка блоков'
  : 'Прошивка Tesla у Києві — оновлення ПЗ та налаштування блоків'
)

@section('description', $isRu
  ? 'Tesla не обновляется или выдаёт ошибку после замены блока? В Киеве проверим загрузку OTA, совместимость ПО и конфигурацию Model S, 3, X и Y.'
  : 'Tesla не оновлюється або повідомляє про помилку після заміни блока? У Києві перевіримо завантаження OTA, сумісність ПЗ та конфігурацію Model S, 3, X і Y.'
)

@section('content')
<section class="service-hero">
  <div class="hero-wrap">
    <div class="service-hero-slider" aria-label="Hero">
      <div class="service-hero-slide" style="background: url('/assets/img/slider/firmware-auto.webp') center/cover no-repeat, #000;">
        <div class="service-hero-inner">
          <div class="service-hero-content">

            {{-- LEFT TEXT --}}
            <div class="service-hero-left">
              <h1 class="service-hero-title">{{ $isRu ? 'Прошивка Tesla и настройка блоков' : 'Прошивка Tesla й налаштування блоків' }}</h1>
              <div class="service-hero-subtitle">{{ $isRu ? 'Обновление зависло? Проверим, где остановился процесс и нужна ли поездка на СТО.' : 'Оновлення зависло? Перевіримо, на якому етапі й чи потрібно їхати на СТО.' }}</div>
            </div>

            {{-- RIGHT FORM (как на скрине) --}}
            <form class="call-form" id="callForm" action="{{ route('lead.callback') }}" method="post" novalidate>
              @csrf

              <div class="call-form-title">
                {{ $isRu ? 'ЗАКАЗАТЬ ЗВОНОК' : 'ЗАМОВИТИ ДЗВІНОК' }}
              </div>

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
        {{ $isRu ? 'Прошивка авто Tesla' : 'Прошивка авто Tesla' }}
      </h2>

      <div class="service-article-lines">
        <span></span><span></span>
      </div>

      <div class="service-article-text">

        @if($isRu)
          <h3>Если Tesla не обновляется или выдаёт ошибку после замены блока</h3>
          <p>Пришлите фото раздела Software. На каком этапе возникла проблема? Обновление не пришло, загрузка стоит на 0% или установка прервалась? В NikolaCars в Киеве проверим связь с блоками. Сверим версию прошивки и конфигурацию авто.</p>
          <p>После ремонта Tesla из США сверяем, все ли новые блоки видит автомобиль.</p>
        @else
          <h3>Якщо Tesla не оновлюється або повідомляє про помилку після заміни блока</h3>
          <p>Надішліть фото розділу Software. На якому етапі виникла проблема? Оновлення не надійшло, завантаження стоїть на 0% чи встановлення перервалося? У NikolaCars у Києві перевіримо зв’язок із блоками.</p>
          <p>Звіримо версію прошивки й конфігурацію авто. Після ремонту Tesla зі США звіряємо, чи бачить авто всі нові блоки.</p>
        @endif
        <h3>{{ $isRu ? 'Наши услуги по прошивке Tesla' : 'Наші послуги з прошивки Tesla' }}</h3>

        <ul class="service-final-list">
          <li><strong>{{ $isRu ? 'Навигация EU с обновлением авто / без обновления' : 'Навігація EU з оновленням авто / без оновлення' }}</strong> — {{ $isRu ? '$500 / $200' : '$500 / $200' }}</li>
          <li><strong>{{ $isRu ? 'Компьютерная диагностика' : 'Комп’ютерна діагностика' }}</strong> — {{ $isRu ? 'от $100' : 'від $100' }}</li>
          <li><strong>{{ $isRu ? 'Прошивка блоков' : 'Прошивка блоків' }}</strong> — {{ $isRu ? '$100' : '$100' }}</li>
          <li><strong>{{ $isRu ? 'SRS после ДТП до 2020 года / с 2020 года' : 'SRS після ДТП до 2020 року / з 2020 року' }}</strong> — {{ $isRu ? '$100 / $200' : '$100 / $200' }}</li>
          <li><strong>{{ $isRu ? 'После ДТП, BODY / АКБ / пневмоподвески' : 'Після ДТП, BODY / АКБ / пневмопідвіска' }}</strong> — {{ $isRu ? '$150 / $150 / $100' : '$150 / $150 / $100' }}</li>
          <li><strong>{{ $isRu ? 'Замена SIM' : 'Заміна SIM' }}</strong> — {{ $isRu ? 'от $50' : 'від $50' }}</li>
          <li><strong>{{ $isRu ? 'Замена модема' : 'Заміна модема' }}</strong> — {{ $isRu ? 'от $100' : 'від $100' }}</li>
          <li><strong>{{ $isRu ? 'Обновление прошивки' : 'Оновлення прошивки' }}</strong> — {{ $isRu ? 'от $200' : 'від $200' }}</li>
          <li><strong>{{ $isRu ? 'Калибровка радара' : 'Калібрування радара' }}</strong> — {{ $isRu ? 'от $100' : 'від $100' }}</li>
          <li><strong>{{ $isRu ? 'Калибровка камеры AP 1–2' : 'Калібрування камери AP 1–2' }}</strong> — {{ $isRu ? '$100' : '$100' }}</li>
          <li><strong>{{ $isRu ? 'Первый ключ Model S' : 'Перший ключ Model S' }}</strong> — {{ $isRu ? '$150' : '$150' }}</li>
          <li><strong>{{ $isRu ? 'Первый ключ Model Y / Model 3' : 'Перший ключ Model Y / Model 3' }}</strong> — {{ $isRu ? '$300' : '$300' }}</li>
          <li><strong>{{ $isRu ? 'Замена порта зарядки на CCS (Model S / Model 3)' : 'Заміна порту зарядки на CCS (Model S / Model 3)' }}</strong> — {{ $isRu ? '$250 / $150' : '$250 / $150' }}</li>
        </ul>

        @if($isRu)
          <h3>От чего зависят стоимость и сроки прошивки Tesla?</h3>
          <p>Обновление ПО и настройка нового блока — разные работы. Камеру калибруем отдельно. До начала согласуем, что необходимо для вашей Model S, 3, X или Y. Сообщите год выпуска, рынок поставки и какие блоки меняли после ремонта.</p>
          <h3>Как проверяем результат</h3>
          <p>Сверяем версию ПО и предупреждения. Проверяем, вернулась ли функция. Настроив мультимедиа, проверяем экран, звук и сеть. Нашли неисправный узел? Объясним, как его проверить и сколько это стоит.</p>
        @else
          <h3>Від чого залежать вартість і строки прошивки Tesla?</h3>
          <p>Оновлення ПЗ і налаштування нового блока — різні роботи. Камеру калібруємо окремо. До початку узгодимо, що потрібно для вашої Model S, 3, X або Y. Повідомте рік випуску, ринок постачання та які блоки замінювали після ремонту.</p>
          <h3>Як перевіряємо результат</h3>
          <p>Звіряємо версію ПЗ і попередження. Перевіряємо, чи запрацювала функція. Налаштувавши мультимедіа, перевіряємо екран, звук і мережу. Виявили несправний вузол? Пояснимо, як його перевірити та за яку ціну.</p>
        @endif
      </div>
      </div>
    </div>
  </div>
</section>

<section class="reviews">
  <div class="container">
    <div class="reviews-head">
      <div class="reviews-kicker">
        {{ $isRu ? 'Что говорят о нас наши счастливые клиенты' : 'Що говорять про нас наші щасливі клієнти' }}
      </div>
      <h2 class="reviews-title">{{ $isRu ? 'ОТЗЫВЫ' : 'ВІДГУКИ' }}</h2>
      <div class="reviews-lines"><span></span><span></span></div>
    </div>

    <div class="reviews-slider" id="reviewsSlider" aria-label="{{ $isRu ? 'Отзывы' : 'Відгуки' }}">
      <button class="reviews-arrow prev" type="button" aria-label="Previous">‹</button>
      <button class="reviews-arrow next" type="button" aria-label="Next">›</button>

      <div class="reviews-viewport">
        <div class="reviews-track">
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
      <div class="contacts-lines">
        <span></span><span></span>
      </div>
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

      <h2>{{ $isRu ? 'Прошивка автомобилей Tesla в Киеве' : 'Прошивка автомобілів Tesla в Києві' }}</h2>

      @if($isRu)
        <h3>Чем обновление по Wi-Fi отличается от прошивки блока?</h3>
        <p>При штатном обновлении по воздуху (OTA) автомобиль сначала загружает пакет, затем предлагает установить его.</p>
        <p>Если загрузка остановилась, важны качество Wi-Fi и доступность пакета. Если сбой возник уже при установке, запишите время и точный текст сообщения. Это поможет найти событие в журнале.</p>
        <p>После замены электронного блока (ECU) проверяем его номер, версию ПО и связь с остальными системами.</p>
        <p>Если блок не отвечает, проверяем питание и соединения. Только после этого можно определить, поможет ли программная настройка или нужен ремонт.</p>
        <h3>Какие предупреждения мешают обновить Tesla?</h3>
        <p><strong>VCFRONT_a182.</strong> На Model 3 это требование заменить низковольтную батарею. Обновление ПО заблокировано до замены.</p>
        <p>Перед записью на прошивку согласуйте <a href="/ru/services/tesla-12v-battery-replacement/">проверку низковольтного аккумулятора</a>.</p>
        <p><strong>Incompatible electrical system software detected.</strong> Версии ПО блоков высоковольтной системы не согласованы. Такое возможно после незавершённого обновления. Движение и зарядка могут быть недоступны. Следуйте указаниям на экране и свяжитесь с сервисом для организации помощи.</p>
        <h3>Адаптация Tesla Model 3, Model Y, Model S и Model X после ремонта</h3>
        <p>У автомобилей из США и Европы отличаются комплектации. Какая функция пропала после ремонта? Работала ли она сразу после замены? Укажите, какой блок стоял раньше и какой установили взамен. При наличии заказ-наряда пригодится номер детали.</p>
        <ul class="service-final-list">
          <li><strong>Нет связи после замены мультимедиа.</strong> Проверяем, видит ли машина модем, подключается ли к Wi-Fi и появляется ли LTE. Если Wi-Fi работает, а мобильная сеть недоступна, отдельно оцениваем SIM-карту, модем и антенные соединения.</li>
          <li><strong>Недоступен Autopilot после кузовного ремонта.</strong> Уточняем, меняли ли стекло, камеру или радар. До калибровки проверяем крепления и связь с установленным оборудованием. Обновление программы не исправит смещённый кронштейн.</li>
          <li><strong>Остались ошибки SRS, кузовной электроники или батареи после ДТП.</strong> Сначала проверяем, какие повреждения уже устранены. Удаление записи из памяти блока не подтверждает исправность систем безопасности.</li>
        </ul>
        <h3>Что меняется после обновления ПО Tesla?</h3>
        <p>Откройте примечания к установленной версии (Release Notes). В них указаны изменения интерфейса, мультимедиа и функций помощи водителю для конкретного выпуска.</p>
        <p>Батарея разряжается быстрее? Сравните расход на привычном маршруте при схожей погоде. Отдельно оцените потери на стоянке. Прогноз пробега не объясняет причину расхода энергии. Гарантировать прирост запаса хода после прошивки нельзя.</p>
        <h3>Нужно ли заново программировать ключи Tesla?</h3>
        <p>Машина не видит один из ключей? Привезите его и рабочую карту или брелок. Проверяем, какие ключи видит автомобиль. Привязку нового ключа и диагностику системы доступа согласуем отдельно от обновления ПО.</p>
        <h3>Почему другая Tesla той же модели уже получила обновление?</h3>
        <p>Версии распространяются поэтапно. Доступность зависит в том числе от региона и оборудования. Сравниваем версию в меню Controls → Software и статус обновления на вашем автомобиле. Установку конкретного релиза по номеру заранее обещать нельзя.</p>
        <h3>Можно ли пользоваться машиной во время установки?</h3>
        <p>Загрузку и установку легко перепутать. Для установки нужен припаркованный автомобиль. Заранее оставьте время на весь процесс, ориентируясь на оценку на экране. Во время установки ехать нельзя, зарядка временно прерывается.</p>
        <h3>Почему Tesla видит обновление, но не скачивает прошивку?</h3>
        <p>Проверьте значок на экране. Жёлтая стрелка означает, что обновление готово к загрузке. Подключите авто к Wi-Fi по <a href="https://www.tesla.com/support/software-updates">инструкции Tesla</a>. Зелёная стрелка показывает, что загрузка началась. Жёлтые часы открывают выбор времени установки.</p>
        <p>Если загрузка прерывается именно на месте парковки, уточните, сохраняется ли там подключение к сети.</p>
        <h3>Можно ли откатить прошивку Tesla после обновления?</h3>
        <p>Штатный возврат к предыдущей версии Tesla не предусматривает. После установки пропала функция? Запишите версию ПО и когда возникает сбой. При диагностике проверим настройки и связь с соответствующим электронным блоком.</p>
        <h3>Нужна ли перепрошивка Tesla из США для европейских карт?</h3>
        <p>Уточните, что именно не работает. Если автомобиль показывает неверное положение на карте, проверяем GPS.</p>
        <p>Если местоположение верное, но нет нужного региона, проверяем доступность <a href="/ru/services/tesla-navigation-firmware/">европейских карт и навигации</a>. Для сбоев Tesla App отдельно проверяем подключение и доступ владельца.</p>
      @else
        <h3>Чим оновлення через Wi-Fi відрізняється від прошивки блока?</h3>
        <p>Спочатку Tesla завантажує бездротове оновлення (OTA). Потім пропонує його встановити. Якщо завантаження зупинилося, важливі якість Wi-Fi та доступність пакета.</p>
        <p>Якщо збій стався вже під час встановлення, запишіть час і точний текст повідомлення. Це допоможе знайти подію в журналі.</p>
        <p>Після заміни електронного блока (ECU) перевіряємо його номер, версію ПЗ та зв’язок з іншими системами.</p>
        <p>Якщо блок не відповідає, перевіряємо живлення та з’єднання. Лише після цього можна визначити, чи допоможе програмне налаштування, чи потрібен ремонт.</p>
        <h3>Які попередження заважають оновити Tesla?</h3>
        <p><strong>VCFRONT_a182.</strong> На Model 3 це вимога замінити низьковольтну батарею. Оновлення ПЗ заблоковано до заміни.</p>
        <p>Перед записом на прошивку узгодьте <a href="/services/tesla-12v-battery-replacement/">перевірку низьковольтного акумулятора</a>.</p>
        <p><strong>Incompatible electrical system software detected.</strong> Версії ПЗ блоків високовольтної системи не узгоджені. Таке можливе після незавершеного оновлення. Рух і заряджання можуть бути недоступні. Дотримуйтеся вказівок на екрані та зв’яжіться із сервісом, щоб організувати допомогу.</p>
        <h3>Адаптація Tesla Model 3, Model Y, Model S і Model X після ремонту</h3>
        <p>Автомобілі зі США та Європи відрізняються комплектацією. Яка функція зникла після ремонту? Чи працювала вона відразу після заміни? Укажіть, який блок стояв раніше та який встановили натомість.</p>
        <p>Якщо маєте замовлення-наряд, знадобиться номер деталі.</p>
        <ul class="service-final-list">
          <li><strong>Немає зв’язку після заміни мультимедіа.</strong> Перевіряємо, чи бачить машина модем, чи підключається до Wi-Fi та чи з’являється LTE. Якщо Wi-Fi працює, а мобільна мережа недоступна, окремо перевіряємо SIM-картку, модем та антенні з’єднання.</li>
          <li><strong>Недоступний Autopilot після кузовного ремонту.</strong> Уточнюємо, чи замінювали скло, камеру або радар. До калібрування перевіряємо кріплення та зв’язок із встановленим обладнанням. Оновлення програми не виправить зміщений кронштейн.</li>
          <li><strong>Залишилися помилки SRS, кузовної електроніки або батареї після ДТП.</strong> Спочатку перевіряємо, які пошкодження вже усунули. Видалення запису з пам’яті блока не підтверджує справність систем безпеки.</li>
        </ul>
        <h3>Що змінюється після оновлення ПЗ Tesla?</h3>
        <p>Відкрийте примітки до встановленої версії (Release Notes). У них зазначено зміни інтерфейсу, мультимедіа та функцій допомоги водієві для конкретного випуску.</p>
        <p>Батарея розряджається швидше? Порівняйте витрати енергії на звичному маршруті за схожої погоди. Окремо оцініть втрати на стоянці. Прогноз пробігу не пояснює причину витрат енергії. Гарантувати збільшення запасу ходу після прошивки не можна.</p>
        <h3>Чи потрібно заново програмувати ключі Tesla?</h3>
        <p>Авто не бачить один із ключів? Привезіть його й робочу картку чи брелок. Перевіряємо, які ключі бачить автомобіль. Прив’язку нового ключа та діагностику системи доступу узгоджуємо окремо від оновлення ПЗ.</p>
        <h3>Чому інша Tesla тієї ж моделі вже отримала оновлення?</h3>
        <p>Версії поширюються поетапно. Доступність залежить зокрема від регіону й обладнання. Звіряємо версію в меню Controls → Software та стан оновлення на вашому автомобілі. Заздалегідь обіцяти встановлення конкретної версії за номером не можна.</p>
        <h3>Чи можна користуватися машиною під час встановлення?</h3>
        <p>Завантаження та встановлення легко переплутати. Для встановлення автомобіль потрібно припаркувати. Заздалегідь залиште час на весь процес, орієнтуючись на оцінку на екрані. Під час встановлення їхати не можна, заряджання тимчасово переривається.</p>
        <h3>Чому Tesla бачить оновлення, але не завантажує прошивку?</h3>
        <p>Перевірте значок на екрані. Жовта стрілка означає, що оновлення готове до завантаження. Підключіть авто до Wi-Fi за <a href="https://www.tesla.com/support/software-updates">інструкцією Tesla</a>. Зелена стрілка показує, що завантаження почалося. Жовтий годинник відкриває вибір часу встановлення. Завантаження зупиняється на стоянці? Перевірте, чи є там зв’язок.</p>
        <h3>Чи можна повернути попередню прошивку Tesla після оновлення?</h3>
        <p>Tesla не передбачає штатного повернення до попередньої версії. Після встановлення зникла функція? Запишіть версію ПЗ і коли виникає збій. Під час діагностики перевіримо налаштування та зв’язок із відповідним електронним блоком.</p>
        <h3>Чи потрібна перепрошивка Tesla зі США для європейських карт?</h3>
        <p>Уточніть, що саме не працює. Якщо автомобіль показує хибне місцеположення на карті, перевіряємо GPS. GPS працює, але бракує регіону? Перевіримо доступ до <a href="/services/tesla-navigation-firmware/">карт Європи</a>. Для збоїв Tesla App окремо перевіряємо підключення та доступ власника.</p>
      @endif
    </div>
  </div>
</section>

@include('partials.service-related', ['serviceSlug' => 'firmware-auto'])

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

    // можно автоподсветку/сообщение сделать позже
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

    // Если в форме поле называется phone_digits — можно удалить его, чтобы на сервер не улетало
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
