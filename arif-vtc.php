<?php
/**
 * Plugin Name: Video Testimonial Carousel
 * Description: Cinematic 7-card video testimonial carousel. Shortcode: [video_testimonial_carousel]
 * Version: 5.0.0
 * Author: arif
 * Text Domain: arif-vtc
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'AVTC_URL',  plugin_dir_url( __FILE__ ) );
define( 'AVTC_PATH', plugin_dir_path( __FILE__ ) );

/* ═══════════════════════════════════════
   1. CUSTOM POST TYPE
═══════════════════════════════════════ */
add_action( 'init', 'avtc_register_cpt' );
function avtc_register_cpt() {
    register_post_type( 'avtc_item', [
        'labels' => [
            'name'          => 'Video Testimonials',
            'singular_name' => 'Testimonial',
            'add_new_item'  => 'Add New Testimonial',
            'edit_item'     => 'Edit Testimonial',
            'all_items'     => 'All Testimonials',
            'menu_name'     => 'Video Testimonials',
        ],
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'supports'      => ['title'],
        'menu_icon'     => 'dashicons-format-video',
        'menu_position' => 20,
    ]);
}

/* ═══════════════════════════════════════
   2. META BOX
═══════════════════════════════════════ */
add_action( 'add_meta_boxes', 'avtc_meta_box' );
function avtc_meta_box() {
    add_meta_box( 'avtc_details', 'Testimonial Details', 'avtc_meta_html', 'avtc_item', 'normal', 'high' );
}

function avtc_meta_html( $post ) {
    wp_nonce_field( 'avtc_save', 'avtc_nonce' );
    $name    = get_post_meta( $post->ID, '_avtc_name',    true );
    $pos     = get_post_meta( $post->ID, '_avtc_pos',     true );
    $video   = get_post_meta( $post->ID, '_avtc_video',   true );
    $img_id  = get_post_meta( $post->ID, '_avtc_img_id',  true );

    $preview = '';
    if ( $img_id ) {
        $src = wp_get_attachment_image_src( intval($img_id), 'medium' );
        if ( $src ) $preview = $src[0];
    }
    ?>
    <style>
    .avtc-mb { font-family:-apple-system,sans-serif; }
    .avtc-row { margin-bottom:20px; }
    .avtc-row label { display:block; font-weight:700; font-size:13px; color:#1d2327; margin-bottom:7px; }
    .avtc-row input[type=text], .avtc-row input[type=url] {
        width:100%; padding:9px 12px; border:1px solid #c3c4c7;
        border-radius:5px; font-size:14px; box-sizing:border-box;
    }
    .avtc-row input:focus { border-color:#2271b1; outline:none; box-shadow:0 0 0 1px #2271b1; }
    .avtc-row small { color:#666; font-size:12px; margin-top:5px; display:block; line-height:1.5; }
    .avtc-notice { background:#f0f6fc; border-left:4px solid #2271b1; padding:12px 16px; border-radius:0 6px 6px 0; margin-bottom:22px; font-size:13px; line-height:1.8; }
    .avtc-img-area { display:flex; gap:14px; align-items:flex-start; }
    .avtc-thumb-preview { width:80px; height:106px; object-fit:cover; border-radius:8px; border:2px solid #ddd; <?php echo $preview ? '' : 'display:none;'; ?> }
    .avtc-thumb-empty { width:80px; height:106px; border-radius:8px; border:2px dashed #c3c4c7; display:<?php echo $preview ? 'none' : 'flex'; ?>; align-items:center; justify-content:center; color:#aaa; font-size:11px; text-align:center; flex-direction:column; }
    .avtc-btn { background:#2271b1; color:#fff; border:none; border-radius:5px; padding:8px 14px; font-size:12px; cursor:pointer; display:block; margin-bottom:6px; width:100%; text-align:center; }
    .avtc-btn:hover { background:#135e96; }
    .avtc-btn-red { background:#d63638; }
    .avtc-btn-red:hover { background:#b32d2e; }
    .avtc-vid-row { display:flex; gap:8px; }
    .avtc-vid-row input { flex:1; }
    .avtc-vid-row .avtc-btn { width:auto; margin:0; padding:9px 14px; font-size:13px; white-space:nowrap; }
    </style>

    <div class="avtc-mb">
        <div class="avtc-notice">
            📸 <strong>Card Image:</strong> নিচে "Upload Image" বোতাম চাপো — যেটা card এ portrait ছবি হিসেবে দেখাবে<br>
            🎬 <strong>Video:</strong> YouTube / Vimeo link দাও অথবা WordPress media থেকে video বেছে নাও
        </div>

        <!-- ── Portrait Image Upload ── -->
        <div class="avtc-row">
            <label>🖼️ Card Portrait Image</label>
            <input type="hidden" id="avtc_img_id" name="avtc_img_id" value="<?php echo esc_attr($img_id); ?>" />
            <div class="avtc-img-area">
                <div style="flex-shrink:0;">
                    <img id="avtc_thumb_preview" class="avtc-thumb-preview"
                         src="<?php echo esc_url($preview); ?>" alt="" />
                    <div id="avtc_thumb_empty" class="avtc-thumb-empty">
                        <span style="font-size:22px;">📷</span>
                        <span>No Image</span>
                    </div>
                </div>
                <div style="flex:1;">
                    <button type="button" class="avtc-btn" id="avtc_img_btn">📁 Upload / Select Image</button>
                    <button type="button" class="avtc-btn avtc-btn-red" id="avtc_img_remove" style="<?php echo $img_id ? '' : 'display:none;'; ?>">✕ Remove Image</button>
                    <small>Portrait photo (face visible)<br>Best: 600 × 800 px minimum</small>
                </div>
            </div>
        </div>

        <!-- ── Author Name ── -->
        <div class="avtc-row">
            <label for="avtc_name">👤 Author Name</label>
            <input type="text" id="avtc_name" name="avtc_name"
                   value="<?php echo esc_attr($name); ?>" placeholder="Steven P." />
        </div>

        <!-- ── Position ── -->
        <div class="avtc-row">
            <label for="avtc_pos">💼 Position / Role</label>
            <input type="text" id="avtc_pos" name="avtc_pos"
                   value="<?php echo esc_attr($pos); ?>" placeholder="VP of Safety, Portfolio Owner" />
        </div>

        <!-- ── Video ── -->
        <div class="avtc-row">
            <label>🎬 Video</label>
            <div class="avtc-vid-row">
                <input type="url" id="avtc_video" name="avtc_video"
                       value="<?php echo esc_attr($video); ?>"
                       placeholder="https://www.youtube.com/watch?v=XXXXXXXXXXX" />
                <button type="button" class="avtc-btn" id="avtc_vid_btn">📁 Media</button>
            </div>
            <small>
                YouTube: <code>https://www.youtube.com/watch?v=xxxxx</code><br>
                Vimeo: <code>https://vimeo.com/123456789</code>
            </small>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($){
        // Image picker
        var imgFrame;
        $('#avtc_img_btn').on('click', function(e){
            e.preventDefault();
            if(imgFrame){ imgFrame.open(); return; }
            imgFrame = wp.media({ title:'Select Portrait Image', button:{text:'Use this image'}, library:{type:'image'}, multiple:false });
            imgFrame.on('select', function(){
                var a = imgFrame.state().get('selection').first().toJSON();
                var url = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
                $('#avtc_img_id').val(a.id);
                $('#avtc_thumb_preview').attr('src', url).show();
                $('#avtc_thumb_empty').hide();
                $('#avtc_img_remove').show();
            });
            imgFrame.open();
        });
        $('#avtc_img_remove').on('click', function(){
            $('#avtc_img_id').val('');
            $('#avtc_thumb_preview').attr('src','').hide();
            $('#avtc_thumb_empty').show();
            $(this).hide();
        });

        // Video picker
        var vidFrame;
        $('#avtc_vid_btn').on('click', function(e){
            e.preventDefault();
            if(vidFrame){ vidFrame.open(); return; }
            vidFrame = wp.media({ title:'Select Video', button:{text:'Use this video'}, library:{type:'video'}, multiple:false });
            vidFrame.on('select', function(){
                var a = vidFrame.state().get('selection').first().toJSON();
                $('#avtc_video').val(a.url);
            });
            vidFrame.open();
        });
    });
    </script>
    <?php
}

add_action( 'save_post_avtc_item', 'avtc_save_meta' );
function avtc_save_meta( $id ) {
    if ( !isset($_POST['avtc_nonce']) || !wp_verify_nonce($_POST['avtc_nonce'],'avtc_save') ) return;
    if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
    if ( !current_user_can('edit_post',$id) ) return;
    $map = ['avtc_name'=>'_avtc_name','avtc_pos'=>'_avtc_pos','avtc_video'=>'_avtc_video','avtc_img_id'=>'_avtc_img_id'];
    foreach($map as $pk=>$mk){
        if(isset($_POST[$pk])) update_post_meta($id,$mk,sanitize_text_field($_POST[$pk]));
    }
}

/* ═══════════════════════════════════════
   3. ENQUEUE
═══════════════════════════════════════ */
add_action( 'wp_enqueue_scripts', 'avtc_enqueue' );
function avtc_enqueue() {
    wp_enqueue_style(  'avtc-css', AVTC_URL.'assets/avtc.css', [], '5.0' );
    wp_enqueue_script( 'avtc-js',  AVTC_URL.'assets/avtc.js',  ['jquery'], '5.0', true );
}

/* ═══════════════════════════════════════
   4. EMBED HELPER
═══════════════════════════════════════ */
function avtc_embed( $url ) {
    if ( empty(trim($url)) ) return '';
    if ( preg_match('/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|v\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_\-]{11})/',$url,$m) )
        return 'https://www.youtube.com/embed/'.$m[1].'?autoplay=1&rel=0&modestbranding=1&playsinline=1';
    if ( preg_match('/vimeo\.com\/(?:video\/)?(\d+)/',$url,$m) )
        return 'https://player.vimeo.com/video/'.$m[1].'?autoplay=1&title=0&byline=0&portrait=0';
    return $url;
}
function avtc_is_direct( $url ) {
    return (bool) preg_match('/\.(mp4|webm|ogg|mov|m4v)(\?.*)?$/i',$url);
}

/* ═══════════════════════════════════════
   5. SHORTCODE [video_testimonial_carousel]
═══════════════════════════════════════ */
add_shortcode( 'video_testimonial_carousel', 'avtc_shortcode' );
function avtc_shortcode( $atts ) {
    $atts = shortcode_atts(['count'=>-1],$atts);

    $q = new WP_Query([
        'post_type'      => 'avtc_item',
        'posts_per_page' => intval($atts['count']),
        'post_status'    => 'publish',
        'orderby'        => 'menu_order date',
        'order'          => 'ASC',
    ]);

    if ( !$q->have_posts() ) {
        return '<div style="text-align:center;padding:60px 20px;font-family:sans-serif;color:#888;">
            <p style="font-size:38px;margin:0 0 10px;">🎬</p>
            <p style="font-size:15px;margin:0 0 6px;color:#bbb;"><strong>No testimonials yet</strong></p>
            <p style="font-size:13px;margin:0;">Dashboard → <strong>Video Testimonials → Add New</strong></p>
        </div>';
    }

    $items = [];
    while( $q->have_posts() ){
        $q->the_post();
        $pid    = get_the_ID();
        $img_id = get_post_meta($pid,'_avtc_img_id',true);
        $thumb  = '';
        if ( $img_id ) {
            $src = wp_get_attachment_image_src( intval($img_id), 'large' );
            if ( $src ) $thumb = $src[0];
        }
        $vid_raw = get_post_meta($pid,'_avtc_video',true);
        $items[] = [
            'name'      => get_post_meta($pid,'_avtc_name',true) ?: get_the_title(),
            'pos'       => get_post_meta($pid,'_avtc_pos', true),
            'thumb'     => $thumb,
            'embed'     => avtc_embed($vid_raw),
            'is_direct' => avtc_is_direct($vid_raw),
            'has_video' => !empty($vid_raw),
        ];
    }
    wp_reset_postdata();

    // Pad to minimum 9
    $base = $items;
    while( count($items) < 9 ) $items = array_merge($items,$base);
    $set = count($items);

    // Triple for seamless loop
    $all = array_merge($items,$items,$items);

    static $n=0; $uid='avtc_'.(++$n);
    ob_start();
    ?>
    <div class="avtc-root" id="<?php echo $uid; ?>" data-set="<?php echo $set; ?>">
        <div class="avtc-track">
            <?php foreach($all as $item):
                $bg = $item['thumb'] ? "background-image:url('" . esc_url($item['thumb']) . "')" : 'background:#1a1a1a';
            ?>
            <div class="avtc-card"
                 data-embed="<?php echo esc_attr($item['embed']); ?>"
                 data-direct="<?php echo $item['is_direct']?'1':'0'; ?>"
                 data-hasvid="<?php echo $item['has_video']?'1':'0'; ?>">
                <div class="avtc-photo" style="<?php echo $bg; ?>"></div>
                <div class="avtc-shade"></div>
                <div class="avtc-vname"><span><?php echo esc_html($item['name']); ?></span></div>
                <div class="avtc-front">
                    <?php if($item['has_video']): ?>
                    <button class="avtc-play" type="button" aria-label="Play">
                        <svg viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" width="64" height="64">
                            <circle cx="32" cy="32" r="30" fill="rgba(255,255,255,0.15)" stroke="rgba(255,255,255,0.9)" stroke-width="2"/>
                            <polygon points="26,20 48,32 26,44" fill="white"/>
                        </svg>
                    </button>
                    <?php else: ?>
                    <div style="height:64px"></div>
                    <?php endif; ?>
                    <div class="avtc-info">
                        <div class="avtc-iname"><?php echo esc_html($item['name']); ?></div>
                        <?php if($item['pos']): ?><div class="avtc-ipos"><?php echo esc_html($item['pos']); ?></div><?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Modal -->
        <div class="avtc-modal">
            <div class="avtc-mbg"></div>
            <div class="avtc-mbox">
                <button class="avtc-mclose" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="white" stroke-width="2.5" stroke-linecap="round">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
                <div class="avtc-ratio avtc-iframe-box" style="display:none">
                    <iframe class="avtc-iframe" src="" frameborder="0"
                        allow="autoplay;encrypted-media;fullscreen;picture-in-picture" allowfullscreen></iframe>
                </div>
                <div class="avtc-ratio avtc-html5-box" style="display:none">
                    <video class="avtc-html5vid" controls playsinline>
                        <source src="" type="video/mp4">
                    </video>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/* ═══════════════════════════════════════
   6. ADMIN COLUMNS
═══════════════════════════════════════ */
add_filter('manage_avtc_item_posts_columns', function($c){
    return ['cb'=>$c['cb'],'title'=>'Title','ac_img'=>'Photo','ac_name'=>'Author','ac_pos'=>'Position','ac_vid'=>'Video','date'=>'Date'];
});
add_action('manage_avtc_item_posts_custom_column', function($col,$id){
    switch($col){
        case 'ac_img':
            $iid=get_post_meta($id,'_avtc_img_id',true);
            echo $iid ? wp_get_attachment_image($iid,[55,72]) : '<span style="color:#aaa;font-size:12px;">No image</span>';
            break;
        case 'ac_name': echo esc_html(get_post_meta($id,'_avtc_name',true)?:'—'); break;
        case 'ac_pos':  echo esc_html(get_post_meta($id,'_avtc_pos', true)?:'—'); break;
        case 'ac_vid':
            $v=get_post_meta($id,'_avtc_video',true);
            echo $v?'<a href="'.esc_url($v).'" target="_blank" style="color:#2271b1;">▶ Play</a>':'<span style="color:#aaa;">—</span>';
            break;
    }
},10,2);
