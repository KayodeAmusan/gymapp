<?php

defined('ABSPATH') || exit;
function auracle_pages()
{
    return ['home' => 'Home', 'about' => 'About us', 'membership-packages' => 'Membership packages', 'services' => 'Services', 'contact' => 'Contact us', 'faqs' => 'FAQs', 'register' => 'Join the gym', 'member-login' => 'Member login'];
}
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('custom-logo');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
});
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('auracle', get_stylesheet_uri(), [], wp_get_theme()->get('Version'));
});
function auracle_portal()
{
    $url = trim(get_theme_mod('auracle_portal', ''));
    if (! $url || wp_parse_url($url, PHP_URL_SCHEME) !== 'https' || ! wp_parse_url($url, PHP_URL_HOST)) {
        return '';
    }

    return untrailingslashit($url);
}
add_action('customize_register', function ($c) {
    $c->add_setting('auracle_portal', ['sanitize_callback' => 'esc_url_raw']);
    $c->add_control('auracle_portal', ['type' => 'url', 'label' => 'HTTPS portal URL', 'section' => 'title_tagline']);
});
function auracle_link($slug)
{
    if (in_array($slug, ['register', 'member-login'], true) && auracle_portal()) {
        return auracle_portal().($slug === 'register' ? '/register' : '/');
    }
    if ($slug === 'home') {
        return home_url('/');
    }
    $page = get_page_by_path($slug);

    return $page && $page->post_status === 'publish' ? get_permalink($page) : '';
}
add_action('template_redirect', function () {
    if (auracle_portal() && is_page(['register', 'member-login'])) {
        $url = auracle_link(is_page('register') ? 'register' : 'member-login');
        if (wp_redirect(esc_url_raw($url, ['https']), 302, 'Auracle')) {
            exit;
        }
    }
});
if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('auracle pages', function () {
        foreach (auracle_pages() as $slug => $title) {
            if (get_page_by_path($slug)) {
                continue;
            }
            $id = wp_insert_post(['post_title' => $title, 'post_name' => $slug, 'post_type' => 'page', 'post_status' => 'draft'], true);
            if (is_wp_error($id)) {
                WP_CLI::error($id->get_error_message());
            }
            WP_CLI::log('Created draft '.$slug);
        }
        WP_CLI::success('Review page content before publishing.');
    });
}

// Fetch presentation fields only. Never proxy identity, payment or member data.
function auracle_identity()
{
    static $identity;
    if (isset($identity)) {
        return $identity;
    }
    $origin = auracle_portal();
    $identity = ['name' => 'Soho24 Gym', 'tagline' => "Make every\nvisit count.", 'footer' => 'Powered by Auracle Innovation Limited', 'logo' => '', 'cover' => '', 'favicon' => '', 'logo_only' => false, 'accent' => '#ff6034', 'secondary' => '#ff9b62', 'sidebar' => '#171916', 'background' => '#f5f5f1', 'surface' => '#ffffff', 'link' => '#ad3814', 'text' => '#191b19', 'font' => 'system', 'radius' => 'soft', 'pattern' => 'track', 'phone' => '', 'support_email' => '', 'address' => ''];
    if (! $origin) {
        return $identity;
    }
    $key = 'auracle_identity_'.md5($origin);
    $values = get_transient($key);
    if ($values === false) {
        $values = get_transient($key.'_previous') ?: [];
        if (!wp_next_scheduled('auracle_refresh_identity')) {
            wp_schedule_single_event(time(), 'auracle_refresh_identity');
        }
    }
    foreach (['name', 'tagline', 'footer', 'phone', 'support_email', 'address'] as $field) {
        if (array_key_exists($field, $values)) {
            $identity[$field] = sanitize_textarea_field((string) $values[$field]);
        }
    }
    foreach (['accent', 'secondary', 'sidebar', 'background', 'surface', 'link', 'text'] as $field) {
        if (isset($values[$field]) && preg_match('/^#[a-f0-9]{6}$/iD', $values[$field])) {
            $identity[$field] = $values[$field];
        }
    }
    foreach (['cover', 'logo', 'favicon'] as $field) {
        if (! empty($values[$field]) && preg_match('~^/brand-images/[a-f0-9-]{36}[.]webp$~D', $values[$field])) {
            $identity[$field] = $origin.$values[$field];
        }
    }
    foreach (['font', 'radius', 'pattern'] as $field) {
        if (isset($values[$field]) && is_string($values[$field])) {
            $identity[$field] = $values[$field];
        }
    }
    $identity['logo_only'] = ! empty($values['logo_only']) && ! empty($identity['logo']);

    return $identity;
}
function auracle_foreground($hex)
{
    $channels = array_map(function ($part) {
        $n = hexdec($part) / 255;

        return $n <= 0.04045 ? $n / 12.92 : (($n + .055) / 1.055) ** 2.4;
    }, str_split(substr($hex, 1), 2));

    return $channels[0] * .2126 + $channels[1] * .7152 + $channels[2] * .0722 > .179 ? '#000' : '#fff';
}
add_action('wp_enqueue_scripts', function () {
    $b = auracle_identity();
    $style = ':root{';
    foreach (['accent', 'secondary', 'sidebar', 'background', 'surface', 'link', 'text'] as $key) {
        $style .= '--gym-'.$key.':'.$b[$key].';';
    }
    $style .= '--gym-ink:'.auracle_foreground($b['sidebar']).';--gym-button:'.auracle_foreground($b['accent']).';';
    $style .= '--gym-font:'.(['system' => 'system-ui,sans-serif', 'humanist' => 'Trebuchet MS,sans-serif', 'serif' => 'Georgia,serif', 'mono' => 'Consolas,monospace'][$b['font']] ?? 'system-ui').';';
    $style .= '--gym-radius:'.(['sharp' => '2px', 'soft' => '9px', 'round' => '28px'][$b['radius']] ?? '9px').';}';
    wp_add_inline_style('auracle', $style);
}, 20);
add_filter('document_title_parts', function ($parts) {
    $b = auracle_identity();
    if (is_front_page()) {
        $parts['title'] = $b['name'];
        unset($parts['tagline']);
    } else {
        $parts['site'] = $b['name'];
    }

    return $parts;
});
add_filter('get_site_icon_url', function ($url) {
    return auracle_identity()['favicon'] ?: ($url ?: get_template_directory_uri().'/auracle-icon.png');
});

// Never make the visitor wait for the portal API.
add_action('auracle_refresh_identity', function () {
    $origin = auracle_portal();
    if (!$origin) return;
    $key = 'auracle_identity_'.md5($origin);
        $response = wp_safe_remote_get($origin.'/api/branding', ['timeout' => 3, 'redirection' => 0, 'limit_response_size' => 16384]);
        $values = ! is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200 ? json_decode(wp_remote_retrieve_body($response), true) : null;
        if (is_array($values) && ! empty($values['name'])) {
            set_transient($key.'_previous', $values, DAY_IN_SECONDS);
            set_transient($key, $values, 5 * MINUTE_IN_SECONDS);
        } else {
            $values = get_transient($key.'_previous') ?: [];
            set_transient($key, $values, MINUTE_IN_SECONDS);
        }

});
add_action('customize_save_after', function () {
    if (!wp_next_scheduled('auracle_refresh_identity')) wp_schedule_single_event(time(), 'auracle_refresh_identity');
});
// Stored page links use local WordPress routes. Render the selected portal URL at request time.
add_filter('the_content', function ($html) {
    if (!class_exists('WP_HTML_Tag_Processor') || !auracle_portal()) return $html;
    $tags = new WP_HTML_Tag_Processor($html);
    while ($tags->next_tag('A')) {
        $href = $tags->get_attribute('href');
        if ($href === '/register/' || $href === '/member-login/') {
            $tags->set_attribute('href', auracle_link(trim($href, '/')));
        }
    }
    return $tags->get_updated_html();
}, 12);

require_once __DIR__.'/pricing.php';

add_action('wp_footer', function () {
    $portal = auracle_portal();
    if (! $portal) return;
    ?>
    <a class="auracle-chat" href="<?=esc_url($portal.'/chat')?>" target="_blank" rel="noopener noreferrer" aria-label="Chat with reception (opens in a new tab)">
        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a9 9 0 0 1-12 8.5L3 22l1.5-6A9 9 0 1 1 21 12Z"/><path d="M8 10h8m-8 4h5"/></svg>Live chat
    </a>
    <style>
    a.auracle-chat{position:fixed;bottom:calc(18px + env(safe-area-inset-bottom));left:18px;z-index:990;display:inline-flex;align-items:center;gap:9px;background:#191b19;color:white;border:1px solid #fff5;border-radius:30px;padding:14px 19px;font:600 15px/1 system-ui;box-shadow:0 6px 24px #0003;text-decoration:none}
    a.auracle-chat svg{color:#ff8058}a.auracle-chat:hover,a.auracle-chat:focus-visible{color:#fff;background:#353632;outline:3px solid #ff8058}
    </style>
    <?php
});
