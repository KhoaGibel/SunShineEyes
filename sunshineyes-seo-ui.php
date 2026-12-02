<?php
/**
 * Plugin Name: SunShineEyes SEO & UI Optimizer
 * Description: Tối ưu SEO, tốc độ tải trang, giao diện sản phẩm, thương hiệu động, nút Mua ngay, mã giảm giá, slider đa góc ảnh và Việt hóa đồng bộ cho SunShineEyes.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// =========================================================================
// 0. HÀM DÙNG CHUNG
// =========================================================================
function sse_is_demo_furniture_title( $title ) {
    $low = mb_strtolower( (string) $title, 'UTF-8' );
    return strpos( $low, 'chair' ) !== false
        || strpos( $low, 'wooden' ) !== false
        || strpos( $low, 'table' ) !== false;
}

function sse_update_woodmart_options( callable $callback ) {
    $main    = get_option( 'xts-woodmart-options', array() );
    $main    = is_array( $main ) ? $main : array();
    $updated = $callback( $main, false );
    if ( is_array( $updated ) ) {
        update_option( 'xts-woodmart-options', $updated );
    }

    global $wpdb;
    $preset_opts = $wpdb->get_col(
        "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'xts-woodmart-options-%'"
    );
    foreach ( $preset_opts as $opt_name ) {
        $opts = get_option( $opt_name );
        if ( is_array( $opts ) ) {
            $res = $callback( $opts, true );
            if ( is_array( $res ) ) {
                update_option( $opt_name, $res );
            }
        }
    }
}

// =========================================================================
// 1. NẠP FONT BE VIETNAM PRO (1 LẦN DUY NHẤT) & CSS TOÀN TRANG
// =========================================================================
add_action( 'wp_head', function () {
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}, 1 );

add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style(
        'sse-be-vietnam-pro',
        'https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap',
        array(),
        null
    );

    if ( ! is_user_logged_in() ) {
        wp_deregister_style( 'dashicons' );
    }
    if ( function_exists( 'is_cart' ) && ! is_cart() && ! is_checkout() ) {
        if ( empty( $_COOKIE['woocommerce_items_in_cart'] ) ) {
            wp_dequeue_script( 'wc-cart-fragments' );
        }
    }
}, 100 );

add_action( 'wp_head', function () {
    ?>
    <style id="sse_global_ui_css">
    :root {
        --wd-text-font: 'Be Vietnam Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        --wd-title-font: 'Be Vietnam Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        --wd-entities-title-font: 'Be Vietnam Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        --wd-widget-title-font: 'Be Vietnam Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        --wd-header-el-font: 'Be Vietnam Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        --wd-alternative-font: 'Be Vietnam Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        --wd-btn-font: 'Be Vietnam Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
    }
    body, div, p, li, th, td, label, strong, b, em, small,
    h1, h2, h3, h4, h5, h6, button, input, select, textarea,
    .wd-entities-title, .woodmart-entities-title, .wd-nav > li > a,
    a:not([class*="star"]):not([class*="icon"]),
    span:not([class*="star"]):not([class*="icon"]):not([class*="wd-tools-icon"]) {
        font-family: 'Be Vietnam Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
    }
    /* Bảo vệ tuyệt đối font biểu tượng & ngôi sao đánh giá */
    .star-rating, .star-rating span, .star-rating::before, .star-rating span::before,
    p.stars a, p.stars a::before, .wd-star-rating, .wd-star-rating span,
    [class*="wd-icon"], [class*="woodmart-icon"], .wd-tools-icon::before,
    .fa, .fas, .far, .fab, .dashicons, i {
        font-family: 'woodmart-font', 'star', 'WooCommerce', 'Font Awesome 5 Free' !important;
    }
    /* Lưới sản phẩm: ẩn phân loại dài, khung ảnh 4:3 gọn đẹp */
    .wd-product .wd-product-cats,
    .product-grid-item .wd-product-cats,
    .product-grid-item .woodmart-product-cats,
    .wd-product .wd-product-brands-links {
        display: none !important;
    }
    .wd-product .wd-entities-title,
    .product-grid-item .wd-entities-title {
        font-size: 15px !important;
        font-weight: 600 !important;
        line-height: 1.45 !important;
        margin-bottom: 6px !important;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .wd-product .product-element-top,
    .product-grid-item .product-element-top {
        background: #ffffff;
        aspect-ratio: 4 / 3;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    .wd-product .product-element-top img,
    .product-grid-item .product-element-top img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 10px;
        box-sizing: border-box;
    }
    .wd-product .product-labels .product-label {
        min-width: 40px !important;
        min-height: 40px !important;
        font-size: 11px !important;
        padding: 4px 6px !important;
    }
    .wd-hover-info .hover-mask,
    .wd-hover-info-alt .hover-mask {
        padding: 10px !important;
    }
    .wd-hover-info .wd-entities-title,
    .wd-hover-info .price {
        font-size: 13px !important;
        line-height: 1.3 !important;
        margin-bottom: 4px !important;
    }
    .wd-hover-info .wd-add-btn > a {
        padding: 6px 12px !important;
        font-size: 11px !important;
    }
    /* Đẩy nút cuộn lên đầu trang cao hơn nút Tư vấn kính */
    .scrollToTop {
        bottom: 74px !important;
        right: 22px !important;
        z-index: 339 !important;
    }
    </style>
    <?php
}, 9999 );

// =========================================================================
// 2. TỐI ƯU TỐC ĐỘ & TECHNICAL SEO
// =========================================================================
add_action( 'init', function () {
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_action( 'wp_head', 'wp_generator' );
    remove_action( 'wp_head', 'wlwmanifest_link' );
    remove_action( 'wp_head', 'rsd_link' );
    remove_action( 'wp_head', 'wp_shortlink_wp_head' );
    remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
    remove_action( 'wp_head', 'wp_oembed_add_discovery_links', 10 );

    if ( ! is_admin() ) {
        wp_deregister_script( 'heartbeat' );
    }
}, 1 );

add_filter( 'heartbeat_settings', function ( $settings ) {
    $settings['interval'] = 60;
    return $settings;
} );

add_filter( 'wp_get_attachment_image_attributes', function ( $attr ) {
    if ( empty( $attr['decoding'] ) ) {
        $attr['decoding'] = 'async';
    }
    return $attr;
}, 20 );

add_filter( 'robots_txt', function () {
    $sitemap = home_url( '/wp-sitemap.xml' );
    return "User-agent: *\n"
        . "Disallow: /wp-admin/\n"
        . "Allow: /wp-admin/admin-ajax.php\n"
        . "Disallow: /*?add-to-cart=*\n"
        . "Disallow: /*?s=*\n"
        . "Disallow: /gio-hang/\n"
        . "Disallow: /thanh-toan/\n"
        . "Disallow: /tai-khoan/\n\n"
        . "Sitemap: {$sitemap}\n";
}, 99 );

add_action( 'init', function () {
    if ( get_option( 'sse_need_flush_rewrites' ) === '1' ) {
        delete_option( 'sse_need_flush_rewrites' );
        flush_rewrite_rules( true );
    }
}, 999 );

// =========================================================================
// 3. META DESCRIPTION, OPEN GRAPH & SCHEMA JSON-LD
// =========================================================================
add_action( 'wp_head', function () {
    if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
        return;
    }

    $site_name = get_bloginfo( 'name' );
    $title     = wp_get_document_title();
    $desc      = 'SunShineEyes mang đến những mẫu gọng kính cận, kính mát và kính chống nắng nhẹ êm, chuẩn xu hướng, giúp tôn trọn nét riêng cho khuôn mặt bạn.';
    $req       = isset( $GLOBALS['wp']->request ) ? $GLOBALS['wp']->request : '';
    $url       = home_url( $req );
    $og_type   = 'website';
    $og_img    = '';

    if ( is_singular() ) {
        $pid       = get_queried_object_id();
        $meta_desc = get_post_meta( $pid, '_sse_seo_desc', true );
        if ( $meta_desc ) {
            $desc = $meta_desc;
        } else {
            $excerpt = wp_strip_all_tags( get_the_excerpt( $pid ) );
            if ( $excerpt ) {
                $desc = wp_trim_words( $excerpt, 28, '...' );
            }
        }
        $url     = get_permalink( $pid );
        $og_img  = get_the_post_thumbnail_url( $pid, 'large' );
        $og_type = ( function_exists( 'is_product' ) && is_product() ) ? 'product' : 'article';
    } elseif ( is_tax( 'product_cat' ) ) {
        $term = get_queried_object();
        if ( $term && ! empty( $term->description ) ) {
            $desc = wp_strip_all_tags( $term->description );
        }
        $tlink = get_term_link( $term );
        if ( ! is_wp_error( $tlink ) ) {
            $url = $tlink;
        }
    }

    echo "\n<!-- SunShineEyes SEO Meta -->\n";
    echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
    echo '<meta property="og:locale" content="vi_VN">' . "\n";
    echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
    echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
    if ( $og_img ) {
        echo '<meta property="og:image" content="' . esc_url( $og_img ) . '">' . "\n";
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

    $json_flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    if ( is_front_page() || is_home() ) {
        $store_schema = array(
            '@context'     => 'https://schema.org',
            '@type'        => 'Optician',
            'name'         => 'SunShineEyes',
            'description'  => $desc,
            'url'          => home_url( '/' ),
            'telephone'    => '+84345424264',
            'address'      => array(
                '@type'           => 'PostalAddress',
                'streetAddress'   => '69 Đặng Thùy Trâm, Phường Bình Lợi',
                'addressLocality' => 'TP. Hồ Chí Minh',
                'addressCountry'  => 'VN',
            ),
            'openingHours' => 'Mo-Su 08:30-21:30',
        );
        echo '<script type="application/ld+json">' . wp_json_encode( $store_schema, $json_flags ) . '</script>' . "\n";

        $ws_schema = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'WebSite',
            'name'            => 'SunShineEyes',
            'url'             => home_url( '/' ),
            'potentialAction' => array(
                '@type'       => 'SearchAction',
                'target'      => home_url( '/?s={search_term_string}&post_type=product' ),
                'query-input' => 'required name=search_term_string',
            ),
        );
        echo '<script type="application/ld+json">' . wp_json_encode( $ws_schema, $json_flags ) . '</script>' . "\n";
    } elseif ( is_singular() ) {
        $items = array(
            array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => home_url( '/' ) ),
        );
        $pos = 2;
        if ( function_exists( 'is_product' ) && is_product() ) {
            $shop_u  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/cua-hang/' );
            $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => 'Cửa hàng', 'item' => $shop_u );
        }
        $items[] = array( '@type' => 'ListItem', 'position' => $pos, 'name' => get_the_title(), 'item' => get_permalink() );
        $bc      = array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items );
        echo '<script type="application/ld+json">' . wp_json_encode( $bc, $json_flags ) . '</script>' . "\n";
    }

    if ( function_exists( 'is_product' ) && is_product() && function_exists( 'wc_get_product' ) ) {
        $product = wc_get_product( get_queried_object_id() );
        if ( $product ) {
            $prod_schema = array(
                '@context'    => 'https://schema.org',
                '@type'       => 'Product',
                'name'        => $product->get_name(),
                'description' => $desc,
                'sku'         => $product->get_sku() ? $product->get_sku() : 'SSE-' . $product->get_id(),
                'brand'       => array( '@type' => 'Brand', 'name' => 'SunShineEyes' ),
                'offers'      => array(
                    '@type'         => 'Offer',
                    'priceCurrency' => get_woocommerce_currency(),
                    'price'         => (string) $product->get_price(),
                    'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'url'           => get_permalink( $product->get_id() ),
                ),
            );
            if ( $og_img ) {
                $prod_schema['image'] = array( $og_img );
            }
            echo '<script type="application/ld+json">' . wp_json_encode( $prod_schema, $json_flags ) . '</script>' . "\n";
        }
    }
}, 2 );

// =========================================================================
// 4. VIỆT HÓA TẬP TRUNG (GIỎ HÀNG, THANH TOÁN, TÀI KHOẢN) - 1 HOOK DUY NHẤT
// =========================================================================
add_filter( 'woocommerce_get_privacy_policy_text', function ( $text, $type ) {
    if ( stripos( (string) $text, 'Your personal data' ) !== false ) {
        return $type === 'registration'
            ? 'Thông tin cá nhân của bạn sẽ được sử dụng để hỗ trợ trải nghiệm trên website, quản lý quyền truy cập tài khoản và cho các mục đích khác được mô tả trong [privacy_policy].'
            : 'Thông tin cá nhân của bạn sẽ được sử dụng để xử lý đơn hàng, hỗ trợ trải nghiệm trên website và cho các mục đích khác được mô tả trong [privacy_policy].';
    }
    return $text;
}, 99, 2 );

add_filter( 'gettext', function ( $translated, $text, $domain ) {
    static $domains = array(
        'woocommerce' => true,
        'woodmart'    => true,
        'default'     => true,
    );
    if ( ! isset( $domains[ $domain ] ) ) {
        return $translated;
    }

    static $map = array(
        'Have a coupon?'                                           => 'Bạn có mã giảm giá?',
        'Click here to enter your code'                            => 'Nhấn vào đây để nhập mã',
        'If you have a coupon code, please apply it below.'        => 'Nếu bạn có mã giảm giá, vui lòng nhập hoặc chọn nhanh bên dưới.',
        'Returning customer?'                                      => 'Bạn đã có tài khoản?',
        'Click here to login'                                      => 'Nhấn vào đây để đăng nhập',
        'Order notes'                                              => 'Ghi chú đơn hàng',
        'Notes about your order, e.g. special notes for delivery.' => 'Ghi chú về đơn hàng, ví dụ: thời gian hay chỉ dẫn địa điểm giao hàng chi tiết hơn.',
        'Billing details'                                          => 'Thông tin thanh toán',
        'Additional information'                                   => 'Thông tin bổ sung',
        'Your order'                                               => 'Đơn hàng của bạn',
        'Login'                                                    => 'Đăng nhập',
        'Log in'                                                   => 'Đăng nhập',
        'Register'                                                 => 'Đăng ký',
        'Username or email address'                                => 'Tên đăng nhập hoặc địa chỉ email',
        'Password'                                                 => 'Mật khẩu',
        'Remember me'                                              => 'Ghi nhớ đăng nhập',
        'Lost your password?'                                      => 'Quên mật khẩu?',
        'No account yet?'                                          => 'Chưa có tài khoản?',
        'Create An Account'                                        => 'Tạo tài khoản mới',
    );

    if ( isset( $map[ $text ] ) ) {
        return $map[ $text ];
    }

    if ( strpos( $text, 'Registering for this site' ) === 0 ) {
        return 'Đăng ký tài khoản tại SunShineEyes giúp bạn theo dõi trạng thái và lịch sử đơn hàng dễ dàng. Chỉ cần điền thông tin bên cạnh, chúng tôi sẽ tạo tài khoản nhanh chóng để việc mua sắm của bạn tiện lợi hơn.';
    }

    return $translated;
}, 30, 3 );

// =========================================================================
// 5. SHORTCODE SƠ ĐỒ TRANG [sse_html_sitemap]
// =========================================================================
add_shortcode( 'sse_html_sitemap', function () {
    $shop_u = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/cua-hang/' );
    $out    = '<style>.sse-sm{max-width:1080px;margin:10px auto 50px;display:grid;grid-template-columns:repeat(3,1fr);gap:30px}.sse-sm h3{font-size:18px;color:#111827;border-bottom:2px solid #7caad4;padding-bottom:8px;margin-bottom:14px}.sse-sm ul{list-style:none;padding:0;margin:0}.sse-sm li{padding:5px 0;border-bottom:1px dashed #eef2f6}.sse-sm a{color:#374151;text-decoration:none;font-size:14.5px}.sse-sm a:hover{color:#5f92c2}@media(max-width:768px){.sse-sm{grid-template-columns:1fr}}</style>';
    $out   .= '<div class="sse-sm">';

    $out .= '<div><h3>Trang chính &amp; Danh mục</h3><ul>';
    $out .= '<li><a href="' . esc_url( home_url( '/' ) ) . '">Trang chủ</a></li>';
    $out .= '<li><a href="' . esc_url( $shop_u ) . '">Tất cả sản phẩm (Cửa hàng)</a></li>';
    $cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) );
    if ( ! is_wp_error( $cats ) ) {
        foreach ( $cats as $c ) {
            $cl = get_term_link( $c );
            if ( ! is_wp_error( $cl ) ) {
                $out .= '<li><a href="' . esc_url( $cl ) . '">Danh mục: ' . esc_html( $c->name ) . '</a></li>';
            }
        }
    }
    foreach ( array( 've-chung-toi', 'about-us-3', 'lien-he', 'contact-us', 'khuyen-mai', 'tin-tuc', 'chinh-sach-bao-mat', 'chinh-sach-doi-tra', 'dieu-khoan-dich-vu' ) as $sl ) {
        $pg = get_page_by_path( $sl );
        if ( $pg && $pg->post_status === 'publish' ) {
            $out .= '<li><a href="' . esc_url( get_permalink( $pg->ID ) ) . '">' . esc_html( $pg->post_title ) . '</a></li>';
        }
    }
    $out .= '<li><a href="' . esc_url( home_url( '/wp-sitemap.xml' ) ) . '" target="_blank">XML Sitemap (Dành cho Google)</a></li>';
    $out .= '</ul></div>';

    $out  .= '<div><h3>Sản phẩm SunShineEyes</h3><ul>';
    $prods = get_posts( array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 50,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'no_found_rows'  => true,
    ) );
    foreach ( $prods as $pr ) {
        if ( sse_is_demo_furniture_title( $pr->post_title ) ) {
            continue;
        }
        $out .= '<li><a href="' . esc_url( get_permalink( $pr->ID ) ) . '">' . esc_html( $pr->post_title ) . '</a></li>';
    }
    $out .= '</ul></div>';

    $out  .= '<div><h3>Cẩm nang &amp; Tin tức</h3><ul>';
    $posts = get_posts( array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 20,
        'no_found_rows'  => true,
    ) );
    foreach ( $posts as $po ) {
        $out .= '<li><a href="' . esc_url( get_permalink( $po->ID ) ) . '">' . esc_html( $po->post_title ) . '</a></li>';
    }
    $out .= '</ul></div></div>';

    return $out;
} );

// =========================================================================
// 6. TRANG CHI TIẾT SẢN PHẨM (LOẠI KÍNH, CĂN ẢNH ĐƠN, TAB VẬN CHUYỂN, MUA NGAY)
// =========================================================================
function sse_replace_shipping_latin_html( $html ) {
    static $rules = array(
        '/MAECENAS\s+IACULIS/iu'                => 'CHÍNH SÁCH GIAO HÀNG TOÀN QUỐC',
        '/ADIPISCING\s+CONVALLIS\s+BULUM/iu'    => 'THỜI GIAN &amp; PHÍ VẬN CHUYỂN',
        '/Vestibulum\s+curae\s+torquent[^<]*/iu' =>
            'SunShineEyes giao hàng nhanh trên toàn quốc qua các đơn vị uy tín như Giao Hàng Tiết Kiệm (GHTK), Giao Hàng Nhanh (GHN) và Viettel Post. Mỗi đơn hàng đều được đóng gói kèm hộp kính cứng, khăn lau microfiber và lớp chống sốc cẩn thận.',
        '/Vestibulum\s+penatibus\s+nunc\s+dui[^<]*/iu' =>
            'Nội thành TP. Hồ Chí Minh: Giao hỏa tốc 2 – 4 giờ hoặc giao trong ngày (đồng giá 20.000 ₫).',
        '/Abitur\s+parturient\s+praesent[^<]*/iu' =>
            'Các tỉnh thành khác trên toàn quốc: Giao tiêu chuẩn 2 – 4 ngày làm việc (phí vận chuyển 30.000 ₫).',
        '/Diam\s+parturient\s+dictumst[^<]*/iu' =>
            'Miễn phí vận chuyển (Freeship) cho mọi đơn hàng từ 500.000 ₫ trở lên.',
        '/Scelerisque\s+adipiscing\s+bibendum[^<]*/iu' =>
            'Quý khách được mở hộp kiểm tra kính trước khi thanh toán (COD). Hỗ trợ đổi mẫu hoặc đổi trả miễn phí trong 7 ngày nếu sản phẩm có lỗi từ nhà sản xuất hoặc chưa phù hợp dáng mặt. Hotline hỗ trợ: (084) 345 424 264.',
    );
    return preg_replace( array_keys( $rules ), array_values( $rules ), $html );
}

add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
    if ( ! is_array( $tabs ) ) {
        return $tabs;
    }
    foreach ( $tabs as $key => &$tab ) {
        $title_str = isset( $tab['title'] ) ? (string) $tab['title'] : '';
        if ( preg_match( '/shipping|delivery/i', $title_str ) || strpos( (string) $key, 'additional_tab' ) !== false ) {
            if ( preg_match( '/shipping|delivery/i', $title_str ) ) {
                $tab['title'] = 'Vận chuyển & Giao hàng';
            }
            if ( ! empty( $tab['callback'] ) && is_callable( $tab['callback'] ) ) {
                $orig_cb         = $tab['callback'];
                $tab['callback'] = function ( $k, $t ) use ( $orig_cb ) {
                    ob_start();
                    call_user_func( $orig_cb, $k, $t );
                    echo sse_replace_shipping_latin_html( ob_get_clean() );
                };
            }
        }
    }
    unset( $tab );
    return $tabs;
}, 9999 );

add_action( 'woocommerce_after_add_to_cart_button', function () {
    if ( ! function_exists( 'is_product' ) || ! is_product() ) {
        return;
    }
    global $product;
    if ( ! $product ) {
        return;
    }
    $checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/thanh-toan/' );
    echo '<button type="button" id="sseBuyNowBtn" class="sse-buy-now-inline" data-checkout-url="' . esc_url( $checkout_url ) . '" data-product-id="' . esc_attr( $product->get_id() ) . '">MUA NGAY</button>';
}, 25 );

add_action( 'wp_footer', function () {
    if ( ! function_exists( 'is_product' ) || ! is_product() ) {
        return;
    }
    ?>
    <style id="sse_single_product_css">
   .single-product .woocommerce-product-gallery {
        max-width: 580px !important;
        margin: 0 auto 18px !important;
        overflow: hidden !important;
    }
    .single-product .woocommerce-product-gallery .wd-carousel,
    .single-product .woocommerce-product-gallery .wd-carousel-inner,
    .single-product .woocommerce-product-gallery .owl-stage-outer {
        overflow: hidden !important;
    }
    .single-product .woocommerce-product-gallery .woocommerce-product-gallery__image img {
        max-height: 300px !important;
        width: auto !important;
        max-width: 100% !important;
        margin: 0 auto !important;
        object-fit: contain !important;
        display: block !important;
        transition: opacity 0.35s ease, transform 0.35s ease !important;
    }
    /* Hiện mũi tên chuyển góc kính hai bên gọn đẹp */
    .single-product .woocommerce-product-gallery .wd-btn-arrow,
    .single-product .woocommerce-product-gallery .owl-nav > div {
        opacity: 0.8 !important;
        visibility: visible !important;
        background: rgba(255, 255, 255, 0.92) !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 50% !important;
        width: 36px !important;
        height: 36px !important;
        transition: all 0.2s ease !important;
    }
    .single-product .woocommerce-product-gallery .wd-btn-arrow:hover,
    .single-product .woocommerce-product-gallery .owl-nav > div:hover {
        opacity: 1 !important;
        border-color: #7caad4 !important;
        color: #7caad4 !important;
    }
    .sse-pills{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin:8px 0 4px}
    .sse-pill{padding:9px 18px;border:1.5px solid #d1dce8;border-radius:8px;background:#fff;color:#374151;font-size:14px;font-weight:500;cursor:pointer;transition:all .18s ease}
    .sse-pill:hover{border-color:#7caad4;color:#1f2937}
    .sse-pill.is-active{background:#7caad4;border-color:#7caad4;color:#fff;font-weight:600;box-shadow:0 2px 8px rgba(124,170,212,.35)}
    .sse-select-hidden{position:absolute !important;opacity:0 !important;pointer-events:none !important;width:1px !important;height:1px !important}

    .sse-single-img-center .wd-carousel-wrap,
    .sse-single-img-center .owl-stage{display:flex !important;justify-content:center !important;transform:none !important;width:100% !important}
    .sse-single-img-center .wd-carousel-item,
    .sse-single-img-center .owl-item{margin:0 auto !important;max-width:540px !important;width:100% !important;flex:0 0 auto !important}
    .sse-single-img-center .woocommerce-product-gallery__image img{margin:0 auto !important;display:block !important}

    .sse-cart-row-inline{display:flex !important;flex-direction:row !important;flex-wrap:nowrap !important;align-items:center !important;justify-content:center !important;gap:10px !important}
    .sse-cart-row-inline > .quantity{order:1 !important;flex:0 0 auto !important;margin:0 !important}
    .sse-cart-row-inline > .single_add_to_cart_button{order:2 !important;flex:0 0 auto !important;width:auto !important;margin:0 !important;white-space:nowrap !important}
    .sse-cart-row-inline > #sseBuyNowBtn,
    button#sseBuyNowBtn.sse-buy-now-inline{
        order:3 !important;flex:0 0 auto !important;width:auto !important;min-width:130px !important;max-width:fit-content !important;
        height:42px !important;min-height:42px !important;padding:0 22px !important;margin:0 !important;border-radius:3px !important;
        background-color:#a7cae6 !important;border:1px solid #a7cae6 !important;color:#fff !important;font-size:13px !important;
        font-weight:700 !important;letter-spacing:.4px !important;text-transform:uppercase !important;line-height:1 !important;
        display:inline-flex !important;align-items:center !important;justify-content:center !important;white-space:nowrap !important;
        cursor:pointer !important;box-shadow:none !important;transition:background-color .18s ease,border-color .18s ease !important
    }
    button#sseBuyNowBtn.sse-buy-now-inline:hover{background-color:#8fb9dc !important;border-color:#8fb9dc !important;color:#fff !important}
    @media (max-width:576px){.sse-cart-row-inline{flex-wrap:wrap !important}}
    </style>
    <script>
    (function(){
      function initLensPills(){
        var sel = document.querySelector('select[name="attribute_loai-kinh"]');
        if(!sel || sel.dataset.ssePillsInit) return;
        sel.dataset.ssePillsInit = '1';
        sel.classList.add('sse-select-hidden');

        var wrap = document.createElement('div');
        wrap.className = 'sse-pills';

        function render(){
          wrap.innerHTML = '';
          Array.prototype.forEach.call(sel.options, function(opt){
            if(!opt.value) return;
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'sse-pill' + (sel.value === opt.value ? ' is-active' : '');
            btn.textContent = opt.text;
            btn.addEventListener('click', function(){
              sel.value = opt.value;
              sel.dispatchEvent(new Event('change', {bubbles:true}));
              if(window.jQuery){ window.jQuery(sel).trigger('change'); }
              render();
            });
            wrap.appendChild(btn);
          });
        }

        sel.parentNode.insertBefore(wrap, sel);
        sel.addEventListener('change', render);
        render();
      }

      function initGalleryAndShipping(){
        var gal = document.querySelector('.woocommerce-product-gallery');
        if(gal){
          var count = gal.querySelectorAll('.woocommerce-product-gallery__image').length;
          if(count === 1) gal.classList.add('sse-single-img-center');
        }

        document.querySelectorAll('.wc-tabs li a, .wd-nav-tabs li a, .wd-accordion-title-text').forEach(function(el){
          if(/shipping\s*(and|&)\s*delivery/i.test(el.textContent)){
            el.textContent = 'VẬN CHUYỂN & GIAO HÀNG';
          }
        });

        var replacements = [
          [/MAECENAS\s+IACULIS/i, 'CHÍNH SÁCH GIAO HÀNG TOÀN QUỐC'],
          [/ADIPISCING\s+CONVALLIS\s+BULUM/i, 'THỜI GIAN & PHÍ VẬN CHUYỂN'],
          [/Vestibulum\s+curae\s+torquent[\s\S]*/i, 'SunShineEyes giao hàng nhanh trên toàn quốc qua các đơn vị uy tín như Giao Hàng Tiết Kiệm (GHTK), Giao Hàng Nhanh (GHN) và Viettel Post. Mỗi đơn hàng đều được đóng gói kèm hộp kính cứng, khăn lau microfiber và lớp chống sốc cẩn thận.'],
          [/Vestibulum\s+penatibus\s+nunc\s+dui[\s\S]*/i, 'Nội thành TP. Hồ Chí Minh: Giao hỏa tốc 2 – 4 giờ hoặc giao trong ngày (đồng giá 20.000 ₫).'],
          [/Abitur\s+parturient\s+praesent[\s\S]*/i, 'Các tỉnh thành khác trên toàn quốc: Giao tiêu chuẩn 2 – 4 ngày làm việc (phí vận chuyển 30.000 ₫).'],
          [/Diam\s+parturient\s+dictumst[\s\S]*/i, 'Miễn phí vận chuyển (Freeship) cho mọi đơn hàng từ 500.000 ₫ trở lên.'],
          [/Scelerisque\s+adipiscing\s+bibendum[\s\S]*/i, 'Quý khách được mở hộp kiểm tra kính trước khi thanh toán (COD). Hỗ trợ đổi mẫu hoặc đổi trả miễn phí trong 7 ngày nếu sản phẩm có lỗi từ nhà sản xuất hoặc chưa phù hợp dáng mặt. Hotline hỗ trợ: (084) 345 424 264.']
        ];

        document.querySelectorAll('.woocommerce-tabs, .wd-single-tabs, .entry-content').forEach(function(panel){
          panel.querySelectorAll('h1,h2,h3,h4,h5,h6,p,li,strong').forEach(function(node){
            if(node.querySelector('img')) return;
            var txt = node.textContent.trim();
            for(var i = 0; i < replacements.length; i++){
              if(replacements[i][0].test(txt)){
                node.textContent = txt.replace(replacements[i][0], replacements[i][1]);
                break;
              }
            }
          });
        });
      }

      function syncBuyNowStyle(addBtn, btn){
        if(!addBtn || !btn) return;
        var st = window.getComputedStyle(addBtn);
        if(st.height && parseFloat(st.height) > 20){
          btn.style.setProperty('height', st.height, 'important');
          btn.style.setProperty('min-height', st.height, 'important');
        }
        if(st.backgroundColor && st.backgroundColor !== 'rgba(0, 0, 0, 0)'){
          btn.style.setProperty('background-color', st.backgroundColor, 'important');
          btn.style.setProperty('border-color', st.backgroundColor, 'important');
        }
      }

      function initBuyNowInline(){
        var btn = document.getElementById('sseBuyNowBtn');
        if(!btn) return;
        var form = btn.closest('form.cart');
        if(!form) return;

        var addBtn = form.querySelector('.single_add_to_cart_button');
        if(addBtn && addBtn.parentNode){
          if(addBtn.nextElementSibling !== btn){
            addBtn.insertAdjacentElement('afterend', btn);
          }
          addBtn.parentNode.classList.add('sse-cart-row-inline');
          syncBuyNowStyle(addBtn, btn);
        }

        if(btn.dataset.sseBound) return;
        btn.dataset.sseBound = '1';

        if(window.jQuery){
          window.jQuery(form).on('found_variation reset_data', function(){
            syncBuyNowStyle(addBtn, btn);
          });
        }

        btn.addEventListener('click', function(){
          var checkoutUrl = btn.getAttribute('data-checkout-url');
          var prodId      = btn.getAttribute('data-product-id');
          var varInput    = form.querySelector('input[name="variation_id"]');
          var qtyInput    = form.querySelector('input[name="quantity"]');
          var qty         = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
          var sep         = checkoutUrl.indexOf('?') === -1 ? '?' : '&';

          if(varInput){
            var varId = parseInt(varInput.value, 10) || 0;
            if(!varId){
              alert('Vui lòng chọn Loại kính trước khi bấm Mua ngay.');
              return;
            }
            var params = new URLSearchParams();
            params.set('add-to-cart', prodId);
            params.set('variation_id', varId);
            params.set('quantity', qty);
            form.querySelectorAll('select[name^="attribute_"]').forEach(function(sel){
              if(sel.value) params.set(sel.name, sel.value);
            });
            window.location.href = checkoutUrl + sep + params.toString();
            return;
          }

          window.location.href = checkoutUrl + sep + 'add-to-cart=' + encodeURIComponent(prodId) + '&quantity=' + encodeURIComponent(qty);
        });
      }

      function removeDemoLightingBlock(){
        var re = /pinch\s+modern\s+lighting|sociosqu\s+etiam|facilisi\s+sociis\s+eget\s+molestie/i;
        document.querySelectorAll('h1, h2, h3, h4, p, div').forEach(function(el){
          if(el.children.length > 3) return;
          if(!re.test(el.textContent || '')) return;
          var box = el.closest('.wd-single-extra-content, .product-extra-content, .elementor-top-section, .e-con.e-parent, .vc_row, .wpb_row, section');
          if(box && !box.querySelector('.product-image-summary, form.cart, .related.products')){
            box.remove();
          }
        });
      }

      function boot(){
        initLensPills();
        initGalleryAndShipping();
        initBuyNowInline();
        removeDemoLightingBlock();
      }
      if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
      else boot();
      window.addEventListener('load', boot);
    })();
    </script>
    <?php
}, 99 );

// Chỉ bỏ ảnh bị lặp trùng đúng ID ảnh đại diện, vẫn giữ toàn bộ ảnh góc chụp khác
add_filter( 'woocommerce_product_get_gallery_image_ids', function ( $gallery_ids, $product ) {
    if ( empty( $gallery_ids ) || ! is_array( $gallery_ids ) || ! $product ) {
        return $gallery_ids;
    }
    $main_id = (int) $product->get_image_id();
    $seen    = array();
    if ( $main_id > 0 ) {
        $seen[ $main_id ] = true;
    }
    $clean = array();
    foreach ( $gallery_ids as $gid ) {
        $gid = (int) $gid;
        if ( $gid > 0 && ! isset( $seen[ $gid ] ) ) {
            $seen[ $gid ] = true;
            $clean[]      = $gid;
        }
    }
    return $clean;
}, 20, 2 );

// =========================================================================
// 7. GIỎ HÀNG & THANH TOÁN: THANH CHỌN NHANH MÃ GIẢM GIÁ
// =========================================================================
add_action( 'wp_footer', function () {
    if ( ! function_exists( 'is_cart' ) || ( ! is_cart() && ! is_checkout() ) ) {
        return;
    }
    ?>
    <style id="sse_voucher_css">
    .sse-voucher-bar{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:12px;width:100%}
    .sse-voucher-label{font-size:13px;font-weight:600;color:#475569;margin-right:2px}
    .sse-voucher-chip{
        display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border:1px dashed #7caad4 !important;
        border-radius:6px !important;background:#f4f9fd !important;color:#0f4c81 !important;font-size:12.5px !important;
        font-weight:600 !important;line-height:1.3 !important;min-height:auto !important;height:auto !important;
        text-transform:none !important;letter-spacing:0 !important;cursor:pointer;transition:all .15s ease
    }
    .sse-voucher-chip:hover{background:#7caad4 !important;border-style:solid !important;color:#fff !important}
    .sse-voucher-chip small{font-weight:400;opacity:.88}
    </style>
    <script>
    (function(){
      var vouchers = [
        { code: 'SUNSHINE10',  note: 'Giảm 10% (từ 300k)' },
        { code: 'CHAOBAN50K',  note: 'Giảm 50k (từ 350k)' },
        { code: 'FREESHIP30K', note: 'Ship -30k (từ 199k)' },
        { code: 'KINHCAN100K', note: 'Giảm 100k (từ 700k)' }
      ];

      function mountVoucherBar(){
        document.querySelectorAll('.cart .coupon, form.checkout_coupon').forEach(function(box){
          if(box.querySelector('.sse-voucher-bar')) return;

          var bar = document.createElement('div');
          bar.className = 'sse-voucher-bar';

          var lbl = document.createElement('span');
          lbl.className = 'sse-voucher-label';
          lbl.textContent = 'Mã ưu đãi sẵn có:';
          bar.appendChild(lbl);

          vouchers.forEach(function(v){
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'sse-voucher-chip';
            btn.innerHTML = '<span>' + v.code + '</span> <small>(' + v.note + ')</small>';
            btn.addEventListener('click', function(){
              var inp = box.querySelector('input[name="coupon_code"]') || document.getElementById('coupon_code');
              var applyBtn = box.querySelector('button[name="apply_coupon"]');
              if(inp){
                inp.value = v.code;
                inp.dispatchEvent(new Event('input', { bubbles: true }));
              }
              if(applyBtn) applyBtn.click();
            });
            bar.appendChild(btn);
          });

          box.appendChild(bar);
        });
      }

      if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountVoucherBar);
      else mountVoucherBar();
      if(window.jQuery) window.jQuery(document.body).on('updated_wc_div updated_checkout', mountVoucherBar);
    })();
    </script>
    <?php
}, 100 );

// =========================================================================
// 8. TRANG CHỦ: GẮN LINK THẬT CHO TOÀN BỘ NÚT ACTION
// =========================================================================
add_action( 'wp_footer', function () {
    if ( ! is_front_page() && ! is_home() ) {
        return;
    }

    $shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/cua-hang/' );
    $cat_url  = function ( $slug ) use ( $shop_url ) {
        $t = get_term_by( 'slug', $slug, 'product_cat' );
        if ( $t && ! is_wp_error( $t ) ) {
            $l = get_term_link( $t );
            if ( ! is_wp_error( $l ) ) {
                return $l;
            }
        }
        return $shop_url;
    };

    $about_pg   = get_page_by_path( 've-chung-toi' ) ?: ( get_page_by_path( 'about-us-3' ) ?: get_page_by_path( 'about-us' ) );
    $contact_pg = get_page_by_path( 'lien-he' ) ?: ( get_page_by_path( 'contact-us' ) ?: get_page_by_path( 'contact-us-2' ) );

    $featured_prod_url = $shop_url;
    $sample_prods      = get_posts( array(
        'post_type'              => 'product',
        'post_status'            => 'publish',
        'posts_per_page'         => 10,
        'orderby'                => 'date',
        'order'                  => 'DESC',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ) );
    foreach ( $sample_prods as $sp ) {
        if ( ! sse_is_demo_furniture_title( $sp->post_title ) ) {
            $featured_prod_url = get_permalink( $sp->ID );
            break;
        }
    }

    $routes = array(
        'shop'       => $shop_url,
        'newest'     => add_query_arg( 'orderby', 'date', $shop_url ),
        'kinh_can'   => $cat_url( 'kinh-can' ),
        'kinh_mat'   => $cat_url( 'kinh-mat' ),
        'chong_nang' => $cat_url( 'kinh-chong-nang' ),
        'about'      => $about_pg ? get_permalink( $about_pg->ID ) : home_url( '/ve-chung-toi/' ),
        'contact'    => $contact_pg ? get_permalink( $contact_pg->ID ) : home_url( '/lien-he/' ),
        'product'    => $featured_prod_url,
    );
    ?>
    <script>
    (function(){
      var R = <?php echo wp_json_encode( $routes ); ?>;

      function isDeadHref(href){
        if(!href) return true;
        var h = href.trim();
        return h === '' || h === '#' || h === '#!' || /^javascript:/i.test(h);
      }

      function resolveTargetUrl(el){
        var txt = (el.textContent || '').trim().toLowerCase();
        var section = el.closest('.promo-banner, .wd-banner, .woodmart-slide, .wd-slide, .elementor-widget-wrap, section, .e-con') || el.parentElement;
        var ctx = section ? (section.textContent || '').toLowerCase() : '';

        if(txt.indexOf('liên hệ') !== -1) return R.contact;
        if(txt.indexOf('tìm hiểu thêm') !== -1) return R.about;
        if(txt.indexOf('mở cửa hàng') !== -1 || txt.indexOf('khám phá') !== -1) return R.shop;
        if(txt.indexOf('thêm vào giỏ') !== -1) return R.product;

        if(txt.indexOf('mua ngay') !== -1){
          return ctx.indexOf('cổ điển') !== -1 ? R.kinh_can : R.shop;
        }

        if(txt.indexOf('xem thêm') !== -1 || txt.indexOf('shop') !== -1 || txt.indexOf('view') !== -1){
          if(ctx.indexOf('iceberg') !== -1 || ctx.indexOf('phi công') !== -1) return R.kinh_mat;
          if(ctx.indexOf('garamond') !== -1 || ctx.indexOf('kính mắt nữ') !== -1) return R.kinh_mat;
          if(ctx.indexOf('wayfarer') !== -1 || ctx.indexOf('kính mắt nam') !== -1) return R.chong_nang;
          if(ctx.indexOf('2026') !== -1 || ctx.indexOf('bộ sưu tập') !== -1) return R.newest;
          return R.shop;
        }

        return R.shop;
      }

      function fixHomeActionButtons(){
        var root = document.querySelector('.main-page-wrapper, main, #main, body');
        if(!root) return;

        var selectors = '.wd-slide a, .woodmart-slide a, .wd-button-wrapper a, .promo-banner a, .wd-banner a, .elementor-button, .entry-content a.btn, .entry-content a.button';
        root.querySelectorAll(selectors).forEach(function(a){
          if(a.closest('header, footer, .wd-product, .product-grid-item')) return;
          if(isDeadHref(a.getAttribute('href')) && !a.dataset.sseLinkBound){
            a.dataset.sseLinkBound = '1';
            var target = resolveTargetUrl(a);
            a.setAttribute('href', target);
            a.addEventListener('click', function(e){
              e.stopPropagation();
              window.location.href = target;
            });
          }
        });

        root.querySelectorAll('.promo-banner, .wd-banner').forEach(function(banner){
          var oc = banner.getAttribute('onclick') || '';
          var hasRealLink = false;
          banner.querySelectorAll('a[href]').forEach(function(a){
            if(!isDeadHref(a.getAttribute('href'))) hasRealLink = true;
          });

          if(!hasRealLink || oc.indexOf("'#'") !== -1 || oc.indexOf('"#"') !== -1){
            var btnEl  = banner.querySelector('.btn, a, .banner-btn-wrapper') || banner;
            var target = resolveTargetUrl(btnEl);
            banner.removeAttribute('onclick');
            banner.style.cursor = 'pointer';
            if(!banner.dataset.sseBannerBound){
              banner.dataset.sseBannerBound = '1';
              banner.addEventListener('click', function(e){
                var link = e.target && e.target.closest('a[href]');
                if(link && !isDeadHref(link.getAttribute('href'))) return;
                window.location.href = target;
              });
            }
          }
        });
      }

      if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fixHomeActionButtons);
      else fixHomeActionButtons();
      window.addEventListener('load', fixHomeActionButtons);
    })();
    </script>
    <?php
}, 120 );

// =========================================================================
// 9. TRANG THƯƠNG HIỆU: LOGO & MÔ TẢ ĐỘNG THEO TỪNG BRAND
// =========================================================================
add_action( 'wp_footer', function () {
    $is_brand_archive = is_tax( array( 'pa_brand', 'product_brand' ) );
    if ( ! $is_brand_archive && function_exists( 'woodmart_get_opt' ) ) {
        $b_attr = woodmart_get_opt( 'brands_attribute' );
        if ( $b_attr && is_tax( $b_attr ) ) {
            $is_brand_archive = true;
        }
    }
    if ( ! $is_brand_archive ) {
        return;
    }

    $term = get_queried_object();
    if ( ! $term || empty( $term->name ) ) {
        return;
    }

    $brand_name = $term->name;
    $brand_img  = get_term_meta( $term->term_id, 'image', true );
    $logo_url   = '';
    if ( is_array( $brand_img ) && ! empty( $brand_img['url'] ) ) {
        $logo_url = $brand_img['url'];
    } elseif ( is_string( $brand_img ) && $brand_img !== '' ) {
        $logo_url = $brand_img;
    }

    if ( ! $logo_url ) {
        $kw = strtolower( explode( '-', (string) $term->slug )[0] );
        if ( $kw ) {
            $atts = get_posts( array(
                'post_type'      => 'attachment',
                'post_mime_type' => 'image',
                's'              => $kw,
                'posts_per_page' => 5,
                'no_found_rows'  => true,
            ) );
            foreach ( $atts as $a ) {
                $u = wp_get_attachment_url( $a->ID );
                if ( $u && stripos( $u, 'sunshine' ) === false ) {
                    $logo_url = $u;
                    break;
                }
            }
        }
    }

    $desc_1 = 'Khám phá các mẫu gọng kính cận, kính mát và kính chống nắng từ thương hiệu ' . $brand_name . ' tại SunShineEyes — thiết kế chuẩn form, nhẹ êm và bền đẹp theo thời gian.';
    $desc_2 = 'Mỗi sản phẩm mang dấu ấn ' . $brand_name . ' đều được tuyển chọn kỹ lưỡng, hỗ trợ đo cắt tròng chuẩn xác, bảo hành gọng 12 tháng và căn chỉnh miễn phí.';
    ?>
    <script>
    (function(){
      var bName = <?php echo wp_json_encode( $brand_name, JSON_UNESCAPED_UNICODE ); ?>;
      var bLogo = <?php echo wp_json_encode( $logo_url ); ?>;
      var d1    = <?php echo wp_json_encode( $desc_1, JSON_UNESCAPED_UNICODE ); ?>;
      var d2    = <?php echo wp_json_encode( $desc_2, JSON_UNESCAPED_UNICODE ); ?>;

      function applyBrandInfo(){
        document.querySelectorAll('.wd-brand-description, .brand-description, .term-description, .entry-content').forEach(function(box){
          var hasBrandBlock = box.querySelector('img[src*="klober"], img[src*="brand"], img[src*="sunshine"], .elementor-widget-image, .wd-button');
          if(!hasBrandBlock && !/tuyển chọn những dòng gọng kính cận|parturient|sunshineeyes/i.test(box.textContent)) return;

          box.querySelectorAll('img').forEach(function(im){
            var src = (im.getAttribute('src') || '').toLowerCase();
            if(src.indexOf('sunshine') !== -1 || src.indexOf('klober') !== -1 || src.indexOf('brand') !== -1){
              if(bLogo){
                im.setAttribute('src', bLogo);
                im.setAttribute('alt', bName);
                im.style.maxHeight = '42px';
                im.style.width = 'auto';
                im.style.maxWidth = '190px';
                im.style.objectFit = 'contain';
              } else {
                var span = document.createElement('span');
                span.textContent = bName;
                span.style.cssText = 'font-size:22px;font-weight:700;color:#111827;display:inline-block;';
                im.parentNode.replaceChild(span, im);
              }
            }
          });

          box.querySelectorAll('p, a, span').forEach(function(el){
            if(el.querySelector('img')) return;
            var txt = el.textContent.trim();
            if(/tuyển chọn những dòng gọng kính cận|parturient\s+ut\s+id/i.test(txt)) el.textContent = d1;
            else if(/cam kết bảo hành gọng 12 tháng|cras\s+rhoncus/i.test(txt)) el.textContent = d2;
            else if(/^(more\s+products|xem\s+thêm\s+sản\s+phẩm)$/i.test(txt)) el.textContent = 'XEM THÊM SẢN PHẨM';
          });
        });
      }

      if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', applyBrandInfo);
      else applyBrandInfo();
      window.addEventListener('load', applyBrandInfo);
    })();
    </script>
    <?php
}, 100 );

// =========================================================================
// 10. TRANG TÀI KHOẢN: VIỆT HÓA FALLBACK GIAO DIỆN ĐĂNG NHẬP / ĐĂNG KÝ
// =========================================================================
add_action( 'wp_footer', function () {
    if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
        return;
    }
    ?>
    <script>
    (function(){
      function fixAccountText(){
        document.querySelectorAll('.wd-login-title, .col-register-text h2, .col-login h2, .col-register h2').forEach(function(h){
          var t = h.textContent.trim().toLowerCase();
          if(t === 'login' || t === 'log in') h.textContent = 'Đăng nhập';
          else if(t === 'register') h.textContent = 'Đăng ký';
        });
        document.querySelectorAll('.registration-info, .col-register-text p').forEach(function(p){
          if(/registering for this site/i.test(p.textContent)){
            p.textContent = 'Đăng ký tài khoản tại SunShineEyes giúp bạn theo dõi trạng thái và lịch sử đơn hàng dễ dàng. Chỉ cần điền thông tin bên cạnh, chúng tôi sẽ tạo tài khoản nhanh chóng để việc mua sắm của bạn tiện lợi hơn.';
          }
        });
      }
      if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fixAccountText);
      else fixAccountText();
    })();
    </script>
    <?php
}, 99 );

// =========================================================================
// 11. TÁC VỤ KHỞI TẠO 1 LẦN (GIỮ NGUYÊN CỜ OPTION ĐỂ KHÔNG CHẠY LẠI DƯ THỪA)
// =========================================================================
add_action( 'init', function () {
    $need_flush = false;

    // 11A. Trang chính sách & liên kết chân trang
    if ( get_option( 'sse_footer_pages_fixed_v6' ) !== 'done' ) {
        $ensure_page = function ( $slug, $title, $html, $seo_desc ) {
            $pg = get_page_by_path( $slug );
            if ( $pg && $pg->post_status !== 'trash' ) {
                $id = (int) $pg->ID;
                delete_post_meta( $id, '_elementor_edit_mode' );
                delete_post_meta( $id, '_elementor_data' );
                delete_post_meta( $id, '_elementor_css' );
                wp_update_post( array(
                    'ID'           => $id,
                    'post_title'   => $title,
                    'post_content' => $html,
                    'post_status'  => 'publish',
                ) );
            } else {
                $id = (int) wp_insert_post( array(
                    'post_type'    => 'page',
                    'post_status'  => 'publish',
                    'post_title'   => $title,
                    'post_name'    => $slug,
                    'post_content' => $html,
                ) );
            }
            if ( $id > 0 && $seo_desc ) {
                update_post_meta( $id, '_sse_seo_desc', $seo_desc );
            }
            return $id;
        };

        $w_open  = '<div style="max-width:900px;margin:24px auto 60px;line-height:1.8;color:#374151;font-size:15px;">';
        $w_close = '</div>';

        $p_privacy = $ensure_page(
            'chinh-sach-bao-mat',
            'Chính sách bảo mật',
            $w_open
            . '<p><strong>SunShineEyes</strong> cam kết bảo mật tuyệt đối thông tin cá nhân của khách hàng khi tham khảo sản phẩm, đặt mua kính và sử dụng trợ lý tư vấn trên website.</p>'
            . '<h2 style="font-size:20px;color:#111827;margin:24px 0 10px;">1. Thông tin thu thập</h2>'
            . '<p>Chúng tôi chỉ thu thập các thông tin cần thiết để xác nhận đơn hàng, giao hàng và hỗ trợ bảo hành gồm: Họ tên, Số điện thoại, Địa chỉ giao nhận, Email và thông số độ cận/loạn (nếu có yêu cầu cắt tròng).</p>'
            . '<h2 style="font-size:20px;color:#111827;margin:24px 0 10px;">2. Cam kết bảo vệ dữ liệu</h2>'
            . '<p>Thông tin khách hàng chỉ dùng nội bộ và chia sẻ tối thiểu cho đơn vị vận chuyển (GHTK, GHN, Viettel Post) để giao hàng. Mọi thắc mắc vui lòng liên hệ Hotline <strong>(084) 345 424 264</strong> hoặc cửa hàng <strong>69 Đặng Thùy Trâm, Phường Bình Lợi, TP. Hồ Chí Minh</strong>.</p>'
            . $w_close,
            'Chính sách bảo mật thông tin khách hàng khi mua kính cận, kính mát và kính chống nắng tại SunShineEyes.'
        );
        if ( $p_privacy > 0 ) {
            update_option( 'wp_page_for_privacy_policy', $p_privacy );
        }

        $p_return = $ensure_page(
            'chinh-sach-doi-tra',
            'Chính sách đổi trả',
            $w_open
            . '<p><strong>SunShineEyes</strong> áp dụng chính sách đổi trả linh hoạt và bảo hành minh bạch cho mọi đơn hàng trên toàn quốc.</p>'
            . '<h2 style="font-size:20px;color:#111827;margin:24px 0 10px;">1. Đổi trả miễn phí trong 7 ngày</h2>'
            . '<p>Hỗ trợ đổi mẫu hoặc hoàn tiền trong vòng <strong>07 ngày</strong> kể từ ngày nhận hàng nếu sản phẩm có lỗi sản xuất hoặc đeo chưa phù hợp dáng mặt (kính còn nguyên vẹn, chưa cắt tròng theo độ riêng và đủ hộp, khăn).</p>'
            . '<h2 style="font-size:20px;color:#111827;margin:24px 0 10px;">2. Bảo hành gọng 12 tháng &amp; chăm sóc trọn đời</h2>'
            . '<p>Bảo hành kỹ thuật gọng kính <strong>12 tháng</strong>, miễn phí vệ sinh siêu âm và căn chỉnh form kính tại <strong>69 Đặng Thùy Trâm, Phường Bình Lợi, TP. Hồ Chí Minh</strong>. Hotline: <strong>(084) 345 424 264</strong>.</p>'
            . $w_close,
            'Chính sách đổi trả miễn phí trong 7 ngày và bảo hành gọng kính 12 tháng chính hãng tại SunShineEyes.'
        );

        $p_terms = $ensure_page(
            'dieu-khoan-dich-vu',
            'Điều khoản dịch vụ',
            $w_open
            . '<p>Khi truy cập và đặt mua sản phẩm tại website <strong>SunShineEyes</strong>, quý khách đồng ý với các quy định đặt hàng, thanh toán và giao nhận dưới đây.</p>'
            . '<h2 style="font-size:20px;color:#111827;margin:24px 0 10px;">1. Giá bán &amp; Thanh toán</h2>'
            . '<p>Giá được niêm yết rõ theo từng tùy chọn loại kính (<strong>Kính mát</strong>, <strong>Kính chống nắng</strong>, <strong>Kính cận</strong>). Hỗ trợ thanh toán COD có đồng kiểm, chuyển khoản QR tự động và thẻ quốc tế.</p>'
            . '<h2 style="font-size:20px;color:#111827;margin:24px 0 10px;">2. Vận chuyển &amp; Hỗ trợ</h2>'
            . '<p>Miễn phí vận chuyển cho đơn từ <strong>500.000 ₫</strong>. Liên hệ hỗ trợ qua Hotline <strong>(084) 345 424 264</strong>.</p>'
            . $w_close,
            'Điều khoản dịch vụ, quy định đặt mua, thanh toán và giao nhận mắt kính tại SunShineEyes.'
        );
        if ( $p_terms > 0 ) {
            update_option( 'woocommerce_terms_page_id', $p_terms );
        }

        $p_promo = $ensure_page(
            'khuyen-mai',
            'Khuyến mãi',
            $w_open
            . '<p>Tổng hợp ưu đãi hiện hành tại <strong>SunShineEyes</strong>: Freeship toàn quốc cho đơn hàng từ <strong>500.000 ₫</strong>, tặng kèm hộp cứng cao cấp và khăn lau microfiber, bảo hành gọng 12 tháng.</p>'
            . '[products limit="8" columns="4" orderby="popularity"]'
            . $w_close,
            'Khuyến mãi và ưu đãi mắt kính SunShineEyes: Freeship đơn từ 500.000đ, tặng đủ phụ kiện kính.'
        );

        $p_sitemap = $ensure_page(
            'so-do-trang',
            'Sơ đồ trang',
            '[sse_html_sitemap]',
            'Sơ đồ trang web SunShineEyes: truy cập nhanh danh mục, sản phẩm kính và bài viết.'
        );

        $blog_id = (int) get_option( 'page_for_posts' );
        if ( $blog_id <= 0 || get_post_status( $blog_id ) !== 'publish' ) {
            $blog_id = $ensure_page( 'tin-tuc', 'Tin tức mới', '', 'Tin tức và cẩm nang chọn kính mắt SunShineEyes.' );
            if ( $blog_id > 0 ) {
                update_option( 'page_for_posts', $blog_id );
            }
        }

        $shop_u = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/cua-hang/' );
        $cat_u  = function ( $slug ) use ( $shop_u ) {
            $t = get_term_by( 'slug', $slug, 'product_cat' );
            if ( $t && ! is_wp_error( $t ) ) {
                $l = get_term_link( $t );
                if ( ! is_wp_error( $l ) ) {
                    return $l;
                }
            }
            return $shop_u;
        };

        $about_pg   = get_page_by_path( 've-chung-toi' ) ?: ( get_page_by_path( 'about-us-3' ) ?: get_page_by_path( 'about-us' ) );
        $contact_pg = get_page_by_path( 'lien-he' ) ?: ( get_page_by_path( 'contact-us' ) ?: get_page_by_path( 'contact-us-2' ) );

        $policy_links = array(
            array( 'title' => 'Chính sách bảo mật', 'url' => get_permalink( $p_privacy ) ),
            array( 'title' => 'Chính sách đổi trả', 'url' => get_permalink( $p_return ) ),
            array( 'title' => 'Điều khoản dịch vụ', 'url' => get_permalink( $p_terms ) ),
            array( 'title' => 'Liên hệ',            'url' => $contact_pg ? get_permalink( $contact_pg->ID ) : home_url( '/lien-he/' ) ),
            array( 'title' => 'Tin tức mới',        'url' => get_permalink( $blog_id ) ),
            array( 'title' => 'Sơ đồ trang',        'url' => get_permalink( $p_sitemap ) ),
        );

        $cat_links = array(
            array( 'title' => 'Kính cận',        'url' => $cat_u( 'kinh-can' ) ),
            array( 'title' => 'Kính mát',        'url' => $cat_u( 'kinh-mat' ) ),
            array( 'title' => 'Kính chống nắng', 'url' => $cat_u( 'kinh-chong-nang' ) ),
            array( 'title' => 'Bộ sưu tập mới',  'url' => add_query_arg( 'orderby', 'date', $shop_u ) ),
            array( 'title' => 'Khuyến mãi',      'url' => get_permalink( $p_promo ) ),
            array( 'title' => 'Về chúng tôi',    'url' => $about_pg ? get_permalink( $about_pg->ID ) : home_url( '/ve-chung-toi/' ) ),
        );

        $build_ul = function ( $links ) {
            $h = '<ul class="menu">';
            foreach ( $links as $lk ) {
                $h .= '<li><a href="' . esc_url( $lk['url'] ) . '">' . esc_html( $lk['title'] ) . '</a></li>';
            }
            return $h . '</ul>';
        };

        foreach ( wp_get_nav_menus() as $menu ) {
            $items = wp_get_nav_menu_items( $menu->term_id );
            if ( ! $items ) {
                continue;
            }
            $txt = '';
            foreach ( $items as $it ) {
                $txt .= ' ' . mb_strtolower( $it->title, 'UTF-8' );
            }
            $target = null;
            if ( strpos( $txt, 'chính sách bảo mật' ) !== false || strpos( $txt, 'sơ đồ trang' ) !== false ) {
                $target = $policy_links;
            } elseif ( strpos( $txt, 'instagram' ) !== false || strpos( $txt, 'thời trang nữ' ) !== false ) {
                $target = $cat_links;
            }
            if ( $target ) {
                foreach ( $items as $it ) {
                    wp_delete_post( $it->ID, true );
                }
                $pos = 1;
                foreach ( $target as $lk ) {
                    wp_update_nav_menu_item( $menu->term_id, 0, array(
                        'menu-item-title'    => $lk['title'],
                        'menu-item-url'      => $lk['url'],
                        'menu-item-status'   => 'publish',
                        'menu-item-position' => $pos++,
                    ) );
                }
            }
        }

        foreach ( array( 'widget_text', 'widget_custom_html', 'widget_block' ) as $wopt ) {
            $ws = get_option( $wopt, array() );
            if ( ! is_array( $ws ) ) {
                continue;
            }
            $ch = false;
            foreach ( $ws as &$w ) {
                if ( ! is_array( $w ) ) {
                    continue;
                }
                foreach ( array( 'content', 'text' ) as $f ) {
                    if ( empty( $w[ $f ] ) || ! is_string( $w[ $f ] ) ) {
                        continue;
                    }
                    $low = mb_strtolower( $w[ $f ], 'UTF-8' );
                    $ul  = null;
                    if ( strpos( $low, 'chính sách bảo mật' ) !== false || strpos( $low, 'sơ đồ trang' ) !== false ) {
                        $ul = $policy_links;
                    } elseif ( strpos( $low, 'instagram' ) !== false || strpos( $low, 'thời trang nữ' ) !== false ) {
                        $ul = $cat_links;
                    }
                    if ( $ul ) {
                        $html_ul = $build_ul( $ul );
                        $w[ $f ] = preg_match( '/<ul[\s\S]*?<\/ul>/i', $w[ $f ] )
                            ? preg_replace( '/<ul[\s\S]*?<\/ul>/i', $html_ul, $w[ $f ], 1 )
                            : $w[ $f ] . $html_ul;
                        $ch = true;
                    }
                }
            }
            unset( $w );
            if ( $ch ) {
                update_option( $wopt, $ws );
            }
        }

        $el_changed = 0;
        $walk_ft    = function ( &$node ) use ( &$walk_ft, $policy_links, $cat_links, $build_ul, &$el_changed ) {
            if ( ! is_array( $node ) ) {
                return;
            }
            if ( isset( $node['widgetType'], $node['settings'] ) && is_array( $node['settings'] ) ) {
                $wt        = $node['widgetType'];
                $raw       = mb_strtolower( wp_json_encode( $node['settings'], JSON_UNESCAPED_UNICODE ), 'UTF-8' );
                $is_policy = strpos( $raw, 'chính sách bảo mật' ) !== false || strpos( $raw, 'điều khoản dịch vụ' ) !== false;
                $is_cats   = strpos( $raw, 'instagram' ) !== false || strpos( $raw, 'thời trang nữ' ) !== false;

                if ( $is_policy || $is_cats ) {
                    $links = $is_policy ? $policy_links : $cat_links;
                    if ( $wt === 'wd_extra_menu_list' && isset( $node['settings']['menu_items_repeater'] ) ) {
                        $rep = array();
                        foreach ( $links as $i => $lk ) {
                            $rep[] = array(
                                '_id'   => 'sse_ft_' . ( $is_policy ? 'p' : 'c' ) . $i,
                                'title' => $lk['title'],
                                'link'  => array( 'url' => $lk['url'], 'is_external' => '', 'nofollow' => '' ),
                            );
                        }
                        $node['settings']['menu_items_repeater'] = $rep;
                        $el_changed++;
                    } elseif ( $wt === 'icon-list' && isset( $node['settings']['icon_list'] ) ) {
                        $rep = array();
                        foreach ( $links as $i => $lk ) {
                            $rep[] = array(
                                '_id'  => 'sse_il_' . ( $is_policy ? 'p' : 'c' ) . $i,
                                'text' => $lk['title'],
                                'link' => array( 'url' => $lk['url'], 'is_external' => '', 'nofollow' => '' ),
                            );
                        }
                        $node['settings']['icon_list'] = $rep;
                        $el_changed++;
                    } elseif ( isset( $node['settings']['editor'] ) && is_string( $node['settings']['editor'] ) ) {
                        $node['settings']['editor'] = $build_ul( $links );
                        $el_changed++;
                    } elseif ( isset( $node['settings']['text'] ) && is_string( $node['settings']['text'] ) ) {
                        $node['settings']['text'] = $build_ul( $links );
                        $el_changed++;
                    }
                }
            }
            if ( isset( $node['elements'] ) && is_array( $node['elements'] ) ) {
                foreach ( $node['elements'] as &$child ) {
                    $walk_ft( $child );
                }
                unset( $child );
            }
        };

        $blocks = get_posts( array( 'post_type' => 'cms_block', 'post_status' => 'publish', 'posts_per_page' => -1, 'no_found_rows' => true ) );
        foreach ( $blocks as $blk ) {
            $raw_el = (string) get_post_meta( $blk->ID, '_elementor_data', true );
            if ( $raw_el === '' ) {
                continue;
            }
            $low_el = mb_strtolower( $raw_el, 'UTF-8' );
            if ( strpos( $low_el, 'chính sách bảo mật' ) === false && strpos( $low_el, 'instagram' ) === false && strpos( $low_el, 'thời trang nữ' ) === false ) {
                continue;
            }
            $dec = json_decode( $raw_el, true );
            if ( is_array( $dec ) ) {
                $el_changed = 0;
                foreach ( $dec as &$sec ) {
                    $walk_ft( $sec );
                }
                unset( $sec );
                if ( $el_changed > 0 ) {
                    update_post_meta( $blk->ID, '_elementor_data', wp_slash( wp_json_encode( $dec, JSON_UNESCAPED_UNICODE ) ) );
                    delete_post_meta( $blk->ID, '_elementor_css' );
                }
            }
        }

        if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }
        $need_flush = true;
        update_option( 'sse_footer_pages_fixed_v6', 'done' );
    }

    // 11B. Trang Yêu thích & So sánh
    if ( get_option( 'sse_wishlist_compare_fixed_v1' ) !== 'done' ) {
        $ensure_tool_page = function ( $slug, $title, $shortcode ) {
            $pg = get_page_by_path( $slug );
            if ( $pg && $pg->post_status === 'publish' ) {
                if ( strpos( (string) $pg->post_content, $shortcode ) === false ) {
                    wp_update_post( array( 'ID' => (int) $pg->ID, 'post_content' => $shortcode ) );
                }
                return (int) $pg->ID;
            }
            return (int) wp_insert_post( array(
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => $title,
                'post_name'    => $slug,
                'post_content' => $shortcode,
            ) );
        };

        $wishlist_id = $ensure_tool_page( 'danh-sach-yeu-thich', 'Danh sách yêu thích', '[woodmart_wishlist]' );
        $compare_id  = $ensure_tool_page( 'so-sanh-san-pham', 'So sánh sản phẩm', '[woodmart_compare]' );

        sse_update_woodmart_options( function ( $opts, $is_preset ) use ( $wishlist_id, $compare_id ) {
            $changed = false;
            if ( $wishlist_id > 0 && ( ! $is_preset || isset( $opts['wishlist_page'] ) ) ) {
                if ( ! $is_preset ) {
                    $opts['wishlist'] = '1';
                }
                $opts['wishlist_page'] = (string) $wishlist_id;
                $changed               = true;
            }
            if ( $compare_id > 0 && ( ! $is_preset || isset( $opts['compare_page'] ) ) ) {
                if ( ! $is_preset ) {
                    $opts['compare'] = '1';
                }
                $opts['compare_page'] = (string) $compare_id;
                $changed              = true;
            }
            return $changed ? $opts : null;
        } );

        $need_flush = true;
        update_option( 'sse_wishlist_compare_fixed_v1', 'done' );
    }

    // 11C. Chính sách quyền riêng tư WooCommerce & 4 mã giảm giá
    if ( get_option( 'sse_coupons_privacy_v1' ) !== 'done' ) {
        update_option(
            'woocommerce_checkout_privacy_policy_text',
            'Thông tin cá nhân của bạn sẽ được sử dụng để xử lý đơn hàng, hỗ trợ trải nghiệm trên website và cho các mục đích khác được mô tả trong [privacy_policy].'
        );
        update_option(
            'woocommerce_registration_privacy_policy_text',
            'Thông tin cá nhân của bạn sẽ được sử dụng để hỗ trợ trải nghiệm trên website, quản lý quyền truy cập tài khoản và cho các mục đích khác được mô tả trong [privacy_policy].'
        );
        update_option( 'woocommerce_enable_coupons', 'yes' );

        if ( class_exists( 'WC_Coupon' ) ) {
            $coupons = array(
                array( 'code' => 'SUNSHINE10',  'type' => 'percent',    'amount' => '10',     'min' => '300000', 'free' => false, 'desc' => 'Giảm 10% cho đơn hàng từ 300.000 ₫ tại SunShineEyes' ),
                array( 'code' => 'CHAOBAN50K',  'type' => 'fixed_cart', 'amount' => '50000',  'min' => '350000', 'free' => false, 'desc' => 'Giảm ngay 50.000 ₫ cho đơn hàng từ 350.000 ₫' ),
                array( 'code' => 'KINHCAN100K', 'type' => 'fixed_cart', 'amount' => '100000', 'min' => '700000', 'free' => false, 'desc' => 'Giảm 100.000 ₫ cho đơn hàng từ 700.000 ₫' ),
                array( 'code' => 'FREESHIP30K', 'type' => 'fixed_cart', 'amount' => '30000',  'min' => '199000', 'free' => true,  'desc' => 'Hỗ trợ 30.000 ₫ phí vận chuyển cho đơn từ 199.000 ₫' ),
            );
            foreach ( $coupons as $c ) {
                if ( function_exists( 'wc_get_coupon_id_by_code' ) && wc_get_coupon_id_by_code( $c['code'] ) > 0 ) {
                    continue;
                }
                $coupon = new WC_Coupon();
                $coupon->set_code( $c['code'] );
                $coupon->set_discount_type( $c['type'] );
                $coupon->set_amount( $c['amount'] );
                $coupon->set_minimum_amount( $c['min'] );
                $coupon->set_free_shipping( $c['free'] );
                $coupon->set_individual_use( true );
                $coupon->set_description( $c['desc'] );
                $coupon->save();
            }
        }
        update_option( 'sse_coupons_privacy_v1', 'done' );
    }

    // 11D. Nhãn giảm giá -15% xen kẽ
    if ( get_option( 'sse_sale_15_applied_v1' ) !== 'done' && function_exists( 'wc_get_product' ) ) {
        sse_update_woodmart_options( function ( $opts, $is_preset ) {
            if ( ! $is_preset || isset( $opts['percentage_label'] ) ) {
                $opts['percentage_label'] = '1';
                return $opts;
            }
            return null;
        } );

        $products = get_posts( array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => 50,
            'orderby'        => 'menu_order date',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        ) );

        $count = 0;
        foreach ( $products as $p ) {
            if ( sse_is_demo_furniture_title( $p->post_title ) || ( ++$count % 2 === 0 ) ) {
                continue;
            }
            $prod = wc_get_product( $p->ID );
            if ( ! $prod ) {
                continue;
            }
            if ( $prod->is_type( 'variable' ) ) {
                foreach ( $prod->get_children() as $vid ) {
                    $v    = wc_get_product( $vid );
                    $sale = $v ? (float) $v->get_price() : 0;
                    if ( $sale > 0 ) {
                        $regular = ceil( ( $sale / 0.85 ) / 1000 ) * 1000;
                        $v->set_regular_price( (string) $regular );
                        $v->set_sale_price( (string) $sale );
                        $v->set_price( (string) $sale );
                        $v->save();
                    }
                }
                if ( class_exists( 'WC_Product_Variable' ) ) {
                    WC_Product_Variable::sync( $p->ID );
                }
                wc_delete_product_transients( $p->ID );
            } elseif ( $prod->is_type( 'simple' ) ) {
                $sale = (float) $prod->get_price();
                if ( $sale > 0 ) {
                    $regular = ceil( ( $sale / 0.85 ) / 1000 ) * 1000;
                    $prod->set_regular_price( (string) $regular );
                    $prod->set_sale_price( (string) $sale );
                    $prod->set_price( (string) $sale );
                    $prod->save();
                    wc_delete_product_transients( $p->ID );
                }
            }
        }
        delete_transient( 'wc_products_onsale' );
        update_option( 'sse_sale_15_applied_v1', 'done' );
    }

    // 11E. Việt hóa đoạn mô tả đăng ký trong cấu hình WoodMart
    if ( get_option( 'sse_myaccount_vn_v1' ) !== 'done' ) {
        $vn_reg_text = 'Đăng ký tài khoản tại SunShineEyes giúp bạn theo dõi trạng thái và lịch sử đơn hàng dễ dàng. Chỉ cần điền thông tin bên cạnh, chúng tôi sẽ tạo tài khoản nhanh chóng để việc mua sắm của bạn tiện lợi hơn.';
        sse_update_woodmart_options( function ( $opts, $is_preset ) use ( $vn_reg_text ) {
            $changed = false;
            if ( ! $is_preset && ( empty( $opts['reg_text'] ) || stripos( (string) $opts['reg_text'], 'Registering for this site' ) !== false ) ) {
                $opts['reg_text'] = $vn_reg_text;
                $changed          = true;
            }
            foreach ( array( 'reg_text', 'login_text' ) as $k ) {
                if ( ! empty( $opts[ $k ] ) && stripos( (string) $opts[ $k ], 'Registering for this site' ) !== false ) {
                    $opts[ $k ] = $vn_reg_text;
                    $changed    = true;
                }
            }
            return $changed ? $opts : null;
        } );
        update_option( 'sse_myaccount_vn_v1', 'done' );
    }

    // 11F. Xóa khối demo "PINCH MODERN LIGHTING / Sociosqu Etiam" khỏi database sản phẩm
    if ( get_option( 'sse_remove_lighting_demo_v1' ) !== 'done' ) {
        $pattern       = '/pinch\s+modern|sociosqu\s+etiam|facilisi\s+sociis\s+eget\s+molestie/i';
        $bad_block_ids = array();

        $all_blocks = get_posts( array(
            'post_type'      => 'cms_block',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'no_found_rows'  => true,
        ) );

        foreach ( $all_blocks as $blk ) {
            $el_data = (string) get_post_meta( $blk->ID, '_elementor_data', true );
            $blob    = $blk->post_title . ' ' . $blk->post_content . ' ' . $el_data;
            if ( preg_match( $pattern, $blob ) ) {
                $bad_block_ids[] = (string) $blk->ID;
            }
        }

        $prod_ids = get_posts( array(
            'post_type'      => 'product',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ) );

        foreach ( $prod_ids as $pid ) {
            $extra = get_post_meta( $pid, '_woodmart_extra_content', true );
            if ( $extra !== '' && ( in_array( (string) $extra, $bad_block_ids, true ) || preg_match( $pattern, (string) $extra ) ) ) {
                delete_post_meta( $pid, '_woodmart_extra_content' );
                delete_post_meta( $pid, '_woodmart_extra_position' );
                if ( function_exists( 'wc_delete_product_transients' ) ) {
                    wc_delete_product_transients( $pid );
                }
            }

            if ( ! empty( $bad_block_ids ) ) {
                $content = (string) get_post_field( 'post_content', $pid );
                $new_cnt = $content;
                foreach ( $bad_block_ids as $bid ) {
                    $new_cnt = preg_replace( '/\[html_block\s+[^\]]*id=["\']?' . preg_quote( $bid, '/' ) . '["\']?[^\]]*\]/i', '', $new_cnt );
                }
                if ( $new_cnt !== $content ) {
                    wp_update_post( array(
                        'ID'           => $pid,
                        'post_content' => trim( $new_cnt ),
                    ) );
                }
            }
        }

        update_option( 'sse_remove_lighting_demo_v1', 'done' );
    }

    // 11G. Bật slider xem nhiều góc ảnh (1 ảnh chính + ảnh thu nhỏ phía dưới + zoom)
    if ( get_option( 'sse_gallery_slider_v1' ) !== 'done' ) {
        sse_update_woodmart_options( function ( $opts, $is_preset ) {
            if ( ! $is_preset || isset( $opts['thums_position'] ) ) {
                $opts['thums_position']  = 'bottom';
                $opts['image_action']    = 'zoom';
                $opts['photoswipe_icon'] = '1';
                return $opts;
            }
            return null;
        } );
        update_option( 'sse_gallery_slider_v1', 'done' );
    }

    if ( $need_flush ) {
        flush_rewrite_rules( false );
    }
}, 25 );