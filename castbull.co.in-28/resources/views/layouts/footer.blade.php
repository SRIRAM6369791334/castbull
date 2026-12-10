<!-- Start footer -->
  <footer class="cs_footer cs_style_1">
    <div class="cs_height_130 cs_height_lg_80"></div>
    <div class="container">
      <div class="cs_footer_main">
        <div class="row">
          <div class="col-xxl-3 col-lg-3">
            <div class="cs_footer_widget cs_text_widget">
              <img src="{{ asset('img/logo.png') }}" alt="Logo">
              <p>{{ gt('Discover endless delights your one stop eCommerce destination.') }}</p>
              <!-- <img src="img/payment_method.svg" alt="Payment"> -->
            </div>
          </div>
          <div class="col-xxl-7 offset-xxl-2 offset-lg-1 col-lg-8">
            <div class="row">
              <div class="col-md-4">
                <div class="cs_footer_widget cs_menu_widget">
                  <h3 class="cs_footer_widget_title cs_fs_21 cs_semibold">{{ gt('Get to know') }}</h3>
                  <ul>
                    <li><a href="{{ url('/about') }}">{{ gt('About Us') }}</a></li>
                    <li><a href="{{ url('/sample') }}">{{ gt('Product') }}</a></li>
                    <!-- <li><a href="#">Press</a></li> -->
                    <!-- <li><a href="#">Shop</a></li> -->
                    <li><a href="{{ url('/contact') }}">{{ gt('Contact Us') }}</a></li>
                  </ul>
                </div>
              </div>
              <div class="col-md-4">
                <div class="cs_footer_widget cs_menu_widget">
                  <h3 class="cs_footer_widget_title cs_fs_21 cs_semibold">{{ gt('Customer Service') }}</h3>
                  <ul>
                    <li><a href="/privacy-policy">{{ gt('Privacy Policy') }}</a></li>
                    <li><a href="/terms-and-conditions">{{ gt('Terms & Conditions') }}</a></li>
                    <li><a href="/refund-policy">{{ gt('Refund Policy') }}</a></li>
                    <li><a href="/shipping-policy">{{ gt('Shipping Policy') }}</a></li>
                  </ul>
                </div>
              </div>
              <div class="col-md-4">
                <div class="cs_footer_widget cs_menu_widget">
                  <h3 class="cs_footer_widget_title cs_fs_21 cs_semibold">{{ gt('Contact Information') }}</h3>
                  <ul class="cs_contact_info">
                    <li>{{ gt('Call') }} : <a href="tel:+{{ $publicContact['whatsapp'] }}">{{ $publicContact['phone'] }}</a></li>
                    <li>{{ gt('WhatsApp') }} : <a href="https://wa.me/{{ $publicContact['whatsapp'] }}" target="_blank" rel="noopener">{{ $publicContact['phone'] }}</a></li>
                    <li>{{ gt('Email') }} : <a href="mailto:{{ $publicContact['email'] }}">{{ $publicContact['email'] }}</a></li>
                    <!-- <li>Mon $“ Fri : 11 am $“ 9 pm</li> -->
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="cs_footer_bottom">
        <div>
          <p class="cs_copywrite_text mb-0">{{ gt('Copyright') }} &copy; {{ date('Y') }}, {{ gt('All rights reserved.') }}</p>
        </div>
        <div>
          <ul class="cs_footer_menu_widget_2">
            <!-- <li><a href="#">Privacy Policy</a></li>
            <li><a href="#">Terms of Use</a></li>
            <li><a href="#">Legal</a></li> -->
          </ul>
        </div>
        <div>
          <div class="cs_social_links">
            <!-- <a href="https://www.instagram.com/" target="_blank"><i class="fa-brands fa-instagram"></i></a>
            <a href="https://www.facebook.com/" target="_blank"><i class="fa-brands fa-facebook"></i></a>
            <a href="https://twitter.com/" target="_blank"><i class="fa-brands fa-x-twitter"></i></a>
            <a href="https://www.youtube.com/" target="_blank"><i class="fa-brands fa-youtube"></i></a> -->
            <a href="https://saitechnosolutions.com/" target="blank">{{ gt('Designed by') }} Sai Techno Solutions Pvt Ltd</a>
          </div>
        </div>
      </div>
    </div>
  </footer>
  <!-- End footer -->
