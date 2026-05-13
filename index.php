
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'connect.php';

// 🔹 Use account_type from session if available, otherwise fetch from DB
$user_account_type = null;
if (!empty($_SESSION['account_type'])) {
    $user_account_type = strtolower(trim($_SESSION['account_type']));
} elseif (!empty($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT account_type FROM signup WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $_SESSION['account_type'] = $row['account_type'];
        $user_account_type = strtolower(trim($row['account_type']));
    }
    $stmt->close();
}

// Your existing banner code
$slider_banners = [];
$sql = "SELECT * FROM home_banners WHERE type = 'slider' ORDER BY created_at DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    $slider_banners = $result->fetch_all(MYSQLI_ASSOC);
}


// Function to get products by tag from database
function getProductsByTag($conn, $tag)
{
    // No quotes here, plain text match
    $searchTerm = '%' . $tag . '%';

    $sql_tag = "SELECT p.* FROM products p 
                LEFT JOIN categories c ON p.category = c.category_name 
                WHERE p.tags LIKE ? 
                ORDER BY 
                    CASE 
                        WHEN c.Main_Category_name = 'Office' THEN 1
                        WHEN c.Main_Category_name = 'Plastic' THEN 2
                        ELSE 3
                    END,
                    p.created_at DESC 
         LIMIT 8";
    $stmt_tag = $conn->prepare($sql_tag);
    $stmt_tag->bind_param("s", $searchTerm);
    $stmt_tag->execute();
    $result_tag = $stmt_tag->get_result();

    // Optional: Debug
    // if ($result_tag->num_rows === 0) {
    //     echo "<p style='color:red;'>No products found for tag: $tag</p>";
    // }

    return $result_tag->fetch_all(MYSQLI_ASSOC);
}


// Get products for each category
// Function to get products with custom ordering for New Arrivals (Office Chair first, Plastic Chair second)
function getNewArrivalProducts($conn)
{
    $searchTerm = '%NEW ARRIVAL%';
    
    $sql = "SELECT p.* FROM products p 
            LEFT JOIN categories c ON p.category = c.category_name 
            WHERE p.tags LIKE ? 
            ORDER BY 
                CASE 
                    WHEN c.Main_Category_name = 'Office' THEN 1
                    WHEN c.Main_Category_name = 'Plastic' THEN 2
                    ELSE 3
                END,
                p.created_at DESC 
            LIMIT 8";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Function to get products with custom ordering for Monthly Exclusive (Plastic Chair first, Office Chair second)
function getMonthlyExclusiveProducts($conn)
{
    $searchTerm = '%ONSALE%';
    
    $sql = "SELECT * FROM products WHERE tags LIKE ? 
            ORDER BY 
                CASE 
                    WHEN LOWER(product_name) LIKE '%plastic chair%' THEN 2
                    WHEN LOWER(product_name) LIKE '%office chair%' THEN 1
                    ELSE 3
                END,
                created_at DESC 
            LIMIT 8";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_all(MYSQLI_ASSOC);
}


// Function to get products with custom ordering for Best Seller (Office Chair first, Plastic Chair second)
function getBestSellerProducts($conn)
{
    $searchTerm = '%BESTSELLER%';
    
    $sql = "SELECT * FROM products WHERE tags LIKE ? 
            ORDER BY 
                CASE 
                    WHEN LOWER(product_name) LIKE '%office chair%' THEN 1
                    WHEN LOWER(product_name) LIKE '%plastic chair%' THEN 2
                    ELSE 3
                END,
                created_at DESC 
            LIMIT 8";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_all(MYSQLI_ASSOC);
}


// Get products for each category with custom ordering
$newArrivalProducts = getNewArrivalProducts($conn);
$onsaleProducts = getMonthlyExclusiveProducts($conn);
$bestsellerProducts = getBestSellerProducts($conn);
$featuredProducts = getProductsByTag($conn, "FEATURED PRODUCTS");

?>
<!doctype html>
<html class="no-js" lang="">


<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>Balaji Furniture</title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="img/Balaji.png" type="image/x-icon" rel="shortcut icon">
    <!-- Place favicon.ico in the root directory -->
    <!-- google font -->
    <link href='https://fonts.googleapis.com/css?family=Lato:400,100,300,700,900' rel='stylesheet' type='text/css'>
    <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800,300' rel='stylesheet' type='text/css'>
    <!-- all css here -->
    <!-- bootstrap v3.3.6 css -->
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <!-- animate css -->
    <link rel="stylesheet" href="css/animate.css">
    <!-- jquery-ui.min css -->
    <link rel="stylesheet" href="css/jquery-ui.min.css">
    <!-- meanmenu css -->
    <link rel="stylesheet" href="css/meanmenu.min.css">
    <!-- owl.carousel css -->
    <link rel="stylesheet" href="css/owl.carousel.css">
    <!-- font-awesome css -->
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <!-- nivo-slider css -->
    <link rel="stylesheet" href="css/nivo-slider.css">
    <!-- style css -->
    <link rel="stylesheet" href="style.css">
    <!-- style1 css -->
    <link rel="stylesheet" href="style1.css">
    <!-- responsive css -->
    <link rel="stylesheet" href="css/responsive.css">
    <!-- modernizr css -->
    <script src="js/vendor/modernizr-2.8.3.min.js"></script>
    <!-- Owl Carousel CSS -->
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" />
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css" />


    <style>
        html{
            scroll-behavior: smooth;
        }
        
        *{
            scroll-behavior: smooth;
        }
        /* .single-brand{
        margin-right:30px;
    } */
        .product-tabs-section {
            padding: 60px 0;
            background: #f9f9f9;
        }

        .tab-nav {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
            gap: 20px;
        }

        .tab-btn {
            background: none;
            border: none;
            font-size: 18px;
            font-weight: 600;
            color: #666;
            cursor: pointer;
            padding: 10px 20px;
            transition: all 0.3s ease;
            text-transform: uppercase;
        }

        .tab-btn.active {
            color: #333;
            border-bottom: 2px solid #333;
        }

        .trust-badges {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 20px 0 40px;
            font-size: 14px;
            color: #666;
        }

        .description-text {
            text-align: center;
            margin-bottom: 40px;
            color: #666;
            line-height: 1.6;
        }

        .single-product {
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
            margin-bottom: 30px;
            margin-right: 30px !important;
        }

        .single-product:hover {
            transform: translateY(-5px);
        }

        /*.product-img {*/
        /*    position: relative;*/
        /*    overflow: hidden;*/
        /*    height: 250px;*/
        /*}*/

        /*.product-img img {*/
        /*    width: 100%;*/
        /*    height: 100%;*/
        /*    object-fit: cover;*/
        /*    transition: transform 0.3s ease;*/
        /*}*/

        .single-product:hover .product-img img {
            transform: scale(1.05);
        }

        .badge-new,
        .badge-sale {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 600;
            color: white;
        }

        .badge-new {
            background: #f47653ff;
        }

        .badge-sale {
            background: #f06548;
        }

       

        .product-name {
            font-size: 16px;
            margin-bottom: 10px;
            color: #333;
        }

        .product-rating {
            margin-bottom: 10px;
            color: #ffc107;
            font-size: 16px;
        }

        .review-count {
            font-size: 12px;
            color: #666;
            margin-left: 5px;
        }

        .price-box {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .price {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .old-price {
            font-size: 14px;
            color: #999;
            text-decoration: line-through;
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
        }

        .product-action {
            position: absolute;
            bottom: -50px;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.9);
            padding: 10px;
            transition: all 0.3s ease;
            opacity: 0;
        }

        .single-product:hover .product-action {
            bottom: 0;
            opacity: 1;
        }

        .product-action ul {
            display: flex;
            justify-content: center;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .product-action ul li {
            margin: 0 5px;
        }

        .product-action ul li a {
            display: inline-block;
            width: 35px;
            height: 35px;
            line-height: 35px;
            text-align: center;
            background: #f8f9fa;
            color: #495057;
            border-radius: 50%;
            transition: all 0.3s ease;
            padding: 10%;
        }

        .product-action ul li a:hover {
            background: #3b5de7;
            color: white;
        }

        .home-4-latest-blog {
            overflow: hidden !important;
        }

        /* ----------------------READ MORE BUTTON-------------------------------- */
        .readmore-btn {
            font-family: Poppins, sans-serif;
            font-weight: 400;
            display: inline-block;
            position: relative;
            z-index: 0;
            padding: 15px 30px;
            text-decoration: none;
            background: #845848 ! important;
            color: white;
            overflow: hidden;
            cursor: pointer;
            text-transform: uppercase;
            border-radius: 10px;
            font-size: 15px
        }

        .readmore-btn:hover {
            background-color: #e393a7 !important;
            color: #fff;
        }

        .extra-text-decoration {
            text-decoration: none;
            font-size: 15px;
        }
/* ===== INCREASE MODAL SIZE ===== */
#underConstructionModal .modal-dialog {
  max-width: 900px;   /* 👈 modal width (desktop) */
  width: 95%;
}

/* Tablet */
@media (max-width: 992px) {
  #underConstructionModal .modal-dialog {
    max-width: 700px;
  }
}

/* Mobile */
@media (max-width: 576px) {
  #underConstructionModal .modal-dialog {
    max-width: 95%;
    margin: 10px auto;
  }
}

/* Default button (centered) */
.product-img .add-to-cart-btn {
  position: absolute;
  bottom: -60px;
  left: 50%;
  transform: translateX(-50%);
  width: 80%;
  transition: all 0.3s ease;
  opacity: 0;
}

/* Hover effect */
.product-img:hover .add-to-cart-btn {
  bottom: 15px;
  opacity: 1;
}

/* Left aligned button */
.product-img.left .add-to-cart-btn {
  left: 15px;
  transform: none;
  width: auto;
}

/* Right aligned button */
.product-img.right .add-to-cart-btn {
  right: 15px;
  left: auto;
  transform: none;
  width: auto;
}

.video {
    border-radius: 8px;
}
.distributers{
            padding:60px;
            background:#fff;
        }

@media (max-width: 576px) {
  .reels-section .carousel-item .row {
    margin: 0;
  }
  .reels-section .carousel-item .col-6 {
    padding: 5px;
  }
  .reels-section video {
    border-radius: 8px;
  }
}

.distributers{
            padding:60px;
            background:#fff;
        }


        /* Button style */
        .add-to-cart-btn a {
            background-color: #f5f6f2;
            border: none;
            border-radius: 30px;
            padding: 10px 15px;
            color: #845848;
            font-weight: 600;
            font-size: 14px;
            display: block;
            text-align: center;
            text-decoration: none;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            transition: background-color 0.3s, transform 0.2s;
        }

        .add-to-cart-btn a:hover {
            background-color: #845848;
            color: #fff;
            transform: scale(1.05);
        }

        /* Slogan Section */
        /* Fade-in Up Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Typing Effect */
        @keyframes typing {
            from {
                width: 0
            }

            to {
                width: 100%
            }
        }

        /* Cursor Blink */
        @keyframes blink {
            50% {
                border-color: transparent;
            }
        }

        .product-img {
            position: relative;
            overflow: hidden;
        }

        .product-img img {
            width: 100%;
            transition: opacity 0.4s ease-in-out;
            display: block;
        }

        .product-img .secondary-img {
            position: absolute;
            top: 0;
            left: 0;
            opacity: 0;
            /* hidden by default */
        }

        .product-img:hover .primary-img {
            opacity: 0;
        }

        .product-img:hover .secondary-img {
            opacity: 1;
        }


        /* Wishlist Heart */
.wishlist {
    position: absolute;
    top: 10px;
    right: 10px;
    z-index: 2;
    font-size: 22px;
}

.heart i {
    color: transparent;
    -webkit-text-stroke: 1.8px black; /* black border */
    transition: all 0.3s ease;
    display: inline-block;
}

.heart:hover i {
    color: rgba(255, 0, 0, 0.6); /* light red fill */
    transform: scale(1.2);
    -webkit-text-stroke: 1.8px red;
}

.heart.active i {
    color: red;
    -webkit-text-stroke: 1.8px red;
    animation: pop 0.3s forwards;
}

@keyframes pop {
    50% { transform: scale(1.5); }
    100% { transform: scale(1); }
}

    </style>



</head>

<body class="home-4-body">
    <?php include 'preloader.php'; ?>
    <!--[if lt IE 8]>
            <p class="browserupgrade">You are using an <strong>outdated</strong> browser. Please <a href="http://browsehappy.com/">upgrade your browser</a> to improve your experience.</p>
        <![endif]-->


    <!-- header-start -->
    <div class="wrapper">
        <?php include 'header.php'; ?>
        <!-- *******Marquee Start ******-->

        <div style="background: #845848;
    color: #fff;
    font-size: 14px;
    padding: 6px 0;
    text-align: center;
    margin-top:39px;">

            <marquee behavior="scroll" direction="left" scrollamount="5">
              OFFER 50% ON ALL PRODUCTS  COPOUN CODE:-Balaji_ABCD
            </marquee>
        </div>
        <!-- Marquee End -->

        <!-- ********Marquee End*********** -->

        <!--<div class="slider-progress"></div>-->
        <!-- heade incr-end -->

        <!-- 🔹 Slogan Section -->
        <?php include 'slogan.php'; ?>


        <!-- slider-start -->

        <div class="slider-container d-none d-md-block">
    <div class="slider">
        <!-- Slider Image -->
        <div id="mainslider" class="nivoSlider slider-image">
            <?php foreach ($slider_banners as $index => $banner): ?>
                <img src="./admin/<?php echo htmlspecialchars($banner['image']); ?>" alt="slider"
                    title="#htmlcaption<?php echo $index + 1; ?>" />
            <?php endforeach; ?>
        </div>

        <?php foreach ($slider_banners as $index => $banner): ?>
            <div id="htmlcaption<?php echo $index + 1; ?>"
                class="nivo-html-caption slider-caption-<?php echo $index + 1; ?>">
                <!-- <div class="slider-progress"></div> -->
            </div>
        <?php endforeach; ?>
    </div>
</div>
<!--=====slider-end=====-->

<!--=====slider-start (Static for mobile)=====-->
<div class="slider-container d-block d-md-none">
    <div class="slider">
        <!-- Slider Image -->
        <div id="mainslider2" class="nivoSlider slider-image">
            <!--<img src="img\mobile-screen-banner\mobile banner home page.jpg" alt="slider" title="#htmlcaption1" />-->
            <img src="img\mobile-screen-banner\home page.jpg" alt="slider" title="#htmlcaption2" />
            <img src="img\mobile-screen-banner\Artboard 2 (2).jpg" alt="slider" title="#htmlcaption3" />
            <img src="img\mobile-screen-banner\Artboard 1 (1).jpg" alt="slider" title="#htmlcaption4" />
        </div>

        <!-- Captions -->
        <div id="htmlcaption1" class="nivo-html-caption slider-caption-1"></div>
        <div id="htmlcaption2" class="nivo-html-caption slider-caption-2"></div>
        <div id="htmlcaption3" class="nivo-html-caption slider-caption-3"></div>
        <div id="htmlcaption4" class="nivo-html-caption slider-caption-4"></div>
    </div>
</div>
<!--=====slider-end=====-->
    </div>

    <!--=====slider-end=====-->



    <!--=====special-look-start=====-->

    <!--=====special-look-end=====-->

    <!--===== Categories Section =====-->
    <!--===== Categories Section =====-->
    <section class="home-categories-section py-5">
    <div class="container">
        <div class="product-title text-center mb-4" id="deals">
            <h2><span>Shop by Category</span></h2>
        </div>

        <div class="row justify-content-center">
            <?php
                $sql = "SELECT * FROM categories ORDER BY display_order ASC";
                $result = mysqli_query($conn, $sql);

                if ($result && mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $name = htmlspecialchars($row['category_name']);
                        $imageFile = isset($row['category_image']) ? $row['category_image'] : '';
                        $imagePath = 'admin/' . htmlspecialchars($imageFile);

                        if (empty($imageFile) || !file_exists($imagePath)) {
                            $imagePath = 'img/placeholder-category.jpg';
                        }

                        echo '
                    <div class="col-lg-3 col-md-4 col-sm-4 col-4 mb-4 text-center">
                        <a href="shop.php?category=' . urlencode($name) . '#product-list" class="category-circle">
                            <div class="circle-img">
                                <img src="' . $imagePath . '" alt="' . $name . '">
                            </div>
                            <p class="category-name mt-2">' . $name . '</p>
                        </a>
                    </div>';
                    }
                } else {
                    echo '<div class="col-12 text-center"><p>No categories found.</p></div>';
                }
                ?>
            </div>
        </div>
    </section>
    <div class="home-4-special-look">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="product-title">
                        <h2>
                            <span>Special Look</span>
                        </h2>
                    </div>
                    <div class="banner-content">
                        <div class="col-1">
                            <div class="banner-box">
                                <a href="#">
                                    <video autoplay muted loop playsinline
                                        style="width:85%; height:50%;  object-fit:cover; border-radius:8px; display:block; margin: auto;">
                                        <source src="img/body/sl.mp4" type="video/mp4">
                                        Your browser does not support the video tag.
                                    </video>
                                </a>
                            </div>


                        </div>
                        <div class="col-2">
                            <div class="banner-box">
                                <a href="#">
                                    <img src="img/body/slsecond.jpg" alt="" style="width:100%;" />
                                </a>
                            </div>
                            <div class="banner-box">
                                <a href="#">
                                    <img src="img/body/slthird.jpg" alt="" style="width:100%;" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
/* Categories Section */
.home-categories-section {
    background-color: #fff;
}

.category-circle {
    display: block;
    text-decoration: none;
    color: #000;
    transition: transform 0.2s ease;
}

.category-circle:hover {
    transform: translateY(-5px);
    text-decoration: none;
}

/* Circle Image */
.circle-img {
    width: 100%;
    max-width: 180px;  /* controls max size */
    aspect-ratio: 1 / 1;  /* keeps it always square */
    margin: 0 auto;
    border-radius: 50%;
    background-color: #f8f8f8;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    transition: box-shadow 0.2s ease;
}

.circle-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.category-circle:hover .circle-img {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

/* Category Name */
.category-name {
    font-size: 16px;
    font-weight: 600;
    margin-top: 10px;
    color: #333;
}

/* Responsive tweaks */
@media (max-width: 768px) {
    .circle-img {
        max-width: 140px;
    }
    .category-name {
        font-size: 14px;
    }
    .distributers{
            padding:40px;
            background:#fff;
        }
}

@media (max-width: 480px) {
    .circle-img {
        max-width: 110px;
    }
    .category-name {
        font-size: 13px;
    }
}

/* View All Button */
.view-all-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 12px 24px;
    background-color: #845848;
    color: #fff;
    text-decoration: none;
    border-radius: 4px;
    font-size: 16px;
    font-weight: 600;
    transition: all 0.2s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.view-all-btn:hover {
    background-color: #e393a7;
    color: #fff;
    text-decoration: none;
}
</style>
    <!--=====daily-deals-start=====-->
    <div class="home-4-daily-deals-area py-5">
        <!-- <div class="container">
                <div class="product-title text-center mb-4" id="deals">
                    <h2><span>Daily Deals</span></h2>
                </div>
                <div class="daily-deal">
                    <div class="owl-carousel-space">
                        <div class="row">
                            <div class="daily-deal">
                                <div class="daily-deal-carousel owl-carousel owl-theme">
                                    <?php
                                    $sql = "SELECT * FROM home_daily_deal ORDER BY id DESC LIMIT 10";
                                    $result = $conn->query($sql);

                                    while ($row = $result->fetch_assoc()):
                                        $id = (int) $row['id'];
                                        $images = json_decode($row['images'], true);
                                        $firstt = !empty($images[0]) ? $images[0] : 'default-image.jpg';
                                        $product_name = htmlspecialchars($row['product_name']);
                                        $price = number_format((float) $row['price'], 2);
                                        $old_price = number_format((float) $row['old_price'], 2);
                                        $deal_end = !empty($row['deal_end']) ? date("Y/m/d H:i:s", strtotime($row['deal_end'])) : '';
                                        ?>
                                        <div class="col-md-12 col-sm-12 col-xs-12">
                                            <div class="single-product">
                                                <div class="daily-products">
                                                    <div class="product-img text-center" style="height: auto;">
                                                        <a href="product-details.php?id=<?= $id ?>">
                                                            <img src="./admin/<?= htmlspecialchars($firstt) ?>"
                                                                alt="<?= $product_name ?>" class="img-fluid" />
                                                        </a>
                                                        <span class="new">new</span>
                                                    </div>
                                                    <div class="daily-content text-center">
                                                        <h5 class="product-name">
                                                            <a class="text-decoration-none" href="product-details.php?id=<?= $id ?>"
                                                                title="<?= $product_name ?>">
                                                                <?= $product_name ?>
                                                            </a>
                                                        </h5>
                                                        <div class="reviews">
                                                            <div class="star-content clearfix">
                                                                <span class="star star-on"></span>
                                                                <span class="star star-on"></span>
                                                                <span class="star star-on"></span>
                                                                <span class="star star-on"></span>
                                                                <span class="star star-on"></span>
                                                            </div>
                                                        </div>
                                                        <div class="price-box">
                                                            <span class="price text-white fw-bold">₹ <?= $price ?>
                                                            </span><br>
                                                            <span
                                                                class="old-price text-white text-muted text-decoration-line-through">₹
                                                                <?= $old_price ?> </span>
                                                        </div>
                                                    </div>
                                                    <?php if ($deal_end): ?>
                                                        <div class="upcoming text-center mt-2"
                                                            style="margin-top: 0px!important;">
                                                            <span class="is-countdown"></span>
                                                            <div data-countdown="<?= $deal_end ?>"></div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div> -->
        <!--=====daily-deals-end=====-->
        <!-- Authorised Distributors & Dealers Section -->
         <div id="distributers">
            <div class="container">
                <style>
                /* Mobile-only improvements for Licensed and Authorised section */
                @media (max-width: 768px) {
                    #distributers .services_h { font-size: 24px !important; margin-bottom: 22px !important; }
                    /* Hide carousel on mobile; show horizontal strip instead */
                    #distributers .brand-carousel { display: none !important; }
                    #distributers .brand-strip-mobile { display:flex !important; gap:16px; overflow-x:auto; -webkit-overflow-scrolling:touch; padding:4px 4px 12px; scroll-snap-type:x mandatory; align-items:center; }
                    #distributers .brand-strip-mobile::-webkit-scrollbar { height: 6px; }
                    #distributers .brand-strip-mobile::-webkit-scrollbar-thumb { background:#ddd; border-radius:4px; }
                    #distributers .brand-strip-mobile .brand-item { flex:0 0 auto; width:120px; height:68px; display:flex; align-items:center; justify-content:center; border:1px solid #eee; border-radius:10px; background:#fff; box-shadow:0 2px 6px rgba(0,0,0,0.04); scroll-snap-align:center; }
                    #distributers .brand-strip-mobile img { max-width: 90%; max-height: 42px; object-fit: contain; }
                }
                /* Desktop keeps carousel; hide grid */
                @media (min-width: 769px) { #distributers .brand-strip-mobile { display: none; } }
                </style>
                <!-- Section Heading -->
                <div class="row">
                    <div class="col-md-12 text-center">
                        <div class="fadeInUp animated">
                            <h1 class="services_h" style="font-size:32px; font-weight:700; margin-bottom:40px;">
                                Licenses And Certifications
                            </h1>
                        </div>
                    </div>
                </div>

                <!-- Distributor Images -->
                <!-- <div class="row text-center">
            <div class="col-md-4 col-md-offset-2 col-sm-6 col-xs-12 mb-3">
                <div class="bounceInLeft animated">
                    <img src="img/brand/logo1.webp" alt="Distributor 1" class="img-responsive img-fluid" id="d_img" style="max-width:100%; border-radius:10px;">
                </div>
            </div>
            <div class="col-md-4 col-sm-6 col-xs-12 mb-3">
                <div class="bounceInRight animated">
                    <img src="img/brand/logo2.png" alt="Distributor 2" class="img-responsive img-fluid" id="d_img" style="max-width:100%; border-radius:10px;">
                </div>
            </div>
        </div> -->
                <div class="row">
                    <div class="col-md-12 text-center">
                        <div class="Tests">
                            <div class="brand-carousel owl-carousel Test">
                                <div class="single-brand ">
                                    <a href="#"><img src="img/balaji/logo1.jpg" alt=""></a>
                                </div>
                                <div class="single-brand">
                                    <a href="#"><img src="img/brand/logo2.png" alt=""></a>
                                </div>
                                <div class="single-brand">
                                    <a href="#"><img src="img/brand/logo3.webp" alt=""></a>
                                </div>
                                <div class="single-brand">
                                    <a href="#"><img src="img/brand/logo4.webp" alt=""></a>
                                </div>
                                <div class="single-brand">
                                    <a href="#"><img src="img/brand/logo5.webp" alt=""></a>
                                </div>
                                

                            </div>
                            <!-- Mobile horizontal strip (one line, scrollable) -->
                            <div class="brand-strip-mobile" aria-hidden="true">
                                <div class="brand-item"><img src="img/balaji/logo1.jpg" alt=""></div>
                                <div class="brand-item"><img src="img/brand/logo2.png" alt=""></div>
                                <div class="brand-item"><img src="img/brand/logo3.webp" alt=""></div>
                                <div class="brand-item"><img src="img/brand/logo4.webp" alt=""></div>
                                <div class="brand-item"><img src="img/brand/logo5.webp" alt=""></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!--=====product-tab-start=====-->
        <div class="home-4-product-tab">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="feature-tab-area product-tabs">
                            <!-- Tab Navigation -->
                            <div class="tab-nav">
                                <button class="tab-btn active fw-bold" data-tab="newarrival">NEW ARRIVAL</button>
                                <button class="tab-btn fw-bold" data-tab="onsale">MONTHLY EXCLUSIVE</button>
                                <button class="tab-btn fw-bold" data-tab="bestseller">BEST SELLER</button>
                            </div>

                            <!-- Tab Content -->
                            <div class="tab-content">
                                <!-- New Arrival Products -->
                                <div class="tab-pane active" id="newarrival">
                                    <div style="position: relative;">
                                        <!-- Left Arrow -->
                                        <!-- <button class="scroll-btn left" onclick="scrollNewArrival(-1)">&#10094;</button> -->

                                        <!-- Scrollable Row -->
                                        <div class="row" id="newarrival-row">
                                            <?php foreach ($newArrivalProducts as $product): ?>
                                                <div class="col-xl-3 col-lg-4 col-md-4 col-sm-6 col-6">
                                                    <div class="single-product">
    <div class="product-img" style="position: relative; overflow: hidden;">
        <a href="product-details.php?id=<?= $product['id'] ?>">
                                                                <?php
                                                                $images = json_decode($product['images'], true);
                                                                if (!empty($images)):
                                                                    // First image
                                                                    $firstImage = htmlspecialchars($images[0]);
                                                                    // Second image (if exists)
                                                                    $secondImage = isset($images[1]) ? htmlspecialchars($images[1]) : $firstImage;
                                                                    ?>
                                                                    <img src="admin/<?= $firstImage ?>" alt="<?= htmlspecialchars($product['product_name']) ?>"
                                                                        class="primary-img">
                                                                    <img src="admin/<?= $secondImage ?>" alt="<?= htmlspecialchars($product['product_name']) ?>"
                                                                        class="secondary-img">
                                                                <?php endif; ?>
                                                            </a>
                                                            <!--<span class="badge-new">New</span>-->
                                                    
                                                            <!-- Wishlist Icon -->
                                                            <div class="wishlist" style="position: absolute; top: 10px; right: 10px; z-index: 2; font-size: 22px;">
                                                                <a class="wishlistBtn heart" href="wishlist.php?action=add&id=<?= $product['id'] ?>"
                                                                    title="Add to wishlist">
                                                                    <i class="fa fa-heart"></i>
                                                                </a>
                                                            </div>
                                                        </div>
                                                    
                                                        <div class="product-content">
                                                            <h5 class="product-name">
                                                                <a class="extra-text-decoration" href="product-details.php?id=<?= $product['id'] ?>">
                                                                    <?= htmlspecialchars($product['product_name']) ?>
                                                                </a>
                                                            </h5>
                                                    
                                                            <?php
                                                            $product_id = $product['id'];
                                                            $query = "SELECT COUNT(*) AS review_count, AVG(rating) AS avg_rating FROM reviews WHERE product_id = $product_id";
                                                            $result = mysqli_query($conn, $query);

                                                            if ($result && mysqli_num_rows($result) > 0) {
                                                                $reviewData = mysqli_fetch_assoc($result);
                                                                $product['review_count'] = $reviewData['review_count'] ?? 0;
                                                                $product['rating'] = round($reviewData['avg_rating'] ?? 0);
                                                            } else {
                                                                $product['review_count'] = 0;
                                                                $product['rating'] = 0;
                                                            }
                                                            ?>
                                                    
                                                            <div class="product-rating">
                                                                <?= str_repeat('★', $product['rating']) ?>
                                                                <?= str_repeat('☆', 5 - $product['rating']) ?>
                                                                <?php if ($product['review_count'] > 0): ?>
                                                                    <span class="review-count"><?= $product['review_count'] ?> Review(s)</span>
                                                                <?php endif; ?>
                                                            </div>
                                                    
                                                            <div class="price-box">
                                                                <?php
                                                                $original_price = (float) $product['price'];
                                                                $final_price = $original_price;
                                                                if (!empty($product['discount']) && $product['discount'] > 0) {
                                                                    $final_price -= (float) $product['discount'];
                                                                }
                                                                $user_account_type = !empty($_SESSION['account_type']) ? strtolower(trim($_SESSION['account_type'])) : null;
                                                                $is_commercial = ($user_account_type === 'commercial');
                                                                if ($is_commercial && !empty($product['corporate_discount']) && $product['corporate_discount'] > 0) {
                                                                    $final_price -= (float) $product['corporate_discount'];
                                                                }
                                                                ?>
                                                                <span class="price">₹<?= number_format($final_price, 2) ?></span>
                                                                <span class="old-price">₹<?= number_format($original_price, 2) ?></span>
                                                                <?php if ($is_commercial && !empty($product['corporate_discount']) && $product['corporate_discount'] > 0): ?>
                                                                    <div class="corporate-price" style="color:green; font-weight:bold;">
                                                                        Special Commercial Price Applied
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>

                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                        <!-- Right Arrow -->
                                        <!-- <button class="scroll-btn right" onclick="scrollNewArrival(1)">&#10095;</button> -->
                                    </div>
                                </div>




                                <!-- On Sale Products -->
                                <div class="tab-pane" id="onsale">
                                    <div class="row">
                                        <?php foreach ($onsaleProducts as $product): ?>
                                            <div class="col-xl-3 col-lg-4 col-md-4 col-6">
                                                <div class="single-product">
    <div class="product-img" style="position: relative; overflow: hidden;">
        <a href="product-details.php?id=<?= $product['id'] ?>">
                                                            <?php
                                                            $images = json_decode($product['images'], true);
                                                            if (!empty($images)):
                                                                // First image
                                                                $firstImage = htmlspecialchars($images[0]);
                                                                // Second image (if exists)
                                                                $secondImage = isset($images[1]) ? htmlspecialchars($images[1]) : $firstImage;
                                                                ?>
                                                                <img src="admin/<?= $firstImage ?>" alt="<?= htmlspecialchars($product['product_name']) ?>"
                                                                    class="primary-img">
                                                                <img src="admin/<?= $secondImage ?>" alt="<?= htmlspecialchars($product['product_name']) ?>"
                                                                    class="secondary-img">
                                                            <?php endif; ?>
                                                        </a>
                                                        <!--<span class="badge-new">New</span>-->
                                                
                                                        <!-- Wishlist Icon -->
                                                        <div class="wishlist" style="position: absolute; top: 10px; right: 10px; z-index: 2; font-size: 22px;">
                                                            <a class="wishlistBtn heart" href="wishlist.php?action=add&id=<?= $product['id'] ?>"
                                                                title="Add to wishlist">
                                                                <i class="fa fa-heart"></i>
                                                            </a>
                                                        </div>
                                                    </div>
                                                
                                                    <div class="product-content">
                                                        <h5 class="product-name">
                                                            <a href="product-details.php?id=<?= $product['id'] ?>">
                                                                <?= htmlspecialchars($product['product_name']) ?>
                                                            </a>
                                                        </h5>
                                                
                                                        <?php
                                                        $product_id = $product['id'];
                                                        $query = "SELECT COUNT(*) AS review_count, AVG(rating) AS avg_rating FROM reviews WHERE product_id = $product_id";
                                                        $result = mysqli_query($conn, $query);

                                                        if ($result && mysqli_num_rows($result) > 0) {
                                                            $reviewData = mysqli_fetch_assoc($result);
                                                            $product['review_count'] = $reviewData['review_count'] ?? 0;
                                                            $product['rating'] = round($reviewData['avg_rating'] ?? 0);
                                                        } else {
                                                            $product['review_count'] = 0;
                                                            $product['rating'] = 0;
                                                        }
                                                        ?>
                                                
                                                        <div class="product-rating">
                                                            <?= str_repeat('★', $product['rating']) ?>
                                                            <?= str_repeat('☆', 5 - $product['rating']) ?>
                                                            <?php if ($product['review_count'] > 0): ?>
                                                                <span class="review-count"><?= $product['review_count'] ?> Review(s)</span>
                                                            <?php endif; ?>
                                                        </div>
                                                
                                                        <div class="price-box">
                                                            <?php
                                                            $original_price = (float) $product['price'];
                                                            $final_price = $original_price;

                                                            // Apply normal discount
                                                            if (!empty($product['discount']) && $product['discount'] > 0) {
                                                                $final_price -= (float) $product['discount'];
                                                            }

                                                            // Read account type from session
                                                            $user_account_type = !empty($_SESSION['account_type']) ? strtolower(trim($_SESSION['account_type'])) : null;
                                                            $is_commercial = ($user_account_type === 'commercial');

                                                            // Apply corporate discount
                                                            if ($is_commercial && !empty($product['corporate_discount']) && $product['corporate_discount'] > 0) {
                                                                $final_price -= (float) $product['corporate_discount'];
                                                            }
                                                            ?>
                                                
                                                            <span class="price">₹<?= number_format($final_price, 2) ?></span>
                                                            <span class="old-price">₹<?= number_format($original_price, 2) ?></span>
                                                
                                                            <?php if ($is_commercial && !empty($product['corporate_discount']) && $product['corporate_discount'] > 0): ?>
                                                                <div class="corporate-price" style="color:green; font-weight:bold;">
                                                                    Special Commercial Price Applied
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>

                                            </div>

                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <!-- Best Seller Products -->
                                <div class="tab-pane" id="bestseller">
                                    <div class="row">
                                        <?php foreach ($bestsellerProducts as $product): ?>
                                            <div class="col-xl-3 col-lg-4 col-md-4 col-6">
                                                <div class="single-product">
                                                    <div class="product-img" style="position: relative; overflow: hidden;">
    <a href="product-details.php?id=<?= $product['id'] ?>">
                                                            <?php
                                                            $images = json_decode($product['images'], true);
                                                            if (!empty($images)):
                                                                // First image
                                                                $firstImage = htmlspecialchars($images[0]);
                                                                // Second image (if exists)
                                                                $secondImage = isset($images[1]) ? htmlspecialchars($images[1]) : $firstImage;
                                                                ?>
                                                                <img src="admin/<?= $firstImage ?>" alt="<?= htmlspecialchars($product['product_name']) ?>" class="primary-img">
                                                                <img src="admin/<?= $secondImage ?>" alt="<?= htmlspecialchars($product['product_name']) ?>"
                                                                    class="secondary-img">
                                                            <?php endif; ?>
                                                        </a>
                                                        <!--<span class="badge-new">New</span>-->
                                                    
                                                        <!-- Wishlist Icon -->
                                                        <div class="wishlist" style="position: absolute; top: 10px; right: 10px; z-index: 2; font-size: 22px;">
                                                            <a class="wishlistBtn heart" href="wishlist.php?action=add&id=<?= $product['id'] ?>" title="Add to wishlist">
                                                                <i class="fa fa-heart"></i>
                                                            </a>
                                                        </div>
                                                    </div>

                                                    <?php
                                                    // Fetch product rating & review count dynamically
                                                    $product_id = $product['id']; // Ensure this is the correct field name
                                                
                                                    $query = "SELECT COUNT(*) AS review_count, AVG(rating) AS avg_rating 
          FROM reviews 
          WHERE product_id = $product_id";
                                                    $result = mysqli_query($conn, $query);

                                                    if ($result && mysqli_num_rows($result) > 0) {
                                                        $reviewData = mysqli_fetch_assoc($result);
                                                        $product['review_count'] = (int) ($reviewData['review_count'] ?? 0);
                                                        $product['rating'] = round($reviewData['avg_rating'] ?? 0);
                                                    } else {
                                                        $product['review_count'] = 0;
                                                        $product['rating'] = 0;
                                                    }
                                                    ?>

                                                    <div class="product-content">
                                                        <h5 class="product-name">
                                                            <a href="product-details.php?id=<?= $product['id'] ?>">
                                                                <?= htmlspecialchars($product['product_name']) ?>
                                                            </a>
                                                        </h5>

                                                        <div class="product-rating">
                                                            <?= str_repeat('★', $product['rating']) ?>
                                                            <?= str_repeat('☆', 5 - $product['rating']) ?>
                                                            <?php if ($product['review_count'] > 0): ?>
                                                                <span class="review-count">
                                                                    <?= $product['review_count'] ?> Review(s)
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>

                                                        <div class="price-box">
                                                            <?php
                                                            $original_price = (float) $product['price'];
                                                            $final_price = $original_price;

                                                            // Apply normal discount
                                                            if (!empty($product['discount']) && $product['discount'] > 0) {
                                                                $final_price -= (float) $product['discount'];
                                                            }

                                                            // Read account type from session
                                                            $user_account_type = !empty($_SESSION['account_type']) ? strtolower(trim($_SESSION['account_type'])) : null;
                                                            $is_commercial = ($user_account_type === 'commercial');

                                                            // Apply corporate discount
                                                            if ($is_commercial && !empty($product['corporate_discount']) && $product['corporate_discount'] > 0) {
                                                                $final_price -= (float) $product['corporate_discount'];
                                                            }
                                                            ?>

                                                            <span
                                                                class="price">₹<?= number_format($final_price, 2) ?></span>
                                                            <span
                                                                class="old-price">₹<?= number_format($original_price, 2) ?></span>

                                                            <?php if ($is_commercial && !empty($product['corporate_discount']) && $product['corporate_discount'] > 0): ?>
                                                                <div class="corporate-price"
                                                                    style="color:green; font-weight:bold;">
                                                                    Special Commercial Price Applied
                                                                </div>
                                                            <?php endif; ?>

                                                            <!-- Temporary debug
    <div style="margin-top:5px; font-size:14px; color:blue;">
        Account Type (Debug): <?= htmlspecialchars($user_account_type ?? 'Not Set') ?>
    </div> -->
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>

                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--=====product-tab-end=====-->
    <!-- service-start -->
    <!--<div class="home-4-service home-2-service service-area">-->
    <!--    <div class="container">-->
    <!--        <div class="row">-->
    <!--            <div class="col-md-4 col-sm-4 col-xs-12 service">-->
    <!--                <div class="service-logo">-->
    <!--                    <img src="img/service/2.1.png" alt="" />-->
    <!--                </div>-->
    <!--                <div class="service-info">-->
    <!--                    <h2>100% money back guarantee</h2>-->
    <!--                    <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit auctor nibh.</p>-->
    <!--                </div>-->
    <!--            </div>-->
    <!--            <div class="col-md-4 col-sm-4 col-xs-12 service">-->
    <!--                <div class="service-logo">-->
    <!--                    <img src="img/service/2.2.png" alt="" />-->
    <!--                </div>-->
    <!--                <div class="service-info">-->
    <!--                    <h2>Free shipping on oder over 500$</h2>-->
    <!--                    <p>Duis luctus libero in quam convallis, idpla cerat tellus convallis.</p>-->
    <!--                </div>-->
    <!--            </div>-->
    <!--            <div class="col-md-4 col-sm-4 col-xs-12 service">-->
    <!--                <div class="service-logo">-->
    <!--                    <img src="img/service/2.3.png" alt="" />-->
    <!--                </div>-->
    <!--                <div class="service-info">-->
    <!--                    <h2>online support 24/7</h2>-->
    <!--                    <p>Etiam ac purus at lorem commodo vestibulum elementum sed felis.</p>-->
    <!--                </div>-->
    <!--            </div>-->
    <!--        </div>-->
    <!--    </div>-->
    <!--</div>-->
    <div class="home-4-service home-2-service service-area" style="padding:0px; ">
        <div class="container-fluid" style="width:100%;">
            <img src="img\banner\owner banner.jpg" alt="trust" style="">
        </div>
    </div>
    <!--=====service-end=====-->
    <?php include 'coupon_applied.php'; ?>

    <!-- brand-company-area-start -->
    <?php include 'brand.php'; ?>
    <!--<div class="home-4-brand-area py-3">-->
    <!--    <div class="container-fluid">-->
    <!--        <div class="row align-items-center">-->

                <!-- Fixed Brand Logo -->
    <!--            <div class="col-md-2 col-4 text-center">-->
    <!--                <div class="single-brand">-->
    <!--                    <a href="#">-->
    <!--                        <img src="img\balaji\balaji logo.png" alt="Fixed Brand"-->
    <!--                            style="max-width:120px;">-->
    <!--                    </a>-->
    <!--                </div>-->
    <!--            </div>-->

                <!-- Moving Carousel for Rest Logos -->
    <!--            <div class="col-lg-10 col-md-10 col-8">-->
    <!--                <div class="brand-carousels owl-carousel">-->

    <!--                    <div class="single-brands">-->
    <!--                        <a href="#"><img src="img/brand/highway logo.png" alt=""></a>-->
    <!--                    </div>-->
    <!--                    <div class="single-brands">-->
    <!--                        <a href="#"><img src="img/brand/sharda logo.png" alt=""></a>-->
    <!--                    </div>-->
    <!--                    <div class="single-brands">-->
    <!--                        <a href="#"><img src="img/brand/wave.png" alt=""></a>-->
    <!--                    </div>-->
    <!--                    <div class="single-brands">-->
    <!--                        <a href="#"><img src="img/brand/amul logo.png" alt=""></a>-->
    <!--                    </div>-->
    <!--                    <div class="single-brands">-->
    <!--                        <a href="#"><img src="img/brand/atleo.png" alt=""></a>-->
    <!--                    </div>-->

    <!--                </div>-->
    <!--            </div>-->

    <!--        </div>-->
    <!--    </div>-->
    <!--</div>-->
    <!-- brand-company-area-end -->


    <!-- feature-product-start -->
    <div class="feature-product-area py-5">
        <div class="container">
            <div class="row">
                <div class="product-title text-left">
                    <h2>
                        <span>SIGNATURE COLLECTION</span>
                    </h2>
                </div>
            </div>
            <div class="row">
                <?php if (!empty($featuredProducts)): ?>
                    <?php foreach ($featuredProducts as $product): ?>
                        <div class="col-xl-3 col-lg-4 col-md-4 col-sm-6 col-6">
                            <div class="single-product">

                                <div class="product-img" style="position: relative; overflow: hidden;">
    <a href="product-details.php?id=<?= $product['id'] ?>">
                                        <?php
                                        $images = json_decode($product['images'], true);
                                        if (!empty($images)):
                                            // First image
                                            $firstImage = htmlspecialchars($images[0]);
                                            // Second image (if exists)
                                            $secondImage = isset($images[1]) ? htmlspecialchars($images[1]) : $firstImage;
                                            ?>
                                            <img src="admin/<?= $firstImage ?>" alt="<?= htmlspecialchars($product['product_name']) ?>" class="primary-img">
                                            <img src="admin/<?= $secondImage ?>" alt="<?= htmlspecialchars($product['product_name']) ?>"
                                                class="secondary-img">
                                        <?php endif; ?>
                                    </a>
                                    <!--<span class="badge-new">New</span>-->
                                
                                    <!-- Wishlist Icon -->
                                    <div class="wishlist" style="position: absolute; top: 10px; right: 10px; z-index: 2; font-size: 22px;">
                                        <a class="wishlistBtn heart" href="wishlist.php?action=add&id=<?= $product['id'] ?>" title="Add to wishlist">
                                            <i class="fa fa-heart"></i>
                                        </a>
                                    </div>
                                </div>

                                <?php
                                // Fetch product rating & review count dynamically
                                $product_id = $product['id']; // Ensure this is the correct field name
                        
                                $query = "SELECT COUNT(*) AS review_count, AVG(rating) AS avg_rating 
          FROM reviews 
          WHERE product_id = $product_id";
                                $result = mysqli_query($conn, $query);

                                if ($result && mysqli_num_rows($result) > 0) {
                                    $reviewData = mysqli_fetch_assoc($result);
                                    $product['review_count'] = (int) ($reviewData['review_count'] ?? 0);
                                    $product['rating'] = round($reviewData['avg_rating'] ?? 0);
                                } else {
                                    $product['review_count'] = 0;
                                    $product['rating'] = 0;
                                }
                                ?>

                                <div class="product-content">
                                    <h5 class="product-name">
                                        <a href="product-details.php?id=<?= $product['id'] ?>">
                                            <?= htmlspecialchars($product['product_name']) ?>
                                        </a>
                                    </h5>

                                    <div class="product-rating">
                                        <?= str_repeat('★', $product['rating']) ?>
                                        <?= str_repeat('☆', 5 - $product['rating']) ?>
                                        <?php if ($product['review_count'] > 0): ?>
                                            <span class="review-count"><?= $product['review_count'] ?> Review(s)</span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="price-box">
                                        <?php
                                        $original_price = (float) $product['price'];
                                        $final_price = $original_price;

                                        // Apply normal discount
                                        if (!empty($product['discount']) && $product['discount'] > 0) {
                                            $final_price -= (float) $product['discount'];
                                        }

                                        // Read account type from session
                                        $user_account_type = !empty($_SESSION['account_type']) ? strtolower(trim($_SESSION['account_type'])) : null;
                                        $is_commercial = ($user_account_type === 'commercial');

                                        // Apply corporate discount
                                        if ($is_commercial && !empty($product['corporate_discount']) && $product['corporate_discount'] > 0) {
                                            $final_price -= (float) $product['corporate_discount'];
                                        }
                                        ?>

                                        <span class="price">₹<?= number_format($final_price, 2) ?></span>
                                        <span class="old-price">₹<?= number_format($original_price, 2) ?></span>

                                        <!-- <?php if ($is_commercial && !empty($product['corporate_discount']) && $product['corporate_discount'] > 0): ?>
        <div class="corporate-price" style="color:green; font-weight:bold;">
            Special Commercial Price Applied
        </div>
    <?php endif; ?> -->

                                        <!-- Temporary debug -->
                                        <!-- <div style="margin-top:5px; font-size:14px; color:blue;">
        Account Type (Debug): <?= htmlspecialchars($user_account_type ?? 'Not Set') ?>
    </div> -->
                                    </div>




                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <p>No featured products found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Reels Section -->
 <!-- Reels Section -->
<!-- Reels Section -->
<section class="reels-section container my-5">
  <div class="product-title text-left mb-3">
    <h2><span>PRODUCT HIGHLIGHTS</span></h2>
  </div>

  <!-- Carousel for Mobile -->
  <!-- Carousel for Mobile -->
<div id="reelsCarousel" class="carousel slide d-sm-none" data-bs-ride="carousel">
  <div class="carousel-inner">

    <!-- Slide 1 (2 videos) -->
    <div class="carousel-item active">
      <div class="row">
        <div class="col-6">
          <div class="product-img position-relative">
            <video class="reel-video w-100" muted loop preload="metadata">
              <source src="img/body/video1.mp4" type="video/mp4">
            </video>
            <div class="add-to-cart-btn">
              <a class="btn btn-danger w-100 AddButton" href="product-details.php?id=1">
                <i class="fa fa-eye"></i> View Product
              </a>
            </div>
          </div>
        </div>
        <div class="col-6">
          <div class="product-img position-relative">
            <video class="reel-video w-100" muted loop preload="metadata">
              <source src="img/body/video2.mp4" type="video/mp4">
            </video>
            <div class="add-to-cart-btn">
              <a class="btn btn-danger w-100 AddButton" href="product-details.php?id=2">
                <i class="fa fa-eye"></i> View Product
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Slide 2 (2 videos) -->
    <div class="carousel-item">
      <div class="row">
        <div class="col-6">
          <div class="product-img position-relative">
            <video class="reel-video w-100" muted loop preload="metadata">
              <source src="img/body/video3.mp4" type="video/mp4">
            </video>
            <div class="add-to-cart-btn">
              <a class="btn btn-danger w-100 AddButton" href="product-details.php?id=3">
                <i class="fa fa-eye"></i> View Product
              </a>
            </div>
          </div>
        </div>
        <div class="col-6">
          <div class="product-img position-relative">
            <video class="reel-video w-100" muted loop preload="metadata">
              <source src="img/body/video4.mp4" type="video/mp4">
            </video>
            <div class="add-to-cart-btn">
              <a class="btn btn-danger w-100 AddButton" href="product-details.php?id=4">
                <i class="fa fa-eye"></i> View Product
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- Carousel Controls -->
  <button class="carousel-control-prev" type="button" data-bs-target="#reelsCarousel" data-bs-slide="prev">
    <span class="carousel-control-prev-icon"></span>
  </button>
  <button class="carousel-control-next" type="button" data-bs-target="#reelsCarousel" data-bs-slide="next">
    <span class="carousel-control-next-icon"></span>
  </button>
</div>

  <!-- Grid for Desktop -->
  <div class="row d-none d-sm-flex">
    <div class="col-md-3 col-sm-6 mb-4">
      <div class="product-img position-relative">
        <video class="reel-video w-100" muted loop preload="metadata">
          <source src="img/body/video1.mp4" type="video/mp4">
        </video>
        <div class="add-to-cart-btn">
          <a class="btn btn-danger w-100 AddButton" href="product-details.php?id=51">
            <i class="fa fa-eye"></i> View Product
          </a>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-4">
      <div class="product-img position-relative">
        <video class="reel-video w-100" muted loop preload="metadata">
          <source src="img/body/video2.mp4" type="video/mp4">
        </video>
        <div class="add-to-cart-btn">
          <a class="btn btn-danger w-100 AddButton" href="product-details.php?id=95">
            <i class="fa fa-eye"></i> View Product
          </a>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-4">
      <div class="product-img position-relative">
        <video class="reel-video w-100" muted loop preload="metadata">
          <source src="img/body/video3.mp4" type="video/mp4">
        </video>
        <div class="add-to-cart-btn">
          <a class="btn btn-danger w-100 AddButton" href="product-details.php?id=24">
            <i class="fa fa-eye"></i> View Product
          </a>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-4">
      <div class="product-img position-relative">
        <video class="reel-video w-100" muted loop preload="metadata">
          <source src="img/body/video4.mp4" type="video/mp4">
        </video>
        <div class="add-to-cart-btn">
          <a class="btn btn-danger w-100 AddButton" href="product-details.php?id=58">
            <i class="fa fa-eye"></i> View Product
          </a>
        </div>
      </div>
    </div>
  </div>
</section>


    <style>
        @media (max-width: 768px) {
            .testimonial-container iframe {
                height: 400px !important;
            }
            @media(max-width: 430.98px){
            }
        }
    </style>

    <!-- testimonial-area-start -->
    <div class="testimonial-area-section py-5">
        <div class="container">
            <div class="testimonial text-center">
                <div class="testimonial-container shadow-sm p-4 rounded" style="background: #fff;">

                    <!-- Header -->
                    <h3 class="section-header mb-2" style="font-weight: 700; color: #333;">
                        <!-- <i class="fas fa-quote-left" style="color: #ff9800; margin-right: 8px;"></i> -->
                        HAPPY CUSTOMERS
                    </h3>
                    <p class="text-muted mb-4" style="max-width: 600px; margin: 0 auto;">
                        Real Google reviews from our valued customers.
                    </p>

                    <!-- Google reviews iframe -->
                    <div class="responsive-iframe"
                        style="max-width: 100%; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
                        <iframe src="https://widgets.sociablekit.com/google-reviews/iframe/25584908" frameborder="0"
                            allowfullscreen loading="lazy" style="width:100%; height:500px; border:0;">
                        </iframe>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <!-- testimonial-area-end -->
    <!-- footer-start -->
    <?php include 'footer.php'; ?>
    <!-- footer-end -->
    </div>
    <!-- modal start -->
    <div class="modal fade" id="myModal" role="dialog">
        <div class="modal-dialog">

            <!-- Modal content-->
            <div class="modal-content">
                <div class="row">
                    <div class="col-md-5 col-sm-5 col-xs-6">
                        <div class="modal-pic" title="Printed Chiffon Dress">
                            <a href="#">
                                <img src="img/modal/printed-chiffon-dress.jpg" alt="" />
                            </a>
                            <span class="new">new</span>
                            <span class="sale">sale</span>
                        </div>
                    </div>
                    <div class="col-md-7 col-sm-7 col-xs-6">
                        <h1>Faded Short Sleeves T-shirt</h1>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                                aria-hidden="true">&times;</span></button>
                        <p class="reference">
                            <label>Reference: </label>
                            <span>demo_1</span>
                        </p>
                        <p class="condition">
                            <label>Condition: </label>
                            <span>New product</span>
                        </p>
                        <div class="content-price">
                            <p class="price-new">
                                <span class="price-box">£ 16.84</span>
                                <span class="price-tax"> tax incl.</span>
                            </p>
                        </div>
                        <div class="short-description">
                            <p>Faded short sleeves t-shirt with high neckline. Soft and stretchy material for a
                                comfortable fit.
                                Accessorize with a straw hat and you're ready for summer!
                            </p>
                        </div>
                        <form action="#">
                            <div class="shop-product-add">
                                <div class="add-cart">
                                    <p class="quantity cart-plus-minus">
                                        <label>Quantity</label>
                                        <input id="quantity_wanted" class="text" type="text" value="1" name="qty"
                                            style="border: 1px solid rgb(189, 194, 201);">

                                    </p>
                                    <div class="shop-add-cart">
                                        <button class="exclusive">
                                            <span>Add to cart</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="clearfix"></div>
                                <div class="size-color">
                                    <fieldset class="size">
                                        <label>Size </label>
                                        <div class="selector">
                                            <select id="group_1" class="form-control" name="group_1">
                                                <option title="S" selected="selected" value="1">S</option>
                                                <option title="M" value="2">M</option>
                                                <option title="L" value="3">L</option>
                                            </select>
                                        </div>
                                    </fieldset>
                                    <fieldset class="color">
                                        <label>Color</label>
                                        <div class="color-selector">
                                            <ul>
                                                <li><a class="color-1" href="#"></a></li>
                                                <li><a class="color-2" href="#"></a></li>
                                            </ul>
                                        </div>
                                    </fieldset>
                                </div>
                            </div>
                        </form>
                        <div class="clearfix"></div>
                        <p class="quantity-available">
                            <span>299</span>
                            <span>Items</span>
                        </p>
                        <!-- <p class="availability-status">
                                <span>In stock</span>
                            </p> -->
                        <p class="social-sharing">
                            <button class="btn btn-default btn-twitter">
                                <i class="icon-twitter"></i>
                                Tweet
                            </button>
                            <button class="btn btn-default btn-facebook">
                                <i class="icon-facebook"></i>
                                Share
                            </button>
                            <button class="btn btn-default btn-google-plus">
                                <i class="icon-google-plus"></i>
                                Google+
                            </button>
                            <button class="btn btn-default btn-pinterest">
                                <i class="icon-pinterest"></i>
                                Pinterest
                            </button>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- modal end -->
    <!-- all js here -->
    <!-- jquery latest version -->
    <script src="js/vendor/jquery-1.12.4.min.js"></script>
    <!-- bootstrap js -->
    <script src="js/bootstrap.min.js"></script>
    <!--jquery scrollUp js -->
    <script src="js/jquery.scrollUp.js"></script>
    <!-- owl.carousel js -->
    <script src="js/owl.carousel.min.js"></script>
    <!-- meanmenu js -->
    <script src="js/jquery.meanmenu.js"></script>
    <!-- jquery-ui js -->
    <script src="js/jquery-ui.min.js"></script>
    <!-- wow js -->
    <script src="js/wow.min.js"></script>
    <!-- nivo slider js -->
    <script src="js/jquery.nivo.slider.pack.js"></script>
    <!-- countdown js -->
    <script src="js/countdown.js"></script>
    <!-- plugins js -->
    <script src="js/plugins.js"></script>
    <!-- main js -->
    <script src="js/main.js"></script>


    <!-- jQuery (required) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Owl Carousel JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tabBtns = document.querySelectorAll('.tab-btn');
            const tabPanes = document.querySelectorAll('.tab-pane');

            // Show first tab by default
            document.querySelector('.tab-pane').classList.add('active');

            tabBtns.forEach(btn => {
                btn.addEventListener('click', function () {
                    // Remove active class from all buttons and panes
                    tabBtns.forEach(b => b.classList.remove('active'));
                    tabPanes.forEach(pane => pane.classList.remove('active'));

                    // Add active class to clicked button
                    this.classList.add('active');

                    // Show corresponding tab content
                    const tabId = this.getAttribute('data-tab');
                    document.getElementById(tabId).classList.add('active');
                });
            });
        });
    </script>
<script>
    const videos = document.querySelectorAll(".video-slide"); // all videos
let currentIndex = 0;

function showVideo(index) {
  // hide all videos
  videos.forEach((vid, i) => {
    vid.style.display = i === index ? "block" : "none";
    if (i === index) {
      vid.currentTime = 0; // restart video
      vid.play().catch(()=>{});
    } else {
      vid.pause();
    }
  });
}

// auto change video every 5 seconds
setInterval(() => {
  currentIndex = (currentIndex + 1) % videos.length;
  showVideo(currentIndex);
}, 5000);

// start with first video
showVideo(currentIndex);

document.addEventListener("DOMContentLoaded", () => {
  const videos = document.querySelectorAll(".reel-video");

  // Pause all initially
  videos.forEach(v => v.pause());

  videos.forEach(video => {
    const parent = video.closest(".product-img");
    const btn = parent.querySelector(".add-to-cart-btn");

    // ----- Desktop hover -----
    video.addEventListener("mouseenter", () => {
      video.currentTime = 0;
      video.play().catch(()=>{});
    //   btn.style.bottom = "15px";
    //   btn.style.opacity = "1";
    });

    video.addEventListener("mouseleave", () => {
      video.pause();
    //   btn.style.bottom = "-60px";
    //   btn.style.opacity = "0";
    });

    // ----- Mobile tap (only show button, no pause/play) -----
    video.addEventListener("click", () => {
      btn.style.bottom = "15px";
      btn.style.opacity = "1";
    });
  });

  // ----- Carousel autoplay active video -----
  const carousel = document.getElementById("reelsCarousel");
  if (carousel) {
    carousel.addEventListener("slid.bs.carousel", () => {
      videos.forEach(v => v.pause());
      const activeVideo = carousel.querySelector(".carousel-item.active video");
      if (activeVideo) {
        activeVideo.currentTime = 0;
        activeVideo.play().catch(()=>{});
      }
    });

    // Start first video
    const firstVideo = carousel.querySelector(".carousel-item.active video");
    if (firstVideo) {
      firstVideo.play().catch(()=>{});
    }
  }
});
</script>



    <script>
        $('.brand-carousels').owlCarousel({
            loop: true,             // infinite loop
            margin: 20,             // spacing between logos
            autoplay: true,         // enable auto scroll
            autoplayTimeout: 2000,  // delay before next slide
            autoplaySpeed: 1000,    // smooth speed
            autoplayHoverPause: true,
            slideTransition: 'linear', // continuous effect
            smartSpeed: 3000,       // smooth transition
            responsive: {
                0: { items: 2 },
                576: { items: 3 },
                768: { items: 4 },
                992: { items: 5 }
            }
        });
    </script>
    <script>
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".wishlistBtn").forEach(function (btn) {
    btn.addEventListener("click", function () {
      this.classList.toggle("active");
      // still goes to wishlist.php
    });
  });
});
</script>
<?php include 'preloader.php'; ?>





</body>

<div class="modal fade" id="underConstructionModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content popup-box text-center">
      <div class="modal-body">

        <img src="img/BalajiBannerOFF.webp" class="img-fluid mb-3" />

        <!-- Copy Button -->
        <button class="btn btn-primary" onclick="copyPromoCode()">
          Copy Promo Code
        </button>

        <p
          id="copyMsg"
          style="margin-top:10px;color:green;display:none;"
        >
          Promo code copied!
        </p>

      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const modalElement = document.getElementById("underConstructionModal");
  const modal = new bootstrap.Modal(modalElement);
  modal.show();
});

// Promo code (NOT visible on UI)
const PROMO_CODE = "BALAJI50";

function copyPromoCode() {
  navigator.clipboard.writeText(PROMO_CODE).then(() => {
    const msg = document.getElementById("copyMsg");
    msg.style.display = "block";

    setTimeout(() => {
      msg.style.display = "none";
    }, 2000);
  });
}
</script>

<!-- Bootstrap CSS & JS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>



<?php include 'preloader.php'; ?>

<style>
/* Centered popup box look */
.popup-box {
  border-radius: 20px;
  overflow: hidden;
  background: #fff;
  box-shadow: 0 0 30px rgba(0, 0, 0, 0.3);
  animation: fadeIn 0.4s ease;
  margin: auto;
  padding: 20px;
}

.popup-box img {
  max-width: 100%;
  height: auto;
}

.popup-box .btn {
  border-radius: 25px;
  padding: 10px 25px;
  transition: background 0.3s;
}

.popup-box .btn:hover {
  background: #0056b3;
}

/* Fade animation */
@keyframes fadeIn {
  from { opacity: 0; transform: scale(0.9); }
  to { opacity: 1; transform: scale(1); }
}
</style>


</html>