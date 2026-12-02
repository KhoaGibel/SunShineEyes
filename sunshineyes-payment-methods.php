<?php
/**
 * Plugin Name: SunShineEyes Payment Methods (COD, Auto QR, Visa/Mastercard)
 * Description: Tích hợp 3 phương thức thanh toán COD, Chuyển khoản QR tự động (VietQR + Webhook đối soát) và Thẻ Visa/Mastercard cho WooCommerce SunShineEyes.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. Đăng ký 2 cổng thanh toán tùy chỉnh vào WooCommerce
add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
    if ( class_exists( 'WC_Gateway_SSE_Auto_QR' ) ) {
        $gateways[] = 'WC_Gateway_SSE_Auto_QR';
    }
    if ( class_exists( 'WC_Gateway_SSE_Visa_Card' ) ) {
        $gateways[] = 'WC_Gateway_SSE_Visa_Card';
    }
    return $gateways;
} );

// 2. Khai báo class cổng thanh toán đúng chuẩn trên hook plugins_loaded
add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
        return;
    }

    // ---------------------------------------------------------------------
    // CỔNG 1: CHUYỂN KHOẢN QR TỰ ĐỘNG (VIETQR + WEBHOOK ĐỐI SOÁT)
    // ---------------------------------------------------------------------
    if ( ! class_exists( 'WC_Gateway_SSE_Auto_QR' ) ) {
        class WC_Gateway_SSE_Auto_QR extends WC_Payment_Gateway {
            public $bank_bin       = '970422';
            public $bank_name      = 'MB Bank';
            public $account_no     = '0345424264';
            public $account_name   = 'SUNSHINEEYES EYEWEAR';
            public $webhook_secret = '';

            public function __construct() {
                $this->id                 = 'sse_auto_qr';
                $this->method_title       = 'Chuyển khoản QR tự động (VietQR)';
                $this->method_description = 'Tạo mã QR chuyển khoản tự động theo số tiền và mã đơn hàng của SunShineEyes. Hỗ trợ Webhook tự động xác nhận từ SePay / Casso khi lên host thật.';
                $this->has_fields         = true;
                $this->supports           = array( 'products' );

                $this->init_form_fields();
                $this->init_settings();

                $this->enabled        = $this->get_option( 'enabled', 'yes' );
                $this->title          = $this->get_option( 'title', 'Chuyển khoản QR tự động (VietQR / Ngân hàng)' );
                $this->description    = $this->get_option( 'description', 'Quét mã QR ngân hàng với số tiền và nội dung tự động điền sẵn. Đơn hàng được đối soát nhanh chóng.' );
                $this->bank_bin       = $this->get_option( 'bank_bin', '970422' );
                $this->bank_name      = $this->get_option( 'bank_name', 'MB Bank' );
                $this->account_no     = $this->get_option( 'account_no', '0345424264' );
                $this->account_name   = $this->get_option( 'account_name', 'SUNSHINEEYES EYEWEAR' );
                $this->webhook_secret = $this->get_option( 'webhook_secret', '' );

                add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
                add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'thankyou_qr_box' ) );
                add_action( 'woocommerce_order_details_after_order_table', array( $this, 'view_order_qr_box' ) );
                add_action( 'woocommerce_email_before_order_table', array( $this, 'email_qr_instructions' ), 10, 3 );
            }

            public function init_form_fields() {
                $webhook_url = rest_url( 'sunshineeyes/v1/qr-webhook' );
                $this->form_fields = array(
                    'enabled' => array(
                        'title'   => 'Bật/Tắt',
                        'type'    => 'checkbox',
                        'label'   => 'Bật thanh toán QR tự động',
                        'default' => 'yes',
                    ),
                    'title' => array(
                        'title'   => 'Tên hiển thị ở trang thanh toán',
                        'type'    => 'text',
                        'default' => 'Chuyển khoản QR tự động (VietQR / Ngân hàng)',
                    ),
                    'description' => array(
                        'title'   => 'Mô tả ngắn',
                        'type'    => 'textarea',
                        'default' => 'Quét mã QR ngân hàng với số tiền và nội dung tự động điền sẵn. Đơn hàng được đối soát nhanh chóng.',
                    ),
                    'bank_name' => array(
                        'title'   => 'Tên ngân hàng',
                        'type'    => 'text',
                        'default' => 'MB Bank',
                    ),
                    'bank_bin' => array(
                        'title'       => 'Mã BIN ngân hàng (VietQR)',
                        'type'        => 'text',
                        'description' => 'Ví dụ: 970422 (MB Bank), 970436 (Vietcombank), 970416 (ACB), 970407 (Techcombank), 970415 (VietinBank), 970418 (BIDV).',
                        'default'     => '970422',
                    ),
                    'account_no' => array(
                        'title'   => 'Số tài khoản nhận tiền',
                        'type'    => 'text',
                        'default' => '0345424264',
                    ),
                    'account_name' => array(
                        'title'   => 'Tên chủ tài khoản',
                        'type'    => 'text',
                        'default' => 'SUNSHINEEYES EYEWEAR',
                    ),
                    'webhook_secret' => array(
                        'title'       => 'Mã bí mật Webhook (SePay / Casso)',
                        'type'        => 'password',
                        'description' => 'Dùng khi lên host thật để tự động chuyển đơn sang Đang xử lý khi tiền vào tài khoản. URL Webhook: <code>' . esc_html( $webhook_url ) . '</code> (gửi header <code>Authorization: Apikey MÃ_BÍ_MẬT</code> hoặc <code>X-SSE-Secret</code>). Để trống nếu chỉ đối soát thủ công.',
                        'default'     => '',
                    ),
                );
            }

            public function payment_fields() {
                $total = ( function_exists( 'WC' ) && WC()->cart ) ? (float) WC()->cart->get_total( 'edit' ) : 0;
                echo '<div class="sse-qr-preview" style="padding:12px 14px;background:#f4f9fd;border:1px solid #d5e5f4;border-radius:10px;font-size:13.5px;line-height:1.65;">';
                echo '<p style="margin:0 0 6px;">' . esc_html( $this->description ) . '</p>';
                echo '<div><strong>Ngân hàng:</strong> ' . esc_html( $this->bank_name ) . ' &mdash; <strong>STK:</strong> <code>' . esc_html( $this->account_no ) . '</code></div>';
                echo '<div><strong>Chủ tài khoản:</strong> ' . esc_html( $this->account_name ) . '</div>';
                if ( $total > 0 ) {
                    echo '<div style="margin-top:4px;"><strong>Số tiền cần chuyển:</strong> <span style="color:#0f4c81;font-weight:700;">' . number_format( $total, 0, ',', '.' ) . ' ₫</span></div>';
                }
                echo '<div style="margin-top:6px;color:#475569;font-size:12.5px;">Mã QR chuẩn VietQR kèm đúng số tiền và mã đơn hàng sẽ hiện ngay sau khi bạn bấm Đặt hàng.</div>';
                echo '</div>';
            }

            public function process_payment( $order_id ) {
                $order = wc_get_order( $order_id );
                if ( ! $order ) {
                    return array( 'result' => 'fail' );
                }

                $memo = 'SSE' . $order->get_order_number();
                $order->update_meta_data( '_sse_qr_memo', $memo );
                $order->update_status( 'on-hold', 'Khách chọn Chuyển khoản QR tự động — Mã đối soát: ' . $memo );
                $order->save();

                if ( function_exists( 'WC' ) && WC()->cart ) {
                    WC()->cart->empty_cart();
                }

                return array(
                    'result'   => 'success',
                    'redirect' => $this->get_return_url( $order ),
                );
            }

            public function build_qr_url( $order, $memo ) {
                $amount = (int) round( (float) $order->get_total() );
                return 'https://img.vietqr.io/image/'
                    . rawurlencode( $this->bank_bin ) . '-'
                    . rawurlencode( $this->account_no )
                    . '-compact2.png?amount=' . $amount
                    . '&addInfo=' . rawurlencode( $memo )
                    . '&accountName=' . rawurlencode( $this->account_name );
            }

            public function render_qr_box( $order, $enable_poll = false ) {
                if ( ! $order || $order->get_payment_method() !== $this->id ) {
                    return;
                }

                $memo = (string) $order->get_meta( '_sse_qr_memo' );
                if ( $memo === '' ) {
                    $memo = 'SSE' . $order->get_order_number();
                }

                // Nếu đơn đã được Webhook hoặc Admin xác nhận thanh toán
                if ( $order->is_paid() || $order->has_status( array( 'processing', 'completed' ) ) ) {
                    echo '<div style="margin:24px 0;padding:18px 22px;border:1px solid #bbf7d0;border-radius:12px;background:#f0fdf4;max-width:580px;color:#166534;">';
                    echo '<strong>Đã xác nhận thanh toán thành công!</strong> SunShineEyes đang chuẩn bị đơn hàng <code>' . esc_html( $memo ) . '</code> để giao đến bạn.';
                    echo '</div>';
                    return;
                }

                $qr_url   = $this->build_qr_url( $order, $memo );
                $ajax_url = admin_url( 'admin-ajax.php' );
                ?>
                <div id="sseQrPayBox" style="margin:24px 0;padding:22px;border:1px solid #d5e5f4;border-radius:14px;background:#f8fbfe;max-width:600px;">
                    <h3 style="margin:0 0 8px;color:#0f2942;font-size:18px;">Quét mã QR thanh toán tự động — SunShineEyes</h3>
                    <p style="margin:0 0 14px;color:#475569;font-size:14px;">Vui lòng giữ nguyên <strong>Số tiền</strong> và <strong>Nội dung chuyển khoản</strong> để hệ thống đối soát nhanh chóng.</p>
                    <div style="display:flex;flex-wrap:wrap;gap:20px;align-items:center;">
                        <img src="<?php echo esc_url( $qr_url ); ?>" alt="Mã QR chuyển khoản đơn hàng <?php echo esc_attr( $order->get_order_number() ); ?>" style="width:215px;height:auto;border-radius:10px;background:#fff;padding:6px;border:1px solid #e2e8f0;">
                        <div style="font-size:14px;line-height:1.85;color:#1e293b;flex:1;min-width:220px;">
                            <div><strong>Ngân hàng:</strong> <?php echo esc_html( $this->bank_name ); ?></div>
                            <div>
                                <strong>Số tài khoản:</strong>
                                <code id="sseCopyStk"><?php echo esc_html( $this->account_no ); ?></code>
                                <button type="button" class="sse-copy-btn" data-copy="<?php echo esc_attr( $this->account_no ); ?>" style="margin-left:6px;padding:2px 8px;font-size:12px;border:1px solid #cbd5e1;border-radius:5px;background:#fff;cursor:pointer;">Sao chép</button>
                            </div>
                            <div><strong>Chủ TK:</strong> <?php echo esc_html( $this->account_name ); ?></div>
                            <div><strong>Số tiền:</strong> <strong style="color:#0f4c81;"><?php echo number_format( (float) $order->get_total(), 0, ',', '.' ); ?> ₫</strong></div>
                            <div>
                                <strong>Nội dung CK:</strong>
                                <code id="sseCopyMemo"><?php echo esc_html( $memo ); ?></code>
                                <button type="button" class="sse-copy-btn" data-copy="<?php echo esc_attr( $memo ); ?>" style="margin-left:6px;padding:2px 8px;font-size:12px;border:1px solid #cbd5e1;border-radius:5px;background:#fff;cursor:pointer;">Sao chép</button>
                            </div>
                            <div id="sseQrStatusText" style="margin-top:10px;font-size:13px;color:#0f4c81;">
                                Trạng thái: <strong>Đang chờ chuyển khoản...</strong>
                            </div>
                        </div>
                    </div>
                </div>
                <script>
                (function(){
                  document.querySelectorAll('#sseQrPayBox .sse-copy-btn').forEach(function(b){
                    b.addEventListener('click', function(){
                      var txt = b.getAttribute('data-copy') || '';
                      if(navigator.clipboard && txt){
                        navigator.clipboard.writeText(txt).then(function(){
                          var old = b.textContent;
                          b.textContent = 'Đã chép';
                          setTimeout(function(){ b.textContent = old; }, 1500);
                        });
                      }
                    });
                  });

                  <?php if ( $enable_poll ) : ?>
                  var pollCount = 0;
                  var timer = setInterval(function(){
                    pollCount++;
                    if(pollCount > 60){ clearInterval(timer); return; }
                    var fd = new FormData();
                    fd.append('action', 'sse_check_qr_status');
                    fd.append('order_id', <?php echo (int) $order->get_id(); ?>);
                    fd.append('order_key', <?php echo wp_json_encode( $order->get_order_key() ); ?>);
                    fetch(<?php echo wp_json_encode( $ajax_url ); ?>, { method: 'POST', body: fd })
                      .then(function(r){ return r.json(); })
                      .then(function(res){
                        if(res && res.success && res.data && res.data.paid){
                          clearInterval(timer);
                          var box = document.getElementById('sseQrPayBox');
                          if(box){
                            box.style.background = '#f0fdf4';
                            box.style.borderColor = '#bbf7d0';
                            box.innerHTML = '<div style="color:#166534;font-size:15px;"><strong>Đã nhận thanh toán thành công!</strong> Cảm ơn bạn đã đặt hàng tại SunShineEyes.</div>';
                          }
                        }
                      })
                      .catch(function(){});
                  }, 5000);
                  <?php endif; ?>
                })();
                </script>
                <?php
            }

            public function thankyou_qr_box( $order_id ) {
                $order = wc_get_order( $order_id );
                $this->render_qr_box( $order, true );
            }

            public function view_order_qr_box( $order ) {
                if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
                    return;
                }
                $this->render_qr_box( $order, false );
            }

            public function email_qr_instructions( $order, $sent_to_admin, $plain_text = false ) {
                if ( $sent_to_admin || ! $order || $order->get_payment_method() !== $this->id || $order->is_paid() ) {
                    return;
                }
                $memo = (string) $order->get_meta( '_sse_qr_memo' );
                if ( $memo === '' ) {
                    $memo = 'SSE' . $order->get_order_number();
                }
                if ( $plain_text ) {
                    echo "\n--- THÔNG TIN CHUYỂN KHOẢN QR SUNSHINEEYES ---\n";
                    echo "Ngân hàng: {$this->bank_name}\n";
                    echo "Số tài khoản: {$this->account_no}\n";
                    echo "Chủ tài khoản: {$this->account_name}\n";
                    echo 'Số tiền: ' . number_format( (float) $order->get_total(), 0, ',', '.' ) . " VND\n";
                    echo "Nội dung CK: {$memo}\n\n";
                } else {
                    echo '<div style="margin:16px 0;padding:14px 16px;border:1px solid #d5e5f4;border-radius:8px;background:#f8fbfe;">';
                    echo '<h3 style="margin:0 0 8px;">Thông tin chuyển khoản SunShineEyes</h3>';
                    echo '<p style="margin:0;line-height:1.7;">Ngân hàng: <strong>' . esc_html( $this->bank_name ) . '</strong><br>';
                    echo 'Số tài khoản: <strong>' . esc_html( $this->account_no ) . '</strong><br>';
                    echo 'Chủ tài khoản: <strong>' . esc_html( $this->account_name ) . '</strong><br>';
                    echo 'Số tiền: <strong>' . number_format( (float) $order->get_total(), 0, ',', '.' ) . ' ₫</strong><br>';
                    echo 'Nội dung chuyển khoản: <strong>' . esc_html( $memo ) . '</strong></p>';
                    echo '</div>';
                }
            }
        }
    }

    // ---------------------------------------------------------------------
    // CỔNG 2: THANH TOÁN THẺ VISA / MASTERCARD (TEST LOCAL & CẢNH BÁO LIVE)
    // ---------------------------------------------------------------------
    if ( ! class_exists( 'WC_Gateway_SSE_Visa_Card' ) ) {
        class WC_Gateway_SSE_Visa_Card extends WC_Payment_Gateway {
            public $local_only = 'no';

            public function __construct() {
                $this->id                 = 'sse_visa_card';
                $this->method_title       = 'Thẻ Visa / Mastercard / Quốc tế (Form Test)';
                $this->method_description = 'Mô phỏng thanh toán thẻ Visa/Mastercard để kiểm thử luồng checkout trên LocalWP. Khi đưa lên hosting thật để thu tiền thật, hãy tắt cổng này và bật cổng chính thức (Stripe / OnePay / VNPay).';
                $this->has_fields         = true;
                $this->supports           = array( 'products' );

                $this->init_form_fields();
                $this->init_settings();

                $this->enabled     = $this->get_option( 'enabled', 'yes' );
                $this->title       = $this->get_option( 'title', 'Thẻ Visa / Mastercard / Quốc tế' );
                $this->description = $this->get_option( 'description', 'Thanh toán tiện lợi bằng thẻ Visa, Mastercard hoặc thẻ quốc tế.' );
                $this->local_only  = $this->get_option( 'local_only', 'no' );

                add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
            }

            public function init_form_fields() {
                $this->form_fields = array(
                    'enabled' => array(
                        'title'   => 'Bật/Tắt',
                        'type'    => 'checkbox',
                        'label'   => 'Bật thanh toán thẻ Visa / Mastercard',
                        'default' => 'yes',
                    ),
                    'local_only' => array(
                        'title'       => 'An toàn khi lên host thật',
                        'type'        => 'checkbox',
                        'label'       => 'Tự động ẩn form test này khi website chạy trên tên miền thật (khác .local / localhost)',
                        'description' => 'Khuyên bật trước khi upload lên hosting chính thức để tránh thu thập thông tin thẻ trực tiếp ngoài cổng Stripe/OnePay.',
                        'default'     => 'no',
                    ),
                    'title' => array(
                        'title'   => 'Tên hiển thị ở trang thanh toán',
                        'type'    => 'text',
                        'default' => 'Thẻ Visa / Mastercard / Quốc tế',
                    ),
                    'description' => array(
                        'title'   => 'Mô tả ngắn',
                        'type'    => 'textarea',
                        'default' => 'Thanh toán tiện lợi bằng thẻ Visa, Mastercard hoặc thẻ quốc tế.',
                    ),
                );
            }

            public function is_available() {
                if ( ! parent::is_available() ) {
                    return false;
                }
                if ( $this->local_only === 'yes' && ! sse_is_local_environment() ) {
                    return false;
                }
                return true;
            }

            public function payment_fields() {
                echo '<div class="sse-card-box" style="padding:14px;background:#f8fafc;border:1px solid #dbe4ee;border-radius:10px;">';
                echo '<p style="margin:0 0 12px;font-size:13.5px;color:#475569;">' . esc_html( $this->description ) . ' <strong style="color:#0f4c81;">VISA · MASTERCARD</strong></p>';
                echo '<p class="form-row form-row-wide" style="margin:0 0 10px;">';
                echo '<label for="sse_card_holder">Tên in trên thẻ <span class="required">*</span></label>';
                echo '<input type="text" id="sse_card_holder" name="sse_card_holder" autocomplete="cc-name" placeholder="NGUYEN VAN A" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;text-transform:uppercase;">';
                echo '</p>';
                echo '<p class="form-row form-row-wide" style="margin:0 0 10px;">';
                echo '<label for="sse_card_number">Số thẻ Visa / Mastercard <span class="required">*</span></label>';
                echo '<input type="text" id="sse_card_number" name="sse_card_number" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="4242 •••• •••• 4242" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;">';
                echo '</p>';
                echo '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">';
                echo '<p class="form-row" style="margin:0;">';
                echo '<label for="sse_card_expiry">Ngày hết hạn (MM/YY) <span class="required">*</span></label>';
                echo '<input type="text" id="sse_card_expiry" name="sse_card_expiry" inputmode="numeric" autocomplete="cc-exp" maxlength="5" placeholder="12/28" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;">';
                echo '</p>';
                echo '<p class="form-row" style="margin:0;">';
                echo '<label for="sse_card_cvc">Mã bảo mật CVC/CVV <span class="required">*</span></label>';
                echo '<input type="password" id="sse_card_cvc" name="sse_card_cvc" inputmode="numeric" autocomplete="cc-csc" maxlength="4" placeholder="123" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;">';
                echo '</p>';
                echo '</div>';
                echo '</div>';
            }

            public function validate_fields() {
                $holder = isset( $_POST['sse_card_holder'] ) ? sanitize_text_field( wp_unslash( $_POST['sse_card_holder'] ) ) : '';
                $digits = isset( $_POST['sse_card_number'] ) ? preg_replace( '/\D+/', '', (string) wp_unslash( $_POST['sse_card_number'] ) ) : '';
                $expiry = isset( $_POST['sse_card_expiry'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['sse_card_expiry'] ) ) ) : '';
                $cvc    = isset( $_POST['sse_card_cvc'] ) ? preg_replace( '/\D+/', '', (string) wp_unslash( $_POST['sse_card_cvc'] ) ) : '';

                if ( strlen( trim( $holder ) ) < 2 ) {
                    wc_add_notice( 'Vui lòng nhập tên chủ thẻ Visa / Mastercard.', 'error' );
                    return false;
                }
                if ( strlen( $digits ) < 13 || strlen( $digits ) > 19 ) {
                    wc_add_notice( 'Số thẻ Visa / Mastercard chưa hợp lệ (cần từ 13 đến 19 chữ số).', 'error' );
                    return false;
                }
                if ( ! preg_match( '/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry, $m ) ) {
                    wc_add_notice( 'Ngày hết hạn thẻ phải có định dạng MM/YY (ví dụ: 12/28).', 'error' );
                    return false;
                }
                $exp_ym = (int) ( '20' . $m[2] . $m[1] );
                $now_ym = (int) gmdate( 'Ym' );
                if ( $exp_ym < $now_ym ) {
                    wc_add_notice( 'Thẻ Visa / Mastercard này đã hết hạn sử dụng.', 'error' );
                    return false;
                }
                if ( strlen( $cvc ) < 3 || strlen( $cvc ) > 4 ) {
                    wc_add_notice( 'Mã bảo mật CVC/CVV gồm 3 hoặc 4 chữ số.', 'error' );
                    return false;
                }
                return true;
            }

            public function process_payment( $order_id ) {
                $order = wc_get_order( $order_id );
                if ( ! $order ) {
                    return array( 'result' => 'fail' );
                }

                // Không bao giờ lưu số thẻ đầy đủ hoặc mã CVC vào cơ sở dữ liệu
                $digits = isset( $_POST['sse_card_number'] ) ? preg_replace( '/\D+/', '', (string) wp_unslash( $_POST['sse_card_number'] ) ) : '';
                $last4  = substr( $digits, -4 );
                $brand  = 'Visa / Quốc tế';
                if ( preg_match( '/^(5[1-5]|2[2-7])/', $digits ) ) {
                    $brand = 'Mastercard';
                } elseif ( strpos( $digits, '4' ) === 0 ) {
                    $brand = 'Visa';
                } elseif ( preg_match( '/^3[47]/', $digits ) ) {
                    $brand = 'American Express';
                } elseif ( strpos( $digits, '35' ) === 0 ) {
                    $brand = 'JCB';
                }

                $order->update_meta_data( '_sse_card_brand', $brand );
                $order->update_meta_data( '_sse_card_last4', $last4 );
                $order->payment_complete( 'SSE-CARD-' . strtoupper( wp_generate_password( 8, false ) ) );
                $order->add_order_note( "Đã ghi nhận thanh toán thẻ {$brand} đuôi ****{$last4} tại SunShineEyes." );
                $order->save();

                if ( function_exists( 'WC' ) && WC()->cart ) {
                    WC()->cart->empty_cart();
                }

                return array(
                    'result'   => 'success',
                    'redirect' => $this->get_return_url( $order ),
                );
            }
        }
    }
}, 20 );

// Kiểm tra website có đang chạy trên môi trường Local/Test hay không
function sse_is_local_environment() {
    $host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
    return (
        strpos( $host, '.local' ) !== false
        || strpos( $host, 'localhost' ) !== false
        || strpos( $host, '127.0.0.1' ) !== false
    );
}

// 3. REST Endpoint Webhook nhận biến động số dư (SePay / Casso) để tự động xác nhận đơn QR
add_action( 'rest_api_init', function () {
    register_rest_route( 'sunshineeyes/v1', '/qr-webhook', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => 'sse_handle_qr_webhook_callback',
    ) );
} );

function sse_handle_qr_webhook_callback( WP_REST_Request $request ) {
    $settings = get_option( 'woocommerce_sse_auto_qr_settings', array() );
    $secret   = isset( $settings['webhook_secret'] ) ? trim( (string) $settings['webhook_secret'] ) : '';

    if ( $secret === '' ) {
        return new WP_REST_Response( array( 'ok' => false, 'message' => 'Webhook secret chưa được cấu hình.' ), 403 );
    }

    $auth_header   = (string) $request->get_header( 'authorization' );
    $custom_header = (string) $request->get_header( 'x-sse-secret' );
    $token         = '';

    if ( preg_match( '/^(?:Apikey|Bearer)\s+(.+)$/i', trim( $auth_header ), $m ) ) {
        $token = trim( $m[1] );
    } elseif ( $custom_header !== '' ) {
        $token = trim( $custom_header );
    } elseif ( $request->get_param( 'secret' ) ) {
        $token = trim( (string) $request->get_param( 'secret' ) );
    }

    if ( $token === '' || ! hash_equals( $secret, $token ) ) {
        return new WP_REST_Response( array( 'ok' => false, 'message' => 'Xác thực Webhook thất bại.' ), 401 );
    }

    $body = $request->get_json_params();
    if ( ! is_array( $body ) ) {
        return new WP_REST_Response( array( 'ok' => false, 'message' => 'Payload JSON không hợp lệ.' ), 400 );
    }

    // Hỗ trợ chuẩn payload của cả SePay (object phẳng) lẫn Casso (mảng data)
    $transactions = array();
    if ( isset( $body['data'] ) && is_array( $body['data'] ) ) {
        $transactions = $body['data'];
    } else {
        $transactions[] = $body;
    }

    $updated = array();
    foreach ( $transactions as $tx ) {
        if ( ! is_array( $tx ) ) {
            continue;
        }
        $content = (string) ( $tx['content'] ?? $tx['description'] ?? '' );
        $amount  = (float) ( $tx['transferAmount'] ?? $tx['amount'] ?? 0 );
        $tx_ref  = (string) ( $tx['referenceCode'] ?? $tx['tid'] ?? $tx['id'] ?? '' );

        if ( $amount <= 0 || ! preg_match( '/SSE\s*0*(\d+)/i', $content, $match ) ) {
            continue;
        }

        $order_id = (int) $match[1];
        $order    = wc_get_order( $order_id );
        if ( ! $order || $order->get_payment_method() !== 'sse_auto_qr' ) {
            continue;
        }
        if ( $order->is_paid() || ! $order->has_status( array( 'on-hold', 'pending' ) ) ) {
            continue;
        }

        $order_total = (float) $order->get_total();
        if ( $amount + 1000 >= $order_total ) {
            $order->payment_complete( $tx_ref ? $tx_ref : 'VIETQR-' . $order_id );
            $order->add_order_note( 'Webhook QR xác nhận đã nhận ' . number_format( $amount, 0, ',', '.' ) . ' ₫ (Nội dung: ' . $content . ').' );
            $order->save();
            $updated[] = $order_id;
        } else {
            $order->add_order_note( 'Nhận chuyển khoản chưa đủ tiền: ' . number_format( $amount, 0, ',', '.' ) . ' ₫ / cần ' . number_format( $order_total, 0, ',', '.' ) . ' ₫.' );
            $order->save();
        }
    }

    return new WP_REST_Response( array( 'ok' => true, 'updated_orders' => $updated ), 200 );
}

// 4. AJAX kiểm tra trạng thái đơn QR trên trang Cảm ơn (tự đổi sang "Thành công" không cần F5)
function sse_ajax_check_qr_status() {
    $order_id  = isset( $_POST['order_id'] ) ? (int) $_POST['order_id'] : 0;
    $order_key = isset( $_POST['order_key'] ) ? sanitize_text_field( wp_unslash( $_POST['order_key'] ) ) : '';

    if ( $order_id <= 0 || $order_key === '' ) {
        wp_send_json_error();
    }

    $order = wc_get_order( $order_id );
    if ( ! $order || ! hash_equals( $order->get_order_key(), $order_key ) ) {
        wp_send_json_error();
    }

    $is_paid = $order->is_paid() || $order->has_status( array( 'processing', 'completed' ) );
    wp_send_json_success( array( 'paid' => $is_paid ) );
}
add_action( 'wp_ajax_sse_check_qr_status', 'sse_ajax_check_qr_status' );
add_action( 'wp_ajax_nopriv_sse_check_qr_status', 'sse_ajax_check_qr_status' );

// 5. Tự động bật COD & cảnh báo trong Admin nếu cổng Visa test còn bật trên tên miền thật
add_action( 'admin_init', function () {
    $cod_settings = get_option( 'woocommerce_cod_settings', array() );
    if ( ! is_array( $cod_settings ) ) {
        $cod_settings = array();
    }
    if ( empty( $cod_settings['enabled'] ) || $cod_settings['enabled'] !== 'yes' ) {
        $cod_settings['enabled']     = 'yes';
        $cod_settings['title']       = 'Thanh toán khi nhận hàng (COD)';
        $cod_settings['description'] = 'Thanh toán tiền mặt cho nhân viên giao hàng sau khi nhận kính. Miễn phí giao hàng cho đơn từ 500.000 ₫.';
        update_option( 'woocommerce_cod_settings', $cod_settings );
    }
} );

add_action( 'admin_notices', function () {
    if ( ! current_user_can( 'manage_options' ) || sse_is_local_environment() ) {
        return;
    }
    $visa_opt = get_option( 'woocommerce_sse_visa_card_settings', array() );
    $enabled  = is_array( $visa_opt ) && ( ( $visa_opt['enabled'] ?? 'yes' ) === 'yes' );
    $local    = is_array( $visa_opt ) && ( ( $visa_opt['local_only'] ?? 'no' ) === 'yes' );
    if ( $enabled && ! $local ) {
        echo '<div class="notice notice-warning"><p><strong>SunShineEyes:</strong> Cổng <em>Thẻ Visa / Mastercard (Form Test)</em> đang bật trên tên miền thật. Để thu tiền thẻ an toàn chuẩn PCI-DSS, hãy tắt cổng này trong <strong>WooCommerce → Cài đặt → Thanh toán</strong> và thay bằng cổng chính thức (Stripe / OnePay / VNPay).</p></div>';
    }
} );

// 6. Tự động định dạng số thẻ (cách 4 số) và hạn thẻ (MM/YY) trên trang Thanh toán
add_action( 'wp_footer', function () {
    if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
        return;
    }
    ?>
    <script>
    (function(){
      document.addEventListener('input', function(e){
        if(e.target && e.target.id === 'sse_card_number'){
          var v = e.target.value.replace(/\D+/g, '').slice(0, 19);
          e.target.value = v.replace(/(\d{4})(?=\d)/g, '$1 ');
        }
        if(e.target && e.target.id === 'sse_card_expiry'){
          var d = e.target.value.replace(/\D+/g, '').slice(0, 4);
          if(d.length >= 3){
            e.target.value = d.slice(0, 2) + '/' + d.slice(2);
          } else {
            e.target.value = d;
          }
        }
      });
    })();
    </script>
    <?php
}, 99 );