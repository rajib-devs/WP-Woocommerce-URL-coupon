<?php
/**
 * Plugin Name: Woo URL Coupon
 * Description: Auto-applies a WooCommerce coupon passed via ?coupon=CODE in the URL. Adds a "Shareable Links" meta box to each coupon edit screen so you can copy a ready-made link from inside WooCommerce → Coupons.
 * Version:     1.2.0
 * Author:      Rajib Ahmed
 * Author URI:  https://rajibs.com
 */

defined( 'ABSPATH' ) || exit;

// ── 1. Capture ?coupon=CODE from any page and hold it in the WC session ─────
//
// On a first visit to a non-WC page there is no session cookie yet.
// WC_Session_Handler::save_data() checks has_session() before writing, so the
// stored value is silently discarded unless we force the cookie to be issued
// first via set_customer_session_cookie( true ).

add_action(
	'wp',
	function () {
		if ( empty( $_GET['coupon'] ) ) {
			return;
		}
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		$code = sanitize_text_field( wp_unslash( $_GET['coupon'] ) );
		if ( ! $code ) {
			return;
		}
		// Ensure the session cookie is issued so save_data() persists our value.
		if ( ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		WC()->session->set( 'dai_pending_coupon', $code );
	},
	5
);

// ── 2. Auto-apply the pending coupon when the user reaches checkout ──────────

add_action(
	'wp',
	function () {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->session ) {
			return;
		}
		if ( ! is_checkout() ) {
			return;
		}

		$code = WC()->session->get( 'dai_pending_coupon' );
		WC()->session->set( 'dai_pending_coupon', '' ); // Always clear so it doesn't stick

		if ( ! $code ) {
			return;
		}

		// Skip if already applied (prevents duplicate notice on WC AJAX refresh).
		$applied = WC()->cart->get_applied_coupons();
		if ( in_array( strtolower( $code ), array_map( 'strtolower', $applied ), true ) ) {
			return;
		}

		WC()->cart->apply_coupon( $code );
	},
	10
);

// ── 3. Meta box on the coupon edit screen ───────────────────────────────────

add_action( 'add_meta_boxes', function () {
	add_meta_box(
		'dai_coupon_links',
		'Shareable Links',
		'dai_coupon_links_meta_box',
		'shop_coupon',
		'side',
		'default'
	);
} );

function dai_coupon_links_meta_box( $post ) {
	$code  = strtoupper( $post->post_title );
	$pages = get_pages( [
		'sort_column' => 'post_title',
		'sort_order'  => 'ASC',
		'post_status' => 'publish',
	] );

	// Build a JS map of page ID → permalink so the dropdown can work client-side.
	$permalink_map = [];
	foreach ( $pages as $page ) {
		$permalink_map[ $page->ID ] = get_permalink( $page->ID );
	}
	?>
	<p style="margin:0 0 8px;color:#50575e;font-size:12px;">
		Select any page to generate a shareable link with this coupon pre-applied.
	</p>

	<label for="dai-page-select" style="display:block;font-size:12px;font-weight:600;color:#1d2327;margin-bottom:4px;">
		Page
	</label>
	<select
		id="dai-page-select"
		style="width:100%;margin-bottom:12px;"
	>
		<option value="">— Select a page —</option>
		<?php foreach ( $pages as $page ) : ?>
			<option value="<?php echo esc_attr( $page->ID ); ?>">
				<?php echo esc_html( $page->post_title ); ?>
			</option>
		<?php endforeach; ?>
	</select>

	<div id="dai-link-wrap" style="display:none;">
		<label style="display:block;font-size:12px;font-weight:600;color:#1d2327;margin-bottom:4px;">
			Shareable Link
		</label>
		<div style="display:flex;gap:6px;align-items:center;">
			<input
				id="dai-link-input"
				type="text"
				readonly
				style="flex:1;font-size:11px;font-family:monospace;background:#f6f7f7;"
				onclick="this.select();"
			/>
			<button
				id="dai-copy-btn"
				type="button"
				class="button"
				style="flex-shrink:0;"
			>
				Copy
			</button>
		</div>
	</div>

	<script>
	( function () {
		var permalinks = <?php echo wp_json_encode( $permalink_map ); ?>;
		var coupon     = <?php echo wp_json_encode( rawurlencode( $code ) ); ?>;
		var select     = document.getElementById( 'dai-page-select' );
		var wrap       = document.getElementById( 'dai-link-wrap' );
		var input      = document.getElementById( 'dai-link-input' );
		var copyBtn    = document.getElementById( 'dai-copy-btn' );

		select.addEventListener( 'change', function () {
			var id = this.value;
			if ( ! id || ! permalinks[ id ] ) {
				wrap.style.display = 'none';
				input.value = '';
				return;
			}
			var base = permalinks[ id ].replace( /\?.*$/, '' ); // strip any existing query string
			input.value = base + ( base.indexOf( '?' ) === -1 ? '?' : '&' ) + 'coupon=' + coupon;
			wrap.style.display = 'block';
			input.select();
		} );

		copyBtn.addEventListener( 'click', function () {
			if ( ! input.value ) return;
			var btn = this;
			try {
				navigator.clipboard.writeText( input.value ).then( function () {
					daiFlashBtn( btn );
				} );
			} catch ( e ) {
				input.select();
				document.execCommand( 'copy' );
				daiFlashBtn( btn );
			}
		} );

		function daiFlashBtn( btn ) {
			var orig = btn.textContent;
			btn.textContent = '✓ Copied';
			btn.disabled = true;
			setTimeout( function () {
				btn.textContent = orig;
				btn.disabled = false;
			}, 2000 );
		}
	} )();
	</script>
	<?php
}
