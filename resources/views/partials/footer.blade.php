@php
  $loc = ($locale ?? app()->getLocale()) === 'ru' ? 'ru' : 'uk';
  $isRu = $loc === 'ru';
  $root = $isRu ? '/ru/' : '/';
@endphp
<footer class="nc-foot">
  <div class="container">
    <div class="nc-columns">
      <div>
        <a href="{{ $root }}"><img src="{{ asset('images/logo.webp') }}" alt="NikolaCars" width="163" height="26"></a>
        <a href="{{ $root }}#about">{{ $isRu ? 'О компании' : 'Про компанію' }}</a>
        <a href="{{ $root }}testimonial/">{{ $isRu ? 'Отзывы' : 'Відгуки' }}</a>
        <div class="nc-socials">
<a class="nc-social" href="https://www.facebook.com/nikolacarsua/" target="_blank" rel="noopener" aria-label="FACEBOOK">
        <span class="footer-socialicon" aria-hidden="true">
          <!-- facebook -->
          <svg viewBox="0 0 24 24"><path d="M13.5 22v-8h2.7l.4-3h-3.1V9.1c0-.9.3-1.6 1.6-1.6H16.7V4.8c-.3 0-1.4-.1-2.7-.1-2.6 0-4.4 1.6-4.4 4.6V11H7v3h2.6v8h3.9Z"/></svg>
        </span>
      </a>
<a class="nc-social" href="https://www.youtube.com/channel/UCkD7JjB6KBPMZN3BkhBFxtQ" target="_blank" rel="noopener" aria-label="YOUTUBE">
        <span class="footer-socialicon" aria-hidden="true">
          <!-- youtube -->
          <svg viewBox="0 0 24 24"><path d="M21.6 7.2a3.2 3.2 0 0 0-2.2-2.3C17.5 4.4 12 4.4 12 4.4s-5.5 0-7.4.5A3.2 3.2 0 0 0 2.4 7.2 33 33 0 0 0 2 12a33 33 0 0 0 .4 4.8 3.2 3.2 0 0 0 2.2 2.3c1.9.5 7.4.5 7.4.5s5.5 0 7.4-.5a3.2 3.2 0 0 0 2.2-2.3A33 33 0 0 0 22 12a33 33 0 0 0-.4-4.8ZM10 15.5v-7l6 3.5-6 3.5Z"/></svg>
        </span>
      </a>
<a class="nc-social" href="https://www.instagram.com/nikolacarskyiv/" target="_blank" rel="noopener" aria-label="INSTAGRAM">
        <span class="footer-socialicon" aria-hidden="true">
          <!-- instagram -->
          <svg viewBox="0 0 24 24"><path d="M7.5 2h9A5.5 5.5 0 0 1 22 7.5v9A5.5 5.5 0 0 1 16.5 22h-9A5.5 5.5 0 0 1 2 16.5v-9A5.5 5.5 0 0 1 7.5 2Zm0 2A3.5 3.5 0 0 0 4 7.5v9A3.5 3.5 0 0 0 7.5 20h9A3.5 3.5 0 0 0 20 16.5v-9A3.5 3.5 0 0 0 16.5 4h-9ZM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm5.6-.9a1.1 1.1 0 1 1-2.2 0 1.1 1.1 0 0 1 2.2 0Z"/></svg>
        </span>
      </a>
<a class="nc-social" href="https://x.com/NikolaCars" target="_blank" rel="noopener" aria-label="X">
        <span class="footer-socialicon" aria-hidden="true">
          <!-- x -->
          <svg viewBox="0 0 24 24"><path d="M18.9 2H22l-6.9 7.9L23 22h-6.2l-4.9-6.4L6.3 22H2l7.5-8.6L1 2h6.4l4.5 5.9L18.9 2Zm-1.1 18h1.7L7.5 3.9H5.7L17.8 20Z"/></svg>
        </span>
      </a>
        </div>
        <a class="nc-book" href="{{ $root }}#callForm_0">{{ $isRu ? 'Записаться на сервис' : 'Записатися на сервіс' }}</a>
      </div>
      <div>
        <strong>{{ $isRu ? 'Услуги' : 'Послуги' }}</strong>
        @include('partials.service-links')
        <a href="{{ $root }}services/tesla-computer-diagnostics/">{{ $isRu ? 'Компьютерная диагностика' : 'Комп’ютерна діагностика' }}</a>
      </div>
      <div>
        <strong>{{ $isRu ? 'Запчасти' : 'Запчастини' }}</strong>
        <a href="{{ $root }}parts/">{{ $isRu ? 'Весь каталог' : 'Увесь каталог' }}</a>
        @foreach(\App\Services\PartsMenu::models($loc) as $model)
          <a href="{{ $root }}parts/{{ $model['slug'] }}/">{{ $model['label'] }}</a>
        @endforeach
        <details>
          <summary>{{ $isRu ? 'Доставка и оплата' : 'Доставка та оплата' }}</summary>
          <p>{{ $isRu ? 'Новая почта по Украине по тарифам перевозчика или бесплатный самовывоз со склада. Способ оплаты уточните в отделе запчастей.' : 'Нова пошта Україною за тарифами перевізника або безкоштовний самовивіз зі складу. Спосіб оплати уточніть у відділі запчастин.' }}</p>
        </details>
      </div>
      <div>
        <strong>{{ $isRu ? 'Контакты' : 'Контакти' }}</strong>
        <a href="{{ $root }}contacts/">{{ $isRu ? 'Киев, ул. Коллекторная, 30' : 'Київ, вул. Колекторна, 30' }}</a>
        <span>Пн–Пт · 10:00–18:00</span>
        <b>СТО</b>
        <a href="tel:+380975120255">+38 (097) 512 02 55</a>
        <b>{{ $isRu ? 'Запчасти' : 'Запчастини' }}</b>
        <a class="binct-phone-number-1" href="tel:+380990698380">+38 (099) 069 83 80</a>
        <a class="binct-phone-number-2" href="tel:+380634730819">+38 (063) 473 08 19</a>
        <a href="mailto:nikola.carsua@gmail.com">nikola.carsua@gmail.com</a>
      </div>
    </div>
    <div class="nc-bottom">
      <span>© {{ date('Y') }} NikolaCars</span>
      <a href="{{ $root }}privacy-policy/">{{ $isRu ? 'Политика конфиденциальности' : 'Політика конфіденційності' }}</a>
    </div>
  </div>
</footer>
