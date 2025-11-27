<?php 
/**
 * Plugin Name: Stripe Custom by Vendor
 * Plugin URI: https://dcvendorchild
 * Description: Extension to add allow for stripe custom accounts
 * Version: 1.0
 * Author: Ohr Tsadok
 * Author URI: http://ohrtsadok.com
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'wc_stripe_generate_create_intent_request', 'filter_wc_stripe_payment_client_id_mod', 10, 3 );
function filter_wc_stripe_payment_client_id_mod( $post_data, $order, $source ) {
	$total = $order->get_total();
	$items = $order->get_items();
	foreach( $items as $item_id => $line_item ){
		$item_data = $line_item->get_data();
		$product = $line_item->get_product();
		$product_sku = $product->get_sku();
		$product_id = $line_item->get_product_id();
	}
	$vendor_id = get_post_field( 'post_author', $product_id );
	$vendor_stripe_commission = get_user_meta($vendor_id,'stripe_connect_custom_commission',3);
	$application_fee_amount = 0;
	if($vendor_stripe_commission == 0){
		$vendor_stripe_commission = 2.9;
	}
	if($vendor_stripe_commission != 0){
		if(!$vendor_stripe_commission or $vendor_stripe_commission == ''){
			$vendor_stripe_commission = 5.9;
		}
// 	$application_fee = $total * ($vendor_stripe_commission / 100) * 100;
	  $fullfee = ($total * 100) * ($vendor_stripe_commission / 100) + 30;
   $stripe_fee = ($total * 100) * (183 / 10000) + 5;
  $application_fee_amount = $fullfee - $stripe_fee;
	}
	$post_data['application_fee_amount'] = round($application_fee_amount);




	return $post_data;
}
add_action( 'show_user_profile', 'stripe_connect_custom_profile_fields' );
add_action( 'edit_user_profile', 'stripe_connect_custom_profile_fields' );

function stripe_connect_custom_profile_fields( $user ) { ?>
	<?php 
$user_meta = get_userdata($user->ID);
$user_roles = $user_meta->roles;

// if ( in_array( 'dc_vendor', $user_roles, true ) ) {
    //echo User is a administrator';


?>
    <h3><?php _e("Stripe Connect Custom information", "blank"); ?></h3>
	
    <table class="form-table">
    <tr>
        <th><label for="stripe_connect_custom_stripe_id"><?php _e("Vendor Stripe client id"); ?></label></th>
        <td>
            <input type="text" name="stripe_connect_custom_stripe_id" id="stripe_connect_custom_stripe_id" value="<?php echo esc_attr( get_the_author_meta( 'stripe_connect_custom_stripe_id', $user->ID ) ); ?>" class="regular-text" /><br />
            <span class="description"><?php _e("Please enter the Vendor's Stripe ID."); ?></span>
        </td>
    </tr>
    <tr>
        <th><label for="stripe_connect_custom_commission"><?php _e("TCF's Commission Percentage"); ?></label></th>
        <td>
            <input type="text" name="stripe_connect_custom_commission" id="stripe_connect_custom_commission" value="<?php echo esc_attr( get_the_author_meta( 'stripe_connect_custom_commission', $user->ID ) ); ?>" class="regular-text" /><br />
            <span class="description"><?php _e("Please enter the Vendor's commission."); ?></span>
        </td>
    </tr>
   
    </table>
<?php }
add_action( 'personal_options_update', 'save_stripe_connect_custom_user_profile_fields' );
add_action( 'edit_user_profile_update', 'save_stripe_connect_custom_user_profile_fields' );

function save_stripe_connect_custom_user_profile_fields( $user_id ) {
    if ( !current_user_can( 'edit_user', $user_id ) ) { 
        return false; 
    }
    update_user_meta( $user_id, 'stripe_connect_custom_stripe_id', $_POST['stripe_connect_custom_stripe_id'] );
    update_user_meta( $user_id, 'stripe_connect_custom_commission', $_POST['stripe_connect_custom_commission'] );
}
//add author to product so we can associate a vendor to product

add_action('init', 'stripe_connect_custom_add_author_woocommerce', 999 );
function stripe_connect_custom_add_author_woocommerce() {
    add_post_type_support( 'product', 'author' );
}
$dc_vendor_what = "";
//add vendor stripe connect account to every api call
function stripe_connect_custom_add_stripe_id_header($headers){
	
	global $wp,$post,$ohrder;
	
	if ( isset($wp->query_vars['order-pay']) && absint($wp->query_vars['order-pay']) > 0 ) {
		$order_id = absint($wp->query_vars['order-pay']); // The order ID

		$order    = wc_get_order( $order_id ); // Get the WC_Order Object instance
		foreach ($order->get_items() as $item_id => $item) {
			$product_id = $item->get_product_id();
			break;
		}
	}else{
			if(WC()->session){
				$cart_data = WC()->session->get('cart');
				if(count($cart_data)>0){
					$product_id = $cart_data[array_keys($cart_data)[0]]['product_id'];
				}
				if($ohrder and $ohrder->get_items()){

				foreach ($ohrder->get_items() as $item_id => $item) {
					$product_id = $item->get_product_id();
					break;
				}
				
				}
			}else{
				if($post){
					$post_id = $post->ID;
				}
				if(isset($post_id) && $post_id){
					$order = wc_get_order($post->ID);

				}else{
					$order = $ohrder;

				}
				if($order and $order->get_items()){

				foreach ($order->get_items() as $item_id => $item) {
					$product_id = $item->get_product_id();
					break;
				}
				}
			}
		
	}
	if(isset($product_id)){
		$vendor_id = get_post_field( 'post_author', $product_id );
		$vendor_stripe_account = get_user_meta($vendor_id,'stripe_connect_custom_stripe_id',true);
		$headers['Stripe-Account'] = $vendor_stripe_account;
	}
	return $headers;
}
add_filter('woocommerce_stripe_request_headers','stripe_connect_custom_add_stripe_id_header');


//Add account id to stripe js
function stripe_connect_filter_request_args($stripe_params){
	global $post;
	if(!WC()->session){
		return $stripe_params;
	}
	$cart_data = WC()->session->get('cart',null);
	if(!$cart_data){
		return $stripe_params;
	}
	$order = wc_get_order($post->ID);
	$test_product_ids = [627]; // Product IDs to force test mode

	if(count($cart_data)>0){
		$product_id = $cart_data[array_keys($cart_data)[0]]['product_id'];
	}
	
	global $wp;

	if ( isset($wp->query_vars['order-pay']) && absint($wp->query_vars['order-pay']) > 0 ) {
		$order_id = absint($wp->query_vars['order-pay']); // The order ID

		$order    = wc_get_order( $order_id ); // Get the WC_Order Object instance
		foreach ($order->get_items() as $item_id => $item) {
			$product_id = $item->get_product_id();
			break;
		}
	}

	if(in_array($product_id,$test_product_ids)){
		$stripe_settings = get_option('woocommerce_stripe_settings');

		$stripe_params['key'] = $stripe_settings['test_publishable_key'];
	}
	$vendor_id = get_post_field( 'post_author', $product_id );
	$vendor_stripe_account = get_user_meta($vendor_id,'stripe_connect_custom_stripe_id',true);
	$stripe_params['stripeAccount'] = $vendor_stripe_account;
	$stripe_params['product_id'] = 	$product_id;

	return $stripe_params;
}
add_filter('wc_stripe_params','stripe_connect_filter_request_args',10,1);
add_filter('wc_stripe_refund_request','custom_wc_stripe_refund_request',10,2);
function custom_wc_stripe_refund_request($request,$order){
	global $ohrder;
	$ohrder = $order;
	return $request;
}
add_filter('wc_stripe_force_save_source','force_it',10,1);
function force_it($args){
	
	return true;
	
}
add_action('woocommerce_init', function() {
    if (isset($_GET['team'])) {
        $team_slug = sanitize_text_field($_GET['team']);
        WC()->session->set('team', $team_slug);
		if(isset($_GET['team_name'])){
			$team_name = sanitize_text_field($_GET['team_name']);
			WC()->session->set('team_name', $team_name);
		}
        setcookie('team', $team_slug, time() + 3600, COOKIEPATH, COOKIE_DOMAIN);
		setcookie('team_name', $team_name, time() + 3600, COOKIEPATH, COOKIE_DOMAIN);
    } elseif (WC()->session && !WC()->session->get('team') && isset($_COOKIE['team'])) {
		        WC()->session->set('team', sanitize_text_field($_COOKIE['team']));

		if(WC()->session && !WC()->session->get('team_name') && isset($_COOKIE['team_name'])){
		WC()->session->set('team_name', sanitize_text_field($_COOKIE['team_name']));
		}

    }
});
add_action('woocommerce_checkout_create_order', function($order, $data) {
    $team_slug = WC()->session->get('team');
    if ($team_slug) {
        $order->update_meta_data('team', $team_slug);
    }
	 $team_name = WC()->session->get('team_name');
    if ($team_name) {
        $order->update_meta_data('team_name', $team_name);
    }
}, 10, 2);
add_action('woocommerce_admin_order_data_after_billing_address', function($order){
    $team_slug = $order->get_meta('team');
    if ($team_slug) {
        echo "<p><strong>Team Slug:</strong> " . esc_html($team_slug) . "</p>";
    }
});

add_action('rest_api_init', function () {
    register_rest_route('s4c/v1', '/create-cause', [
        'methods'  => ['POST','OPTIONS'],
        'callback' => 'custom_api_create_user_and_product',
        'permission_callback' => 'custom_api_requires_authenticated_user',
    ]);
});

function custom_api_requires_authenticated_user() {
	error_log("authenticate");
    return is_user_logged_in();
}

function custom_api_create_user_and_product($request) {
	    $params = $request->get_json_params();
	
    // --- USER LOGIC ---
    // Make the email the org@thechesedfund.local
    $email = sanitize_email($params['email'] ?? '');
//     if (empty($email) || !is_email($email)) {
//         return new WP_REST_Response(['error' => 'Valid email is required'], 400);
//     }
    $user = get_user_by('email', $email);

    if (!$user) {
        $username = sanitize_user($params['username'] ?? current(explode('@', $email)), true);
        if (username_exists($username)) {
            return new WP_REST_Response(['error' => 'Username already exists'], 409);
        }

        $user_data = [
            'user_login'   => $username,
            'user_email'   => $email,
            'user_pass'    => wp_generate_password(),
            'role'         => 'author',
            'first_name'   => sanitize_text_field($params['first_name'] ?? ''),
            'last_name'    => sanitize_text_field($params['last_name'] ?? ''),
            'display_name' => sanitize_text_field($params['display_name'] ?? ''),
        ];

        $user_id = wp_insert_user($user_data);

        if (is_wp_error($user_id)) {
            return new WP_REST_Response(['error' => $user_id->get_error_message().' - '.$username], 400);
        }

        if (!empty($params['meta']) && is_array($params['meta'])) {
            foreach ($params['meta'] as $key => $value) {
                update_user_meta($user_id, sanitize_key($key), sanitize_text_field($value));
            }
        }

        $user = get_user_by('id', $user_id);
    }
	$stripe_account = getStripeAccountForOrg($params['product_meta']['subdomain']);
	if(isset($stripe_account['id'])){
		update_user_meta($user->ID,'stripe_connect_custom_stripe_id',$stripe_account['id']);
	}
    // --- PRODUCT LOGIC ---
    $product_name  = sanitize_text_field($params['product_name'] ?? 'Sample Product');
    $product_price = floatval($params['product_price'] ?? 0);
	$product = get_product_by_metas($params['product_meta']['subdomain'],$params['product_meta']['cause']);
	if(!$product){
	
		$product = new WC_Product_Simple();
		$product->set_status('publish');
		$product->set_catalog_visibility('visible');
		$increment = $params['product_meta']['increment'];
		$rounds = $params['product_meta']['rounds'];
		if($increment == 0){
			if($rounds > -1){
			update_post_meta( $product->get_id(), '_stock', $rounds);
			}

		}else{
			update_post_meta( $product->get_id(), '_stock', $rounds * $product_price);

		}
		
		
        // Set the stock status (e.g., instock)
        update_post_meta( $product->get_id(), '_stock_status', 'instock' );
	}
	$prizes = $params['product_meta']['prizes'];
		if($prizes){
			$prizes_json = json_decode($prizes);
			if($prizes_json){
				$product->update_meta_data('prize_numbers',json_encode($prizes_json));
			}else{
// 				if($increment == 0 ){
// 					$winners = randomize_prizes($product->get_id(),$params['product_meta']);
// 				}else{
			$possible_numbers = generate_price_array($product_price,$params['product_meta']);
			// Remove prices that are already used in existing orders
			$count = 0;
			if($params['product_meta']['increment'] == 0){
				$count = get_total_sold_by_product_id($product->get_id()) ?? 0;
				$possible_numbers = array_splice($possible_numbers,0,$count);
			}else{
				$orders = get_orders_ids_by_products([$product->get_id()]);
				if (!empty($orders)) {
					$possible_numbers = remove_used_prices($orders, $possible_numbers);
				}
			}
			$prize_numbers = json_decode($product->get_meta('prize_numbers'),true);
			$prizes = explode(',',$prizes);
			if($prize_numbers){
				foreach($prize_numbers as $prize_number=>$prize){
					if (($key = array_search($prize, $prizes)) !== false) {
						array_splice($prizes,$key,1);
					}else{
						unset($prize_numbers[$prize_number]);
					}
				}
				
			}
			$winners = $prize_numbers ?? [];
			foreach($prizes as $prize){
				$winner = array_rand($possible_numbers);
				$winners[$possible_numbers[$winner]+$count] = $prize;
				unset($possible_numbers[$winner]);
			}
// 				}
			$product->update_meta_data('prize_numbers',json_encode($winners));
			}
		}
	$product->set_name($product_name);


	$product->set_regular_price($product_price);

    $product->set_short_description(sanitize_text_field($params['description'] ?? ''));
   
    // Add product meta before saving
    if (!empty($params['product_meta']) && is_array($params['product_meta'])) {
        foreach ($params['product_meta'] as $meta_key => $meta_value) {
			if($meta_key != "increment" and $meta_key != "rounds"and $meta_key != "max_price"){
            $product->update_meta_data(sanitize_key($meta_key), sanitize_text_field($meta_value));
			}
        }
    }
    $product->save();
	$data_url = $params['cause_image'] ?? '';
	if($data_url && strpos($data_url, 'data:image/') === 0){
		$product_id = $product->get_id();
	$upload = custom_upload_base64_image($data_url, $product_id);
	set_post_thumbnail($product_id, $upload);
	}else{
		if(!$data_url){
		delete_post_thumbnail($product->get_id());
		}
	}

	 wp_update_post([
		'ID' => $product->get_id(),
		'post_author' => $user->ID
	]);
    return new WP_REST_Response([
        'message'     => 'User and product processed successfully.',
        'success' => true,
		'link' => $product->get_permalink()
    ], 201);
}
function getStripeAccountForOrg($org) {
//     $url = "https://thechesedfund.com/organizations/public/$org?withid=true";
	$url = "https://us-central1-tcf-backend-prod.cloudfunctions.net/organizations/public/$org?withid=true";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    $response = curl_exec($ch);
    curl_close($ch);

    // Decode JSON
    $data = json_decode($response, true);
    if (isset($data['account_id'])) {
        return ['id' => $data['account_id']];
    } else {
        return ['error'=>$data];
    }
}
function get_product_by_metas($subdomain,$cause){
	$args = [
    'post_type'      => 'product',
    'post_status'    => 'publish,draft',
    'posts_per_page' => -1, // get all matching products
	'fields'         => 'ids',
    'meta_query'     => [
        'relation' => 'AND',
        [
            'key'     => 'subdomain',
            'value'   => $subdomain,
            'compare' => '='
        ],
        [
            'key'     => 'cause',
            'value'   => $cause,
            'compare' => '='
        ],
    ]
];
	$query = new WP_Query($args);
    return $query->have_posts() ? wc_get_product($query->posts[0]) : null;

}
add_action('rest_api_init', function () {
    register_rest_route('s4c/v1', '/product', [
        'methods'             => 'GET',
        'callback'            => 'get_product_for_cause',
        'permission_callback' => '__return_true', // adjust for security if needed
    ]);
});
function get_product_for_cause($request){

	$product = get_product_by_metas($request['subdomain'],$request['cause']);
	if(!$product){
		return new WP_REST_Response([
        'rounds'     => '1',
        'increment'  => '1',
        'max_price' => '360',
		'cause_image'=>'',
		'prizes' => '',
		'with_prizes'=> false,
		'allow_installments' => false,
		'collect_fees' => false,
		'prevent_gift_cards' => true,
		'hide_coupons' => false,
		'put_above_text' => false,
			'confirmation_quantity' => 5,
			'display_donations' => false,
		'display_teams' => false,
			'show_buy_highest_ticket' => false,
			'show_donate_button' => false,
			'hide_purchase_button' => false

    ], 201); 
	}
	$image_id = $product->get_image_id();
	$image_url = "";
	if ($image_id) {
		$image_url = wp_get_attachment_url($image_id);
	}
	if($product){
		return new WP_REST_Response([
        'rounds'     => $product->get_meta('rounds'),
        'increment'  => $product->get_meta('increment'),
        'max_price' =>$product->get_price(),
		'cause_image'=>$image_url,
		'prizes' => $product->get_meta('prizes'),
		'with_prizes'=>$product->get_meta('byprizes') == "yes",
		'product_name' => $product->get_name(),
		'allow_installments'=>$product->get_meta('allow_installments') == "yes",
		'max_installments' => $product->get_meta('max_installments'),
		'min_donation' => $product->get_meta('min_donation'),
		'buy_now_button' => $product->get_meta('buy_now_button') == "yes",
		'buy_now_price' => $product->get_meta('buy_now_price') ?? 10,
		'collect_fees' => $product->get_meta('collect_fees') == "yes",
		'default_fees_checked' => $product->get_meta('default_fees_checked') == "yes",
		'prevent_gift_cards' => $product->get_meta('prevent_gift_cards') == "yes",
		'hide_coupons' => $product->get_meta('hide_coupons') == "yes",
		'sticky_buy_button'=> $product->get_meta('sticky_buy_button') == "yes",
		'confirmation_quantity' => $product->get_meta('confirmation_quantity') ?? 5,
		'display_donations'=> $product->get_meta('display_donations') == "yes",
		'display_teams'=> $product->get_meta('display_teams') == "yes",
'show_buy_highest_ticket' => $product->get_meta('show_buy_highest_ticket') == "yes",
			'show_donate_button' => $product->get_meta('show_donate_button') == "yes",
			'buy_now_end_date' => $product->get_meta('buy_now_end_date'),
			'buy_now_start_date' => $product->get_meta('buy_now_start_date'),
			'hide_purchase_button' => $product->get_meta('hide_purchase_button') == "yes",
			'show_ticket_sold_thermometer' => $product->get_meta('show_ticket_sold_thermometer') == "yes",
			'show_amount_raised_thermometer' => $product->get_meta('show_amount_raised_thermometer') == "yes",
			'product_id'=>$product->get_id(),
			'buy_highest_ticket_text'=>$product->get_meta('buy_highest_ticket_text'),
			'custom_purchase_ticket_text'=>$product->get_meta('custom_purchase_ticket_text'),
			'custom_buy_now_text'=> $product->get_meta('custom_buy_now_text')
    ], 201); 
	}
}
function custom_upload_base64_image($data_url, $post_id = 0) {
    if (preg_match('/^data:image\/(\w+);base64,/', $data_url, $type)) {
        $data = substr($data_url, strpos($data_url, ',') + 1);
        $type = strtolower($type[1]); // jpg, png, gif

        if (!in_array($type, ['jpg', 'jpeg', 'png', 'gif'])) {
            return new WP_Error('invalid_type', 'Unsupported image type.');
        }

        $data = base64_decode($data);
        if ($data === false) {
            return new WP_Error('decode_failed', 'Image decode failed.');
        }
    } else {
        return new WP_Error('invalid_format', 'Invalid image format.');
    }

    $filename = 'product-' . uniqid() . '.' . $type;

    // Save to upload directory
    $upload_dir = wp_upload_dir();
    $file_path  = $upload_dir['path'] . '/' . $filename;

    file_put_contents($file_path, $data);

    // Register the file in the media library
    $attachment = [
        'post_mime_type' => 'image/' . $type,
        'post_title'     => sanitize_file_name($filename),
        'post_content'   => '',
        'post_status'    => 'inherit'
    ];

    $attach_id = wp_insert_attachment($attachment, $file_path, $post_id);
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $attach_data = wp_generate_attachment_metadata($attach_id, $file_path);
    wp_update_attachment_metadata($attach_id, $attach_data);

    return $attach_id;
}
add_action('rest_api_init', function () {
    remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');

    add_filter('rest_pre_serve_request', function ($value) {
//         $allowed_origins = [
//             'http://localhost:5000',
// 			 'https://localhost:3000',

//             'https://thechesedfund.com',
// 			'https://us-central1-tcf-backend-prod.cloudfunctions.net'
			
//         ];
//         $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
//         if (in_array($origin, $allowed_origins)) {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Headers: Authorization, Content-Type');
//         }

        return $value;
    });
});
add_filter( 'doing_it_wrong_trigger_error', '__return_false' );

add_filter( 'deprecated_argument_trigger_error', '__return_false' );

add_filter( 'deprecated_function_trigger_error', '__return_false' );