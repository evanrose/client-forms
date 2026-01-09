<?php

/* Register and equeue scripts */

$version = get_field('version_number', 'options');
wp_register_script('scripts', get_template_directory_uri() . '/assets/client-form.js', 'jquery', $version , 1);

function client_form_enqueue_scripts() {

		$version = get_field('version_number', 'options');
		wp_enqueue_style( 'bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css' );
		wp_enqueue_style( 'bfh-css', get_template_directory_uri() . '/bootstrap-form-helpers/dist/css/bootstrap-formhelpers.css', array(), $version );
		wp_enqueue_style( 'css', get_template_directory_uri() . '/assets/client-form.css', array(), $version );
		wp_deregister_script('jquery');
		wp_enqueue_script('jquery', 'https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js', array(), 0, 0);
		wp_enqueue_script( 'bootstrap-popper', 'https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"', 'jquery', 0, 1 );
		wp_enqueue_script( 'bootstrap-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.min.js', 'jquery', 0, 1 );
		wp_enqueue_script( 'bfh-js', get_template_directory_uri() . '/bootstrap-form-helpers/dist/js/bootstrap-formhelpers.js', 'jquery', $version , 1 );
		wp_enqueue_script( 'scripts', get_template_directory_uri() . '/assets/client-form.js' );
}

function client_add_recaptcha_src() {
	?>
	<script onload="(function(el){console.log('')})(this)" src="https://www.google.com/recaptcha/api.js?render=XXX"></script>
	<?php
}

function is_client_forms_page( $value = null, $id = null ) {

	if( $value == true ) {
		add_action( 'wp_enqueue_scripts', 'client_form_enqueue_scripts' );

		if( isset( $id ) && get_field( 'use_recaptcha', $id ) == true ) {
			add_action( 'wp_head', 'client_add_recaptcha_src' );
		}
		else add_action( 'wp_head', function() { echo '<script>function grecaptcha() {}</script>'; } );
		return true;
	}
}

/* Options Page */

if( function_exists('acf_add_options_page') ) {

    acf_add_options_page(array(
        'page_title'    => 'CLIENT Settings',
        'menu_title'    => 'CLIENT Settings',
        'menu_slug'     => 'client-settings',
        'capability'    => 'edit_posts',
        'redirect'      => false
    ));
}



/* Add pagename to body class */

function client_add_slug_body_class( $classes ) {
	global $post;
	if ( isset( $post ) ) {
		$classes[] = $post->post_type . '-' . $post->post_name;
	}
	return $classes;
}
add_filter( 'body_class', 'client_add_slug_body_class' );



/* Menu */

function client_account_menu() {
	register_nav_menus(
		array(
		'account-menu' => __( 'Account Menu' ),
		)
		);
	}
	add_action( 'init', 'client_account_menu' );



/* Register post type */

function client_forms_post_type() {
	register_post_type('client_form',
		array(
			'labels'      => array(
				'name'          => __('CLIENT Forms', 'textdomain'),
				'singular_name' => __('CLIENT Form', 'textdomain'),
			),
				'public'      => true,
				'has_archive' => true,
		)
	);
}
add_action('init', 'client_forms_post_type');

function client_cookie_domain() {
	return get_field( 'cookie_domain', 'options' );
}

function client_login_unset_cookie() {
    $page = get_page_by_path('login');
    if (is_page($page->ID) ) {

		unset( $_COOKIE['client_user_id'] );
		setcookie( 'client_user_id', '', time() - 86400, '/', client_cookie_domain() );

    }
}
add_action( 'template_redirect', 'client_login_unset_cookie' );

/* redirect from /pay or /receipt if id is empty */

function client_invoice_id_redirect() {
    $pay = get_page_by_path('pay');
	$receipt = get_page_by_path('receipt');
    if (is_page($pay->ID) || is_page($receipt->ID) ) {
        if( empty( $_GET ) || $_GET['id'] == '' || ! isset( $_GET['id'] ) ) {
			wp_redirect('/invoice-search/');
			exit;
		}
    }
}
add_action( 'template_redirect', 'client_invoice_id_redirect' );

/* redirect from join to joinprofile if logged in */

function role_based_redirect() {
    $page = get_page_by_path('join');
    if (is_page($page->ID) ) {
        if (is_user_logged_in()) {
			$queryParams = $_SERVER['QUERY_STRING'];
			wp_redirect('/joinprofile/?' . $queryParams);
			exit;
		}
    }
}
add_action( 'template_redirect', 'role_based_redirect' );

/* Checked logged in status */

function client_logged_in_page() {
	global $wp;
	$logged_in_page = get_field( 'logged_in_page' );
    if ( $logged_in_page ) {
		if( ! is_user_logged_in() || ! isset( $_COOKIE['client_user_id'] ) || $_COOKIE['client_user_id'] == '' ) {
			wp_redirect('/login/?redirect_to=/' . $wp->request );
			exit;
		}
	}
}
add_action( 'template_redirect', 'client_logged_in_page' );

/* Has membership check */

function client_has_membership() {

	if( isset( $_COOKIE['client_user_id'] ) ) {
		$member = '?member=' . urlencode($_COOKIE['client_user_id']);
		$url = get_field('base_endpoint_url', 'option') . 'Account/HasMembership' . $member;
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt( $ch, CURLOPT_HTTPHEADER, array(
			'Authorization:' . get_field('authorization_key','option')
		));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		return $data = curl_exec($ch);
	}
	else return "false";
}




/* Log out */

function client_logout() {
    $page = get_page_by_path('logout');
	$page->ID;
    if ( is_page($page->ID ) ) {
		$url = get_field('base_endpoint_url', 'option') . '/Login/Logout';
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt( $ch, CURLOPT_HTTPHEADER, array(
			'Authorization:' . get_field('authorization_key','option')
		));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		$data = curl_exec($ch);
		$data = json_decode( $data, 1 );
		wp_logout();
		unset( $_COOKIE['client_user_id'] );
		setcookie( 'client_user_id', '', time() - 86400, '/', client_cookie_domain() );
		wp_redirect($data['RedirectUrl']);
		exit;
	}
}
add_action( 'template_redirect', 'client_logout' );


/* Set redirect_to cookie */

function client_redirect_to() {

	if( isset( $_GET['redirect_to'] ) ) {
		$needle = $_GET['redirect_to'];

	// if( isset( $needle) && in_array( $needle, $haystack )) {

        setcookie('client_redirect_to', '', time()-3600, '/', client_cookie_domain() );
		setcookie('client_redirect_to', $needle, time()+60, '/', client_cookie_domain() );
	}
}
add_action( 'init', 'client_redirect_to' );


/* Set member ID cookie */

function client_set_memberid_cookie( $memberid ) {

	unset( $_COOKIE['client_user_id'] );
	setcookie( 'client_user_id', '', time() - 86400, '/', client_cookie_domain() );
	setcookie('client_user_id', $memberid, time()+86400, '/', client_cookie_domain() );
}

/* Get data from endpoint */

function client_get_data( $endpoint, $member_id = null, $url_params = null ) {

	is_client_forms_page( true );

	if( $member_id ) {
		$id = $member_id;
	}
	elseif( isset( $_COOKIE['client_user_id'] ) ) {
		$id = $_COOKIE['client_user_id'];
	}
	else {
		$current_user = wp_get_current_user();
		$id = $current_user->user_email;
	}

	if( isset( $url_params ) ) $url_params = '&' . $url_params;

	$data = '';
	$url = get_field('base_endpoint_url', 'option') . $endpoint . '?member=' . $id . $url_params;
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt( $ch, CURLOPT_HTTPHEADER, array(
		'Authorization:' . get_field('authorization_key','option')
	));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	$data = curl_exec($ch);
	return $data = json_decode( $data, 1 );
}


/* Get Meta Value */

function client_get_meta_value( $metadata, $status, $value ) {

    // This function searches through the metadata to find the value associated with the ID to display the label

	foreach( $metadata as $meta ) {
		if( $meta['UsedIn'] == $status ) {
			foreach($meta['Metadata'] as $m) {
				if( $m['Value'] == $value ) {
					return $m['Label'];
				}
			}
		}
	}
}


/* Get user data POSSIBLE DEPRECATION */

function client_get_user() {

	global $client_user_id;

	if( isset($_COOKIE['client_user_id']) ) {

		$client_user_id = $_COOKIE['client_user_id'];
	}

	return $client_user_id;
}
add_action( 'init', 'client_get_user' );


/* AJAX */

function client_localize() {
	$localize = array(
        'ajax_url' => admin_url( 'admin-ajax.php' ),
		'client_nonce' => wp_create_nonce('form_object')
    );
    wp_localize_script( 'scripts', 'form_object', $localize );
}
add_action( 'wp_enqueue_scripts', 'client_localize' );

add_action( 'wp_ajax_client_submit', 'client_submit' );
add_action( 'wp_ajax_nopriv_client_submit', 'client_submit');



function client_submit() {

    $data = [];

	if ( is_user_logged_in() && ! wp_verify_nonce( $_POST['client_nonce'], 'form_object' ) ) {

		$data['error'] = true;
		$data['message'][] = 'Invalid nonce.';
	}

	// Recaptcha

	if( get_field( 'use_recaptcha', $_POST['post_id'] ) == true ) {

		$captcha = $_POST['gtoken'];

		$secretKey = "XXX";
		$ip = $_SERVER['REMOTE_ADDR'];

		// post request to server
		$url = 'https://www.google.com/recaptcha/api/siteverify';
		$gdata = array('secret' => $secretKey, 'response' => $captcha);

		$options = array(
			'http' => array(
			'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
			'method'  => 'POST',
			'content' => http_build_query($gdata)
			)
		);
		$context  = stream_context_create($options);
		$response = file_get_contents($url, false, $context);
		$responseKeys = json_decode($response,true);

		if( ! empty( $responseKeys ) ) {

			if( $responseKeys['success'] == false ) {

				$data['error'] = true;
				$data['message'][] = 'Recaptcha was not succesful.<br>' .
					'success: ' . $responseKeys['success'] . '<br>' .
					'score: ' . $responseKeys['score'] . '<br>' .
					'keys: ' . json_encode($responseKeys, JSON_PRETTY_PRINT);
			}
			if( isset($responseKeys['score']) && $responseKeys['score'] < 0.5 ) {
				$data['error'] = true;
				$data['message'][] = 'Recaptcha score is too low (' . $responseKeys['score'] . ')';
			}
		}
		else {
			$data['error'] = true;
			$data['message'][] = 'No recaptcha response.';
		}
	}

    // Step through fields/form elements and moved those in POST to $tmp
	$fields = get_fields($_POST['acf_id']);

	foreach($fields['fields'] as $key => $value ) {

		if( isset( $value['id'] ) ) $id = $value['id'];

        if( $value['acf_fc_layout'] == 'hidden' ) {

            $tmp[$id] = $_POST[$id];
        }
		if( $value['acf_fc_layout'] == 'select' ) {

			settype($_POST[$id], $value['value_type']);
			$tmp[$id] = $_POST[$id];
		}
		if( $value['acf_fc_layout'] == 'simple-select' ) {

			$tmp[$id] = $_POST[$id];
		}

		if( $value['acf_fc_layout'] == 'checkbox' ) {

			$tmp[$id] = (bool)false;
			if( $_POST[$id] == 'on' ) $tmp[$id] = (bool)true;
		}
		if( $value['acf_fc_layout'] == 'checkbox_group' ) {

			if( $array = $_POST[$id] ) {

				$s_s_tmp = [];
				$s_tmp = [];
				foreach( $array as $k => $v ) {

					$s_s_tmp['label'] = '';
					$s_s_tmp['field'] = $k;
					$s_s_tmp['value'] = (bool)$v;
					$s_tmp[] = $s_s_tmp;
				}
				$tmp[$id] = $s_tmp;

				unset( $array, $k, $v );
			}
		}
		if( $value['acf_fc_layout'] == 'text' ) {

			if( $value['type'] == 'text' ) $tmp[$id] = wp_strip_all_tags($_POST[$id]);
			if( $value['type'] == 'email' ) {
				if( $_POST[$id] != null ) {
					if( is_email( $_POST[$id] ) ) $tmp[$id] = $_POST[$id];
					else {
						$data['error'] = true;
						$data['message'][] = 'Invalid email.';
					}
				}
			}
			if( $value['type'] == 'date' ) {

				if( $_POST[$id] != '' ) {
					$tmp[$id] = date( "Y-m-d", strtotime($_POST[$id]) );
				}
				else $tmp[$id] = NULL;
			}
			if( $value['type'] == 'number' ) {
				if( is_numeric( $_POST[$id] ) ) $tmp[$id] = (int)$_POST[$id];
				else {
					$data['error'] = true;
					$data['message'][] = 'Non-numeric value found.';
				}
			}
			if( $value['type'] == 'tel' ) {
				$tmp[$id] = preg_replace('/^1|\D/', "", $_POST[$id]);
			}
			if( $value['type'] == 'password' ) {
				$tmp[$id] = $_POST[$id];
			}
		}
	}

	// Clean $tmp

	// Clean tmp of emtpy values
	if( $array = $tmp ) {

		unset($tmp);
		foreach( $array as $key => $value ) {
			if( $array[$key] == '' ) $tmp[$key] = null;
			else $tmp[$key] = $value;
		}
	}

	$member_url_key = 'member';

	// MANIPULATE MEMBERID

	// Set member_id and add to payload accordingly

	if( $_POST['MemberId'] ) {

		// true on profile page and household member. On household member,
		$tmp['MemberId'] = $_POST['MemberId'];
		$member_id = $_POST['MemberId'];
	}
	else {
		$member_id = client_get_user();
	}

	// Set memberId to contactId if available (setPassword)
	if( isset( $_POST['contactId'] ) ) {
		$member_url_key = 'contactId';
		$member_id = $_POST['contactId'];
	}

    if( ! empty( $_POST['PortalId'] ) ) $tmp['PortalId'] = $_POST['PortalId'];
	if( ! empty( $_POST['DynamicsRecordId'] ) ) $tmp['DynamicsRecordId'] = $_POST['DynamicsRecordId'];

	// MANIPULATE METHOD AND MISC

	$method = 'PATCH';
	if( ! empty( $_POST['method'] ) ) $method = $_POST['method'];

	$url_params = '';

	if( $_POST['endpoint'] ) {

		$endpoint_url =  get_field('base_endpoint_url', 'option') . $_POST['endpoint'];

        if( $_POST['endpoint'] == 'Login/Login' ) {
        }

		if( $_POST['endpoint'] == 'Sales/InvoicePay' ) {

            $url_params = '&invoiceId=' . $_POST['InvoiceNumber'];

			$tmp['MembershipAutoRenew'] = (bool)$_POST['MembershipAutoRenew'];
			$tmp['PacAutoRenew'] = (bool)$_POST['PacAutoRenew'];
			$tmp['OptInToSms'] = (bool)$_POST['OptInToSms'];
			$tmp['Cuvid'] = $_COOKIE['cuvid'];
        }

		if( $_POST['endpoint'] == 'Sales/CreateDonation' ) {

			if( $_POST['DonationAmountCustom'] ) {
				$tmp['Amount'] = (float) $_POST['DonationAmountCustom'];
			}
			else $tmp['Amount'] = (float) $_POST['Amount'];

			if( $hmcheck = $_POST['hmcheck'] ) {
				$hm = key( $hmcheck );
				$tmp[$hm] = true;
				$tmp[$hm.'Name'] = $_POST['Name'];
				$tmp[$hm.'Notification'] = $_POST['Notification'];
			}

			if( $_POST['GiftAnonymous'] == 'on') $tmp['GiftAnonymous'] = true;

			if( $_POST['Recurrence'] ) $tmp['Recurrence'] = $_POST['Recurrence'];
			if( $_POST['donation-frequency'] ) $tmp['DonationFrequency'] = (bool) $_POST['donation-frequency'];
			if( $_POST['GiftFromOrganization'] ) $tmp['GiftFromOrganization'] = $_POST['GiftFromOrganization'];
			if( $_POST['GiftFromOrganizationId'] ) $tmp['GiftFromOrganizationId'] = $_POST['GiftFromOrganizationId'];
			if( $_POST['FundOther'] ) $tmp['FundOther'] = $_POST['FundOther'];
			if( $_POST['Fund'] ) $tmp['Fund'] = $_POST['Fund'];
			$tmp['Cuvid'] = $_COOKIE['cuvid'];
        }

		if( $_POST['endpoint'] == 'Sales/UpdateRecurringDonation' ) {

			$member_url_key = 'donationId';
			$member_id = $_POST['DynamicsRecordId'];

        }

		if( $_POST['endpoint'] == 'Account/RemovePaymentMethod' ) {

			$member_id = $_POST['DynamicsRecordId'];
            $member_url_key = 'savedPaymentMethodId';
        }

		if( $_POST['endpoint'] == 'Sales/DeleteRecurringDonation' ) {

			$member_url_key = 'invoiceId';
			$member_id = $_POST['InvoiceId'];
        }

		if( $_POST['endpoint'] == 'Sales/AddToCart' ) {

			$tmp['checkout'] = (bool)$tmp['checkout'];
			$tmp['isMembership'] = (bool)$tmp['isMembership'];
			$set_cookie = 1;
        }

		if( $_POST['endpoint'] == 'Sales/InvoiceSearch' ) {

			$member_id = $_POST['invoiceId'];
			$member_url_key = 'invoiceId';
			unset($tmp);
		}

		if( $_POST['endpoint'] == 'Account/UpdatePaymentMethod' ) {

			$member_id = $_POST['DynamicsRecordId'];
            $member_url_key = 'savedPaymentMethodId';
		}

		if( $_POST['endpoint'] == 'Sales/RemoveCartItem' ) {

			$item_id = '&itemId=' . $_POST['itemId'];
			$url_params = $item_id;
		}

		if( $_POST['endpoint'] == 'Account/UpdateMembership' ) {

			$member_id = $_POST['DynamicsRecordId'];
            $member_url_key = 'membershipId';
			$tmp['Billing'] = $tmp['PaymentOptions'];
			unset( $tmp['MemberId'], $tmp['PaymentOptions'] );
		}

		if( $_POST['endpoint'] == 'Account/CreateNewHouseholdMember' ) {

            $method = 'POST';
			$member_id = $_COOKIE['client_user_id'];
			unset( $tmp['MemberId'] );
		}

		if( $_POST['endpoint'] == 'Login/Join' ) {

            $method = 'POST';
			$member_id = $_POST['Email'];
			$set_cookie = 1;
		}

		if( $_POST['endpoint'] == 'Login/LoginSuccess' ) {

            $set_cookie = 1;
		}

		if( $_POST['endpoint'] == 'Login/VerifyAccount') {

			$member_id = $_POST['member'];
			$zip = '&zip=' . $_POST['zip'];
			$last_name = '&lastName=' . urlencode($_POST['lastName']);
			$url_params = $zip . $last_name;
		}
	}

	$url = $endpoint_url . '?' . $member_url_key . '=' . $member_id . $url_params;

	if( empty( $data ) ) {

		$data['method'] = 'Method: ' . $method;
		$data['url'] = 'URL: ' . $url;
		$data['payload'] = $tmp;

		$ch = curl_init( $url );
		curl_setopt( $ch, CURLOPT_POSTFIELDS, json_encode($tmp) );
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
		curl_setopt( $ch, CURLOPT_HTTPHEADER, array(
			'Content-Type:application/json',
			'Authorization:' . get_field('authorization_key','option')
		));
		curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
		$result = curl_exec($ch);
		curl_close($ch);

		$result = json_decode($result, 1);

		if( $result['Successful'] === true ) {
			$data['success'] = true;
			$data['message'][] = $result['Message'];

			if( ! empty( $result['RedirectUrl'] ) ) {

				$data['redirect'] = $result['RedirectUrl'];
				unset( $data['message'] );
			} else {
				$data['redirect'] = 'NoRedirect';
			}

			if( isset( $set_cookie ) && $set_cookie == 1 && isset( $result['Result']['DynamicsRecordId'] ) ) {

				client_set_memberid_cookie( $result['Result']['DynamicsRecordId'] );
			}
			//afterjoin
			if( isset( $set_cookie ) && $set_cookie == 1 && isset( $result['Result']['Data']['DynamicsRecordId'] ) ) {

				client_set_memberid_cookie( $result['Result']['Data']['DynamicsRecordId'] );
			}
			//after add to cart
			if( isset( $set_cookie ) && $set_cookie == 1 && isset( $result['Result']['ContactId'] ) ) {

				client_set_memberid_cookie( $result['Result']['ContactId'] );
			}
		}
		else {

			if( isset( $result['Message'] ) ) {
				$data['message'][] = $result['Message'];
			}
			else $data['message'][] = 'CUSTOM ERROR MESSAGE';
			if( isset( $result['errors'] ) ) $data['message'][] = 'Errors: ' . $result['errors'];
		}
	}

	if( ! empty( $data['message'] ) ) {
		$messages = '';
		foreach( $data['message'] as $message ) {
			$messages .= $message . '<br>';
		}
		$data['message'] = $messages;
	}

	echo json_encode( $data );
	die();
}



/* Build form */

function client_form( $id, $member = null, $member_meta = null, $endpoint = null, $method = null, $show_button = false ) {

	$fields = get_fields($id);
	if( ! isset( $member['MemberId'] ) ) $member['MemberId'] = '';
	?>

    <!-- onsubmit="return false" -->
	<form class="mb-3 client-form needs-validation" id="id-<?php echo $member['MemberId']; ?>" enctype="multipart/form-data" method="POST" novalidate>

	<div class="overlay d-flex justify-content-center align-items-center client-spinner" style="display: none; overflow: hidden;">
		<div class="">
			<div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem; z-index: 20;">
				<span class="visually-hidden">Loading...</span>
			</div>
		</div>
	</div>

	<?php
		global $post;
		if( get_field('display_top_message', $post->ID) ) {
		?>

		<div class="mb-3 alert alert-success" role="alert" style="display: none;"></div>
		<div class="mb-3 alert alert-danger" role="alert" style="display: none;"></div>

	<?php } ?>

	<div class="form-row row">

	<?php
		if( isset( $member['new'] ) ) {
			unset( $member, $profile );
			$new = 1;
		}
		else { ?>
			<input type="hidden" name="MemberId" value="<?php echo $member['MemberId']; ?>">
		<?php }
	?>

	<input type="hidden" name="DynamicsRecordId" value="<?php if( isset( $member['DynamicsRecordId'] ) ) echo $member['DynamicsRecordId']; ?>">
	<input type="hidden" name="PortalId" value="<?php if( isset( $member['PortalId'] ) ) echo $member['PortalId']; ?>">
	<input type="hidden" name="endpoint" value="<?php echo $endpoint; ?>">
	<input type="hidden" name="method" value="<?php echo $method; ?>">
	<input type="hidden" name="acf_id" value="<?php echo $id; ?>">
	<input type="hidden" name="post_id" value="<?php echo $post->ID; ?>">
	<?php

        // Step through each field and layout on the page. If a field ID matches a metadata ID, display that value
		foreach( $fields['fields'] as $key => $f ) {

			$value = '';

			$width = 12;
			if( isset( $f['width'] ) && $f['width'] == 66 ) $width = 8;
			if( isset( $f['width'] ) && $f['width'] == 50 ) $width = 6;
			if( isset( $f['width'] ) && $f['width'] == 33 ) $width = 4;
			if( isset( $f['width'] ) && $f['width'] == 25 ) $width = 3;

			switch ($f['acf_fc_layout']) {

				case "blank_space":

					echo '<div class="mb-3 form-group blank .d-none .d-md-block col-md-'.$width.'">&nbsp;</div>';
					break;

				case "content":

					if( $f['id'] == 'PasswordText' && $member['HasPassword'] == true ) {
						break;
					}

					$display_content = 1;
					foreach( $member_meta as $meta ) {
						if( $meta['Name'] == 'Invoice Questions' && $f['id'] == 'QuestionsHeader' ) {

							$display_content = 0;

							if( $member['ShowWcQuestions'] === true ) {

								$display_content = 1;
							}
						}
					}

					if( $display_content == 1 ) {
						echo '<div id="' . $f['id'] . '" class="div-' . $f['id'] . ' ' . $f['id'] . ' mb-3 form-group content col-sm-12 col-md-' . $width , '">';
						if( $f['heading'] ) echo '<h3>' . $f['heading'] . '</h3>';
						if( $f['content'] ) echo $f['content'];
						echo '</div>';
					}
					unset( $display_content );
					break;

				case "checkbox":

					if( $member[$f['id']] == 1 ) $checked = 'checked="checked"';
					echo '<div class="mb-3 col-sm-12 col-md-' . $width . ' div-' . $f['id'] . ' div-' .  $f['id'] . $member['MemberId'] . '">';
					echo '<input type="hidden" name="'.$f['id'].'" id="'.$f['id'].'-hidden" value="0">';
					echo '<div class="form-group form-check"><input class="form-check-input" type="checkbox" id="' . $f['id'] . $member['MemberId'] . '" name="' . $f['id'] . '" ' . $checked . '><label class="form-check-label" for="' . $f['id'] . '">' . $f['label'] . '</label></div>';
					echo '</div>';
					break;

				case "checkbox_group":

					if( $checkboxes = $member[$f['id']] ) {

						foreach( $checkboxes as $box ) {

							$width = $f['columns'];
							$checked = '';
							if( $box['value'] == true ) $checked = 'checked="checked"';
							echo '<div class="mb-3 col-sm-12 col-md-' . $width . '">';
							echo '<input type="hidden" name="' . $f['id'] . '[' . $box['field'] . ']" value="0">';
							echo '<div class="form-group form-check"><input class="form-check-input" value="1" type="checkbox" name="' . $f['id'] . '[' . $box['field'] . ']" id="' . $f['id'] . '[' . $box['field'] . ']" ' . $checked . '><label class="form-check-label" for="' . $f['id'] . '[' . $box['field'] . ']">' . $box['label'] . '</label></div>';
							echo '</div>';
						}
					}
					break;

				case "custom_checkbox_group":

					$this_id = $f['id'];
					foreach( $member_meta as $meta ) {

						if( $meta['Name'] == $this_id  ) {

							$array = explode( ',', $meta['UsedIn'] );

							foreach( $array as $value ) {

								$show = (int)$meta['Metadata'][$value . 'Show'];
								$label = $meta['Metadata'][$value . 'Label'];

								if( $show == 1 ) {

									$width = 12;
									echo '<div class="mb-3 col-sm-12 col-md-' . $width . '">';
									echo '<input type="hidden" name="' . $value . '" id="' . $value . '-hidden" value="0">';
									echo '<div class="form-group form-check"><input class="form-check-input" value="1" type="checkbox" name="' . $value . '" id="' . $value . '"><label class="form-check-label" for="' . $value . '">' . $label . '</label></div>';
									echo '</div>';
								}
								?>
									<script>

									$('#MembershipAutoRenew').change(function () {
										if ($(this).is(":checked")) {

											$('#SaveBankAccount<?php echo $member['MemberId']; ?>').prop("checked", true).attr('disabled',true);
											$('#SaveCreditCard<?php echo $member['MemberId']; ?>').prop("checked", true).attr('disabled',true);
											$('#SaveBankAccount-hidden').val("on");
											$('#SaveCreditCard-hidden').val("on");
										}
										else {
											$('#SaveCreditCard<?php echo $member['MemberId']; ?>').attr('disabled',false);
											$('#SaveCreditCard<?php echo $member['MemberId']; ?>').attr('disabled',false);
										}
									});
									$('#PacAutoRenew').change(function () {
										$('#MembershipAutoRenew').trigger('change');

										if ($(this).is(":checked")) {
											$('#MembershipAutoRenew').prop("checked", true).attr('disabled',true);
											$('#MembershipAutoRenew-hidden').val("on");
										}
										else {
											$('#MembershipAutoRenew').attr('disabled',false);
											$('#MembershipAutoRenew').attr('disabled',false);
										}
									});
									</script>
								<?php
							}
							?>
							<script>
								$('#PacAutoRenew').change(function () {
									if ($(this).is(":checked")) {
										$('#MembershipAutoRenew').prop("checked", true).attr('disabled',true);
										$('#MembershipAutoRenew-hidden').val(1);
									}
									else {
										$('#MembershipAutoRenew').attr('disabled',false);
										$('#SaveCreditCard').attr('disabled',false);
										$('#SaveCreditCard').attr('disabled',false);
									}
								});
							</script>
							<?php
						}
					}


					unset($this_id, $array, $value);
					break;

				case "hidden":

					$value = '';
					if( isset( $member[$f['id']] ) ) $value = $member[$f['id']];

					echo '<input type="hidden" id="' . $f['id'] . '" name="' . $f['id'] . '" value="' . $value . '">';

					break;

				case "text":

					$value = '';
					$pattern = $bfh_format = $bfh_class = '';

					if( $f['id'] == 'Birthdate' && $member['Birthdate'] !== NULL  ) {

						$bfh_class = 'bfh-datepicker';
						$value = date( "Y-m-d", strtotime($member['Birthdate']) );
					}
					elseif( $f['id'] == 'InvoiceDate' && $member['InvoiceDate'] !== NULL  ) {

						$bfh_class = 'bfh-datepicker';
						$value = date( "Y-m-d", strtotime($member['InvoiceDate']) );
					}
					elseif ( $f['type'] == 'number' ) {

						$bfh_class = 'bfh-number';
						$value = $member[$f['id']];
					}
					elseif ( $f['type'] == 'tel' ) {

						$bfh_class = 'bfh-phone';
						$bfh_format = 'data-format="(ddd) ddd-dddd"';
						$value = $member[$f['id']];
					}
					elseif(
						$f['id'] == 'Zip' ||
						$f['id'] == 'BillingZip' ||
						$f['id'] == 'ShippingZip' ||
						$f['id'] == 'CreditCardZip'
						) {

						$pattern = 'pattern="\d{5}-?(\d{4})?"';
						if( isset( $member[$f['id']] ) ) $value = $member[$f['id']];
					}
					elseif(
						$f['id'] == 'CreditCardCCV'
						) {

						if( isset( $member[$f['id']] ) ) $value = $member[$f['id']];
					}
					elseif( $f['id'] == 'Password' && $member['HasPassword'] == true ) {
						break;
					}
					else {

						if( isset( $member[$f['id']] ) ) $value = $member[$f['id']];
					}

					// Check for Invoice Questions and set label

					$display_content = 1;

					if( !empty( $member_meta ) ) {
						$meta = array();
						foreach( $member_meta as $meta ) {

							if(
								isset( $meta['Name'] ) &&
								$meta['Name'] == 'Invoice Questions' &&
								strpos($f['id'], 'Question') !== false
							) {

								foreach( $meta['Metadata'] as $v ) {

									if( $v['Field'] == $f['id'] ) {
										$f['label'] = $v['Label'];
									}
								}

								$display_content = 0;
								if( $member['ShowWcQuestions'] === true ) {
									$display_content = 1;
								}
							}
						}
					}
					?>

					<?php if( $display_content == 1 ) { ?>
						<div class="div-<?php echo $f['id']; ?> mb-3 form-group col-sm-12 col-md-<?php echo $width; ?>  div-<?php echo $f['id'] . $member['MemberId']; ?>"><!-- form-floating -->
							<?php if( $f['required'] == true ) echo '* '; ?><label class="form-label" for="<?php echo $f['id'] . $member['MemberId']; ?>"><?php echo $f['label']; ?></label>
							<input <?php echo $pattern; ?> <?php echo $bfh_format; ?> placeholder="" class="form-control form-control-lg <?php echo $bfh_class; ?>" type="<?php echo $f['type']; ?>" id="<?php echo $f['id'] . $member['MemberId']; ?>" name="<?php echo $f['id']; ?>" value="<?php if( isset( $value ) ) echo $value; ?>" <?php if( $f['read_only'] == true ) echo 'readonly'; ?> <?php if( $f['required'] == true ) echo 'required="required"'; ?>>
							<?php if( $f['required'] == true ) { ?><div class="invalid-feedback">This field is required</div><?php } ?>
						</div>
					<?php } ?>

					<?php
					unset( $bfh_class, $bfh_format, $pattern, $v );
					break;

				case "simple-select":

					foreach( $member_meta as $meta ) {

						if( $meta['Name'] == $f['id'] ) { ?>

							<div class="div-<?php echo $f['id']; ?> mb-3 form-group col-sm-12 col-md-<?php echo $width; ?>  div-<?php echo $f['id'] . $member['MemberId']; ?>">
								<?php if( $f['required'] == true ) echo '* '; ?><label class="form-label" for="<?php echo $f['id']; ?>"><?php echo $f['label']; ?></label>
								<select class="form-select form-select-lg" name="<?php echo $f['id']; ?>" id="<?php echo $f['id'] . $member['MemberId']; ?>" <?php if( $f['read_only'] == true ) echo 'readonly'; ?> <?php if( $f['required'] == true ) echo 'required="required"'; ?>>
									<option></option>
									<?php
										foreach( $meta['Metadata'] as $key => $value ) {
											echo '<option value="' . $value . '">' . $key . '</option>';
									} ?>
								</select>
								<?php if( $f['required'] == true ) { ?><div class="invalid-feedback">This field is required</div><?php } ?>
							</div>
						<?php
						}
					}
					unset( $value );
					break;

				case "check_and_text":

					$this_id = $f['id'];
					$this_label = $f['label'];
					foreach( $member_meta as $meta ) {

						if( $meta['Name'] == $this_id  ) {

							$select_id = $meta['UsedIn'];
							foreach( $meta['Metadata'] as $m ) {

								$options .= '<option value="'.$m['Value'].'">'.$m['Label'].'</option>';
							}
						}
					}
					?>

					<div class="div-<?php echo $f['id']; ?> check_and_text mb-3 form-group col-sm-12 col-md-<?php echo $width; ?>  div-<?php echo $f['id'] . $member['MemberId']; ?>">
						<div class="container">
							<div class="row">
								<div class="mb-3 col-md-3">
									<label class="form-label"><?php echo $f['label']; ?></label>
								</div>
								<div class="mb-3 col-md-1">
									<div class="form-group form-check"><input class="form-check-input <?php echo $this_id; ?>-check" type="checkbox" id="" name="<?php if( ! $f['text_field'] ) echo $f['id']; ?>"></div>
								</div>
								<?php if ( $f['text_field'] ) {?>
									<div class="<?php echo $this_id; ?>-hidden mb-3 col-md-2">
										<label class="form-label"><?php echo $f['select_field_label']; ?></label>
									</div>
									<div class="<?php echo $this_id; ?>-hidden mb-3 col-md-2">
										<select class="form-select form-select-lg" id="<?php echo $this_id; ?>-select" name="<?php echo $select_id; ?>">
											<?php echo $options; ?>
										</select>
									</div>
									<div class="<?php echo $this_id; ?>-text mb-3 col col-md-4">
										<input id="<?php echo $this_id; ?>-text" class="form-control form-control-lg" type="text" name="<?php echo $f['text_field_id']; ?>">
									</div>
								<?php } ?>
							</div>
						</div>
					</div>

					<script>
						$('.<?php echo $this_id; ?>-hidden').hide();
						$('.<?php echo $this_id; ?>-text').hide();
						$('.<?php echo $this_id; ?>-check').change(function () {
							if( $(this).is(":checked") ) {
								$('.<?php echo $this_id; ?>-hidden').show();
								$('#<?php echo $this_id; ?>-select').trigger('change');
							}
							else {
								$('.<?php echo $this_id; ?>-hidden').hide();
								$('div.<?php echo $this_id; ?>-text').hide();
							}
						});
						$('#<?php echo $this_id; ?>-select').change(function () {
							if($(this).val() == "00000000-0000-0000-0000-000000000000" ) {
								$('.<?php echo $this_id; ?>-text').show();
							}
						});
					</script>

					<?php

					unset($options, $m, $meta, $this_id,$this_label);

					break;

				case "custom_multiple_selects":

					foreach( $member_meta as $meta ) {

						if( $meta['Name'] == $f['id'] ) {

							$cms_id = $f['id'];

							$title = $meta['Name'];

							foreach( $meta['Metadata'] as $m ) {

								$arr['key'] = $m['FundId'];
								$arr['value'] = $m['FundName'];
								$arr['WriteIn'] = $m['WriteIn'];
								$array[$m['CategoryName']]['array'][] = $arr;
								$array[$m['CategoryName']]['WriteIn'] = $m['WriteIn'];
							}

							$options = '';
							$hide = '';
							$select = '';

							foreach($array as $key => $value ) {

								$writein = $value['WriteIn'];
								$value = $value['array'];

								$key_id = sanitize_title( $key );
								$options .= '<option value="' . $key_id . '">' . $key . '</option>';
								$hide .= 'jQuery("#' . $key_id . '").hide();';

								$hidethis = '';
								if( count($value) == 1 ) $hidethis = 'hidethis';

								if( $writein == true ) {
									$select .= '<div id="' . $key_id . '" class="custom_multiple_selects row  formerly-hidden"><div class="mb-3 col-md-3"><label class="form-label">' . $key . '</label></div><div class="mb-3 col-md-9">';
									$select .= '<input class="form-control form-control-lg" type="text" id="FundOther" name="FundOther">';
									$select .= '</div></div>';
								}

								$select .= '<div id="' . $key_id . '" class="custom_multiple_selects row ' . $hidethis . ' formerly-hidden"><div class="mb-3 col-md-3"><label class="form-label">' . $key . '</label></div><div class="mb-3 col-md-9">';

								$select .= '<select class="' . $key_id . ' child_select form-select form-select-lg" name="">';
								foreach( $value as $v ) {
									$select .= '<option value="' . $v['key'] . '">' . $v['value'] . '</option>';
								}
								$select .= '</select>';

								unset($writein);
								$select .= '</div></div>';
								$selects[] = $select;
								unset($select, $hidethis);
							}
							unset($m, $arr, $array, $key_id, $select, $value );
						}
					}
					?>

					<style>
						.hidethis {
							position: absolute;
							top: -10000px;
						}
					</style>

					<div class="mb-3 form-group col-sm-12 col-md-<?php echo $width; ?> div-<?php echo $cms_id; ?> div-<?php echo $cms_id . $member['MemberId']; ?>">
						<div class="container">
							<div class="row">
								<div class="mb-3 col-md-3">
									<label class="form-label">* <?php echo $f['label']; ?></label>
								</div>
								<div class="mb-3 col-md-9">
									<select required="required" id="<?php echo sanitize_title( $title ); ?>" class="form-select form-select-lg">
										<option></option>
										<?php echo $options; ?>
									</select>
									<div class="invalid-feedback">This field is required</div>
								</div>
							</div>
							<?php foreach( $selects as $select ) echo $select; ?>
						</div>
					</div>

					<script>
						<?php echo $hide; ?>
						$('#<?php echo sanitize_title( $title ); ?>').on('change', function() {
							<?php echo $hide; ?>
							$('#' + this.value).show();
							$('.child_select.' + this.value).trigger('change');
						});
						$('.child_select').on('change', function() {
							$("#Fund").val(this.value);
						});
					</script>

					<?php unset( $options, $selects, $select, $hide );

					break;

				case "donation_frequency":

					// add ID and gift text

					foreach( $member_meta as $meta ) {
						if( $meta['Name'] == $f['frequency'] ) $frequency = $meta['Metadata'];
						if( $meta['Name'] == $f['recurrence'] ) $recurrence = $meta['Metadata'];
					} ?>

					<div class="mb-3 form-group col-sm-12 col-md-<?php echo $width; ?> div-<?php echo $this_id = sanitize_title( $f['frequency'] ) ;?>">
					<fieldset id="DonationFrequency">

						<div class="container">
							<div class="row">
								<div class="mb-3 col-md-3">
									<label class="form-label" for="<?php echo $this_id; ?>">* <?php echo $f['frequency']; ?></label>
								</div>

								<?php foreach( $frequency as $m ) { ?>

									<div class="mb-3 col">
										<input class="form-check-input" required="required" type="radio" id="radio-id-<?php echo sanitize_title( $m['Label'] ); ?>" name="<?php echo $this_id; ?>" value="<?php echo $m['Value']; ?>"> <?php echo $m['Label']; ?></input>
									</div>
								<?php } ?>

								<div class="mb-3 col">

								<div id="div-<?php echo sanitize_title( $f['recurrence']) ;?>" class="mb-3 col">
									<select class="form-select form-select-lg" name="Recurrence">
										<?php foreach( $recurrence as $m ) { ?>
											<option value="<?php echo $m['Value']; ?>"><?php echo $m['Label']; ?></option>
										<?php } ?>
									</select>
								</div>
							</div>
						</div>
					</fieldset>
					</div>

					<?php

					unset( $m, $this_id );

					break;

				case "honor_and_memory":
					?>

					<div class="hm-container mb-3 form-group col-sm-12 col-md-<?php echo $width; ?> div-<?php echo $f['id']; ?> div-<?php echo $f['id'] . $member['MemberId']; ?>">
						<div class="container">
							<div class="row">
								<div class="mb-3 col col-md-3">
									<label class="form-label">This gift is in honor of</label>
								</div>
								<div class="mb-3 col-md-1">
									<div class="form-group form-check"><input class="form-check-input honor-check" type="checkbox" id="honor" name="hmcheck[Honor]"></div>
								</div>
								<div class="mb-3 col col-md-3">
									<label class="form-label">This gift is in memory of</label>
								</div>
								<div class="mb-3 col-md-1">
									<div class="form-group form-check"><input class="form-check-input memory-check" type="checkbox" id="memory" name="hmcheck[Memory]"></div>
								</div>
							</div>
						</div>
						<div class="container">
							<div class="row hmrow">
								<div class="mb-3 col col-md-3 text-end">
									<label class="form-label">In <span class="hmtext"></span> of</label>
								</div>
								<div class="mb-3 col col-md-9">
									<input class="form-control form-control-lg" type="text" name="Name">
								</div>
							</div>
							<div class="row hmrow">
								<div class="mb-3 col col-md-3 text-end">
									<label class="form-label">Notification</label>
								</div>
								<div class="mb-3 col col-md-9">
									<p>If you would like to notify someone of your gift, please provide their name and address (gift amount will not be included in notification letter).</p>
									<textarea rows="4" style="width: 100%;" name="Notification"></textarea>
								</div>
							</div>
						</div>
					</div>

					<script>
						$('.hmrow').hide();
						$('#honor').change(function () {
							if ($('#honor').is(':checked')) {
								$( "#memory" ).prop( "checked", false );
								$('.hmtext').text('honor');
								$('.hmrow').show();
								$('.hm-container').css("background-color", "#eee");
							}
							else {
								$('.hmrow').hide();
								$('.hm-container').css("background-color", "#fff");
							}
						});
						$('#memory').change(function () {
							if ($('#memory').is(':checked')) {
								$('#memory').attr("checked") ? '' : $( "#honor" ).prop( "checked", false );
								$('.hmtext').text('memory');
								$('.hmrow').show();
								$('.hm-container').css("background-color", "#eee");
							}
							else {
								$('.hmrow').hide();
								$('.hm-container').css("background-color", "#fff");
							}
						});
					</script>

					<?php
					break;

				case "radio_group":
					// used on invoice payment methods

					foreach( $member_meta as $meta ) {
						if( $meta['Name'] == $f['id'] ) { ?>

						<div class="mb-3 form-group col-sm-12 col-md-<?php echo $width; ?> div-<?php echo $f['id']; ?> div-<?php echo $f['id'] . $member['MemberId']; ?>">
							<fieldset id="Amount">
								<div class="container">
									<div class="row">

										<div class="mb-3 col-md-3">
											<label class="form-label" for="Amount">* <?php echo $meta['Name']; ?></label>
										</div>

										<?php foreach( $meta['Metadata'] as $m ) { ?>

											<div class="mb-3 col">
												<input class="form-check-input" required="required" type="radio" id="radio-id-<?php echo $m['Value']; ?>" name="Amount" value="<?php echo $m['Value']; ?>"> <?php echo $m['Label']; ?></input>
											</div>
										<?php } ?>

										<div class="mb-3 col">
											<input class="" placeholder="$0.00" class="DonationAmountCustom form-control form-control-lg " type="text" id="DonationAmountCustom" name="DonationAmountCustom">
										</div>
									</div>
								</div>
							</fieldset>
						</div>


						<?php }
						} unset( $meta, $m );
					break;

				case "question":







					break;

				case "select":

					$display_content = 1;
					foreach( $member_meta as $meta ) {

						if( isset($meta['Name']) && $meta['Name'] == 'Invoice Questions' && strpos($f['id'], 'Question') !== false  ) {

							foreach( $meta['Metadata'] as $v ) {

								if( $v['Field'] == $f['id'] ) {
									$f['label'] = $v['Label'];
								}
							}

							$display_content = 0;
							if( $member['ShowWcQuestions'] === true ) {
								$display_content = 1;
							}
						}
					}
					?>

					<?php if( $display_content == 1) { ?>
						<div class="div-<?php echo $f['id']; ?> mb-3 form-group col-sm-12 col-md-<?php echo $width; ?>  div-<?php echo $f['id'] . $member['MemberId']; ?>">
							<?php if( $f['required'] == true ) echo '* '; ?><label class="form-label" for="<?php echo $f['id']; ?>"><?php echo $f['label']; ?></label>
							<select class="form-select form-select-lg" name="<?php echo $f['id']; ?>" id="<?php echo $f['id'] . $member['MemberId']; ?>" <?php if( $f['read_only'] == true ) echo 'readonly' . ' style="pointer-events: none;" '; ?> <?php if( $f['required'] == true ) echo 'required="required"'; ?>></select>
							<?php if( $f['required'] == true ) { ?><div class="invalid-feedback">This field is required</div><?php } ?>
						</div>
					<?php } ?>

					<?php

						client_get_meta( $f['id'], $member, $member_meta, $new, $f['allowed_options'] );
						unset( $v );
					break;
			}

			unset( $value );
		}
	?>

	</div>
	<div class="mb-3 alert alert-success" role="alert" style="display: none;"></div>
	<div class="mb-3 alert alert-danger" role="alert" style="display: none;"></div>
	<div class="mb-3 col-md-auto">
		<?php if( $fields['submit_text'] ) { ?>

			<?php
				$recaptcha_class = '';
				if( isset( $fields['use_recaptcha'] ) && $fields['use_recaptcha'] == true ) {
					$recaptcha_class = 'g-recaptcha';
			} ?>

			<button id="form-submit" type="submit" class="btn btn-primary pull-right <?php if( isset( $recaptcha_class ) ) echo $recaptcha_class; ?>"><?php echo $fields['submit_text']; ?></button>
			<?php if($show_button):?>
				<button class="modal-close btn btn-secondary pull-right" style="margin-right:10px; padding-top:10px;padding-bottom:9px;" type="button" data-dismiss="modal" aria-label="Close">Cancel</button>
			<?php endif; ?>
			<div style="height:0px;clear:both;"></div>
		<?php } ?>
	</div>
	</form>
	<?php
}



/* Get selects */

function client_get_meta( $type, $member = null, $member_meta = null, $new = null, $allowed = null) {

    // This function builds the options, figures out which is selected based on metadata, then attaches the options to the select.
    // For multiple selects on the same page, the id has the memberId appended

	if( ! $new ) {

		if( ! empty( $member ) ) $profile = $member;
	}

	if( ! empty( $member_meta) ) $meta = $member_meta;

	if( strlen( trim( $allowed ) ) > 0 ) {
		$allowed = explode( ',', $allowed );
	}

	$options = '';
	foreach( $meta as $key => $value ) {

		if(
			isset( $value['UsedIn'] ) &&
			strpos($value['UsedIn'], $type) !== false &&
			isset( $value['Name'] ) &&
			$value['Name'] != 'Invoice Questions'
		) {

			$options .= '<option></option>';
			foreach( $value['Metadata'] as $mvalue ) {

				$check = 0;
				if( ! empty( $allowed ) ) {

					$check = 1;
					if( in_array( $mvalue['Label'], $allowed, true ) ) {

						$check = 0;
					}
				}

				if( $check == 0 ) {

					$options .= '<option value="'.$mvalue['Value'].'"';
					if( isset( $profile[$type] ) && isset( $mvalue['Value'] ) && $profile[$type] == $mvalue['Value'] ) $options .= ' selected="selected"';
					$options .= '>'.$mvalue['Label'].'</option>';
				}
			}
		}
	}

	unset( $check, $allowed, $value, $mvalue );

	?>
	<script>jQuery(document).ready(function() {jQuery('.client-form #<?php echo $type . $member['MemberId']; ?>').append('<?php echo $options; ?>');});</script>
	<?php
}