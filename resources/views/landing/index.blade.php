<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Saedni – سيارتك في أيد أمينة</title>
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
      <!-- Logo (visual LEFT) -->
      <a href="{{ route('dashboard') }}" class="logo">
         <img
          src="{{ asset('landing_page/assets/car-logo.svg') }}"
          alt="سيارة ساعدني"
          class="logo__car"
        />
      </a>

      <!-- Hamburger (mobile) -->
      <button class="hamburger" id="hamburger" aria-label="فتح القائمة">
        <span></span><span></span><span></span>
      </button>

      <!-- Nav links (visual RIGHT) -->
      <nav class="nav" id="nav">
        <a href="#home" class="nav__link nav__link--active" data-section="home">
          الصفحة الرئيسية
          <span class="nav__underline"></span>
        </a>
        <a href="#why" class="nav__link" data-section="why">
          لماذا نحن؟
          <span class="nav__underline"></span>
        </a>
        <a href="#pricing" class="nav__link" data-section="pricing">
          الباقات
          <span class="nav__underline"></span>
        </a>
        <a href="#activation" class="nav__link" data-section="activation">
          التفعيل
          <span class="nav__underline"></span>
        </a>
        <a href="#coverage" class="nav__link" data-section="coverage">
          تغطيتنا
          <span class="nav__underline"></span>
        </a>
      </nav>
    </div>
  </header>

  <!-- ===== HERO ===== -->
  <section class="hero" id="home">
    <div class="container hero__inner">

      <!-- LEFT: illustration (first child, direction:ltr → visual left) -->
      <div class="hero__illustration">
        <img
          src="{{ asset('landing_page/assets/hero-illustration.svg') }}"
          alt="City driver"
          class="hero__img"
        />
      </div>

      <!-- RIGHT: text content -->
      <div class="hero__content">
        <div class="hero__badge">
          <img
            src="{{ asset('landing_page/assets/icon-location.svg') }}"
            alt="location"
            width="22"
            height="22"
          />
          <span class="gradient-text">تتوفر الخدمة حالياً في مدينة الرياض</span>
        </div>

        <h1 class="hero__title">
          سيارتك في أيدٍ أمينة<br />
          <span class="gradient-text">صـيـانـة ذكـيـة</span><br />
          بضغطة زر واحدة
        </h1>

        <p class="hero__desc">
          نتولى فحص مركبتك وصيانتها والعناية بأدق تفاصيلها لنوفر لك أعلى معايير الجودة
          العالمية بقيمة إقتصادية تناسب ميزانيتك
        </p>

        <div class="hero__cta">
          <a href="#" class="btn btn--outline">إكتشف خدماتنا</a>
          <a href="#" class="btn btn--primary">
            <!-- Arrow icon: inline SVG -->

            حمل التطبيق
            <img
  src="{{ asset('landing_page/assets/arrow-left.svg') }}"
  alt="Arrow left"
  width="20"
  height="20"
/>
          </a>
        </div>
      </div>
    </div>

    <!-- Trust badges (white strip at bottom) -->
    <div class="trust">
      <div class="container trust__inner">
        <div class="trust__item">
          <img src="{{ asset('landing_page/assets/trust-certified.svg') }}" alt="" width="36" height="36" />
          <span>مركز <span class="trust__highlight">معتمد</span></span>
        </div>
        <div class="trust__item">
          <img src="{{ asset('landing_page/assets/trust-engineers.svg') }}" alt="" width="36" height="36" />
          <span>مهندسون <span class="trust__highlight">خبراء</span></span>
        </div>
        <div class="trust__item">
          <img src="{{ asset('landing_page/assets/trust-guarantee.svg') }}" alt="" width="36" height="36" />
          <span>ضمان <span class="trust__highlight">100%</span></span>
        </div>
        <div class="trust__item">
          <img src="{{ asset('landing_page/assets/trust-digital.svg') }}" alt="" width="36" height="36" />
          <span>فحص رقمي <span class="trust__highlight">ذكي</span></span>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== WHY SAEDNI ===== -->
  <section class="features" id="why">
    <div class="container">
      <div class="section-header">
        <p class="section-label gradient-text">لماذا ساعدني؟</p>
        <h2 class="section-title">
          كل ما تحتاجه في تطبيق واحد يريح
          <span class="gradient-text">ميزانيتك</span>
        </h2>
      </div>

      <div class="features__grid">
        <!-- Card 1: توفير مالي حقيقي (highlighted) -->
        <div class="feature-card feature-card--highlighted">
          <div class="feature-card__header">
            <div class="feature-card__icon feature-card__icon--white">
              <img src="{{ asset('landing_page/assets/feat-saving.svg') }}" alt="" width="32" height="32" />
            </div>
            <h3>توفير مالي حقيقي</h3>
          </div>
          <p>وفّر عناء وتكاليف الصيانة المفاجئة بإشتراك سنوي واحد وإستمتع بخصم 50% على الخدمات الإضافية</p>
        </div>

        <!-- Card 2: صيانة احترافية -->
        <div class="feature-card">
          <div class="feature-card__header">
            <div class="feature-card__icon">
              <img src="{{ asset('landing_page/assets/feat-maintenance.svg') }}" alt="" width="32" height="32" />
            </div>
            <h3>صيانة إحترافية</h3>
          </div>
          <p>نستخدم أحدث تقنيات التشخيص والفحص لضمان أداء مثالي لسيارتك مع فريق من الخبراء</p>
        </div>

        <!-- Card 3: خدمة السحب والإرجاع (visual-right in RTL row 2) -->
        <div class="feature-card">
          <div class="feature-card__header">
            <div class="feature-card__icon">
              <img src="{{ asset('landing_page/assets/feat-tow-truck.svg') }}" alt="" width="38" height="38" />
            </div>
            <h3>خدمة السحب والإرجاع</h3>
          </div>
          <p>في حال تعطلت سيارتك في أي مكان بالرياض نصلك في دقائق</p>
        </div>

        <!-- Card 4: سيارة بديلة فورية (visual-left in RTL row 2) -->
        <div class="feature-card">
          <div class="feature-card__header">
           
             <div class="feature-card__icon">
              <img src="{{ asset('landing_page/assets/feat-24-7.svg') }}" alt="" width="32" height="32" />
            </div>
            <h3>سيارة بديلة فورية</h3>
          </div>
          <p>لا تدع الصيانة تعطل يومك بل إستلم سيارتك البديلة فوراً</p>
        </div>

        <!-- Card 5: 24/7 -->
        <div class="feature-card feature-card--center">
          <div class="feature-card__header">
            <div class="feature-card__icon">
              <img src="{{ asset('landing_page/assets/feat-car-alt.svg') }}" alt="" width="40" height="40" />
            </div>
            <h3>24/7</h3>
          </div>
          <p>فريق فني متخصص متاح على مدار الساعة للإجابة على إستفساراتك وحل مشكلات سيارتك الطارئة</p>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== PRICING ===== -->
  <section class="pricing" id="pricing">
    <div class="container">
      <div class="section-header">
        <p class="section-label gradient-text">باقات الإشتراك</p>
        <h2 class="section-title">
          إختر ما يناسب <span class="gradient-text">سيارتك</span>
        </h2>
      </div>

      <div class="pricing__grid">
        <!-- Plan 1: التجارية (visual-right in RTL, highlighted) -->
        <div class="pricing-card pricing-card--highlighted">
          <div class="pricing-card__top">
            <span class="pricing-card__name">الباقة التجارية</span>
            <span class="pricing-badge"><span class="pricing-badge__text">الإقتصادية</span></span>
          </div>
          <div class="pricing-card__price">
            <div class="pricing-card__amount">
              <span class="pricing-card__from">تبدأ من</span>
              <strong>2,500</strong>
 <span class="pricing-card__currency">
                <img src="{{ asset('landing_page/assets/icon-riyal.svg') }}" alt="ريال" width="40" height="40" />
              </span>
                            <span class="pricing-card__period">/ سنة</span>
            </div>
            <p class="pricing-card__desc">صيانة احترافية بقطع غيار تجارية معتمدة تضمن لك أداءً مستقراً وتكلفة إقتصادية أذكى</p>
          </div>
          <ul class="pricing-card__features">
            <li>
              قطع غيار تجارية معتمدة
              <svg class="tick-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="10.5" stroke="#ef9019" stroke-width="1.5"/>
                <path d="M7.5 12.5L10.5 15.5L16.5 9.5" stroke="#ef9019" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </li>
            <li>
              تغطية شاملة للصيانة الدورية
              <svg class="tick-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="10.5" stroke="#ef9019" stroke-width="1.5"/>
                <path d="M7.5 12.5L10.5 15.5L16.5 9.5" stroke="#ef9019" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </li>
            <li>
              ضمان معتمد على القطع والخدمة
              <svg class="tick-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="10.5" stroke="#ef9019" stroke-width="1.5"/>
                <path d="M7.5 12.5L10.5 15.5L16.5 9.5" stroke="#ef9019" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </li>
          </ul>
          <a href="#" class="btn btn--outline btn--full">إشترك عبر التطبيق</a>
        </div>

        <!-- Plan 2: الأصلية (visual-left in RTL) -->
        <div class="pricing-card">
          <div class="pricing-card__top">
            <span class="pricing-card__name">الباقة الأصلية</span>
            <span class="pricing-badge"><span class="pricing-badge__text">الأكثر شعبية</span></span>
          </div>
          <div class="pricing-card__price">
            <div class="pricing-card__amount">
              <span class="pricing-card__from">تبدأ من</span>
              <strong>5,000</strong>
              <span class="pricing-card__currency">
                <img src="{{ asset('landing_page/assets/icon-riyal.svg') }}" alt="ريال" width="40" height="40" />
              </span>
              <span class="pricing-card__period">/ سنة</span>
            </div>
            <p class="pricing-card__desc">حماية قصوى لسيارتك بقطع غيار أصلية 100% تضمن لك أعلى قيمة إعادة بيع وأفضل أداء</p>
          </div>
          <ul class="pricing-card__features">
            <li>
              قطع أصلية 100% من الوكيل
              <svg class="tick-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="10.5" stroke="#ef9019" stroke-width="1.5"/>
                <path d="M7.5 12.5L10.5 15.5L16.5 9.5" stroke="#ef9019" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </li>
            <li>
              فحص شامل مع كل صيانة
              <svg class="tick-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="10.5" stroke="#ef9019" stroke-width="1.5"/>
                <path d="M7.5 12.5L10.5 15.5L16.5 9.5" stroke="#ef9019" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </li>
            <li>
              تقارير فنية رقمية مفصلة
              <svg class="tick-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="10.5" stroke="#ef9019" stroke-width="1.5"/>
                <path d="M7.5 12.5L10.5 15.5L16.5 9.5" stroke="#ef9019" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </li>
            <li>
              دعم فني وإستشاري مخصص
              <svg class="tick-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="10.5" stroke="#ef9019" stroke-width="1.5"/>
                <path d="M7.5 12.5L10.5 15.5L16.5 9.5" stroke="#ef9019" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </li>
          </ul>
          <a href="#" class="btn btn--outline btn--full">إشترك عبر التطبيق</a>
        </div>
      </div>

      <!-- Payment Methods -->
      <div class="payments">
        <h3 class="payments__title">وسائل الدفع المدعومة</h3>
        <div class="payments__list">
          <div class="payments__item">
            <img src="{{ asset('landing_page/assets/pay-visa.svg') }}" alt="Visa" width="56" height="35" />
            <span>Visa</span>
          </div>
          <div class="payments__item">
            <img src="{{ asset('landing_page/assets/pay-mastercard.svg') }}" alt="Mastercard" width="56" height="38" />
            <span>Mastercard</span>
          </div>
          <div class="payments__item">
            <img src="{{ asset('landing_page/assets/pay-mada.svg') }}" alt="مدى" width="56" height="35" />
            <span>مدى</span>
          </div>
          <div class="payments__item">
            <img src="{{ asset('landing_page/assets/pay-applepay.svg') }}" alt="Apple Pay" width="56" height="35" />
            <span>Apple Pay</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== HOW IT WORKS ===== -->
  <section class="activation" id="activation">
    <div class="container">
      <div class="section-header">
        <p class="section-label gradient-text">كيف تبدأ؟</p>
        <h2 class="section-title">
          رحلة التفعيل <span class="gradient-text">الذكية</span>
        </h2>
      </div>

      <div class="activation__grid">
        <!-- Immediate activation -->
        <div class="activation__col activation__col--immediate">
          <div class="activation__col-header">
            <div class="activation__icon activation__icon--orange">
              <img src="{{ asset('landing_page/assets/act-instant.svg') }}" alt="" width="28" height="28" />
            </div>
            <h3>تفعيل فوري</h3>
          </div>
          <div class="activation-card activation-card--highlighted">
            <h4>فحص شامل</h4>
            <p>إحجز موعد فحص فني لسيارتك من قبل خبرائنا لتفعيل عضويتك فوراً والإستمتاع بكافة المزايا</p>
          </div>
        </div>

        <!-- Divider -->
        <div class="activation__divider"></div>

        <!-- Deferred activation -->
        <div class="activation__col activation__col--deferred">
          <div class="activation__col-header">
            <h3>تفعيل مؤجل</h3>
            <div class="activation__icon activation__icon--orange">
              <img src="{{ asset('landing_page/assets/act-delayed.svg') }}" alt="" width="28" height="28" />
            </div>
          </div>
          <div class="activation-card">
            <h4>فترة إنتظار 60 يوم</h4>
            <p>يمكنك البدء بدون فحص، وسيتم تفعيل كامل المزايا بعد إنقضاء فترة الأمان (60 يوماً)</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== COVERAGE ===== -->
  <section class="coverage" id="coverage">
    <div class="container">
      <div class="section-header">
        <p class="section-label gradient-text">نطاق التغطية</p>
        <h2 class="section-title">
          نخدم الرياض <span class="gradient-text">بالكامل</span>
        </h2>
        <p class="coverage__sub">الخدمة متاحة حالياً في مدينة الرياض بالكامل ونعمل على التوسع قريباً لباقي المدن</p>
      </div>

      <!-- CTA Banner -->
      <div class="cta-banner">
        <div class="cta-banner__content">
          <h2>إشترك الآن وإحمِ ميزانية سيارتك مع مركز ساعدني</h2>
          <p>حمّل التطبيق اليوم وإستبدل تكاليف الورش المفاجئة بصيانة إحترافية ومضمونة في مركزنا الخاص بأفضل سعر</p>

          <div class="cta-banner__btns">
            <!-- Google Play — full-button SVG -->
            <a href="#" class="store-btn">
              <img src="{{ asset('landing_page/assets/store-googleplay.svg') }}" alt="تنزيل من Google Play" class="store-btn__img" />
            </a>
            <!-- App Store — full-button SVG -->
            <a href="#" class="store-btn">
              <img src="{{ asset('landing_page/assets/store-apple.svg') }}" alt="تنزيل من App Store" class="store-btn__img" />
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== FOOTER ===== -->
  <footer class="footer">
    <div class="container footer__inner">
      <!-- Logo -->
      <a href="{{ route('dashboard') }}" class="logo">
         <img
          src="{{ asset('landing_page/assets/car-logo.svg') }}"
          alt="سيارة ساعدني"
          class="logo__car"
        />
      </a>


      <!-- Links -->
      <nav class="footer__nav">
        <a href="{{ route('legal.privacy') }}">سياسة الخصوصية</a>
        <a href="{{ route('legal.terms') }}">الشروط والأحكام</a>
        <a href="#">حمل التطبيق</a>
      </nav>

      <!-- Payment icons -->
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
    const navLinks = Array.from(document.querySelectorAll('.nav__link[data-section]'));
    const sections = navLinks
      .map((link) => document.getElementById(link.dataset.section))
      .filter(Boolean);
    const revealSelectors = [
      '.section-header',
      '.feature-card',
      '.pricing-card',
      '.payments',
      '.activation__col',
      '.activation__divider',
      '.cta-banner',
    ];

    const setActiveLink = (sectionId) => {
      navLinks.forEach((link) => {
        link.classList.toggle('nav__link--active', link.dataset.section === sectionId);
      });
    };

    hamburger.addEventListener('click', () => {
      nav.classList.toggle('nav--open');
      hamburger.classList.toggle('hamburger--open');
    });

    navLinks.forEach((link) => {
      link.addEventListener('click', () => {
        nav.classList.remove('nav--open');
        hamburger.classList.remove('hamburger--open');
      });
    });

    const updateActiveSection = () => {
      const navbarHeight = document.querySelector('.navbar')?.offsetHeight ?? 0;
      const activationOffset = navbarHeight + 80;
      let activeSection = sections[0]?.id;

      sections.forEach((section) => {
        const sectionTop = section.getBoundingClientRect().top + window.scrollY;
        if (window.scrollY + activationOffset >= sectionTop) {
          activeSection = section.id;
        }
      });

      setActiveLink(activeSection);
    };

    navLinks.forEach((link) => {
      link.addEventListener('click', () => {
        setActiveLink(link.dataset.section);
      });
    });

    window.addEventListener('scroll', updateActiveSection, { passive: true });
    window.addEventListener('resize', updateActiveSection);
    updateActiveSection();

    const revealItems = Array.from(document.querySelectorAll(revealSelectors.join(',')));

    revealItems.forEach((item, index) => {
      item.classList.add('reveal');
      item.style.setProperty('--reveal-delay', `${Math.min(index % 6, 5) * 70}ms`);
    });

    if ('IntersectionObserver' in window) {
      const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) {
            return;
          }

          entry.target.classList.add('reveal--visible');
          observer.unobserve(entry.target);
        });
      }, {
        rootMargin: '0px 0px -10% 0px',
        threshold: 0.15,
      });

      revealItems.forEach((item) => revealObserver.observe(item));
    } else {
      revealItems.forEach((item) => item.classList.add('reveal--visible'));
    }
  </script>

</body>
</html>
