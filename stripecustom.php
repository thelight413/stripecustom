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
// 1) Register your route
add_action( 'rest_api_init', function () {
    error_log( 'rest_api_init fired: ' . $_SERVER['REQUEST_URI'] );

    register_rest_route( 's4c/v1', '/product', [
        'methods'             => [ 'GET', 'OPTIONS' ],
        'callback'            => 'get_product_for_cause',
        'permission_callback' => '__return_true',
    ] );
} );

// 2) Global CORS for REST responses
add_filter( 'rest_pre_serve_request', function ( $served, $result, $request, $server ) {
    $origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? $_SERVER['HTTP_ORIGIN'] : 'none';

    error_log(
        'rest_pre_serve_request: method=' . $_SERVER['REQUEST_METHOD'] .
        ' uri=' . $_SERVER['REQUEST_URI'] .
        ' origin=' . $origin
    );

    // Allow localhost and prod frontend
    $allowed_origins = [
        'https://localhost:3000',
        'https://scratch4chesed.com',
    ];

    if ( in_array( $origin, $allowed_origins, true ) ) {
        header( 'Access-Control-Allow-Origin: ' . $origin );
        header( 'Access-Control-Allow-Credentials: true' );
    }

    header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS' );
    header( 'Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce' );

    // If it's a preflight, we can end it here with just headers.
    if ( 'OPTIONS' === $_SERVER['REQUEST_METHOD'] ) {
        // Tell WP we've sent the response
        return true;
    }

    // Let WP continue to send the actual REST response
    return $served;
}, 10, 4 );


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
// 	error_log($wp);
// 	error_log($post);
// 	error_log($ohrder);
	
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
add_filter('wc_stripe_force_save_source','custom_customer_args',10,1);
function custom_customer_args($args){
	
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
        'methods'  => ['POST'],
        'callback' => 'custom_api_create_user_and_product',
        'permission_callback' => 'custom_api_requires_authenticated_user',
    ]);
});

function custom_api_requires_authenticated_user($request) {
    if ( 'OPTIONS' === $request->get_method() ) {
        return true;
    }
    return is_user_logged_in();
}

function custom_api_create_user_and_product( $request ) {
  	$params       = $request->get_json_params();
    $product_meta = isset( $params['product_meta'] ) && is_array( $params['product_meta'] )
        ? $params['product_meta']
        : [];
	
    $normalized_tiers      = normalize_tiers_payload( $params['tiers'] ?? ( $product_meta['tiers'] ?? [] ) );
    $is_tiered             = ! empty( $normalized_tiers );
    $product_meta['tiers'] = $normalized_tiers;
    $product_meta['is_tiered'] = $is_tiered ? 'yes' : 'no';
    // --- USER LOGIC ---
    $email = sanitize_email( $params['email'] ?? '' );
    $user  = get_user_by( 'email', $email );

    if ( ! $user ) {
        $username = sanitize_user( $params['username'] ?? current( explode( '@', $email ) ), true );
        if ( username_exists( $username ) ) {
            return new WP_REST_Response( [ 'error' => 'Username already exists' ], 409 );
        }

        $user_data = [
            'user_login'   => $username,
            'user_email'   => $email,
            'user_pass'    => wp_generate_password(),
            'role'         => 'author',
            'first_name'   => sanitize_text_field( $params['first_name'] ?? '' ),
            'last_name'    => sanitize_text_field( $params['last_name'] ?? '' ),
            'display_name' => sanitize_text_field( $params['display_name'] ?? '' ),
        ];

        $user_id = wp_insert_user( $user_data );

        if ( is_wp_error( $user_id ) ) {
            return new WP_REST_Response(
                [ 'error' => $user_id->get_error_message() . ' - ' . $username ],
                400
            );
        }

        if ( ! empty( $params['meta'] ) && is_array( $params['meta'] ) ) {
            foreach ( $params['meta'] as $key => $value ) {
                if ( is_array( $value ) ) {
                    update_user_meta( $user_id, sanitize_key( $key ), json_encode( $value ) );
                } else {
                    update_user_meta( $user_id, sanitize_key( $key ), sanitize_text_field( $value ) );
                }
            }
        }

        $user = get_user_by( 'id', $user_id );
    }

    $subdomain = sanitize_text_field( $product_meta['subdomain'] ?? '' );
    $cause     = sanitize_text_field( $product_meta['cause'] ?? '' );

    if ( $subdomain ) {
        $stripe_account = getStripeAccountForOrg( $subdomain );
        if ( isset( $stripe_account['id'] ) ) {
            update_user_meta( $user->ID, 'stripe_connect_custom_stripe_id', $stripe_account['id'] );
        }
    }

    // --- PRODUCT LOGIC ---
   	$product_name  = sanitize_text_field( $params['product_name'] ?? 'Sample Product' );
    $product_price = floatval( $params['product_price'] ?? 0 );

    // Ticket config meta (for generator)
    $increment = isset( $product_meta['increment'] ) ? floatval( $product_meta['increment'] ) : 1.0;
    $rounds    = isset( $product_meta['rounds'] ) ? intval( $product_meta['rounds'] ) : 1;

    // Find existing product for this subdomain/cause
    $product = get_product_by_metas( $subdomain, $cause );
    $is_new  = ! $product;

    if ( ! $product ) {
        $product = $is_tiered ? new WC_Product_Variable() : new WC_Product_Simple();
        $product->set_status( 'publish' );
        $product->set_catalog_visibility( 'visible' );
    } else {
        if ( $is_tiered && 'variable' !== $product->get_type() ) {
            wp_set_object_terms( $product->get_id(), 'variable', 'product_type' );
            $product = wc_get_product( $product->get_id() );
        }
        if ( ! $is_tiered && 'simple' !== $product->get_type() ) {
            $child_ids = $product->get_children();
            foreach ( $child_ids as $child_id ) {
                wp_delete_post( $child_id, true );
            }
            $product->set_attributes( [] );
            wp_set_object_terms( $product->get_id(), 'simple', 'product_type' );
            $product = wc_get_product( $product->get_id() );
        }
    }
	// -----------------------------
    // LOCKED TICKET CONFIG (WRITE-ONCE)
    // -----------------------------
    if ( $is_new ) {
		$product_id = $product->get_id();

        // First creation: allow API to set these (or default)
        $max_ticket_value = isset( $product_meta['max_ticket_value'] )
            ? (float) $product_meta['max_ticket_value']
            : (float) $product_price;

        $increment = isset( $product_meta['increment'] )
            ? (float) $product_meta['increment']
            : 1.0;

        $rounds = isset( $product_meta['rounds'] )
            ? (int) $product_meta['rounds']
            : 1;

        if ( $max_ticket_value <= 0 ) {
            $max_ticket_value = $product_price;
        }
        if ( $increment <= 0 ) {
            $increment = 1.0;
        }
        if ( $rounds <= 0 ) {
            $rounds = 1;
        }

        // Persist locked config
        update_post_meta( $product_id, 'max_ticket_value', $max_ticket_value );
        update_post_meta( $product_id, 'increment', $increment );
        update_post_meta( $product_id, 'rounds', $rounds );
    } else {
		$product_id = $product->get_id();
        // Existing product: IGNORE any incoming changes; reuse stored values
        $max_ticket_value = (float) get_post_meta( $product_id, 'max_ticket_value', true );
        $increment        = (float) get_post_meta( $product_id, 'increment', true );
        $rounds           = (int)   get_post_meta( $product_id, 'rounds', true );

        // Ensure we don’t accidentally overwrite them from payload later
        unset( $product_meta['max_ticket_value'], $product_meta['increment'], $product_meta['rounds'] );
    }
	if ( $is_new ) {
        if ( $increment == 0 ) {
            if ( $rounds > -1 ) {
                update_post_meta( $product_id, '_stock', $rounds );
            }
        } else {
            update_post_meta( $product_id, '_stock', $rounds * $product_price );
        }
        update_post_meta( $product_id, '_stock_status', 'instock' );
    }
	$prizes_raw = $product_meta['prizes'] ?? '';

    if ( ! empty( $prizes_raw ) ) {
        $decoded = json_decode( $prizes_raw, true );

        if ( is_array( $decoded ) ) {
            $product->update_meta_data( 'prize_numbers', wp_json_encode( $decoded ) );
        } else {
            $prize_names = array_filter( array_map( 'trim', explode( ',', $prizes_raw ) ) );

            if ( ! empty( $prize_names ) ) {
                $max_value = $max_ticket_value;
                $onlyeven  = ! empty( $product_meta['onlyeven'] ) && $product_meta['onlyeven'] === 'yes';

                $possible_numbers = [];
                for ( $r = 0; $r < $rounds; $r++ ) {
                    for ( $v = 1.0; $v <= $max_value + 0.00001; $v += $increment ) {
                        $value = round( $v, 2 );
                        if ( $onlyeven && ( (int) $value % 2 !== 0 ) ) {
                            continue;
                        }
                        $possible_numbers[] = $value;
                    }
                }

                shuffle( $possible_numbers );

                $winners = [];
                foreach ( $prize_names as $prize_name ) {
                    if ( empty( $possible_numbers ) ) {
                        break;
                    }
                    $ticket_number = array_pop( $possible_numbers );
                    $key           = tcf_normalize_ticket_key( $ticket_number );
                    $winners[ $key ] = $prize_name;
                }

                if ( ! empty( $winners ) ) {
                    $product->update_meta_data( 'prize_numbers', wp_json_encode( $winners ) );
                }
            }
        }

        $product->update_meta_data( 'byprizes', 'yes' );
    }
    
   

    // --- Core product fields ---

    $product->set_name( $product_name );
    $product->set_regular_price( $product_price );
    $product->set_short_description( sanitize_text_field( $params['description'] ?? '' ) );

    // Ticket-related meta for generator
    $product->update_meta_data( 'max_ticket_value', $product_price );
    $product->update_meta_data( 'increment', $increment );
    $product->update_meta_data( 'rounds', $rounds );
    // 'onlyeven' is assumed already in $product_meta, will be saved below
 	// ----------------------------------
    // Save other meta, but DO NOT overwrite locked keys on existing products
    // ----------------------------------
    $locked_keys = [ 'max_ticket_value', 'increment', 'rounds' ];

    if ( ! empty( $product_meta ) && is_array( $product_meta ) ) {
        foreach ( $product_meta as $meta_key => $meta_value ) {

            if ( ! $is_new && in_array( $meta_key, $locked_keys, true ) ) {
                // skip changes to locked fields for existing products
                continue;
            }

            if ( is_array( $meta_value ) ) {
                $product->update_meta_data( sanitize_key( $meta_key ), wp_json_encode( $meta_value ) );
            } else {
                $product->update_meta_data( sanitize_key( $meta_key ), sanitize_text_field( $meta_value ) );
            }
        }
    }
    // Add / update product meta from payload
    if ( ! empty( $product_meta ) && is_array( $product_meta ) ) {
        foreach ( $product_meta as $meta_key => $meta_value ) {
            if ( is_array( $meta_value ) ) {
                $product->update_meta_data( sanitize_key( $meta_key ), wp_json_encode( $meta_value ) );
            } else {
                $product->update_meta_data( sanitize_key( $meta_key ), sanitize_text_field( $meta_value ) );
            }
        }
    }

    // Save product (this will trigger tcf_generate_tickets_for_product via save_post_product)
    $product->save();

    // Sync variations if tiered
    if ( $is_tiered ) {
        sync_product_tier_variations( $product, $normalized_tiers );
    }

    // Handle image
    $data_url = $params['cause_image'] ?? '';
    if ( $data_url && strpos( $data_url, 'data:image/' ) === 0 ) {
        $product_id = $product->get_id();
        $upload     = custom_upload_base64_image( $data_url, $product_id );
        set_post_thumbnail( $product_id, $upload );
    } else {
        if ( ! $data_url ) {
            delete_post_thumbnail( $product->get_id() );
        }
    }

    // Set product author
    wp_update_post( [
        'ID'          => $product->get_id(),
        'post_author' => $user->ID,
    ] );

    return new WP_REST_Response( [
        'message' => 'User and product processed successfully.',
        'success' => true,
        'link'    => $product->get_permalink(),
    ], 201 );
}

function getStripeAccountForOrg($org) {
//     $url = "https://thechesedfund.com/organizations/public/$org?withid=true";
	$url = "https://us-central1-tcf-backend.cloudfunctions.net/organizations/public/$org?withid=true";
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
        'methods'             => ['GET', 'OPTIONS'],
        'callback'            => 'get_product_for_cause',
        'permission_callback' => '__return_true',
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
			'variations' => tcf_get_product_tiers_data($product),
			'buy_highest_ticket_text'=>$product->get_meta('buy_highest_ticket_text'),
			'custom_purchase_ticket_text'=>$product->get_meta('custom_purchase_ticket_text'),
			'custom_buy_now_text'=> $product->get_meta('custom_buy_now_text'),
			'allow_impulse_discount'=>$product->get_meta('allow_impulse_discount') == "yes",
			'impulse_discount_amount'=>$product->get_meta('impulse_discount_amount'),
			'impulse_discount_time_limit'=>$product->get_meta('impulse_discount_time_limit'),
			'is_tiered'=> $product->get_meta('is_tiered') == "yes",
			'tiers'=>json_decode($product->get_meta('tiers')) ?? []

			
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
function normalize_tiers_payload($tiers) {
	if (empty($tiers)) {
		return [];
	}

	if (is_string($tiers)) {
		$decoded = json_decode($tiers, true);
		if (json_last_error() === JSON_ERROR_NONE) {
			$tiers = $decoded;
		} else {
			return [];
		}
	}

	if (!is_array($tiers)) {
		return [];
	}

	$normalized = [];
	foreach ($tiers as $tier) {
		if (!is_array($tier)) {
			continue;
		}

		$name = sanitize_text_field($tier['name'] ?? '');
		if ($name === '') {
			continue;
		}

		$normalized[] = [
			'name'      => $name,
			'increment' => isset($tier['increment']) ? floatval($tier['increment']) : 0,
			'max_price' => isset($tier['max_price']) ? floatval($tier['max_price']) : 0,
			'round'     => isset($tier['round']) ? intval($tier['round']) : 0,
			'image'     => $tier['image'] ?? '',
		];
	}

	return $normalized;
}
function sync_product_tier_variations( $product, $tiers ) {
    if ( ! $product || ! is_a( $product, 'WC_Product' ) || empty( $tiers ) ) {
        return;
    }

    $product_id = $product->get_id();
    if ( ! $product_id ) {
        return;
    }

    // Ensure product is variable
    if ( 'variable' !== $product->get_type() ) {
        wp_set_object_terms( $product_id, 'variable', 'product_type' );
        $product = wc_get_product( $product_id );
    }

    if ( ! $product || 'variable' !== $product->get_type() ) {
        return;
    }

    // --- Set up attribute for tiers (attribute name is "tier") ---

    $attribute_name = 'tier';                        // attribute slug/name
    $attribute_key  = 'attribute_' . $attribute_name; // "attribute_tier"

    $attribute = new WC_Product_Attribute();
    $attribute->set_id( 0 );
    $attribute->set_name( $attribute_name ); // will display as "tier" in admin
    $attribute->set_options( array_values( array_unique( wp_list_pluck( $tiers, 'name' ) ) ) );
    $attribute->set_position( 0 );
    $attribute->set_visible( true );
    $attribute->set_variation( true );

    $product->set_attributes( [ $attribute ] );
    $product->save();

    // --- Collect existing variations, indexed by tier name (via tcf_tier_name) ---

    $existing_children           = $product->get_children();
    $existing_variations_by_name = [];

    foreach ( $existing_children as $child_id ) {
        $child_product = wc_get_product( $child_id );
        if ( ! $child_product ) {
            continue;
        }

        // Prefer dedicated meta
        $child_name = $child_product->get_meta( 'tcf_tier_name', true );

        // Fallback to attribute if meta not yet set (for older data)
        if ( $child_name === '' ) {
            $child_name = $child_product->get_attribute( $attribute_name ); // 'tier'
        }

        if ( $child_name === '' ) {
            // Variation has no recognizable tier name → delete it
            wp_delete_post( $child_id, true );
            continue;
        }

        $normalized = strtolower( trim( $child_name ) );
        $existing_variations_by_name[ $normalized ] = $child_product;
    }

    $created_or_updated_variation_ids = [];

    // --- Create / update variations for each tier ---

    foreach ( $tiers as $index => $tier ) {
        if ( empty( $tier['name'] ) ) {
            continue;
        }

        $tier_name      = $tier['name'];
        $normalized_key = strtolower( trim( $tier_name ) );

        $is_new_variation = ! isset( $existing_variations_by_name[ $normalized_key ] );

        if ( $is_new_variation ) {
            $variation = new WC_Product_Variation();
            $variation->set_parent_id( $product_id );
            $variation->set_status( 'publish' );
        } else {
            $variation = $existing_variations_by_name[ $normalized_key ];
            unset( $existing_variations_by_name[ $normalized_key ] );
            $variation->set_status( 'publish' );
        }

        $variation->set_menu_order( $index );

        // Attribute for Woo UI / selection
        $variation->set_attributes( [
            $attribute_key => $tier_name, // "attribute_tier" => "Gold"
        ] );

        // Store canonical tier name for matching on next sync
        $variation->update_meta_data( 'tcf_tier_name', $tier_name );

        // Tier pricing (required for Woo)
        $max_price = isset( $tier['max_price'] ) ? $tier['max_price'] : 0;
        $variation->set_regular_price( wc_format_decimal( $max_price ) );

        // --- Ticket config per tier (LOCKED for existing variations) ---
        if ( $is_new_variation ) {
            $max_ticket_value = isset( $tier['max_ticket_value'] )
                ? (float) $tier['max_ticket_value']
                : (float) $max_price;

            $increment = isset( $tier['increment'] )
                ? (float) $tier['increment']
                : 1.0;

            $rounds = isset( $tier['rounds'] )
                ? (int) $tier['rounds']
                : ( isset( $tier['round'] ) ? (int) $tier['round'] : 1 );

            if ( $max_ticket_value <= 0 ) {
                $max_ticket_value = (float) $max_price;
            }
            if ( $increment <= 0 ) {
                $increment = 1.0;
            }
            if ( $rounds <= 0 ) {
                $rounds = 1;
            }

            $variation->update_meta_data( 'max_ticket_value', $max_ticket_value );
            $variation->update_meta_data( 'increment', $increment );
            $variation->update_meta_data( 'rounds', $rounds );
        }
        // else: existing variation → do NOT overwrite max_ticket_value, increment, rounds

        // Tier image
        if ( ! empty( $tier['image'] ) ) {
            $image_id = get_attachment_id_from_image_payload( $tier['image'], $product_id );
            if ( $image_id ) {
                $variation->set_image_id( $image_id );
            }
        }

        $variation->save();
        $created_or_updated_variation_ids[] = $variation->get_id();
    }

    // --- Delete variations that no longer have a matching tier name ---

    foreach ( $existing_variations_by_name as $orphan_variation ) {
        wp_delete_post( $orphan_variation->get_id(), true );
    }

    wc_delete_product_transients( $product_id );

    // --- Generate tickets for each tier variation ---

    if ( function_exists( 'tcf_generate_tickets_for_single_owner' ) ) {
        foreach ( $created_or_updated_variation_ids as $variation_id ) {
            tcf_generate_tickets_for_single_owner( $product_id, $variation_id );
        }
    }

    // --- SAVE TIERS TO PRODUCT META ---

    $product->update_meta_data( 'tiers', wp_json_encode( $tiers ) );
    $product->update_meta_data( 'is_tiered', 'yes' );
    $product->save();
}


function get_attachment_id_from_image_payload($image_payload, $parent_id = 0) {
	if (empty($image_payload)) {
		return 0;
	}

	if (is_numeric($image_payload)) {
		return absint($image_payload);
	}

	if (is_string($image_payload) && strpos($image_payload, 'data:image/') === 0) {
		$attachment_id = custom_upload_base64_image($image_payload, $parent_id);
		return is_wp_error($attachment_id) ? 0 : $attachment_id;
	}

	return 0;
}
// add_action( 'rest_api_init', function() {
//     remove_filter( 'rest_pre_serve_request', 'rest_send_cors_headers' );

//     add_filter( 'rest_pre_serve_request', function( $value ) {
//         header( 'Access-Control-Allow-Origin: *' ); 
//         header( 'Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS' );
//         header( 'Access-Control-Allow-Credentials: true' );
//         header( 'Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce' );
//         return $value;
//     });
// });
// Allow CORS for WordPress REST API
// add_action( 'rest_api_init', function () {
//     // Remove WP's default CORS behavior, if any
//     remove_filter( 'rest_pre_serve_request', 'rest_send_cors_headers' );

//     add_filter( 'rest_pre_serve_request', function ( $value ) {
//         // Allow local dev + your production front-end
//         $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
// 		error_log('origin'.$origin);
//         $allowed_origins = [
//             'https://localhost:3000',
//             'https://scratch4chesed.com',
// 			''
//         ];

//         if ( in_array( $origin, $allowed_origins, true ) ) {
//             header( 'Access-Control-Allow-Origin: ' . $origin );
//             header( 'Access-Control-Allow-Credentials: true' );
//         }

//         header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS' );
//         header( 'Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce' );

//         return $value;
//     });
// });

add_filter( 'cscg_author_connect_account_id', function( $acct, $author_id, $product ) {
    // Use your actual author meta key for the Stripe Connect account:
    $id = get_user_meta( $author_id, 'stripe_connect_custom_stripe_id', true );

    if ( $id ) {
        return trim( $id );  // override with your value
    }

    // Fallback to whatever the gateway already found (product meta etc.)
    return $acct;
}, 10, 3 );
function tcf_get_product_tiers_data( $product ) {

    if ( ! $product || ! $product->is_type( 'variable' ) ) {
        return []; // no tiers
    }

    // This matches your sync_product_tier_variations()
//     $attribute_label = apply_filters( 'stripe_custom_tier_attribute_label', 'Tier' );
//     $attribute_slug  = sanitize_title( $attribute_label );        // "tier"
//     $attribute_key   = sprintf( 'attribute_%s', $attribute_slug );// "attribute_tier"
    $tiers_data = [];

    foreach ( $product->get_children() as $variation_id ) {
        $variation = wc_get_product( $variation_id );
        if ( ! $variation ) {
            continue;
        }

        // Tier name (attribute value)
        $name = $variation->get_attribute( 'tier' );

        // Image
        $image_id  = $variation->get_image_id();
        $image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';

        // Fallback to parent image if variation has none
        if ( ! $image_url ) {
            $parent_image_id = $product->get_image_id();
            if ( $parent_image_id ) {
                $image_url = wp_get_attachment_image_url( $parent_image_id, 'full' );
            }
        }

        $tiers_data[] = [
            'variation_id' => $variation_id,
            'name'         => $name,
            'image_id'     => $image_id,
            'image_url'    => $image_url,
            'price'        => $variation->get_regular_price(),
        ];
    }

    return $tiers_data;
}
add_action( 'rest_api_init', function () {
    register_rest_route(
        's4c/v1',
        '/tiers',
        [
            'methods'             => 'GET',
            'callback'            => 'tcf_api_get_product_tiers',
            'permission_callback' => '__return_true', // adjust if you want auth
        ]
    );
} );
function tcf_api_get_product_tiers( WP_REST_Request $request ) {
    $subdomain = sanitize_text_field( $request->get_param( 'subdomain' ) );
    $cause     = sanitize_text_field( $request->get_param( 'cause' ) );

    if ( empty( $subdomain ) || empty( $cause ) ) {
        return new WP_REST_Response(
            [ 'success' => false, 'message' => 'subdomain and cause are required.' ],
            400
        );
    }

    if ( ! function_exists( 'get_product_by_metas' ) ) {
        return new WP_REST_Response(
            [ 'success' => false, 'message' => 'get_product_by_metas() not available.' ],
            500
        );
    }

    $product = get_product_by_metas( $subdomain, $cause );
    if ( ! $product ) {
        return new WP_REST_Response(
            [ 'success' => false, 'message' => 'Product not found.' ],
            404
        );
    }

    $product_id   = $product->get_id();
    $is_tiered    = $product->is_type( 'variable' );
    $product_link = get_permalink( $product_id );

    // Product image
    $product_image_id  = $product->get_image_id();
    $product_image_url = $product_image_id
        ? wp_get_attachment_image_url( $product_image_id, 'full' )
        : '';

    $cart_url = wc_get_cart_url();

    $tiers_out = [];

    if ( $is_tiered ) {
        // --- VARIABLE / TIERED PRODUCT ---

        $attribute_name = 'tier';                  // your attribute
        $attribute_key  = 'attribute_' . $attribute_name; // "attribute_tier"

        foreach ( $product->get_children() as $variation_id ) {
            $variation = wc_get_product( $variation_id );
            if ( ! $variation ) {
                continue;
            }

            // Prefer tcf_tier_name if set (from sync_product_tier_variations)
            $tier_name = $variation->get_meta( 'tcf_tier_name', true );
            if ( $tier_name === '' ) {
                $tier_name = $variation->get_attribute( $attribute_name );
            }

            if ( $tier_name === '' ) {
                continue;
            }

            // Variation image (fallback to product image)
            $image_id  = $variation->get_image_id();
            $image_url = $image_id
                ? wp_get_attachment_image_url( $image_id, 'full' )
                : $product_image_url;

            $price = (float) $variation->get_price();

            // Ticket config (if you want to expose it)
            $max_ticket_value = (float) get_post_meta( $variation_id, 'max_ticket_value', true );
            $increment        = (float) get_post_meta( $variation_id, 'increment', true );
            $rounds           = (int)   get_post_meta( $variation_id, 'rounds', true );

            // Build add-to-cart URL for this tier
            $add_to_cart_url = add_query_arg(
                [
                    'add-to-cart'            => $product_id,
                    'variation_id'           => $variation_id,
                    $attribute_key           => rawurlencode( $tier_name ),
                    // Optional flags if you use them:
                    // 'tcf_buy_now'         => 1,
                    // 'tcf_highest'         => 1,
                ],
                $cart_url
            );

            $tiers_out[] = [
                'variation_id'     => $variation_id,
                'name'             => $tier_name,
                'price'            => $price,
                'image_url'        => $image_url,
                'add_to_cart_url'  => $add_to_cart_url,
                'max_ticket_value' => $max_ticket_value,
                'increment'        => $increment,
                'rounds'           => $rounds,
            ];
        }
    } else {
        // --- SIMPLE PRODUCT (NO TIERS) ---

        $price = (float) $product->get_price();

        // Ticket config is stored on the product itself
        $max_ticket_value = (float) get_post_meta( $product_id, 'max_ticket_value', true );
        $increment        = (float) get_post_meta( $product_id, 'increment', true );
        $rounds           = (int)   get_post_meta( $product_id, 'rounds', true );

        // Simple add-to-cart URL
        $add_to_cart_url = add_query_arg(
            [
                'add-to-cart' => $product_id,
                'quantity'    => 1,
                // 'tcf_buy_now' => 1, etc. if needed
            ],
            $cart_url
        );

        $tiers_out[] = [
            'variation_id'     => null,
            'name'             => $product->get_name(),
            'price'            => $price,
            'image_url'        => $product_image_url,
            'add_to_cart_url'  => $add_to_cart_url,
            'max_ticket_value' => $max_ticket_value,
            'increment'        => $increment,
            'rounds'           => $rounds,
        ];
    }

    $response = [
        'success' => true,
        'product' => [
            'id'          => $product_id,
            'name'        => $product->get_name(),
            'description' => $product->get_short_description(),
            'image_url'   => $product_image_url,
            'link'        => $product_link,
            'is_tiered'   => $is_tiered,
        ],
        'tiers'   => $tiers_out,
    ];

    return new WP_REST_Response( $response, 200 );
}
