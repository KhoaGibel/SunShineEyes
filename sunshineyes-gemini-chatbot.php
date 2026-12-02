<?php
/**
 * Plugin Name: SunShineEyes Gemini Chatbot
 * Description: Trợ lý tư vấn mắt kính SunShineEyes sử dụng Gemini API, tự động đồng bộ catalog WooCommerce và tự chuyển model dự phòng khi quá tải.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SSE_GEMINI_OPTION_KEY', 'sse_gemini_api_key' );
define( 'SSE_GEMINI_MODEL_KEY', 'sse_gemini_model' );

// 1. Trang cấu hình Gemini API Key trong WordPress Admin (Cài đặt -> Chatbot AI Gemini)
add_action( 'admin_menu', function () {
    add_options_page(
        'Chatbot AI Gemini',
        'Chatbot AI Gemini',
        'manage_options',
        'sunshineyes-gemini-chatbot',
        'sse_render_gemini_settings_page'
    );
} );

add_action( 'admin_init', function () {
    register_setting( 'sse_gemini_settings_group', SSE_GEMINI_OPTION_KEY, array(
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    register_setting( 'sse_gemini_settings_group', SSE_GEMINI_MODEL_KEY, array(
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
} );

function sse_normalize_gemini_model( $model ) {
    $model = trim( (string) $model );
    $deprecated = array( '', 'gemini-2.0-flash', 'gemini-2.5-flash', 'gemini-3.5-flash', 'gemini-3.1-pro-preview' );
    if ( in_array( $model, $deprecated, true ) ) {
        return 'gemini-3.5-flash-lite';
    }
    return $model;
}

function sse_render_gemini_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $api_key = (string) get_option( SSE_GEMINI_OPTION_KEY, '' );
    $model   = sse_normalize_gemini_model( get_option( SSE_GEMINI_MODEL_KEY, 'gemini-3.5-flash-lite' ) );
    ?>
    <div class="wrap">
      <h1>Cấu hình Trợ lý tư vấn Gemini — SunShineEyes</h1>
      <p>Nhập Gemini API Key (lấy tại Google AI Studio) để kích hoạt tư vấn sản phẩm tự động trên website.</p>
      <form method="post" action="options.php">
        <?php settings_fields( 'sse_gemini_settings_group' ); ?>
        <table class="form-table" role="presentation">
          <tr>
            <th scope="row"><label for="sse_gemini_api_key">Gemini API Key</label></th>
            <td>
              <input type="password" id="sse_gemini_api_key" name="<?php echo esc_attr( SSE_GEMINI_OPTION_KEY ); ?>" value="<?php echo esc_attr( $api_key ); ?>" class="regular-text" autocomplete="off" placeholder="AIzaSy...">
              <p class="description">Key được lưu an toàn phía máy chủ WordPress, không hiển thị công khai ở mã nguồn trình duyệt.</p>
            </td>
          </tr>
          <tr>
            <th scope="row"><label for="sse_gemini_model">Model Gemini ưu tiên</label></th>
            <td>
              <select id="sse_gemini_model" name="<?php echo esc_attr( SSE_GEMINI_MODEL_KEY ); ?>">
                <option value="gemini-3.5-flash-lite" <?php selected( $model, 'gemini-3.5-flash-lite' ); ?>>gemini-3.5-flash-lite (Khuyên dùng cho chatbot — nhanh, ít quá tải)</option>
                <option value="gemini-4-hydrogen" <?php selected( $model, 'gemini-4-hydrogen' ); ?>>gemini-4-hydrogen (Gemini 4 mới nhất — nhanh, thông minh)</option>
                <option value="gemini-3.6-flash" <?php selected( $model, 'gemini-3.6-flash' ); ?>>gemini-3.6-flash (Ổn định)</option>
                <option value="gemini-2.5-flash-lite" <?php selected( $model, 'gemini-2.5-flash-lite' ); ?>>gemini-2.5-flash-lite (Dự phòng nhẹ)</option>
                <option value="gemini-3.8-flash" <?php selected( $model, 'gemini-3.8-flash' ); ?>>gemini-3.8-flash (Nặng hơn, dễ gặp high demand giờ cao điểm)</option>
                <option value="gemini-4-argon" <?php selected( $model, 'gemini-4-argon' ); ?>>gemini-4-argon</option>
              </select>
              <p class="description">Nếu model ưu tiên đang quá tải (503 high demand), hệ thống sẽ tự động chuyển lần lượt sang các model dự phòng khác.</p>
            </td>
          </tr>
        </table>
        <?php submit_button( 'Lưu cấu hình Chatbot' ); ?>
      </form>
    </div>
    <?php
}

// 2. Gom dữ liệu sản phẩm thật từ WooCommerce để làm ngữ cảnh cho Gemini
function sse_build_eyewear_catalog_context() {
    $lines = array();

    if ( function_exists( 'wc_get_product' ) ) {
        $products = get_posts( array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => 40,
            'orderby'        => 'menu_order title',
            'order'          => 'ASC',
        ) );

        foreach ( $products as $p ) {
            $pt_low = mb_strtolower( $p->post_title, 'UTF-8' );
            if ( strpos( $pt_low, 'chair' ) !== false || strpos( $pt_low, 'wooden' ) !== false || strpos( $pt_low, 'table' ) !== false ) {
                continue;
            }

            $prod = wc_get_product( $p->ID );
            if ( ! $prod ) {
                continue;
            }

            $cats    = wp_get_post_terms( $p->ID, 'product_cat', array( 'fields' => 'names' ) );
            $cat_str = ( ! is_wp_error( $cats ) && ! empty( $cats ) ) ? implode( ', ', $cats ) : 'Mắt kính';

            $price_info = '';
            if ( $prod->is_type( 'variable' ) ) {
                $var_parts = array();
                foreach ( $prod->get_children() as $vid ) {
                    $v = wc_get_product( $vid );
                    if ( ! $v ) {
                        continue;
                    }
                    $attrs  = $v->get_attributes();
                    $label  = ! empty( $attrs ) ? implode( ' / ', array_values( $attrs ) ) : 'Tùy chọn';
                    $vprice = $v->get_price();
                    if ( $vprice !== '' ) {
                        $var_parts[] = $label . ': ' . number_format( (float) $vprice, 0, ',', '.' ) . ' ₫';
                    }
                }
                if ( ! empty( $var_parts ) ) {
                    $price_info = implode( '; ', $var_parts );
                }
            }

            if ( $price_info === '' ) {
                $p_val      = $prod->get_price();
                $price_info = ( $p_val !== '' ) ? number_format( (float) $p_val, 0, ',', '.' ) . ' ₫' : 'Liên hệ';
            }

            $sku   = $prod->get_sku() ? $prod->get_sku() : 'SSE-' . $p->ID;
            $url   = get_permalink( $p->ID );
            $short = wp_trim_words( wp_strip_all_tags( $p->post_excerpt ? $p->post_excerpt : $p->post_content ), 22, '...' );

            $lines[] = "- {$p->post_title} [SKU: {$sku} | Danh mục: {$cat_str}] | Giá: {$price_info} | Mô tả: {$short} | Link: {$url}";
        }
    }

    if ( empty( $lines ) ) {
        return "Danh mục chính: Kính cận, Kính mát, Kính chống nắng. Mức giá tham khảo: Kính mát từ 199.000 ₫, Kính chống nắng từ 350.000 ₫, Kính cận từ 500.000 ₫.";
    }

    return implode( "\n", $lines );
}

// 3. Endpoint AJAX xử lý tin nhắn gửi lên Gemini API (lọc lạc đề & tự chuyển model dự phòng)
function sse_handle_gemini_chat_ajax() {
    check_ajax_referer( 'sse_gemini_chat_nonce', 'nonce' );

    if ( function_exists( 'set_time_limit' ) ) {
        @set_time_limit( 90 );
    }

    $message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
    $message = trim( $message );
    if ( $message === '' ) {
        wp_send_json_error( array( 'reply' => 'Bạn hãy nhập câu hỏi để mình tư vấn chọn kính nhé.' ) );
    }

    // Lớp lọc nhanh các chủ đề lạc đề phổ biến trước khi gọi API
    $msg_low          = mb_strtolower( $message, 'UTF-8' );
    $eyewear_keywords = array(
        'kính', 'gọng', 'tròng', 'cận', 'loạn', 'viễn', 'mát', 'nắng', 'uv',
        'mặt tròn', 'mặt vuông', 'mặt dài', 'mặt trái xoan', 'dáng mặt', 'độ cận',
        'giá', 'bao nhiêu', 'mua', 'đặt', 'ship', 'giao hàng', 'đổi trả',
        'bảo hành', 'địa chỉ', 'hotline', 'sunshineeyes', 'khuyến mãi', 'tư vấn',
        'mã giảm giá', 'voucher', 'coupon', 'ưu đãi', 'thanh toán', 'cod', 'qr', 'visa'
    );
    $has_eyewear_intent = false;
    foreach ( $eyewear_keywords as $kw ) {
        if ( mb_strpos( $msg_low, $kw, 0, 'UTF-8' ) !== false ) {
            $has_eyewear_intent = true;
            break;
        }
    }
    $offtopic_patterns = array(
        'thời tiết', 'bóng đá', 'chính trị', 'tình yêu', 'kể chuyện', 'nấu ăn',
        'code ', 'python', 'javascript', 'bài tập', 'toán lý hóa', 'chứng khoán', 'bitcoin'
    );
    $is_offtopic = false;
    foreach ( $offtopic_patterns as $ot ) {
        if ( mb_strpos( $msg_low, $ot, 0, 'UTF-8' ) !== false ) {
            $is_offtopic = true;
            break;
        }
    }
    if ( ! $has_eyewear_intent && $is_offtopic ) {
        wp_send_json_success( array(
            'reply' => 'Mình là trợ lý của **SunShineEyes** nên chỉ hỗ trợ tư vấn gọng kính cận, kính mát, kính chống nắng, chọn kính theo dáng mặt và chính sách cửa hàng. Bạn đang cần tìm mẫu kính nào cho mình nhé?'
        ) );
    }

    $api_key = trim( (string) get_option( SSE_GEMINI_OPTION_KEY, '' ) );
    if ( $api_key === '' && defined( 'SSE_GEMINI_API_KEY' ) && SSE_GEMINI_API_KEY ) {
        $api_key = trim( (string) SSE_GEMINI_API_KEY );
    }

    if ( $api_key === '' ) {
        wp_send_json_error( array(
            'reply' => 'Hệ thống tư vấn chưa được cấu hình Gemini API Key. Bạn hãy vào Cài đặt -> Chatbot AI Gemini trong trang quản trị để dán API Key nhé.'
        ) );
    }

    $model = sse_normalize_gemini_model( get_option( SSE_GEMINI_MODEL_KEY, 'gemini-3.5-flash-lite' ) );

    $history_raw = isset( $_POST['history'] ) ? wp_unslash( $_POST['history'] ) : '[]';
    $history_arr = json_decode( $history_raw, true );
    $contents    = array();

    if ( is_array( $history_arr ) ) {
        $slice = array_slice( $history_arr, -6 );
        foreach ( $slice as $turn ) {
            if ( ! is_array( $turn ) || empty( $turn['text'] ) || empty( $turn['role'] ) ) {
                continue;
            }
            $role       = ( $turn['role'] === 'model' ) ? 'model' : 'user';
            $contents[] = array(
                'role'  => $role,
                'parts' => array( array( 'text' => sanitize_textarea_field( (string) $turn['text'] ) ) ),
            );
        }
    }

    $contents[] = array(
        'role'  => 'user',
        'parts' => array( array( 'text' => $message ) ),
    );

    $catalog_ctx   = sse_build_eyewear_catalog_context();
    $system_prompt = "Bạn là trợ lý tư vấn mắt kính chuyên nghiệp của cửa hàng SunShineEyes tại TP. Hồ Chí Minh.\n"
        . "Thông tin cửa hàng:\n"
        . "- Địa chỉ: 69 Đặng Thùy Trâm, Phường Bình Lợi, TP. Hồ Chí Minh\n"
        . "- Hotline / Fax: (084) 345 424 264\n"
        . "- Danh mục sản phẩm: Kính cận, Kính mát, Kính chống nắng\n"
        . "- Thanh toán: Hỗ trợ COD (kiểm tra hàng trước khi trả tiền), Chuyển khoản QR tự động (VietQR) và Thẻ Visa/Mastercard.\n"
        . "- Mã ưu đãi hiện có: SUNSHINE10 (giảm 10% đơn từ 300.000 ₫), CHAOBAN50K (giảm 50.000 ₫ đơn từ 350.000 ₫), KINHCAN100K (giảm 100.000 ₫ đơn từ 700.000 ₫), FREESHIP30K (giảm 30.000 ₫ phí ship đơn từ 199.000 ₫).\n"
        . "- Chính sách: Đổi trả miễn phí trong 7 ngày, bảo hành gọng 12 tháng, miễn phí vệ sinh siêu âm & căn chỉnh gọng trọn đời; Freeship đơn từ 500.000 ₫.\n\n"
        . "Danh sách sản phẩm hiện có trên website:\n{$catalog_ctx}\n\n"
        . "Quy tắc trả lời:\n"
        . "1. Luôn trả lời bằng tiếng Việt tự nhiên, thân thiện, ngắn gọn và rõ ràng.\n"
        . "2. Khi gợi ý mẫu kính, chỉ dùng đúng tên sản phẩm, mức giá và đường dẫn có trong danh sách trên; định dạng link sản phẩm theo cú pháp [Tên mẫu kính](URL).\n"
        . "3. Nếu khách hỏi dáng mặt (mặt tròn, mặt vuông, mặt trái xoan) hoặc nhu cầu (kính cận, kính mát, kính chống nắng), hãy tư vấn kiểu gọng phù hợp và gợi ý 2–3 mẫu cụ thể.\n"
        . "4. Phạm vi nghiêm ngặt: Chỉ trả lời các nội dung liên quan tới mắt kính, chọn gọng/tròng, dáng mặt, sản phẩm, giá bán, khuyến mãi, mã giảm giá, thanh toán, giao hàng, đổi trả, bảo hành và cửa hàng SunShineEyes. Nếu khách nhắn nội dung không liên quan tới trang web hoặc mắt kính (như giải trí, học tập, thời sự, đời sống ngoài lề...), hãy từ chối khéo trong 1–2 câu ngắn gọn, không trả lời sâu chủ đề đó, và mời khách quay lại hỏi về mắt kính hoặc sản phẩm của SunShineEyes.";

    // Không gửi temperature/top_p/top_k vì đã deprecated trên thế hệ Gemini 3.6+ và 4
    $payload = array(
        'system_instruction' => array(
            'parts' => array( array( 'text' => $system_prompt ) ),
        ),
        'contents'           => $contents,
        'generationConfig'   => array(
            'maxOutputTokens' => 700,
        ),
    );

    // Chuỗi dự phòng dùng các model còn hoạt động, ưu tiên nhóm nhẹ / băng thông cao trước
    $fallback_models = array_values( array_unique( array_filter( array(
        $model,
        'gemini-3.5-flash-lite',
        'gemini-4-hydrogen',
        'gemini-3.6-flash',
        'gemini-2.5-flash-lite',
        'gemini-3.8-flash',
    ) ) ) );

    $reply_text = '';
    $error_log  = array();

    foreach ( $fallback_models as $idx => $try_model ) {
        if ( $idx > 0 ) {
            usleep( 300000 ); // Nghỉ nhẹ 0.3 giây trước khi chuyển model dự phòng
        }

        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $try_model ) . ':generateContent';

        $response = wp_remote_post( $endpoint, array(
            'timeout' => 20,
            'headers' => array(
                'Content-Type'   => 'application/json',
                'x-goog-api-key' => $api_key,
            ),
            'body'    => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE ),
        ) );

        if ( is_wp_error( $response ) ) {
            $error_log[] = $try_model . ': ' . $response->get_error_message();
            continue;
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        $body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

        if ( $code < 200 || $code >= 300 ) {
            $err_msg     = isset( $body['error']['message'] ) ? $body['error']['message'] : "HTTP {$code}";
            $error_log[] = "{$try_model} ({$code}): {$err_msg}";

            // Nếu sai API key hoàn toàn (401/403 API key invalid) thì dừng luôn
            if ( $code === 401 || ( $code === 400 && stripos( $err_msg, 'API key' ) !== false ) ) {
                break;
            }
            // Các lỗi quá tải 503/429/500 hoặc model không hỗ trợ 404/400 -> thử model dự phòng tiếp theo
            continue;
        }

        $candidate_text = '';
        if ( isset( $body['candidates'][0]['content']['parts'] ) && is_array( $body['candidates'][0]['content']['parts'] ) ) {
            foreach ( $body['candidates'][0]['content']['parts'] as $part ) {
                if ( isset( $part['text'] ) ) {
                    $candidate_text .= $part['text'];
                }
            }
        }

        $candidate_text = trim( $candidate_text );
        if ( $candidate_text !== '' ) {
            $reply_text = $candidate_text;
            break;
        }
        $error_log[] = "{$try_model}: phản hồi rỗng";
    }

    if ( $reply_text === '' ) {
        if ( current_user_can( 'manage_options' ) && ! empty( $error_log ) ) {
            $debug_msg = "Tất cả model đều chưa phản hồi (chỉ hiển thị cho Admin):\n- " . implode( "\n- ", $error_log );
            wp_send_json_error( array( 'reply' => $debug_msg ) );
        }
        wp_send_json_error( array(
            'reply' => 'Hiện hệ thống tư vấn đang hơi bận trong giây lát. Bạn vui lòng thử gửi lại sau vài giây hoặc gọi trực tiếp Hotline **(084) 345 424 264** để SunShineEyes hỗ trợ ngay nhé.'
        ) );
    }

    wp_send_json_success( array( 'reply' => $reply_text ) );
}

add_action( 'wp_ajax_sse_gemini_chat', 'sse_handle_gemini_chat_ajax' );
add_action( 'wp_ajax_nopriv_sse_gemini_chat', 'sse_handle_gemini_chat_ajax' );

// 4. Hiển thị khung tư vấn nổi gọn gàng (tự ẩn khi mở Giỏ hàng & không hiển thị chữ AI)
add_action( 'wp_footer', function () {
    if ( is_admin() ) {
        return;
    }
    $ajax_url = admin_url( 'admin-ajax.php' );
    $nonce    = wp_create_nonce( 'sse_gemini_chat_nonce' );
    ?>
    <style id="sse_gemini_chat_ui">
    #sseChatFab{
        position:fixed;right:20px;bottom:20px;z-index:340;
        display:flex;align-items:center;gap:8px;
        background:#5f92c2 !important;color:#fff !important;border:none !important;border-radius:999px !important;
        padding:10px 16px !important;min-height:auto !important;line-height:1.2 !important;
        font-size:13.5px !important;font-weight:600 !important;text-transform:none !important;letter-spacing:0 !important;
        cursor:pointer;box-shadow:0 6px 18px rgba(31,41,55,.16);transition:transform .18s ease,background .18s ease,opacity .2s ease;
    }
    #sseChatFab:hover{background:#4b7fae !important;transform:translateY(-2px)}
    #sseChatPanel{
        display:none;position:fixed;right:20px;bottom:72px;z-index:341;
        width:350px;max-width:calc(100vw - 32px);height:480px;max-height:calc(100vh - 100px);
        background:#fff;border:1px solid #e2e8f0;border-radius:16px;
        box-shadow:0 16px 40px rgba(15,23,42,.16);
        flex-direction:column;overflow:hidden;
    }
    #sseChatPanel.is-open{display:flex}
    /* Tự động ẩn nút & khung chat khi mở ngăn Giỏ hàng hoặc Menu bên của WoodMart */
    body:has(.cart-widget-side.wd-opened, .wd-side-hidden.wd-opened, .wd-close-side-opened) #sseChatFab,
    body:has(.cart-widget-side.wd-opened, .wd-side-hidden.wd-opened, .wd-close-side-opened) #sseChatPanel {
        opacity:0 !important;
        pointer-events:none !important;
        visibility:hidden !important;
    }
    .sse-chat-head{
        background:linear-gradient(135deg,#7caad4,#5f92c2);color:#fff;
        padding:14px 16px;display:flex;align-items:center;justify-content:space-between;
    }
    .sse-chat-head-title{font-size:15px;font-weight:700;line-height:1.25}
    .sse-chat-head-sub{font-size:12px;opacity:.92;margin-top:2px}
    #sseChatClose{
        background:rgba(255,255,255,.22) !important;color:#fff !important;border:none !important;
        width:30px !important;height:30px !important;min-width:30px !important;min-height:30px !important;
        padding:0 !important;border-radius:8px !important;cursor:pointer;
        font-size:18px !important;line-height:1 !important;display:inline-flex !important;
        align-items:center !important;justify-content:center !important;
    }
    #sseChatClose:hover{background:rgba(255,255,255,.35) !important}
    .sse-chat-quick{
        display:flex;flex-wrap:wrap;gap:6px;padding:10px 12px;
        background:#f8fafc;border-bottom:1px solid #eef2f6;
    }
    .sse-qchip{
        background:#fff !important;border:1px solid #d5e2ef !important;color:#334155 !important;
        border-radius:999px !important;padding:6px 12px !important;min-height:auto !important;
        height:auto !important;line-height:1.3 !important;font-size:12px !important;
        font-weight:500 !important;text-transform:none !important;letter-spacing:0 !important;
        cursor:pointer;transition:all .15s ease;box-shadow:none !important;
    }
    .sse-qchip:hover{border-color:#5f92c2 !important;color:#5f92c2 !important;background:#f0f7fd !important}
    .sse-qchip:focus{outline:none !important}
    .sse-chat-msgs{
        flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:10px;
        background:#ffffff;
    }
    .sse-msg{
        max-width:85%;padding:10px 13px;border-radius:12px;font-size:13.5px;line-height:1.55;
        word-break:break-word;
    }
    .sse-msg-bot{
        align-self:flex-start;background:#f1f5f9;color:#1e293b;border-bottom-left-radius:4px;
    }
    .sse-msg-user{
        align-self:flex-end;background:#5f92c2;color:#fff;border-bottom-right-radius:4px;
    }
    .sse-msg-bot a{color:#2563eb;font-weight:600;text-decoration:underline}
    .sse-chat-foot{
        display:flex;gap:8px;padding:10px 12px;border-top:1px solid #e2e8f0;background:#fff;
    }
    #sseChatInput{
        flex:1;border:1px solid #cbd5e1;border-radius:10px;padding:9px 12px;
        font-size:13.5px;outline:none;height:38px;min-height:38px;
    }
    #sseChatInput:focus{border-color:#5f92c2}
    #sseChatSend{
        background:#5f92c2 !important;color:#fff !important;border:none !important;
        border-radius:10px !important;padding:0 16px !important;height:38px !important;
        min-height:38px !important;line-height:1 !important;font-size:13.5px !important;
        font-weight:600 !important;text-transform:none !important;letter-spacing:0 !important;
        cursor:pointer;
    }
    #sseChatSend:hover{background:#4b7fae !important}
    #sseChatSend:disabled{opacity:.6;cursor:not-allowed}
    </style>

    <button type="button" id="sseChatFab" aria-label="Mở khung tư vấn SunShineEyes">
      <span>Tư vấn kính</span>
    </button>

    <div id="sseChatPanel" role="dialog" aria-label="Trợ lý tư vấn mắt kính SunShineEyes">
      <div class="sse-chat-head">
        <div>
          <div class="sse-chat-head-title">Trợ lý SunShineEyes</div>
          <div class="sse-chat-head-sub">Tư vấn gọng kính, giá &amp; chính sách</div>
        </div>
        <button type="button" id="sseChatClose" aria-label="Đóng khung chat">&times;</button>
      </div>
      <div class="sse-chat-quick">
        <button type="button" class="sse-qchip" data-q="Mình mặt tròn, đeo kính cận thì nên chọn mẫu nào?">Kính cận mặt tròn</button>
        <button type="button" class="sse-qchip" data-q="Gợi ý kính mát giá tốt và chính sách giao hàng">Kính mát &amp; giao hàng</button>
        <button type="button" class="sse-qchip" data-q="Chính sách bảo hành và đổi trả của SunShineEyes thế nào?">Bảo hành &amp; đổi trả</button>
      </div>
      <div class="sse-chat-msgs" id="sseChatMsgs">
        <div class="sse-msg sse-msg-bot">Xin chào! Mình là trợ lý của <strong>SunShineEyes</strong>. Bạn đang cần tìm kính cận, kính mát hay kính chống nắng, hoặc muốn gợi ý gọng theo dáng mặt nào?</div>
      </div>
      <form class="sse-chat-foot" id="sseChatForm">
        <input type="text" id="sseChatInput" placeholder="Nhập câu hỏi về mắt kính..." autocomplete="off">
        <button type="submit" id="sseChatSend">Gửi</button>
      </form>
    </div>

    <script>
    (function(){
      var ajaxUrl = <?php echo wp_json_encode( $ajax_url ); ?>;
      var nonce   = <?php echo wp_json_encode( $nonce ); ?>;
      var fab     = document.getElementById('sseChatFab');
      var panel   = document.getElementById('sseChatPanel');
      var closeBtn= document.getElementById('sseChatClose');
      var form    = document.getElementById('sseChatForm');
      var input   = document.getElementById('sseChatInput');
      var sendBtn = document.getElementById('sseChatSend');
      var msgs    = document.getElementById('sseChatMsgs');
      var history = [];

      if(!fab || !panel) return;

      fab.addEventListener('click', function(){
        panel.classList.toggle('is-open');
        if(panel.classList.contains('is-open')){ input.focus(); }
      });
      closeBtn.addEventListener('click', function(){
        panel.classList.remove('is-open');
      });

      function escapeHtml(s){
        return s.replace(/[&<>"']/g, function(c){
          return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
      }

      function formatBotText(raw){
        var safe = escapeHtml(raw);
        safe = safe.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
        safe = safe.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        safe = safe.replace(/\n/g, '<br>');
        return safe;
      }

      function appendMsg(role, text){
        var div = document.createElement('div');
        div.className = 'sse-msg ' + (role === 'user' ? 'sse-msg-user' : 'sse-msg-bot');
        if(role === 'user'){
          div.textContent = text;
        } else {
          div.innerHTML = formatBotText(text);
        }
        msgs.appendChild(div);
        msgs.scrollTop = msgs.scrollHeight;
        return div;
      }

      function sendMessage(text){
        var trimmed = (text || '').trim();
        if(!trimmed) return;

        appendMsg('user', trimmed);
        input.value = '';
        sendBtn.disabled = true;

        var typingDiv = appendMsg('bot', 'Đang tìm mẫu kính phù hợp cho bạn...');
        var fd = new FormData();
        fd.append('action', 'sse_gemini_chat');
        fd.append('nonce', nonce);
        fd.append('message', trimmed);
        fd.append('history', JSON.stringify(history));

        fetch(ajaxUrl, { method: 'POST', body: fd })
          .then(function(r){ return r.json(); })
          .then(function(data){
            var reply = (data && data.data && data.data.reply) ? data.data.reply : 'Có lỗi xảy ra khi kết nối trợ lý tư vấn.';
            typingDiv.innerHTML = formatBotText(reply);
            history.push({ role: 'user', text: trimmed });
            history.push({ role: 'model', text: reply });
            if(history.length > 12){ history = history.slice(-12); }
          })
          .catch(function(){
            typingDiv.textContent = 'Không kết nối được máy chủ, bạn thử gửi lại nhé.';
          })
          .finally(function(){
            sendBtn.disabled = false;
            msgs.scrollTop = msgs.scrollHeight;
          });
      }

      form.addEventListener('submit', function(e){
        e.preventDefault();
        sendMessage(input.value);
      });

      document.querySelectorAll('.sse-qchip').forEach(function(chip){
        chip.addEventListener('click', function(){
          sendMessage(chip.getAttribute('data-q') || chip.textContent);
        });
      });
    })();
    </script>
    <?php
}, 105 );