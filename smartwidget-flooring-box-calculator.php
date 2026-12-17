<?php
/**
 * Plugin Name: SmartWidget Flooring Box Calculator for WooCommerce
 * Description: Buy flooring by area, with optional waste.
 * Version: 0.2.2
 * Requires at least: 7.0
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC requires at least: 11.2
 * WC tested up to: 11.3.1
 * Author: SmartWidget
 * Author URI: https://smartwidget.io/
 * License: GPL-2.0-or-later
 * Text Domain: smartwidget-flooring-box-calculator
 */
defined('ABSPATH') || exit;
if (class_exists('SWAF_Plugin', false) || class_exists('SWFreeFloor_Plugin', false)) return;
add_action('before_woocommerce_init', static function () {
    if (class_exists('Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
});
add_action('plugins_loaded', static function () {
    if (class_exists('WooCommerce')) { if (version_compare(WC_VERSION, '11.2', '<')) { add_action('admin_notices', static function(){echo '<div class="notice notice-error"><p>SmartWidget requires WooCommerce 11.2 or later.</p></div>';}); return; } SWFreeFloor_Plugin::init(); }
});

if (!class_exists('SWFreeFloor_Plugin', false)) {
final class SWFreeFloor_Plugin {
    private static bool $internal = false;
    const SCALE = 10000;
    const PERCENTS = [0, 5, 10, 15, 20];
    public static function t(string $en, string $pt): string { return str_starts_with(get_locale(), 'pt') ? $pt : $en; }
    public static function init(): void {
        add_filter('woocommerce_product_data_tabs', [__CLASS__, 'admin_tab']);
        add_action('woocommerce_product_data_panels', [__CLASS__, 'admin_panel']);
        add_action('woocommerce_admin_process_product_object', [__CLASS__, 'admin_save']);
        add_action('woocommerce_before_add_to_cart_button', [__CLASS__, 'render']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('wp_loaded', [__CLASS__, 'submit'], 15);
        add_filter('woocommerce_add_to_cart_validation', [__CLASS__, 'guard_add'], 10, 3);
        add_action('woocommerce_store_api_validate_add_to_cart', [__CLASS__, 'guard_store_add'], 10, 2);
        add_filter('woocommerce_loop_add_to_cart_link', [__CLASS__, 'loop_link'], 10, 2);
        add_filter('woocommerce_cart_item_quantity', [__CLASS__, 'quantity_html'], 10, 3);
        add_filter('woocommerce_update_cart_validation', [__CLASS__, 'guard_update'], 10, 4);
        add_filter('woocommerce_store_api_product_quantity_editable', [__CLASS__, 'quantity_editable'], 10, 3);
        add_filter('woocommerce_store_api_cart_item_quantity_validation', [__CLASS__, 'guard_store_update'], 10, 4);
        add_filter('woocommerce_cart_item_permalink', [__CLASS__, 'permalink'], 10, 3);
        add_filter('woocommerce_get_item_data', [__CLASS__, 'item_data'], 10, 2);
        add_action('woocommerce_check_cart_items', [__CLASS__, 'check_classic']);
        add_action('woocommerce_store_api_cart_errors', [__CLASS__, 'check_store'], 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', [__CLASS__, 'order_meta'], 10, 4);
    }
    public static function enabled($product): bool {
        $p = is_numeric($product) ? wc_get_product($product) : $product;
        return $p instanceof WC_Product && $p->is_type('simple') && 'yes' === $p->get_meta('_swaf_enabled');
    }
    public static function number($raw, int $places = 4): ?int {
        if (!is_scalar($raw)) return null;
        $s = str_replace(',', '.', trim((string)$raw));
        if (!preg_match('/^[0-9]+(?:\.[0-9]*)?$/D', $s)) return null;
        $parts = explode('.', $s);
        if (strlen($parts[1] ?? '') > $places || strlen($parts[0]) > 6) return null;
        return (int)round((float)$s * self::SCALE);
    }
    public static function packs(int $area, int $waste, int $coverage): int {
        if ($area <= 0 || $coverage <= 0 || !in_array($waste, self::PERCENTS, true)) throw new InvalidArgumentException('Invalid measurement.');
        $num = $area * (100 + $waste); $den = $coverage * 100;
        return intdiv($num + $den - 1, $den);
    }
    private static function cfg(WC_Product $p): array {
        return ['coverage' => self::number($p->get_meta('_swaf_coverage')) ?? 0,
            'waste' => (int)($p->get_meta('_swaf_waste') ?: 10)];
    }
    public static function admin_tab($tabs) {
        $tabs['swaf'] = ['label' => 'SmartWidget', 'target' => 'swaf_product_data', 'class' => ['show_if_simple']]; return $tabs;
    }
    public static function admin_panel(): void {
        global $product_object; $p = $product_object;
        echo '<div id="swaf_product_data" class="panel woocommerce_options_panel hidden"><div class="options_group">';
        echo '<p class="form-field"><strong>'.esc_html(self::t('Flooring by area', 'Piso por área')).'</strong><br>'.esc_html(self::t('Simple products only. Set the normal WooCommerce price and stock per whole box.', 'Somente produtos simples. Cadastre preço e estoque normais por caixa inteira.')).'</p>';
        woocommerce_wp_checkbox(['id'=>'_swaf_enabled','label'=>self::t('Enable area calculator','Habilitar calculadora por área')]);
        woocommerce_wp_text_input(['id'=>'_swaf_coverage','label'=>self::t('Coverage per box (m²)','Cobertura por caixa (m²)'), 'description'=>self::t('Read the package. Example: 1.44.','Use o valor da embalagem. Exemplo: 1,44.'), 'desc_tip'=>true]);
        $options = [5=>'5%',10=>'10%',15=>'15%',20=>'20%'];
        woocommerce_wp_select(['id'=>'_swaf_waste','label'=>self::t('Default waste','Sobra padrão'),'options'=>$options,'value'=>$p->get_meta('_swaf_waste') ?: '10','description'=>self::t('Applied only when the shopper selects waste.','Aplicada somente quando o comprador selecionar sobra.'),'desc_tip'=>true]);
        echo '</div></div>';
    }
    public static function admin_save($p): void {
        if (!current_user_can('edit_product', $p->get_id())) return;
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['woocommerce_meta_nonce'] ?? '')), 'woocommerce_save_data')) return;
        if(!isset($_POST['_swaf_coverage']))return;
        $enabled = isset($_POST['_swaf_enabled']);
        $cov = self::number(sanitize_text_field(wp_unslash($_POST['_swaf_coverage'] ?? '')));
        if ($enabled && (!$p->is_type('simple') || !$cov || $cov > 1000000000)) {
            WC_Admin_Meta_Boxes::add_error(self::t('Check product type and coverage per box.','Confira o tipo do produto e o rendimento por caixa.')); $enabled=false;
        }
        $w = absint($_POST['_swaf_waste'] ?? 10);
        $p->update_meta_data('_swaf_enabled', $enabled ? 'yes' : 'no');
        $p->update_meta_data('_swaf_coverage', $cov ? (string)($cov/self::SCALE) : '');
        $p->update_meta_data('_swaf_waste', in_array($w,[5,10,15,20],true)?$w:10);
    }
    public static function assets(): void {
        if (!is_product() || !self::enabled(get_queried_object_id())) return;
        wp_enqueue_style('swaf-area',plugins_url('assets/area.css',__FILE__),[],'0.2.2');
        wp_enqueue_script('swaf-area',plugins_url('assets/area.js',__FILE__),[],'0.2.2',true);
    }
    private static function edit_project($p): ?array {
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['swaf_token'] ?? '')), 'swaf_view_'.$p->get_id())) return null;
        if (empty($_GET['swaf_edit']) || !WC()->cart) return null;
        $g = sanitize_text_field(wp_unslash($_GET['swaf_edit']));
        foreach (WC()->cart->get_cart() as $i) if (($i['swaf']['group']??'')===$g && ($i['swaf']['role']??'')==='parent' && $i['product_id']===$p->get_id()) return $i['swaf'];
        return null;
    }
    public static function render(): void {
        global $product; if (!self::enabled($product)) return; $c=self::cfg($product); 
        $edit=self::edit_project($product);
        // Keep valid form values visible if stock or another cart rule rejects the operation.
        if (wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['swaf_nonce'] ?? '')), 'swaf_add_'.$product->get_id()) && isset($_POST['swaf_product']) && absint($_POST['swaf_product']) === $product->get_id()) {
            try { $edit = self::plan($product) + ['group'=>sanitize_text_field(wp_unslash($_POST['swaf_edit'] ?? ''))]; } catch (Throwable $ignored) { /* Invalid inputs are never trusted as a calculated project. */ }
        }
        $data=['coverage'=>$c['coverage'],'boxPrice'=>(float)wc_get_price_to_display($product),'currency'=>get_woocommerce_currency(),'locale'=>str_replace('_','-',get_locale()),'decimals'=>wc_get_price_decimals(),'waste'=>$edit['waste']??$c['waste'],'editing'=>!empty($edit['group']),'pt'=>str_starts_with(get_locale(),'pt')];
        echo '<div class="swaf" data-settings="'.esc_attr(wp_json_encode($data)).'">';
        echo '<h3>'.esc_html(self::t('The right amount, in a few steps.','A quantidade certa, em poucos passos.')).'</h3><p class="swaf-hint">'.esc_html(self::t('Enter your room area and choose an allowance for cuts.','Informe a área e escolha a sobra.')).'</p>';
        echo '<p class="swaf-hint">'.esc_html(self::t('One box covers ','Uma caixa cobre ').number_format_i18n($c['coverage']/self::SCALE,4).' m² · ').wp_kses_post(wc_price(wc_get_price_to_display($product))).esc_html(self::t(' per box.',' por caixa.')).'</p>';
        echo '<label class="swaf-area-label" for="swaf-area">'.esc_html(self::t('What area do you need?','Qual área você quer cobrir?')).'</label><div class="swaf-area"><input type="text" inputmode="decimal" autocomplete="off" maxlength="12" id="swaf-area" name="swaf_area" value="'.esc_attr($edit?($edit['area']/self::SCALE):'').'" aria-describedby="swaf-area-hint swaf-error"><span>m²</span></div><p id="swaf-area-hint" class="swaf-hint">'.esc_html(self::t('Enter the room area without waste.','Use a área do ambiente, sem acrescentar sobra.')).'</p>';
        echo '<p class="swaf-error" id="swaf-error" role="alert" hidden></p><div class="swaf-option"><label><input type="checkbox" name="swaf_waste_on" id="swaf-waste" value="1" '.checked($edit && $edit['waste']>0,true,false).'> <span><strong>'.esc_html(self::t('Include waste for cuts','Incluir sobra para recortes')).'</strong><small>'.esc_html(self::t('Extra material for cuts and possible losses.','Material extra para cortes e possíveis perdas.')).'</small></span></label><fieldset id="swaf-percents" hidden><legend>'.esc_html(self::t('Waste percentage','Percentual de sobra')).'</legend>';
        foreach([5,10,15,20] as $percent) echo '<label class="swaf-percent"><input type="radio" name="swaf_waste" value="'.esc_attr((string)$percent).'" '.checked(($edit&&$edit['waste']>0?$edit['waste']:$c['waste']),$percent,false).'><span>'.esc_html((string)$percent).'%</span></label>';
        echo '<p class="swaf-hint">'.esc_html(self::t('Waste is applied before rounding to whole boxes. The appropriate percentage depends on the installation.','A sobra entra antes do arredondamento para caixas inteiras. O percentual adequado depende da instalação.')).'</p></fieldset></div>';
        echo '<div class="swaf-explain" id="swaf-explain" aria-live="polite"></div><div class="swaf-summary"><div id="swaf-lines"></div><div class="swaf-total"><span>'.esc_html(self::t('Material total','Total dos materiais')).'</span><strong id="swaf-total">—</strong></div><small>'.esc_html(self::t('Shipping and any checkout adjustments are calculated by the store.','Frete e eventuais ajustes de checkout são calculados pela loja.')).'</small></div><noscript>'.esc_html(self::t('Enable JavaScript to calculate quantities.','Ative o JavaScript para calcular as quantidades.')).'</noscript>';
        wp_nonce_field('swaf_add_'.$product->get_id(),'swaf_nonce');
        echo '<input type="hidden" name="swaf_product" value="'.esc_attr($product->get_id()).'"><input type="hidden" name="swaf_edit" value="'.esc_attr($edit['group']??'').'"></div>';
    }
    private static function plan(WC_Product $p): array {
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['swaf_nonce'] ?? '')), 'swaf_add_'.$p->get_id())) throw new Exception('Invalid form.');
        $c=self::cfg($p);$area=self::number(sanitize_text_field(wp_unslash($_POST['swaf_area']??'')),2);
        if(!$area || $area>1000000000 || !$c['coverage']) throw new Exception(esc_html(self::t('Enter a valid area greater than zero, up to 100,000 m², with at most two decimals.','Informe uma área válida maior que zero, até 100.000 m², com até duas casas decimais.')));
        $w=isset($_POST['swaf_waste_on'])?absint($_POST['swaf_waste']??$c['waste']):0;
        if(!in_array($w,self::PERCENTS,true)) throw new Exception(esc_html(self::t('Choose a supported waste percentage.','Escolha um percentual de sobra disponível.')));
        return ['area'=>$area,'waste'=>$w,'coverage'=>$c['coverage'],'boxes'=>self::packs($area,$w,$c['coverage']),'parent_id'=>$p->get_id()];
    }
    public static function submit(): void {
        if (sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? ''))!=='POST' || !isset($_POST['swaf_product'])) return;
        $id=absint($_POST['swaf_product']);
        unset($_REQUEST['add-to-cart'],$_POST['add-to-cart']);
        if(!WC()->cart) wc_load_cart();
        $p=wc_get_product($id);$snapshot=null;$removed=null;
        try {
            if(!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['swaf_nonce']??'')),'swaf_add_'.$id)) throw new Exception(self::t('This form expired. Reload the product and try again.','Este formulário expirou. Recarregue o produto e tente novamente.'));
            if(!self::enabled($p)) throw new Exception(self::t('This product does not use the area calculator.','Este produto não usa a calculadora por área.'));
            $spec=self::plan($p);$old=sanitize_text_field(wp_unslash($_POST['swaf_edit']??''));$found=false;
            foreach(WC()->cart->get_cart() as $i) if(($i['swaf']['group']??'')===$old && ($i['swaf']['role']??'')==='parent' && $i['product_id']===$id) $found=true;
            if($old && !$found) throw new Exception(self::t('This project is no longer in your cart. Reload the product.','Este projeto não está mais no seu carrinho. Recarregue o produto.'));
            $snapshot=WC()->cart->get_cart();$removed=WC()->cart->removed_cart_contents;
            if($old) foreach($snapshot as $key=>$item) if(($item['swaf']['group']??'')===$old) WC()->cart->remove_cart_item($key);
            self::$internal=true;
            $spec['group']=wp_generate_uuid4();$spec['role']='parent';
            $key=WC()->cart->add_to_cart($id,$spec['boxes'],0,[],['swaf'=>$spec]);
            if(!$key) throw new Exception(self::t('The floor could not be added. Your previous cart was kept.','Não foi possível adicionar o piso. Seu carrinho anterior foi preservado.'));
            self::$internal=false;WC()->cart->calculate_totals();
            wc_add_notice(self::t('Project added. Click an item to edit its area and options.','Projeto adicionado. Clique em um item para editar a área e as opções.'),'success');
            wp_safe_redirect(wc_get_cart_url());exit;
        } catch (Throwable $e) {
            self::$internal=false;
            if($snapshot!==null){WC()->cart->set_cart_contents($snapshot);WC()->cart->removed_cart_contents=$removed;WC()->cart->calculate_totals();}
            wc_add_notice($e->getMessage(),'error');
        }
    }
    public static function guard_add($ok,$id,$qty) {
        if(self::enabled($id) && !self::$internal) { wc_add_notice(self::t('Open the product to enter the project area.','Abra o produto para informar a área do projeto.'),'error'); return false; } return $ok;
    }
    public static function guard_store_add($p,$request): void {
        if(self::enabled($p) && !self::$internal) throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('swaf_area_required',esc_html(self::t('Open the product to enter the project area.','Abra o produto para informar a área do projeto.')),400);
    }
    public static function loop_link($html,$p) {
        return self::enabled($p)?'<a class="button" href="'.esc_url(get_permalink($p->get_id())).'">'.esc_html(self::t('Calculate quantity','Calcular quantidade')).'</a>':$html;
    }
    public static function quantity_html($html,$key,$item) { return isset($item['swaf'])?'<span>'.esc_html((string)$item['quantity']).'</span>':$html; }
    public static function quantity_editable($editable,$p,$item) { return isset($item['swaf'])?false:$editable; }
    public static function guard_update($valid,$key,$item,$qty) {
        if(isset($item['swaf']) && (float)$qty!==(float)$item['quantity']) {wc_add_notice(self::t('Click the product to edit the project area and options.','Clique no produto para editar a área e as opções do projeto.'),'error');return false;}return $valid;
    }
    public static function guard_store_update($valid,$qty,$p,$item) {
        if(isset($item['swaf']) && (float)$qty!==(float)$item['quantity']) return new WP_Error('swaf_edit_project',self::t('Click the product to edit the project area and options.','Clique no produto para editar a área e as opções do projeto.'));return $valid;
    }
    public static function permalink($url,$item,$key) {
        return isset($item['swaf'])?add_query_arg(['swaf_edit'=>$item['swaf']['group'],'swaf_token'=>wp_create_nonce('swaf_view_'.$item['swaf']['parent_id'])],get_permalink($item['swaf']['parent_id'])):$url;
    }
    public static function item_data($data,$item) {
        if(empty($item['swaf'])) return $data; $s=$item['swaf'];$parent=$s['role']==='parent';
        $coverage=$s['coverage'];
        $data[]=['key'=>self::t('Project area','Área do projeto'),'value'=>number_format_i18n($s['area']/self::SCALE,2).' m²'];
        $data[]=['key'=>self::t('Coverage','Cobertura'),'value'=>number_format_i18n($item['quantity']*$coverage/self::SCALE,2).' m²'];
        $data[]=['key'=>self::t('Waste','Sobra'),'value'=>(string)($s['waste']).'%'];
        $data[]=['key'=>self::t('Edit project','Editar projeto'),'value'=>'<a href="'.esc_url(self::permalink('', $item,'')).'">'.esc_html(self::t('Change area or waste','Alterar área ou sobra')).'</a>'];return $data;
    }
    private static function errors($cart): array {
        $groups=[];$errors=[];
        foreach($cart->get_cart() as $i){if(!isset($i['swaf']))continue;$s=$i['swaf'];$groups[$s['group']][]=$i;}
        foreach($groups as $items){$parents=array_values(array_filter($items,fn($i)=>$i['swaf']['role']==='parent'));if(count($parents)!==1){$errors[]='orphan';continue;}$p=$parents[0];$s=$p['swaf'];if(count($items)!==1 || (int)$p['quantity']!==$s['boxes'])$errors[]='quantity';
        }
        return $errors;
    }
    public static function check_classic(): void {
        if(WC()->cart && self::errors(WC()->cart))wc_add_notice(self::t('A project has inconsistent quantities. Remove it and calculate again.','Um projeto tem quantidades inconsistentes. Remova-o e calcule novamente.'),'error');
    }
    public static function check_store($errors,$cart): void {
        if(self::errors($cart))$errors->add('swaf_inconsistent',self::t('A project has inconsistent quantities. Remove it and calculate again.','Um projeto tem quantidades inconsistentes. Remova-o e calcule novamente.'));
    }
    public static function order_meta($item,$key,$values,$order): void {
        if(empty($values['swaf']))return;$s=$values['swaf'];$parent=$s['role']==='parent';
        $item->add_meta_data(self::t('Project area','Área do projeto'),number_format_i18n($s['area']/self::SCALE,2).' m²');
        $item->add_meta_data(self::t('Coverage','Cobertura'),number_format_i18n($values['quantity']*($s['coverage'])/self::SCALE,2).' m²');
        $item->add_meta_data(self::t('Waste','Sobra'),($s['waste']).'%');$item->add_meta_data('_swaf_project',$s);
    }
}

}
