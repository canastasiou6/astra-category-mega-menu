<?php
/**
 * Settings page: Appearance → Category Mega Menu.
 *
 * @package AstraCategoryMegaMenu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_theme_page(
			__( 'Category Mega Menu', 'astra-category-mega-menu' ),
			__( 'Category Mega Menu', 'astra-category-mega-menu' ),
			'manage_options',
			'acmm',
			'acmm_render_settings'
		);
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( ACMM_DIR . 'astra-category-mega-menu.php' ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'themes.php?page=acmm' ) ) . '">' . esc_html__( 'Settings', 'astra-category-mega-menu' ) . '</a>' );
		return $links;
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'acmm',
			ACMM_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'acmm_sanitize',
			)
		);
	}
);

/** Clean every field before it is saved. */
function acmm_sanitize( $in ) {
	$d   = acmm_defaults();
	$in  = is_array( $in ) ? $in : array();
	$out = array();

	$out['mode'] = isset( $in['mode'] ) && in_array( $in['mode'], array( 'off', 'preview', 'live' ), true ) ? $in['mode'] : $d['mode'];
	foreach ( array( 'shop_path', 'brands_path' ) as $k ) {
		$v         = isset( $in[ $k ] ) ? trim( sanitize_text_field( $in[ $k ] ), '/ ' ) : '';
		$out[ $k ] = '' !== $v ? $v : $d[ $k ];
	}
	$out['lang_prefixes'] = isset( $in['lang_prefixes'] ) ? sanitize_text_field( $in['lang_prefixes'] ) : '';
	$accent               = isset( $in['accent'] ) ? sanitize_hex_color( $in['accent'] ) : '';
	$out['accent']        = $accent ? $accent : $d['accent'];
	$out['panel_width']   = isset( $in['panel_width'] ) ? min( 1600, max( 480, absint( $in['panel_width'] ) ) ) : $d['panel_width'];
	$out['columns']       = isset( $in['columns'] ) ? min( 6, max( 1, absint( $in['columns'] ) ) ) : $d['columns'];
	$out['cache_hours']   = isset( $in['cache_hours'] ) ? min( 168, max( 1, absint( $in['cache_hours'] ) ) ) : $d['cache_hours'];
	$out['show_counts']   = empty( $in['show_counts'] ) ? 0 : 1;
	$out['hide_astra_mega'] = empty( $in['hide_astra_mega'] ) ? 0 : 1;
	$out['brand_colours'] = isset( $in['brand_colours'] ) ? sanitize_textarea_field( $in['brand_colours'] ) : '';
	foreach ( array( 'label_all_in', 'label_all_prods', 'label_all_brands', 'label_products', 'label_open' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) && '' !== trim( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : $d[ $k ];
	}
	return $out;
}

function acmm_field_text( $key, $type = 'text', $attrs = '' ) {
	printf(
		'<input type="%1$s" name="%2$s[%3$s]" id="acmm-%3$s" value="%4$s" class="regular-text" %5$s>',
		esc_attr( $type ),
		esc_attr( ACMM_OPTION ),
		esc_attr( $key ),
		esc_attr( acmm_opt( $key ) ),
		$attrs // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed strings below.
	);
}

function acmm_field_check( $key, $label ) {
	printf(
		'<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s> %4$s</label>',
		esc_attr( ACMM_OPTION ),
		esc_attr( $key ),
		checked( 1, (int) acmm_opt( $key ), false ),
		esc_html( $label )
	);
}

function acmm_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$preview = add_query_arg( 'acmm', '1', home_url( '/' ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Category Mega Menu', 'astra-category-mega-menu' ); ?> <small style="font-size:13px;color:#646970">v<?php echo esc_html( ACMM_VERSION ); ?></small></h1>
		<p><?php esc_html_e( 'Turns the top-level menu items that link to your shop page and your brands page into mega menu panels. Requires the Astra theme and WooCommerce.', 'astra-category-mega-menu' ); ?></p>
		<?php if ( defined( 'ACMM_MODE' ) ) : ?>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'The mode is set by the ACMM_MODE constant in wp-config.php, which overrides the setting below.', 'astra-category-mega-menu' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'acmm' ); ?>
			<h2><?php esc_html_e( 'General', 'astra-category-mega-menu' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="acmm-mode"><?php esc_html_e( 'Mode', 'astra-category-mega-menu' ); ?></label></th>
					<td>
						<select name="<?php echo esc_attr( ACMM_OPTION ); ?>[mode]" id="acmm-mode">
							<?php
							foreach ( array(
								'off'     => __( 'Off', 'astra-category-mega-menu' ),
								'preview' => __( 'Preview only (pages opened with ?acmm)', 'astra-category-mega-menu' ),
								'live'    => __( 'Live for every visitor', 'astra-category-mega-menu' ),
							) as $v => $l ) {
								printf( '<option value="%s" %s>%s</option>', esc_attr( $v ), selected( acmm_opt( 'mode' ), $v, false ), esc_html( $l ) );
							}
							?>
						</select>
						<p class="description"><a href="<?php echo esc_url( $preview ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open a preview of the home page', 'astra-category-mega-menu' ); ?></a></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="acmm-shop_path"><?php esc_html_e( 'Shop item link path', 'astra-category-mega-menu' ); ?></label></th>
					<td><?php acmm_field_text( 'shop_path' ); ?><p class="description"><?php esc_html_e( 'The top-level menu item linking here gets the category panel. Example: shop', 'astra-category-mega-menu' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="acmm-brands_path"><?php esc_html_e( 'Brands item link path', 'astra-category-mega-menu' ); ?></label></th>
					<td><?php acmm_field_text( 'brands_path' ); ?><p class="description"><?php esc_html_e( 'The top-level menu item linking here gets the brands panel, built from its child menu items. Example: brand', 'astra-category-mega-menu' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="acmm-lang_prefixes"><?php esc_html_e( 'Language prefixes', 'astra-category-mega-menu' ); ?></label></th>
					<td><?php acmm_field_text( 'lang_prefixes' ); ?><p class="description"><?php esc_html_e( 'Comma-separated URL prefixes added by translation plugins, ignored when matching links. Example: en, de', 'astra-category-mega-menu' ); ?></p></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Appearance', 'astra-category-mega-menu' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="acmm-accent"><?php esc_html_e( 'Accent colour', 'astra-category-mega-menu' ); ?></label></th>
					<td><?php acmm_field_text( 'accent', 'color', 'style="width:80px;height:34px;padding:2px"' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="acmm-panel_width"><?php esc_html_e( 'Panel width (px)', 'astra-category-mega-menu' ); ?></label></th>
					<td><?php acmm_field_text( 'panel_width', 'number', 'min="480" max="1600" step="10" style="width:100px"' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="acmm-columns"><?php esc_html_e( 'Subcategory columns', 'astra-category-mega-menu' ); ?></label></th>
					<td><?php acmm_field_text( 'columns', 'number', 'min="1" max="6" style="width:100px"' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Options', 'astra-category-mega-menu' ); ?></th>
					<td>
						<?php acmm_field_check( 'show_counts', __( 'Show product counts', 'astra-category-mega-menu' ) ); ?><br>
						<?php acmm_field_check( 'hide_astra_mega', __( "Remove Astra Pro's mega menu stylesheet", 'astra-category-mega-menu' ) ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="acmm-brand_colours"><?php esc_html_e( 'Brand tile colours', 'astra-category-mega-menu' ); ?></label></th>
					<td>
						<textarea name="<?php echo esc_attr( ACMM_OPTION ); ?>[brand_colours]" id="acmm-brand_colours" rows="6" class="large-text code" placeholder="acme=#E30613"><?php echo esc_textarea( acmm_opt( 'brand_colours' ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One brand per line as slug=#hex. Logos come from each brand\'s image (Products → Brands).', 'astra-category-mega-menu' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Labels', 'astra-category-mega-menu' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				foreach ( array(
					'label_all_in'     => __( '"All in" link prefix', 'astra-category-mega-menu' ),
					'label_all_prods'  => __( 'All products link', 'astra-category-mega-menu' ),
					'label_all_brands' => __( 'All brands link', 'astra-category-mega-menu' ),
					'label_products'   => __( 'Word after brand product count', 'astra-category-mega-menu' ),
					'label_open'       => __( 'Screen reader text for the open button', 'astra-category-mega-menu' ),
				) as $k => $l ) {
					echo '<tr><th scope="row"><label for="acmm-' . esc_attr( $k ) . '">' . esc_html( $l ) . '</label></th><td>';
					acmm_field_text( $k );
					echo '</td></tr>';
				}
				?>
			</table>

			<h2><?php esc_html_e( 'Advanced', 'astra-category-mega-menu' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="acmm-cache_hours"><?php esc_html_e( 'Category cache (hours)', 'astra-category-mega-menu' ); ?></label></th>
					<td><?php acmm_field_text( 'cache_hours', 'number', 'min="1" max="168" style="width:100px"' ); ?><p class="description"><?php esc_html_e( 'The cache also clears whenever a category or product changes, or these settings are saved.', 'astra-category-mega-menu' ); ?></p></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
