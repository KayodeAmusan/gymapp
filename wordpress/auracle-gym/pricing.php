<?php
defined('ABSPATH') || exit;

function auracle_rates() {
    $portal = auracle_portal();
    if (!$portal) return null;
    $res = wp_safe_remote_get($portal.'/api/prices', [
        'timeout'=>4, 'redirection'=>0, 'limit_response_size'=>131072,
        'headers'=>['Accept'=>'application/json','Cache-Control'=>'no-cache'],
    ]);
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res)!==200) return null;
    $data = json_decode(wp_remote_retrieve_body($res), true);
    return is_array($data['plans'] ?? null) ? $data['plans'] : null;
}

function auracle_rate_label($p) {
    $amount = (int)$p['price_minor'];
    return ($p['currency']==='NGN' ? '₦' : $p['currency'].' ').number_format($amount/100,$amount%100 ? 2 : 0);
}

function auracle_rate_table($plans) {
    if (!$plans) return '<p>Rates are unavailable right now. <a href="'.esc_url(auracle_link('contact')).'">Ask reception for current prices</a>.</p>';
    $rows = []; $other = []; $child=false; $group=false;
    foreach ($plans as $p) {
        $name = $p['name'];
        $months = $p['unit']==='year' ? 12*$p['duration'] : ($p['unit']==='month' ? $p['duration'] : 0);
        if ($months && preg_match('/^(Single|Couples|Family|Extra child)\b/u',$name,$match)) {
            $key=$months;
        } elseif ($months===12 && preg_match('/^Corporate (Single|Couples|Family)\b/u',$name,$match)) {
            $key=9999; $group=true;
        } else {
            $other[]=$p;
            continue;
        }
        if(isset($rows[$key][$match[1]])) {
            $other[]=$p;
            continue;
        }
        $child=$child || $match[1]==='Extra child';
        $rows[$key][$match[1]]=auracle_rate_label($p);
    }
    ksort($rows);
    $columns=['Single','Couples','Family'];
    if($child)$columns[]='Extra child';
    ob_start(); ?>
    <div class="gym-rates">
    <?php if($rows): ?>
    <h2>Membership rates</h2>
    <table aria-label="Membership prices by duration">
        <thead><tr><th scope="col">Duration</th><?php foreach($columns as $col): ?><th scope="col"><?=esc_html($col)?></th><?php endforeach; ?></tr></thead>
        <tbody><?php foreach($rows as $key=>$row): ?>
            <tr><th scope="row"><?=esc_html(match($key){1=>'1 month',12=>'1 year',9999=>'Corporate · 1 year',default=>$key.' months'})?></th>
            <?php foreach($columns as $col): ?><td data-label="<?=esc_attr($col)?>"><?=esc_html($row[$col]??'—')?></td><?php endforeach; ?></tr>
        <?php endforeach; ?></tbody>
    </table>
    <?php if($child): ?><p>Extra-child rates apply to ages 3–12. This rate is for information only. Portal accounts are for adults aged 18 and over. Do not submit details for children.</p><?php endif; ?>
    <?php if($group): ?><p>Corporate rates require at least eight memberships in the same category. Contact reception to arrange a group.</p><?php endif; ?>
    <?php endif; ?>
    <?php foreach($other as $p): ?>
        <div class="gym-rate"><span><?=esc_html($p['name'])?><?php if($p['enquiry_only']): ?> · Enquire at reception<?php endif; ?></span><strong><?=esc_html(auracle_rate_label($p))?></strong></div>
    <?php endforeach; ?>
    <a class="gym-contact" href="<?=esc_url(auracle_link('contact'))?>">Ask about membership →</a>
    </div>
    <?php return ob_get_clean();
}
add_shortcode('auracle_prices',function(){ return auracle_rate_table(auracle_rates()); });
add_action('wp_enqueue_scripts',function(){
    if(is_page('membership-packages')) wp_enqueue_style('auracle-pricing',get_template_directory_uri().'/pricing.css',['auracle'],'1.0');
});
