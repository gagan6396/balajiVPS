<style>
  .footer-copyright {
    display: flex;
    justify-content: space-between;
    align-items: center;

  }



  .footer {
    /* background-color: #f8f6f1; */
    /* padding: 10px 0px !important; */
    background-color: #F5F6F2 !important;
    border: none;
    color: #363636 !important;
  }

  .footer_upperWrapper {
    padding: 30px 70px;
    border-radius: 30px;
    box-shadow: 0 0 16px 0 #00000014;
    position: relative;
    bottom: 70px;
    z-index: 10;
    background-color: #f8f6f1;
  }

  .footer_middle {
    background-color: #363636;
    position: relative;
  }

  .footer_middlePic {
    border-bottom: 1px solid #4a4a4a;
  }

  /* hbhjdbcjhbdcncjcjj */
  * {
    margin: 0;
    padding: 0;
  }

  a {
    color: #fff;
    text-decoration: none;
  }

  .pg-footer {
    font-family: 'Roboto', sans-serif;
  }

  .footer-logo {
    padding: 0px !important;
  }

  .footer {
    background-color: #363636;
    color: #fff;
  }

  .footer-wave-svg {
    background-color: transparent;
    display: block;
    height: 30px;
    position: relative;
    top: -1px;
    width: 100%;
  }

  .footer-wave-path {
    fill: #845848;
  }

  .footer-content {
    /* max-width: 1230px; */
    padding: 20px 0px 450px;
    position: relative;
    margin: 0px 27px;
  }

  .footer-content-column {
    box-sizing: border-box;
    float: left;
    padding-left: 15px;
    padding-right: 15px;
    width: 100%;
    color: #fff;
  }

  .footer-content-column ul li a {
    color: #fff;
    text-decoration: none;
    font-size: 15px;
    padding-top: 10px;
  }

  .footer-logo-link {
    display: inline-block;
    margin-right: 120px;
  }

  .footer-menu {
    margin-top: 30px;
  }

  .footer-menu-name {
    color: #fffff2;
    font-size: 25px;
    font-weight: 900;
    letter-spacing: .1em;
    line-height: 18px;
    margin-bottom: 0;
    margin-top: 0;
    text-transform: uppercase;
  }

  .footer-menu-list {
    list-style: none;
    margin-bottom: 0;
    margin-top: 10px;
    padding-left: 0;
  }

  .footer-menu-list li {
    margin-top: 5px;
  }

  .footer-menu-list li p {
    font-size: 15px;
    line-height: 22px;
  }

  .footer-call-to-action-description {
    color: white;
    margin-top: 10px;
    margin-bottom: 20px;
  }

  .footer-call-to-action-button:hover {
    background: #a98967 ! important;
    color: white;
  }

  .button:last-of-type {
    margin-right: 0;
  }

  .footer-call-to-action-button {
    background-color: #845848;
    border-radius: 21px;
    color: #fffff2;
    display: inline-block;
    font-size: 11px;
    font-weight: 900;
    letter-spacing: .1em;
    line-height: 18px;
    padding: 12px 30px;
    margin: 0 10px 10px 0;
    text-decoration: none;
    text-transform: uppercase;
    transition: background-color .2s;
    cursor: pointer;
    position: relative;
  }

  .footer-call-to-action {
    margin-top: 30px;
  }

  .footer-call-to-action-title {
    color: #fffff2;
    font-size: 14px;
    font-weight: 900;
    letter-spacing: .1em;
    line-height: 18px;
    margin-bottom: 0;
    margin-top: 0;
    text-transform: uppercase;
  }

  .footer-call-to-action-link-wrapper {
    margin-bottom: 0;
    margin-top: 10px;
    color: #fff;
    text-decoration: none;
  }

  .footer-call-to-action-link-wrapper a {
    color: #fff;
    text-decoration: none;
  }


  .footerBottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background-color: #845848;
  }




  .footer-social-links {
    bottom: 0;
    height: 54px;
    position: absolute;
    right: 0;
    width: 236px;
  }

  .footer-social-amoeba-svg {
    height: 54px;
    left: 0;
    display: block;
    position: absolute;
    top: 0;
    width: 236px;
  }

  .footer-social-amoeba-path {
    fill: #845848;
  }

  .footer-social-link.linkedin {
    height: 26px;
    left: 3px;
    top: 11px;
    width: 26px;
  }

  .footer-social-link {
    display: block;
    padding: 10px;
    position: absolute;
  }

  .hidden-link-text {
    position: absolute;
    clip: rect(1px 1px 1px 1px);
    clip: rect(1px, 1px, 1px, 1px);
    -webkit-clip-path: inset(0px 0px 99.9% 99.9%);
    clip-path: inset(0px 0px 99.9% 99.9%);
    overflow: hidden;
    height: 1px;
    width: 1px;
    padding: 0;
    border: 0;
    top: 50%;
  }

  .footer-social-icon-svg {
    display: block;
    height: 32px;
  }

  .footer-social-icon-path {
    fill: #fffff2;
    transition: fill .2s;
  }

  .footer-social-link.twitter {
    height: 28px;
    left: 62px;
    top: 3px;
    width: 28px;
  }

  .footer-social-link.youtube {
    height: 24px;
    left: 123px;
    top: 12px;
    width: 24px;
  }

  .footer-social-link.github {
    height: 34px;
    left: 172px;
    top: 7px;
    width: 34px;
  }

  .footer-copyright {
    background-color: #845848;
    color: #fff;
    padding: 15px 30px;
    text-align: center;
  }

  .footer-copyright-wrapper {
    margin-left: auto;
    margin-right: auto;
    max-width: 1200px;
  }

  .footer-copyright-text {
    color: #fff;
    font-size: 13px;
    font-weight: 400;
    line-height: 18px;
    margin-bottom: 0;
    margin-top: 0;
  }

  .footer-copyright-link {
    color: #fff;
    text-decoration: none;
  }

  .footer-Heading {
    font-size: 20px;
    font-family: "Poppins", sans-serif;
  }

  @media (max-width: 360.98px) {
    .footerBottom {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background-color: #845848;
    }

    .footer-Heading {
      font-size: 15px;
      padding-left: 10px;

    }

    .footer-bar {
      padding: 10px 3px !important;
    }
  }

  .footer-para {
    font-size: 18px;
    line-height: 25px;
    padding: 5px 0px;
    font-family: "Source Serif Pro", serif;
  }

  @media (max-width: 360.98px) {

    .footer-para {
      font-size: 15px;
      line-height: 18px;
      padding-left: 10px;
    }
  }


  .footer-para:hover {
    color: #845848 !important;
  }

  .social-icons a {
    font-size: 24px;
    /* icon size */
    color: white;
    /* default white */
    transition: 0.3s ease;
  }

  /* Hover colors */
  .social-icons a.facebook:hover {
    color: #1877F2;
  }

  /* Facebook Blue */
  .social-icons a.instagram:hover {
    color: #E4405F;
  }

  /* Instagram Pink/Red */
  .social-icons a.twitter:hover {
    color: #1DA1F2;
  }

  /* Twitter Blue */
  .social-icons a.linkedin:hover {
    color: #0077B5;
  }

  /* LinkedIn Blue */

  /* Optional hover animation */
  .social-icons a:hover {
    transform: scale(1.1);
  }

  @media (max-width: 1128.98px) {
    .footer-logo-link {
      margin-right: 0px;
    }

    .footer-menu-name {
      font-size: 20px;
      line-height: 10px;
    }

    .footer-menu-list li p {
      font-size: 13px;
      line-height: 20px;
    }
  }

  @media (max-width: 942.98px) {
    .footer-menu {
      margin-top: 16px;
    }

    .footer-menu-name {
      font-size: 17px;
    }

    .footer-menu-list li {
      margin-top: 0px;
    }

  }

  @media (max-width: 830.98px) {
    .footer-content {
      margin: 20px 10px;
      position: relative;
    }

    .footer-menu-name {
      font-size: 15px;
    }
  }

  @media (max-width: 802.98px) {
    .footer-menu-list li p {
      font-size: 13px;
      line-height: 17px;
    }
  }

  @media (max-width: 759.98px) {
    .footer-content-column {
      width: 25%;
    }

    .footer-menu-name {
      font-size: 13px;
    }

    .footer-call-to-action-button {
      font-size: 11px;
      padding: 12px 22px;

    }
  }

  @media (max-width: 675.98px) {
    .footer-content {
      margin: 0px 5px;
    }

    .footer-content-column {
      padding-right: 0px;
    }
  }

  @media (max-width: 540.98px) {
    .footer-call-to-action-button {
      padding: 12px 12px;
    }

    .footer-menu-list li p {}

    .footer-menu-name {
      font-size: 12px;
    }

    .footer-logo img {
      height: 120px !important;
    }
  }

  @media (max-width: 430.98px) {
    .footer-menu-name {
      font-size: 11px;
    }

    .footer-call-to-action-title {
      font-size: 13px;
    }
  }

  /* Media Query For different screens */
  @media (min-width:320px) and (max-width:479px) {

    /* smartphones, portrait iPhone, portrait 480x320 phones (Android) */
    .footer-content {
      /* max-width: 1230px; */
      padding: 20px 0px 450px;
      position: relative;
      margin: 0px;
    }
  }

  @media (min-width:480px) and (max-width:599px) {

    /* smartphones, Android phones, landscape iPhone */
    .footer-content {
      /* max-width: 1230px; */
      padding: 20px 0px 450px;
      position: relative;
      margin: 0px;
    }
  }

  @media (min-width:600px) and (max-width: 800px) {

    /* portrait tablets, portrait iPad, e-readers (Nook/Kindle), landscape 800x480 phones (Android) */
    .footer-content {
      /* max-width: 1230px; */
      padding: 20px 0px 450px;
      position: relative;
      margin: 0px;
    }
  }

  @media (min-width:801px) {
    /* tablet, landscape iPad, lo-res laptops ands desktops */

  }

  @media (min-width:1025px) {
    /* big landscape tablets, laptops, and desktops */

  }

  @media (min-width:1281px) {
    /* hi-res laptops and desktops */

  }




  @media (min-width: 760px) {
    .footer-content {
      padding: 20px 0px 450px;
      position: relative;
      margin: 0px;
    }

    /* .footer-wave-path {
  fill: #845848;
} */

    .footer-wave-svg {
      height: 50px;
    }

    .footer-content-column {
      width: 24.99%;
    }
  }

  @media (min-width: 568px) {
    /* .footer-content-column {
      width: 49.99%;
  } */
  }
</style>
<style>
  /* Normal button style */
  .custom-btn {
    background-color: #845848 !important;
    border: none !important;
    color: #fff !important;
    padding: 10px 20px;
    border-radius: 8px;
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease-in-out;
  }

  /* Hover effect */
  .custom-btn:hover {
    background-color: #6c3f32 !important;
    /* dark shade */
    transform: scale(1.07);
    /* halka zoom */
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
    /* shadow effect */
  }

  /* Glow underline animation */
  .custom-btn::after {
    content: "";
    position: absolute;
    left: -100%;
    bottom: 0;
    width: 100%;
    height: 3px;
    background: linear-gradient(90deg, #d4a373, #fff);
    transition: all 0.4s ease;
  }

  .custom-btn:hover::after {
    left: 0;
  }

  /* button */
  .contact {
    background: #f8f8f8;
    margin: 0;
    height: 100vh;
  }

  .subscribe-box {
    max-width: 100%;
    width: 100%;
    margin-top: 15px;
    /* spacing under 'Let's Chat' */
    position: relative;
    /* reset from absolute */
    transform: none;
    /* reset */
  }

  .subscribe-input {
    font-family: "Source Serif Pro", serif;
    border-radius: 5px 0 0 5px;
    border: none;
    padding: 25px 10px !important;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    color: #eeeeee
  }

  .subscribe-btn {
    border-radius: 10px !important;
    background-color: #c1a283;
    /* Beige/Brown shade */
    color: #fff;
    font-weight: bold;
    padding: 12px 15px;
    border: none;
  }

  .subscribe-btn:hover {
    background-color: #a98967;
  }

  .form-control:focus {
    box-shadow: none;
  }

  .footericon .facebook {
    color: #fff !important;
  }

  .footericon .insta {
    color: #fff !important;
  }

  .footericon .twitter {
    color: #fff !important;
  }

  .footericon .linkedin {
    color: #fff !important;
  }

  .footericon .facebook:hover {
    color: #1877F2 !important;
  }

  .footericon .insta:hover {
    background: linear-gradient(45deg, #F58529, #FEDA77, #DD2A7B, #8134AF, #515BD4);
  }

  .footericon .twitter:hover {
    color: #1A91DA !important;
  }

  .footericon .linkedin:hover {
    color: #004182 !important;
  }

  @media(max-width: 430.98px) {
    .responsive-footer {
      padding: 0px 15px !important;
    }
  }

  /* Mobile view */
  @media (max-width: 768px) {
    .footer-bar {
      flex-direction: column-reverse;
      /* neeche copyright, upar icons */
      text-align: center;
      gap: 10px;
      padding: 12px !important;
    }

    .social-icons {
      justify-content: center;
    }

    .copyright-text {
      font-size: 14px;
      line-height: 1.4;
    }
  }
</style>
<link rel="stylesheet" href="css/responsive-enhancements.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<footer class="footer text-black position-relative">
  <!-- Decorative Wave -->
  <svg class="w-100" height="50" viewBox="0 0 1200 100" preserveAspectRatio="none">
    <path class="text-pink" fill="#845848"
      d="M851.8,100c125,0,288.3-45,348.2-64V0H0v44c3.7-1,7.3-1.9,11-2.9C80.7,22,151.7,10.8,223.5,6.3C276.7,2.9,330,4,383,9.8c52.2,5.7,103.3,16.2,153.4,32.8C623.9,71.3,726.8,100,851.8,100z" />
  </svg>

  <div class="container-fluid">
    <div class="responsive-footer">
      <div class="row">
        <!-- Logo and Shop Info -->
        <div class="col-md-6 col-lg-2">
          <a href="index.php">
            <img src="img\balaji\balaji-furniture-2048x1368.png" alt="Logo" class="img-fluid mb-3"
              style="max-width: 80%; height: auto;"></a>

        </div>
        <div class="col-md-6 col-lg-3 col-12">
          <h5 class="text-uppercase footer-Heading footer-Heading fw-bold">Shop Location</h5>
          <p class="mb-1 footer-para">Balaji Furniture,<br>Opposite Mall Of Dehradun,<br> Near Miyawala
            Underpass, <br>Haridwar Road, Dehradun,<br> Uttarakhand-248005</p>
          <p class="mb-0 footer-para">+91-8979892185</p>
        </div>

        <!-- Information Links -->
        <div class="col-md-6 col-lg-2 col-6">
          <h5 class="text-uppercase footer-Heading fw-bold">Information</h5>
          <ul class="list-unstyled">
            <li><a href="index.php#newarrival" class="text-dark text-decoration-none footer-para">Monthly Exclusive</a>
            </li>
            <li><a href="index.php#newarrival" class="text-dark text-decoration-none footer-para">New Arrival</a></li>
            <li><a href="index.php#newarrival" class="text-dark text-decoration-none footer-para">Bestseller</a></li>
            <li><a href="privacy-policy.php" class="text-dark text-decoration-none footer-para">Privacy Policy</a></li>
            <li><a href="Terms-and-condition.php" class="text-dark text-decoration-none footer-para">Terms and
                Condition</a></li>
          </ul>
        </div>

        <!-- Quick Links -->
        <div class="col-md-6 col-lg-2 col-6">
          <h5 class="text-uppercase footer-Heading fw-bold">Quick Links</h5>
          <ul class="list-unstyled">
            <li><a href="about-us.php" class="text-dark text-decoration-none footer-para">About Us</a></li>
            <li><a href="shop.php" class="text-dark text-decoration-none footer-para">Category</a></li>
            <li><a href="index.php#deals" class="text-dark text-decoration-none footer-para">Offer</a></li>
            <li><a href="blog.php" class="text-dark text-decoration-none footer-para">Blog</a></li>
            <!--<li><a href="shop.php" class="text-dark text-decoration-none footer-para">Shop</a></li>-->
          </ul>
        </div>

        <!-- Contact and Social -->
        <div class="col-md-6 col-lg-2 col-6">
          <!-- <h5 class="text-uppercase footer-Heading fw-bold mt-3">Legal</h5>
        <ul class="list-unstyled">
          <li><a href="privacy-policy.php" class="text-dark text-decoration-none footer-para">Privacy Notice</a></li>
          <li><a href="terms-and-condition.php" class="text-dark text-decoration-none footer-para">Terms of Use</a></li>
        </ul> -->
          <div class="footer-Chat">
            <h5 class="text-uppercase footer-Heading fw-bold">Let's Chat</h5>
            <p class="text-dark text-decoration-none footer-para">Have a support question?</p>

            <div class="subscribe-box">
              <a href="contact.php">
                <button type="button" class="subscribe-btn">Contact Us</button>
              </a>
            </div>

          </div>
        </div>
      </div>

      <!-- Copyright -->
      <hr class="hrFooter">
      <footer>
        <div class=" footerBottom footer-bar">

          <!-- Left Side -->
          <div class="text-white copyright-text">
            © 2024 Balaji Furniture | Powered by Dreambyte Solution Pvt. Ltd
          </div>

          <!-- Right Side (Social Icons) -->
          <div class="text-white social-icons d-flex gap-3 footericon">
            <a href="#"><i class="bi bi-facebook facebook"></i></a>
            <a href="#"><i class="bi bi-instagram insta"></i></a>
            <a href="#"><i class="bi bi-twitter twitter"></i></a>
            <a href="#"><i class="bi bi-linkedin linkedin"></i></a>
          </div>

        </div>
      </footer>



      <!-- Bootstrap Icons -->
      <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">