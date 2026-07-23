<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Saedni – {{ $title }}</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('/logo/saadny-logo.svg') }}" />
  <link rel="stylesheet" href="{{ asset('landing_page/style.css') }}" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet" />
</head>
<body>

  <!-- ===== NAVBAR ===== -->
  <header class="navbar">
    <div class="container navbar__inner">
      <a href="{{ route('landing') }}" class="logo">
         <img
          src="{{ asset('landing_page/assets/car-logo.svg') }}"
          alt="سيارة ساعدني"
          class="logo__car"
        />
      </a>

      <button class="hamburger" id="hamburger" aria-label="فتح القائمة">
        <span></span><span></span><span></span>
      </button>

      <nav class="nav" id="nav">
        <a href="{{ route('landing') }}#coverage" class="nav__link">
          تغطيتنا
          <span class="nav__underline"></span>
        </a>
        <a href="{{ route('landing') }}#activation" class="nav__link">
          التفعيل
          <span class="nav__underline"></span>
        </a>
        <a href="{{ route('landing') }}#pricing" class="nav__link">
          الباقات
          <span class="nav__underline"></span>
        </a>
        <a href="{{ route('landing') }}#why" class="nav__link">
          لماذا نحن؟
          <span class="nav__underline"></span>
        </a>
        <a href="{{ route('landing') }}" class="nav__link">
          الصفحة الرئيسية
          <span class="nav__underline"></span>
        </a>
      </nav>
    </div>
  </header>

  <!-- ===== LEGAL CONTENT ===== -->
  <section class="legal">
    <div class="container">
      <h1 class="legal__title">{{ $title }}</h1>
      <p class="legal__updated">آخر تحديث في {{ now()->translatedFormat('d F Y') }}</p>

      <div class="legal__content">
        {!! $content !!}
      </div>

      <p class="legal__more">
        تبحث عن معلومات أخرى؟ اطّلع على
        <a href="{{ $otherRoute }}">{{ $otherTitle }}</a>
      </p>
    </div>
  </section>

  <!-- ===== FOOTER ===== -->
  <footer class="footer">
    <div class="container footer__inner">
      <a href="{{ route('landing') }}" class="logo">
         <img
          src="{{ asset('landing_page/assets/car-logo.svg') }}"
          alt="سيارة ساعدني"
          class="logo__car"
        />
      </a>

      <nav class="footer__nav">
        <a href="{{ route('legal.privacy') }}">سياسة الخصوصية</a>
        <a href="{{ route('legal.terms') }}">الشروط والأحكام</a>
        <a href="#">حمل التطبيق</a>
      </nav>

      <div class="footer__payments">
        <img src="{{ asset('landing_page/assets/footer-pay-visa-gray.svg') }}" alt="Visa" width="56" height="38" />
      </div>
    </div>

    <div class="container">
      <hr class="footer__divider" />
      <p class="footer__copy">© ٢٠٢٦ جميع الحقوق محفوظة لدى ساعدني | All Rights Reserved</p>
    </div>
  </footer>

  <script>
    const hamburger = document.getElementById('hamburger');
    const nav = document.getElementById('nav');

    hamburger.addEventListener('click', () => {
      nav.classList.toggle('nav--open');
      hamburger.classList.toggle('hamburger--open');
    });
  </script>

</body>
</html>
