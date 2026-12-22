<?php defined('ABSPATH')||exit; $b=auracle_identity();$root=trailingslashit(get_template_directory_uri()); ?>
<!DOCTYPE html><html id="top" <?php language_attributes(); ?>><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="preload" as="image" fetchpriority="high" href="<?=esc_url($b['cover']?:$root.'hero.webp')?>">
<link rel="preload" as="font" href="<?=esc_url($root)?>fonts/original-teko/teko-latin-700-normal.woff2" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?=esc_url($root)?>club.css?v=3.2">
<?php wp_head(); ?><style>:root{--banner:url("<?=esc_url($b['cover']?:$root.'hero.webp')?>")}</style></head><body data-bj-theme="fitnessclub" data-bj-kind="fitness" <?php body_class(is_front_page()?"bj-home":"bj-page"); ?>><?php wp_body_open(); ?>
<!-- icons:start -->
<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">

<symbol id="i-arrow-right" viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></symbol>
<symbol id="i-arrow-up" viewBox="0 0 24 24"><path d="m5 12 7-7 7 7"/><path d="M12 19V5"/></symbol>
<symbol id="i-arrow-up-right" viewBox="0 0 24 24"><path d="M7 7h10v10"/><path d="M7 17 17 7"/></symbol>







<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
<symbol id="i-dumbbell" viewBox="0 0 24 24"><path d="M17.596 12.768a2 2 0 1 0 2.829-2.829l-1.768-1.767a2 2 0 0 0 2.828-2.829l-2.828-2.828a2 2 0 0 0-2.829 2.828l-1.767-1.768a2 2 0 1 0-2.829 2.829z"/><path d="m2.5 21.5 1.4-1.4"/><path d="m20.1 3.9 1.4-1.4"/><path d="M5.343 21.485a2 2 0 1 0 2.829-2.828l1.767 1.768a2 2 0 1 0 2.829-2.829l-6.364-6.364a2 2 0 1 0-2.829 2.829l1.768 1.767a2 2 0 0 0-2.828 2.829z"/><path d="m9.6 14.4 4.8-4.8"/></symbol>



<symbol id="i-heart-pulse" viewBox="0 0 24 24"><path d="M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5"/><path d="M3.22 13H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"/></symbol>








<symbol id="i-search" viewBox="0 0 24 24"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></symbol>





</svg>
<!-- icons:end -->
<a class="skip-link" href="#main">Skip to main content</a>
    <header class="review-nav" data-site-name="<?=esc_attr($b['name'])?>" data-action-href="<?=esc_url(auracle_link('contact'))?>" data-action-label="Join the gym"><div class="review-nav__row"><a class="review-nav__brand" href="<?=esc_url(auracle_link('home'))?>" aria-label="<?=esc_attr($b['name'])?> home"><?php if($b['logo']): ?><img class="custom" src="<?=esc_url($b['logo'])?>" alt=""><?php else: ?><span class="mark"><svg class="lucide" aria-hidden="true"><use href="#i-dumbbell"></use></svg></span><?php endif; if(!$b['logo_only']): ?><span class="gymname"><?=esc_attr($b['name'])?></span><?php endif; ?></a><div class="review-nav__actions"><a class="review-nav__control" href="<?=esc_url(auracle_link('home'))?>?s=" aria-label="Search <?=esc_attr($b['name'])?>"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg></a><button class="review-nav__control review-nav__toggle" type="button" data-mobile-nav-toggle aria-label="Open menu"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button></div></div></header>
<header class="bj-header" data-review-legacy>
        <!--? Header Start -->
        <div class="header-area header-transparent">
            <div class="main-header header-sticky">
                <div class="container-fluid">
                    <div class="row align-items-center">
                        <!-- Logo -->
                        <div class="col-xl-2 col-lg-2 col-md-1">
                            <div class="logo">
                                <a href="<?=esc_url(auracle_link('home'))?>" aria-label="<?=esc_attr($b['name'])?> home"><?php if($b['logo']): ?><img class="custom" src="<?=esc_url($b['logo'])?>" alt=""><?php else: ?><span class="mark"><svg class="lucide" aria-hidden="true"><use href="#i-dumbbell"></use></svg></span><?php endif; if(!$b['logo_only']): ?><span class="gymname"><?=esc_attr($b['name'])?></span><?php endif; ?></a>
                            </div>
                        </div>
                        <div class="col-xl-10 col-lg-10 col-md-10">
                            <div class="menu-main d-flex align-items-center justify-content-end">
                                <!-- Main-menu -->
                                <div class="main-menu f-right d-none d-lg-block">
                                    <nav>
                                        <ul id="navigation" data-mobile-nav-source="" class="bj-nav-source">
                                            <li><a aria-current="page" href="<?=esc_url(auracle_link('home'))?>">Home</a></li>
                                            <li><a href="<?=esc_url(auracle_link('about'))?>">About</a></li>
                                            <li><a href="<?=esc_url(auracle_link('services'))?>">Services</a></li>
                                            <li><a href="<?=esc_url(auracle_link('home'))?>#schedule">schedule</a></li>
                                            <li><a href="<?=esc_url(auracle_link('home'))?>#gallery">gallery</a></li>
                                            <li><a href="<?=esc_url(auracle_link('membership-packages'))?>">Plans</a></li>
                                            <li><a href="<?=esc_url(auracle_link('contact'))?>">Contact</a></li>
                                        <li><a href="<?=esc_url(auracle_link('member-login'))?>">Member login</a></li><li class="bj-search-item"><a class="bj-search-link" href="<?=esc_url(auracle_link('home'))?>?s=" aria-label="Search <?=esc_attr($b['name'])?>"><svg class="lucide" aria-hidden="true"><use href="#i-search"></use></svg></a></li></ul>
                                    </nav>
                                </div>
                                <div class="header-right-btn f-right d-none d-lg-block ml-30">
                                    <a href="<?=esc_url(auracle_link('register'))?>" class="btn header-btn">JOIN THE GYM</a>
                                </div>
                            </div>
                        </div>
                        <!-- Mobile Menu -->
                        <div class="col-12">
                            <div class="mobile_menu d-block d-lg-none"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Header End -->
    </header>
    <main id="main"><?php if(!is_front_page()): ?><section class="inner"><div class="container"><h1><?php if(is_search()) echo 'Search'; elseif(is_404()) echo 'Page unavailable'; else the_title(); ?></h1></div></section><div class="container copy"><?php if(is_search())get_search_form(); if(have_posts()):while(have_posts()):the_post(); if(is_singular()):the_content();else: ?><h2><a href="<?php the_permalink()?>"><?php the_title()?></a></h2><?php the_excerpt(); endif;endwhile;the_posts_pagination();else: ?><p>No results found. <a href="<?=esc_url(auracle_link('home'))?>">Return home</a></p><?php endif; ?><a class="btn" href="<?=esc_url(auracle_link('register'))?>">Join the gym</a></div><?php else: ?>
        <!--? slider Area Start-->
        <div class="slider-area position-relative">
            <div class="slider-active">
                <!-- Single Slider -->
                <div class="single-slider slider-height d-flex align-items-center bj-original-hero">
                    <div class="container">
                        <div class="row">
                            <div class="col-xl-7 col-lg-9 col-md-8 col-sm-9">
                                <div class="hero__caption">
                                    <span data-animation="fadeInLeft" data-delay="0.1s"><?=esc_attr($b['name'])?></span>
                                    <h1 data-animation="fadeInLeft" data-delay="0.4s" class="bj-paint-now"><?=esc_html($b['tagline'])?></h1>
                                    <a href="<?=esc_url(auracle_link('register'))?>" class="btn hero-btn" data-animation="fadeInLeft" data-delay="0.8s">JOIN THE GYM</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Single Slider -->
                <div class="single-slider slider-height d-flex align-items-center bj-original-hero">
                    <div class="container">
                        <div class="row">
                            <div class="col-xl-7 col-lg-9 col-md-8 col-sm-9">
                                <div class="hero__caption">
                                    <span data-animation="fadeInLeft" data-delay="0.1s"><?=esc_attr($b['name'])?></span>
                                    <h2 data-animation="fadeInLeft" data-delay="0.4s">Train on your own schedule.</h2>
                                    <a href="<?=esc_url(auracle_link('register'))?>" class="btn hero-btn" data-animation="fadeInLeft" data-delay="0.8s">JOIN THE GYM</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Video icon -->
            <div class="video-icon">
                <a class="btn-icon" href="<?=esc_url(auracle_link('membership-packages'))?>" aria-label="View membership plans"><i class="ico"><svg class="lucide lucide-fill" aria-hidden="true"><use href="#i-arrow-right"></use></svg></i></a>
            </div>
        </div>
        <!-- slider Area End-->
        <!--? About Area Start -->
        <section class="about-area section-padding30">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-6 col-md-12">
                        <!-- about-img -->
                        <div class="about-img ">
                            <picture>

                              <img src="<?=esc_url($root)?>gym8.webp" alt="" width="498" height="684" loading="lazy" decoding="async">
                            </picture>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-12">
                        <div class="about-caption">
                            <!-- Section Tittle -->
                            <div class="section-tittle section-tittle3 mb-35">
                                <span>ABOUT oUR GYM</span>
                                <h2>A stronger routine starts here.</h2>
                            </div>
                            <p class="pera-top">Choose a single, couples or family membership, or pay for one gym visit.</p>
                            <p class="mb-65 pera-bottom">At reception, show your QR pass or give your member number.</p>
                            <a href="<?=esc_url(auracle_link('membership-packages'))?>" class="btn">VIEW MEMBERSHIP RATES</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- About-2 Area End -->
        <!--? Services Area Start -->
        <section class="services-area pt-100 pb-150 section-bg" data-background="<?=esc_url($root)?>assets/img/gallery/section_bg01.avif" style="background-image: url('<?=esc_url($root)?>assets/img/gallery/section_bg01.avif'); ">
            <!--? Want To work -->
            <section class="wantToWork-area w-padding">
                <div class="container">
                    <div class="row align-items-end justify-content-between">
                        <div class="col-lg-6 col-md-10 col-sm-10">
                            <div class="section-tittle section-tittle2">
                                <span>oUR sERVICES FOR YOU</span>
                                <h2>Make room for your next step.</h2>
                            </div>
                        </div>
                        <div class="col-xl-2 col-lg-2 col-md-3">
                            <a href="<?=esc_url(auracle_link('services'))?>" class="btn wantToWork-btn f-right">More Services</a>
                        </div>
                    </div>
                </div>
            </section>
            <!-- Want To work End -->
            <div class="container">
                <div class="row">
                    <div class="col-lg-4 col-md-4 col-sm-6">
                        <div class="single-cat text-center mb-50">
                            <div class="cat-icon">
                                <i class="ico ico-lh-inherit ico-inline"><svg class="lucide" aria-hidden="true"><use href="#i-dumbbell"></use></svg></i>
                            </div>
                            <div class="cat-cap">
                                <h5><a href="<?=esc_url(auracle_link('services'))?>">Day passes</a></h5>
                                <p>Pay for one adult gym visit at reception.</p>
                            </div>
                            <div class="img-cap">
                                <a href="<?=esc_url(auracle_link('services'))?>" class="">Discover More About Us <i class="ico ico-ti-box ico-inline"><svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-4 col-sm-6">
                        <div class="single-cat text-center mb-50">
                            <div class="cat-icon">
                                <i class="ico ico-lh-inherit ico-inline"><svg class="lucide" aria-hidden="true"><use href="#i-heart-pulse"></use></svg></i>
                            </div>
                            <div class="cat-cap">
                                <h5><a href="<?=esc_url(auracle_link('services'))?>">Membership plans</a></h5>
                                <p>See your start date, expiry date and renewal options in your member portal.</p>
                            </div>
                            <div class="img-cap">
                                <a href="<?=esc_url(auracle_link('services'))?>" class="">Discover More About Us <i class="ico ico-ti-box ico-inline"><svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-4 col-sm-6">
                        <div class="single-cat text-center mb-50">
                            <div class="cat-icon">
                                <i class="ico ico-lh-inherit ico-inline"><svg class="lucide" aria-hidden="true"><use href="#i-clock"></use></svg></i>
                            </div>
                            <div class="cat-cap">
                                <h5><a href="<?=esc_url(auracle_link('services'))?>">Member portal</a></h5>
                                <p>Choose a single, couples or family membership, or pay for one gym visit.</p>
                            </div>
                            <div class="img-cap">
                                <a href="<?=esc_url(auracle_link('services'))?>" class="">Discover More About Us <i class="ico ico-ti-box ico-inline"><svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- Services Area End -->
        <!--? About-2 Area Start -->
        <section class="about-area2 testimonial-area section-padding30 fix">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-5 col-md-11 col-sm-11">
                        <!-- about-img -->
                        <div class="about-img2">
                            <picture>

                              <img src="<?=esc_url($root)?>gym6.webp" alt="" width="426" height="552" loading="lazy">
                            </picture>
                            <!-- Shape -->
                            <div class="shape-qutaion d-none d-sm-block">
                                <picture>

                                  <img src="<?=esc_url($root)?>assets/img/gallery/qutaion.png" alt="" width="139" height="99" loading="lazy">
                                </picture>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-9 col-sm-9">
                        <div class="about-caption">
                            <!-- Section Tittle -->
                            <div class="section-tittle mb-55">
                                <span>Member guide</span>
                                <h2>Your membership on your phone.</h2>
                            </div>
                            <!-- Testimonial Start -->
                            <div class="h1-testimonial-active">
                                <!-- Single Testimonial -->
                                <div class="single-testimonial">
                                    <div class="testimonial-caption">
                                        <p>Open My membership and select Show QR code. Present your single-use code at reception.</p>
                                        <div class="rattiong-caption">
                                            <span>Member portal<span><?=esc_attr($b['name'])?></span> </span>
                                        </div>
                                    </div>
                                </div>
                                <!-- Single Testimonial -->
                                <div class="single-testimonial">
                                    <div class="testimonial-caption">
                                        <p>Check your remaining visits or expiry date and choose your next plan before your current one ends.</p>
                                        <div class="rattiong-caption">
                                            <span>Member portal<span><?=esc_attr($b['name'])?></span> </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Testimonial End -->
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- About-2 Area End -->
        <!--? Gallery Area Start -->
        <div class="gallery-area" id="gallery">
            <div class="container-fluid p-0 fix">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="box snake mb-30">
                            <div class="gallery-img big-img" style="background-image: url('<?=esc_url($root)?>gym0.webp'); "></div>
                            <div class="overlay">
                                <div class="overlay-content">
                                    <a href="<?=esc_url(auracle_link('home'))?>#gallery" aria-label="Explore the guide"><i class="ico ico-ti-box ico-inline"><svg class="lucide" aria-hidden="true"><use href="#i-arrow-up-right"></use></svg></i></a>
                                    <h3>Inside the studio</h3>
                                    <p>Fitness, Body</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                    <div class="row">
                        <div class="col-lg-6 col-md-6 col-sm-6">
                                <div class="box snake mb-30">
                                    <div class="gallery-img small-img" style="background-image: url('<?=esc_url($root)?>gym1.webp'); "></div>
                                    <div class="overlay">
                                        <div class="overlay-content">
                                            <a href="<?=esc_url(auracle_link('home'))?>#gallery" aria-label="Explore the guide"><i class="ico ico-ti-box ico-inline"><svg class="lucide" aria-hidden="true"><use href="#i-arrow-up-right"></use></svg></i></a>
                                            <h3>Inside the studio</h3>
                                            <p>Fitness, Body</p>
                                        </div>
                                    </div>
                                </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-6">
                                <div class="box snake mb-30">
                                    <div class="gallery-img small-img" style="background-image: url('<?=esc_url($root)?>gym2.webp'); "></div>
                                    <div class="overlay">
                                        <div class="overlay-content">
                                            <a href="<?=esc_url(auracle_link('home'))?>#gallery" aria-label="Explore the guide"><i class="ico ico-ti-box ico-inline"><svg class="lucide" aria-hidden="true"><use href="#i-arrow-up-right"></use></svg></i></a>
                                            <h3>Inside the studio</h3>
                                            <p>Fitness, Body</p>
                                        </div>
                                    </div>
                                </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-6">
                                <div class="box snake mb-30">
                                    <div class="gallery-img small-img" style="background-image: url('<?=esc_url($root)?>gym6.webp'); "></div>
                                    <div class="overlay">
                                        <div class="overlay-content">
                                            <a href="<?=esc_url(auracle_link('home'))?>#gallery" aria-label="Explore the guide"><i class="ico ico-ti-box ico-inline"><svg class="lucide" aria-hidden="true"><use href="#i-arrow-up-right"></use></svg></i></a>
                                            <h3>Inside the studio</h3>
                                            <p>Fitness, Body</p>
                                        </div>
                                    </div>
                                </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-6">
                                <div class="box snake mb-30">
                                    <div class="gallery-img small-img" style="background-image: url('<?=esc_url($root)?>gym7.webp'); "></div>
                                    <div class="overlay">
                                        <div class="overlay-content">
                                            <a href="<?=esc_url(auracle_link('home'))?>#gallery" aria-label="Explore the guide"><i class="ico ico-ti-box ico-inline"><svg class="lucide" aria-hidden="true"><use href="#i-arrow-up-right"></use></svg></i></a>
                                            <h3>Inside the studio</h3>
                                            <p>Fitness, Body</p>
                                        </div>
                                    </div>
                                </div>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Gallery Area End -->
        <!--? Want To work -->
        <section class="wantToWork-area w-padding">
            <div class="container">
                <div class="row align-items-end justify-content-between">
                    <div class="col-lg-6 col-md-9 col-sm-9">
                        <div class="section-tittle">
                            <span>Training styles</span>
                            <h2>Find your training style.</h2>
                        </div>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-3">
                        <a href="<?=esc_url(auracle_link('services'))?>" class="btn wantToWork-btn f-right">More Services</a>
                    </div>
                </div>
            </div>
        </section>
        <!-- Want To work End -->
        <!--? Team Ara Start -->
        <div class="team-area pb-150">
            <div class="container">
                <div class="row">
                    <div class="col-lg-4 col-md-6 col-sm-6">
                        <div class="single-team mb-30">
                            <div class="team-img">
                                <picture>

                                  <img src="<?=esc_url($root)?>gym3.webp" alt="" width="361" height="522" loading="lazy">
                                </picture>
                                <div class="team-caption">
                                    <span><?=esc_attr($b['name'])?></span>
                                    <h3>Conditioning</h3>
                                    <!-- Blog Social -->

                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 col-sm-6">
                        <div class="single-team mb-30">
                            <div class="team-img">
                                <picture>

                                  <img src="<?=esc_url($root)?>gym4.webp" alt="" width="361" height="523" loading="lazy">
                                </picture>
                                <div class="team-caption">
                                    <span><?=esc_attr($b['name'])?></span>
                                    <h3>Strength</h3>
                                    <!-- Blog Social -->

                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 col-sm-6">
                        <div class="single-team mb-30">
                            <div class="team-img">
                                <picture>

                                  <img src="<?=esc_url($root)?>gym5.webp" alt="" width="361" height="523" loading="lazy">
                                </picture>
                                <div class="team-caption">
                                    <span><?=esc_attr($b['name'])?></span>
                                    <h3>Cardio</h3>
                                    <!-- Blog Social -->

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Team Ara End -->
        <!--? Want To work -->
        <section class="wantToWork-area w-padding section-bg" data-background="<?=esc_url($root)?>assets/img/gallery/section_bg02.avif" style="background-image: url('<?=esc_url($root)?>assets/img/gallery/section_bg02.avif'); ">
            <div class="container">
                <div class="row align-items-center justify-content-between">
                    <div class="col-xl-6 col-lg-7 col-md-8 col-sm-10">
                        <div class="wantToWork-caption">
                            <h2>Make room for your next step.</h2>
                        </div>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-3">
                        <a href="<?=esc_url(auracle_link('services'))?>" class="btn wantToWork-btn f-right">More Services</a>
                    </div>
                </div>
            </div>
        </section>
        <!-- Want To work End -->
        <!--? Date Tabs Start -->
        <section class="bj-section bj-schedule" id="schedule"><div class="container"><p class="bj-kicker">Find a rhythm that works</p><h2>Your week, with a little structure.</h2><p>Example weekly timetable. Ask the studio to confirm class availability and suitability.</p><div class="bj-tabs" aria-label="Choose a day"><button type="button" data-bj-day="0" aria-pressed="true">Monday</button><button type="button" data-bj-day="1" aria-pressed="false">Wednesday</button><button type="button" data-bj-day="2" aria-pressed="false">Friday</button></div><article class="bj-session" data-session-day="0"><time>07:00</time><div><h3>Strength foundations</h3><p>A coached starting point for purposeful, controlled movement.</p><a class="bj-text-link" href="<?=esc_url(auracle_link('contact'))?>">Ask about this class <svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a></div></article><article class="bj-session" data-session-day="0"><time>12:30</time><div><h3>Move &amp; reset</h3><p>A midday mobility session with options for different experience levels.</p><a class="bj-text-link" href="<?=esc_url(auracle_link('contact'))?>">Ask about this class <svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a></div></article><article class="bj-session" data-session-day="0"><time>18:00</time><div><h3>Conditioning together</h3><p>A group session with room to ask questions and work at a suitable pace.</p><a class="bj-text-link" href="<?=esc_url(auracle_link('contact'))?>">Ask about this class <svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a></div></article><article class="bj-session" data-session-day="1" hidden=""><time>07:00</time><div><h3>Strength foundations</h3><p>A coached starting point for purposeful, controlled movement.</p><a class="bj-text-link" href="<?=esc_url(auracle_link('contact'))?>">Ask about this class <svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a></div></article><article class="bj-session" data-session-day="1" hidden=""><time>12:30</time><div><h3>Move &amp; reset</h3><p>A midday mobility session with options for different experience levels.</p><a class="bj-text-link" href="<?=esc_url(auracle_link('contact'))?>">Ask about this class <svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a></div></article><article class="bj-session" data-session-day="1" hidden=""><time>18:00</time><div><h3>Conditioning together</h3><p>A group session with room to ask questions and work at a suitable pace.</p><a class="bj-text-link" href="<?=esc_url(auracle_link('contact'))?>">Ask about this class <svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a></div></article><article class="bj-session" data-session-day="2" hidden=""><time>07:00</time><div><h3>Strength foundations</h3><p>A coached starting point for purposeful, controlled movement.</p><a class="bj-text-link" href="<?=esc_url(auracle_link('contact'))?>">Ask about this class <svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a></div></article><article class="bj-session" data-session-day="2" hidden=""><time>12:30</time><div><h3>Move &amp; reset</h3><p>A midday mobility session with options for different experience levels.</p><a class="bj-text-link" href="<?=esc_url(auracle_link('contact'))?>">Ask about this class <svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a></div></article><article class="bj-session" data-session-day="2" hidden=""><time>18:00</time><div><h3>Conditioning together</h3><p>A group session with room to ask questions and work at a suitable pace.</p><a class="bj-text-link" href="<?=esc_url(auracle_link('contact'))?>">Ask about this class <svg class="lucide" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a></div></article></div></section>
        <!-- Date Tabs End -->
        <!--? Contact form Start -->
        <section class="contact-form-main"><div class="container"><div class="bj-fitness-enquiry"><figure><picture><img src="<?=esc_url($root)?>gym8.webp" alt="" width="878" height="826" loading="lazy"></picture></figure><div class="bj-fitness-panel"><p class="bj-kicker">A useful next step</p><h2>Make your next step a conversation.</h2><p>Adults only. Use fictional details in this preview. Do not send health, payment or identity details. <a href="<?=esc_url(auracle_portal().'/privacy')?>">Read the privacy notice</a>.</p><?php if(is_email($b['support_email'] ?? '')): ?><form id="enquiry"><div class="bj-fields"><div><label for="yourname">Name</label><input required id="yourname" autocomplete="name"></div><div><label for="topic">Subject</label><input required id="topic" value="Gym membership"></div></div><label for="note">How can we help?</label><textarea id="note" required rows="4"></textarea><p>Open your email app to review and send your enquiry.</p><button class="btn" type="submit">Continue to email</button></form><script>document.getElementById('enquiry').onsubmit=function(e){e.preventDefault();location.href='mailto:'+<?=wp_json_encode(sanitize_email($b['support_email']))?>+'?subject='+encodeURIComponent(document.getElementById('topic').value)+'&body='+encodeURIComponent(document.getElementById('note').value+String.fromCharCode(10,10)+document.getElementById('yourname').value)}</script><?php else: ?><a class="btn" href="<?=esc_url(auracle_link('contact'))?>">Contact the gym</a><?php endif; ?></div></div></div></section>
        <!-- Contact form End -->
        <!--? Blog Area Start -->
        <section class="home-blog-area section-padding30">
            <div class="container">
                <!-- Section Tittle -->
                <div class="row justify-content-center">
                    <div class="col-lg-7 col-md-9 col-sm-10">
                        <div class="section-tittle text-center mb-100">
                            <span>Member resources</span>
                            <h2>Before your first visit.</h2>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-6 col-lg-6 col-md-6">
                        <div class="home-blog-single mb-30">
                            <div class="blog-img-cap">
                                <div class="blog-img">
                                    <picture>

                                      <img src="<?=esc_url($root)?>gym1.webp" alt="" width="555" height="366" loading="lazy">
                                    </picture>
                                    <!-- Blog date -->
                                    <div class="blog-date text-center"><span>Guide</span></div>
                                </div>
                                <div class="blog-cap">
                                    <span><?=esc_attr($b['name'])?></span>
                                    <h3>Choosing a membership</h3>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6 col-lg-6 col-md-6">
                        <div class="home-blog-single mb-30">
                            <div class="blog-img-cap">
                                <div class="blog-img">
                                    <picture>

                                      <img src="<?=esc_url($root)?>gym7.webp" alt="" width="555" height="366" loading="lazy">
                                    </picture>
                                    <!-- Blog date -->
                                    <div class="blog-date text-center"><span>Guide</span></div>
                                </div>
                                <div class="blog-cap">
                                    <span><?=esc_attr($b['name'])?></span>
                                    <h3>First visit FAQs</h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- Blog Area End -->
    <?php endif; ?></main>
    <footer class="bj-footer"><div class="container"><div class="bj-footer-grid"><div class="bj-footer-brand"><a href="<?=esc_url(auracle_link('home'))?>"><?=esc_attr($b['name'])?><span>.</span></a><p><?=esc_html(implode(' · ',array_filter([$b['address'],$b['phone'],$b['support_email'],$b['footer']])))?></p></div><div><h2>Explore</h2><ul><li><a href="<?=esc_url(auracle_link('about'))?>">About us</a></li><li><a href="<?=esc_url(auracle_link('services'))?>">Services</a></li><li><a href="<?=esc_url(auracle_link('home'))?>#schedule">Schedule</a></li></ul></div><div><h2>Membership</h2><ul><li><a href="<?=esc_url(auracle_link('membership-packages'))?>">Plans</a></li><li><a href="<?=esc_url(auracle_link('register'))?>">Join the gym</a></li><li><a href="<?=esc_url(auracle_link('member-login'))?>">Member login</a></li></ul></div><div><h2>Get help</h2><ul><li><a href="<?=esc_url(auracle_link('contact'))?>">Contact us</a></li><li><a href="<?=esc_url(auracle_link('faqs'))?>">FAQs</a></li></ul></div></div><div class="bj-footer-bottom"><p><a href="<?=esc_url(auracle_portal().'/privacy')?>">Privacy &amp; complaints</a></p><p>© <span data-year="">2026</span> <?=esc_attr($b['name'])?>. Template by <a href="https://colorlib.com" target="_blank" rel="noopener noreferrer">Colorlib</a>.</p><p>FitnessClub adapted for <?=esc_attr($b['name'])?> · <a href="https://colorlib.com/wp/licence/">Template licence</a></p></div></div></footer>
    <!-- Scroll Up -->
    <div id="back-top">
        <a title="Go to Top" href="#top" aria-label="Back to top"> <i class="ico"><svg class="lucide" aria-hidden="true"><use href="#i-arrow-up"></use></svg></i></a>
    </div>

    <!-- JS here -->

    <!-- Jquery, Popper, Bootstrap -->


    <!-- Jquery Mobile Menu -->

    <!-- Jquery Slick , Owl-Carousel Plugins -->
    <!-- One Page, Animated-HeadLin -->


    <!-- Date Picker -->
    <!-- Nice-select, sticky -->


    <!-- counter , waypoint,Hover Direction -->



    <!-- contact js -->





    <!-- Jquery Plugins, main Jquery -->



<script defer src="<?=esc_url($root)?>club.js?v=3.2"></script><?php wp_footer(); ?></body></html>
