<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="x-ua-compatible" content="ie=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="author" content="Laralink">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Saaluvesa Enterprises Private Limited</title>
  <!-- Favicon -->
  <link rel="icon" type="image/x-icon" href="/favicon.ico?v=3">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=3">
  <link rel="icon" type="image/png" sizes="192x192" href="/favicon-192x192.png?v=3">
  <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=3">
  <!-- Plugins css -->
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/fontawesome.min.css">
  <link rel="stylesheet" href="/css/slick.css">
  <link rel="stylesheet" href="/css/jquery-ui.min.css">
  <link rel="stylesheet" href="/css/animated-headline.css">
  <!-- Custom css -->
  <link rel="stylesheet" href="/css/style.css">
  <link rel="stylesheet" href="/css/premium-ui.css">
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:ital,wght@0,400..900;1,400..900&display=swap" rel="stylesheet">
  
  <!-- SweetAlert2 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

  @stack('styles')

  <style>
    /* WhatsApp Floating Button with Wave Effect */
    .whatsapp_float_btn {
      position: fixed;
      width: 60px;
      height: 60px;
      bottom: 90px; /* Positioned above the scroll top button */
      right: 30px;
      background-color: #25d366;
      color: #FFF;
      border-radius: 50px;
      text-align: center;
      font-size: 32px;
      box-shadow: 2px 2px 3px #999;
      z-index: 1000;
      display: flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
      animation: whatsapp-wave 2s infinite;
    }
    
    .whatsapp_float_btn:hover {
      color: #FFF;
      background-color: #1ebe57;
    }

    @keyframes whatsapp-wave {
      0% {
        box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.7);
      }
      70% {
        box-shadow: 0 0 0 25px rgba(37, 211, 102, 0);
      }
      100% {
        box-shadow: 0 0 0 0 rgba(37, 211, 102, 0);
      }
    }

    /* Mobile adjustments */
    @media screen and (max-width: 767px){
      .whatsapp_float_btn {
        width: 50px;
        height: 50px;
        bottom: 80px;
        right: 15px;
        font-size: 26px;
      }
    }

    /* Google Translate Widget Overrides */
    .goog-te-banner-frame.skiptranslate, .goog-te-gadget-icon {
        display: none !important;
    }
    body {
        top: 0px !important;
        
    }
    .goog-te-gadget {
        color: transparent !important;
        font-size: 0 !important;
    }
    .goog-te-gadget .goog-te-combo {
        display: none !important;
    }
    .VIpgJd-ZVi9od-ORHb-OEVmcd.skiptranslate{
          display: none !important;
    }
    #google_translate_element {
          display: none !important;
    }

    /* Loader Logo Styling */
    .cs_loader_logo {
        width: 150px;
        height: auto;
        animation: loaderLogoPulse 1.8s ease-in-out infinite;
        margin-bottom: 20px;
        display: block;
        margin-left: auto;
        margin-right: auto;
        filter: drop-shadow(0 10px 20px rgba(0,0,0,0.08));
    }

    @keyframes loaderLogoPulse {
        0% { transform: scale(0.95); opacity: 0.8; }
        50% { transform: scale(1.05); opacity: 1; }
        100% { transform: scale(0.95); opacity: 0.8; }
    }
    @media screen {max-width: ;

    }
    @media screen and (max-width: 1199px) and (max-width: 991px) {
    .cs_site_header.cs_style_1 .cs_nav .cs_nav_list {
        width: calc(100% + 30px);
        margin-left: -15px;
        padding-left: 0px;
        padding-right: 0px;
        margin-top: 58px;
    }}
    @media screen and (max-width: 1199px) {
    .cs_site_header.cs_style_1 .cs_menu_toggle {
        top: 50%;
        right: 0px;
        margin-top: 20px;
    }
}

@media screen and (max-width: 1200px) {
  .cs_site_branding img {
    margin-top: 26px !important;
  }
  .fa-regular{
   font-size: 20px;
  }
}
@media screen and (max-width: 450px) {
  .cs_site_branding img {
    margin-top: 0px !important;
  }
  .fa-regular{
   font-size: 20px;
  }
}
@media (max-width: 991px) {
    .cs_hero.cs_style_1 .cs_hero_thumb {
        height: 600px;
        min-height: initial;
        width: 100%;
        flex: initial;
    }
}
@media screen and (max-width: 1000px) and (min-width: 700px) {
  .cs_hero_thumb_img {
    width: 100%;
    height: 100%;
    background-size: cover;
    background-position: top;
    background-image: url("/images/banner_images/rgoqTw9DkcPq7MsWVEpczvoHZ0oKngDw4THPSTqh.png");
  }
}

  

  </style>

  <script>
    window.baseUrl = '{{ url("/") }}';
    @php
        $currService = app(\App\Services\CurrencyService::class);
        $targetCurr = session('currency', 'INR');
        $rate = $currService->getRate('INR', $targetCurr);
        $symbol = $currService->getSupportedCurrencies()[$targetCurr]['symbol'] ?? '₹';
    @endphp
    window.__currency = {
        code: "{{ $targetCurr }}",
        symbol: "{{ $symbol }}",
        rate: {{ $rate }}
    };
  </script>

</head>

<body>
  <!-- Start Preloader -->
  <div class="cs_perloader">
    <div class="cs_perloader_in">
      <img src="/img/saaluvesa-logo.png" alt="Logo" class="cs_loader_logo">
      <!-- <span class="cs_perloader_text">{{ gt('Welcome to saaluvesa. Loading...') }}</span> -->
    </div>
  </div>
  <!-- End Preloader -->

  <!-- Global Action Loader Overlay -->
  <div id="global-loader" class="global-loader-overlay" style="display:none;">
    <div class="global-loader-container">
      <img src="/img/saaluvesa-logo.png" alt="Logo" class="global-loader-logo">
      <div class="global-loader-spinner">
        <div class="global-spinner-ring"></div>
      </div>
      <p class="global-loader-text" id="global-loader-text">{{ gt('Processing...') }}</p>
      <p class="global-loader-subtext">{{ gt('Please do not close this page') }}</p>
    </div>
  </div>
  <style>
    .global-loader-overlay{position:fixed;top:0;left:0;width:100%;height:100%;z-index:99999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.75);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);animation:glFadeIn .3s ease-out}
    @keyframes glFadeIn{from{opacity:0}to{opacity:1}}
    .global-loader-container{text-align:center;background:#fff;border-radius:28px;padding:50px 45px 40px;max-width:380px;width:90%;box-shadow:0 30px 80px rgba(0,0,0,.35);animation:glPopIn .4s cubic-bezier(.19,1,.22,1) forwards}
    @keyframes glPopIn{from{transform:scale(.85) translateY(20px);opacity:0}to{transform:scale(1) translateY(0);opacity:1}}
    .global-loader-logo{width:80px;height:auto;margin-bottom:28px;animation:glPulse 2s ease-in-out infinite;filter:drop-shadow(0 4px 12px rgba(0,0,0,.1))}
    @keyframes glPulse{0%,100%{transform:scale(.95);opacity:.85}50%{transform:scale(1.05);opacity:1}}
    .global-loader-spinner{display:flex;justify-content:center;margin-bottom:24px}
    .global-spinner-ring{width:48px;height:48px;border:4px solid #f0f0f0;border-top:4px solid #1C30A3;border-right:4px solid #D1A470;border-radius:50%;animation:glSpin 1s cubic-bezier(.4,0,.2,1) infinite}
    @keyframes glSpin{0%{transform:rotate(0)}100%{transform:rotate(360deg)}}
    .global-loader-text{font-size:17px;font-weight:700;color:#1a1a2e;margin:0 0 8px;letter-spacing:-.3px}
    .global-loader-subtext{font-size:13px;color:#999;margin:0;font-weight:500}
    .swal2-container{z-index:100000 !important}
  </style>


  @include('layouts.header')

  <div class="cs_main_content page-entrance">
    @yield('content')
  </div>
 
  @include('layouts.footer')
  <!-- Start WhatsApp floating button -->
  <a href="https://wa.me/919488410884" target="_blank" class="whatsapp_float_btn" aria-label="Chat on WhatsApp">
    <i class="fa-brands fa-whatsapp"></i>
  </a>
  <!-- End WhatsApp floating button -->

  <!-- Start scroll up button -->
  <div class="cs_scrollup_btn" id="cs_scroll_btn">
    <i class="fa-solid fa-arrow-up"></i>
  </div>
  <!-- End scroll up button -->
  <!-- All script files -->
  <script src="/js/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/js/jquery.slick.min.js"></script>

  <script src="/js/isotope.pkg.min.js"></script>
  <script src="/js/jquery-ui.min.js"></script>
  <script src="/js/animated-headline.js"></script>
  <script src="/js/main.js"></script>
  <script src="/js/design-gallery.js"></script>
   <script src="/js/categories.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
      $(document).ready(function() {
        @if(session('success'))
          Swal.fire({
            icon: 'success',
            title: "{{ gt('Success!') }}",
            text: "{{ session('success') }}",
            timer: 3000,
            showConfirmButton: false
          });
        @endif

        @if(session('error'))
          Swal.fire({
            icon: 'error',
            title: "{{ gt('Oops...') }}",
            text: "{{ session('error') }}",
          });
        @endif

        @if($errors->any())
          Swal.fire({
            icon: 'error',
            title: "{{ gt('Validation Error') }}",
            text: "{{ $errors->first() }}",
          });
        @endif
      });
    </script>
   <script src="/js/premium-ui.js"></script>
   <script>
     // Global Loader Helper Functions
     function showLoader(text) {
       var el = document.getElementById('global-loader');
       var txt = document.getElementById('global-loader-text');
       if (txt) txt.textContent = text || '{{ gt("Processing...") }}';
       if (el) el.style.display = 'flex';
     }
     function hideLoader() {
       var el = document.getElementById('global-loader');
       if (el) el.style.display = 'none';
     }
   </script>

   
   <!-- Google Translate Widget Initialization -->
   <div id="google_translate_element"></div>
   <script type="text/javascript">
     function googleTranslateElementInit() {
       new google.translate.TranslateElement({
         pageLanguage: 'en',
         layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
         autoDisplay: false
       }, 'google_translate_element');
     }
   </script>
   <script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

   @stack('scripts')
</body>
</html>
