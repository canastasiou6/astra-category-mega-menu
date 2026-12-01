<?php
/**
 * Plugin Name:       Category Mega Menu for Astra
 * Plugin URI:        https://github.com/canastasiou6/astra-category-mega-menu
 * Description:       Lightweight mega menu panels for the Astra theme. A "shop" menu item opens every WooCommerce product category (three levels, read live from WooCommerce), and a "brands" menu item opens logo tiles for its child brand links. Desktop opens on hover; on phones and touch screens the first tap opens a level and the second tap follows the link.
 * Version:           0.1.0-beta
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Christodoulos Anastasiou
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       astra-category-mega-menu
 *
 * @package AstraCategoryMegaMenu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ACMM_VERSION', '0.1.0-beta' );
define( 'ACMM_URL', plugin_dir_url( __FILE__ ) );
define( 'ACMM_DIR', plugin_dir_path( __FILE__ ) );
define( 'ACMM_OPTION', 'acmm_settings' );
define( 'ACMM_CACHE', 'acmm_tree_v1' );

/* ------------------------------------------------------------------------
 * Settings
 * --------------------------------------------------------------------- */

/** Default settings. Filterable with `acmm_default_settings`. */
function acmm_defaults() {
	return apply_filters(
		'acmm_default_settings',
		array(
			'mode'             => 'preview', // off | preview | live.
			'shop_path'        => 'shop',
			'brands_path'      => 'brand',
			'lang_prefixes'    => 'en',
			'accent'           => '#006D50',
			'panel_width'      => 1080,
			'columns'          => 4,
			'show_counts'      => 1,
			'hide_astra_mega'  => 1,
			'cache_hours'      => 24,
			'brand_colours'    => '',
			'label_all_in'     => __( 'All in', 'astra-category-mega-menu' ),
			'label_all_prods'  => __( 'All products', 'astra-category-mega-menu' ),
			'label_all_brands' => __( 'All brands', 'astra-category-mega-menu' ),
			'label_products'   => __( 'products', 'astra-category-mega-menu' ),
			'label_open'       => __( 'Open', 'astra-category-mega-menu' ),
		)
	);
}

/** Saved settings merged over the defaults. */
function acmm_opt( $key = null ) {
	static $opts = null;
	if ( null === $opts ) {
		$saved = get_option( ACMM_OPTION, array() );
		$opts  = wp_parse_args( is_array( $saved ) ? $saved : array(), acmm_defaults() );
	}
	if ( null === $key ) {
		return $opts;
	}
	return isset( $opts[ $key ] ) ? $opts[ $key ] : null;
}

/** Mode, which a ACMM_MODE constant in wp-config.php can override. */
function acmm_mode() {
	if ( defined( 'ACMM_MODE' ) ) {
		return ACMM_MODE;
	}
	return acmm_opt( 'mode' );
}

/** Whether the menu runs on this request. */
function acmm_on() {
	if ( is_admin() || wp_doing_ajax() || 'off' === acmm_mode() || ! taxonomy_exists( 'product_cat' ) ) {
		return false;
	}
	return 'live' === acmm_mode() || isset( $_GET['acmm'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/* ------------------------------------------------------------------------
 * Which menu items become panels
 * --------------------------------------------------------------------- */

/** Path of a URL without language prefixes, e.g. "/en/shop/" → "shop". */
function acmm_path( $url ) {
	$path     = rawurldecode( trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' ) );
	$home     = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( '' !== $home && 0 === strpos( $path, $home ) ) {
		$path = ltrim( substr( $path, strlen( $home ) ), '/' );
	}
	$prefixes = array_filter( array_map( 'trim', explode( ',', (string) acmm_opt( 'lang_prefixes' ) ) ) );
	foreach ( $prefixes as $p ) {
		$path = preg_replace( '#^' . preg_quote( $p, '#' ) . '(/|$)#', '', $path );
	}
	return $path;
}

/** 'shop', 'brands' or '' for a top-level menu item, matched by its link. */
function acmm_kind( $item ) {
	if ( ! empty( $item->menu_item_parent ) ) {
		return '';
	}
	$path = acmm_path( $item->url );
	if ( '' !== $path && trim( acmm_opt( 'shop_path' ), '/' ) === $path ) {
		return 'shop';
	}
	if ( '' !== $path && trim( acmm_opt( 'brands_path' ), '/' ) === $path ) {
		return 'brands';
	}
	return (string) apply_filters( 'acmm_item_kind', '', $item );
}

/* ------------------------------------------------------------------------
 * Category tree
 * --------------------------------------------------------------------- */

/** Every product category with products, nested and sorted by name. Cached. */
function acmm_tree() {
	$tree = get_transient( ACMM_CACHE );
	if ( is_array( $tree ) ) {
		return $tree;
	}
	// Not hide_empty: a parent whose products all sit in subcategories has a raw count of 0,
	// so empty branches are dropped with WooCommerce's own count, which includes the children.
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	$tree  = array();
	if ( ! is_wp_error( $terms ) ) {
		$skip  = (int) get_option( 'default_product_cat' ); // "Uncategorized".
		$nodes = array();
		$under = array();
		foreach ( $terms as $t ) {
			$count = get_term_meta( $t->term_id, 'product_count_product_cat', true );
			$count = '' !== $count ? (int) $count : (int) $t->count;
			$link  = get_term_link( $t );
			if ( (int) $t->term_id === $skip || $count < 1 || is_wp_error( $link ) ) {
				continue;
			}
			$nodes[ (int) $t->term_id ]  = array(
				'name'  => $t->name,
				'url'   => $link,
				'count' => $count,
			);
			$under[ (int) $t->parent ][] = (int) $t->term_id;
		}
		$build = function ( $pid ) use ( &$build, $nodes, $under ) {
			$out = array();
			foreach ( isset( $under[ $pid ] ) ? $under[ $pid ] : array() as $id ) {
				$n         = $nodes[ $id ];
				$n['kids'] = $build( $id );
				$out[]     = $n;
			}
			usort(
				$out,
				function ( $a, $b ) {
					return strcoll( $a['name'], $b['name'] );
				}
			);
			return $out;
		};
		$tree  = apply_filters( 'acmm_tree', $build( 0 ) );
	}
	set_transient( ACMM_CACHE, $tree, max( 1, (int) acmm_opt( 'cache_hours' ) ) * HOUR_IN_SECONDS );
	return $tree;
}

function acmm_flush() {
	delete_transient( ACMM_CACHE );
}
foreach ( array( 'created_product_cat', 'edited_product_cat', 'delete_product_cat', 'woocommerce_update_product', 'woocommerce_new_product', 'update_option_' . ACMM_OPTION ) as $acmm_hook ) {
	add_action( $acmm_hook, 'acmm_flush' );
}

/* ------------------------------------------------------------------------
 * Panels
 * --------------------------------------------------------------------- */

function acmm_count( $n ) {
	return acmm_opt( 'show_counts' ) ? '<small>' . (int) $n . '</small>' : '';
}

function acmm_link( $n ) {
	return '<a class="acmm__a" href="' . esc_url( $n['url'] ) . '"><span>' . esc_html( $n['name'] ) . '</span></a>';
}

function acmm_shop_panel( $shop_url ) {
	$html = '<ul class="acmm__l1">';
	foreach ( acmm_tree() as $i => $c ) {
		$kids  = ! empty( $c['kids'] );
		$html .= '<li class="acmm__i' . ( $kids ? ' has-kids' : '' ) . ( 0 === $i ? ' is-active' : '' ) . '">'
			. '<a class="acmm__a" href="' . esc_url( $c['url'] ) . '"><span>' . esc_html( $c['name'] ) . '</span>' . acmm_count( $c['count'] ) . '</a>';
		if ( $kids ) {
			$html .= '<div class="acmm__sub"><a class="acmm__all" href="' . esc_url( $c['url'] ) . '">' . esc_html( acmm_opt( 'label_all_in' ) . ' ' . $c['name'] ) . '</a><ul class="acmm__l2">';
			foreach ( $c['kids'] as $s ) {
				$sk    = ! empty( $s['kids'] );
				$html .= '<li class="acmm__i' . ( $sk ? ' has-kids' : '' ) . '">' . acmm_link( $s );
				if ( $sk ) {
					$html .= '<ul class="acmm__l3">';
					foreach ( $s['kids'] as $g ) {
						$html .= '<li class="acmm__i">' . acmm_link( $g ) . '</li>';
					}
					$html .= '</ul>';
				}
				$html .= '</li>';
			}
			$html .= '</ul></div>';
		}
		$html .= '</li>';
	}
	$html .= '</ul>';
	$html .= '<a class="acmm__shop" href="' . esc_url( $shop_url ) . '">' . esc_html( acmm_opt( 'label_all_prods' ) ) . '</a>';
	return $html;
}

/** "slug=#hex" lines from the settings, as an array. */
function acmm_brand_colours() {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) acmm_opt( 'brand_colours' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '=', $line, 2 ) );
		if ( 2 === count( $parts ) && '' !== $parts[0] && sanitize_hex_color( $parts[1] ) ) {
			$out[ sanitize_title( $parts[0] ) ] = $parts[1];
		}
	}
	return apply_filters( 'acmm_brand_colours', $out );
}

/** Logo, tile colour and product count for a brand link to /{brands_path}/{slug}/. */
function acmm_brand_info( $url, $title = '' ) {
	$info = array(
		'img'   => '',
		'bg'    => '#F4F6F5',
		'count' => 0,
		'slug'  => '',
	);
	$base = preg_quote( trim( acmm_opt( 'brands_path' ), '/' ), '#' );
	if ( preg_match( '#^' . $base . '/([^/]+)$#', acmm_path( $url ), $m ) && taxonomy_exists( 'product_brand' ) ) {
		$info['slug'] = $m[1];
		$term         = get_term_by( 'slug', $m[1], 'product_brand' );
		if ( ( ! $term || is_wp_error( $term ) ) && '' !== $title ) {
			$term = get_term_by( 'name', $title, 'product_brand' ); // Translation plugins can translate the slug.
		}
		if ( $term && ! is_wp_error( $term ) ) {
			$info['slug']  = $term->slug;
			$info['count'] = (int) $term->count;
			$tid           = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			if ( $tid ) {
				$info['img'] = (string) wp_get_attachment_image_url( $tid, 'medium' );
			}
		}
	}
	$colours = acmm_brand_colours();
	if ( isset( $colours[ $info['slug'] ] ) ) {
		$info['bg'] = $colours[ $info['slug'] ];
	}
	return apply_filters( 'acmm_brand_info', $info, $url, $title );
}

function acmm_brands_panel( $brands, $all_url ) {
	$html = '<ul class="acmm__brands">';
	foreach ( $brands as $b ) {
		$info  = acmm_brand_info( $b->url, wp_strip_all_tags( $b->title ) );
		$html .= '<li class="acmm__i"><a class="acmm__a" href="' . esc_url( $b->url ) . '">';
		if ( '' !== $info['img'] ) {
			$html .= '<span class="acmm__logo acmm__logo--' . esc_attr( $info['slug'] ) . '" style="background:' . esc_attr( $info['bg'] ) . '"><img src="' . esc_url( $info['img'] ) . '" alt="" width="240" height="72" loading="lazy" decoding="async"></span>';
		}
		$html .= '<span class="acmm__row"><span class="acmm__name">' . esc_html( wp_strip_all_tags( $b->title ) ) . '</span>';
		if ( $info['count'] > 0 && acmm_opt( 'show_counts' ) ) {
			$html .= '<small>' . (int) $info['count'] . ' ' . esc_html( acmm_opt( 'label_products' ) ) . '</small>';
		}
		$html .= '</span></a></li>';
	}
	$html .= '</ul>';
	$html .= '<a class="acmm__more" href="' . esc_url( $all_url ) . '">' . esc_html( acmm_opt( 'label_all_brands' ) ) . '</a>';
	return $html;
}

/* ------------------------------------------------------------------------
 * Menu hooks
 * --------------------------------------------------------------------- */

$GLOBALS['acmm_brands'] = array();

// The two items lose their theme submenus; the brands item's own children are kept for its panel.
add_filter(
	'wp_nav_menu_objects',
	function ( $items ) {
		if ( ! acmm_on() ) {
			return $items;
		}
		$owner = array();
		foreach ( $items as $it ) {
			$k = acmm_kind( $it );
			if ( $k ) {
				$owner[ (int) $it->ID ] = $k;
			}
		}
		if ( ! $owner ) {
			return $items;
		}
		$parent = array();
		foreach ( $items as $it ) {
			$parent[ (int) $it->ID ] = (int) $it->menu_item_parent;
		}
		$root   = function ( $id ) use ( $parent ) {
			while ( ! empty( $parent[ $id ] ) ) {
				$id = $parent[ $id ];
			}
			return $id;
		};
		$brands = array();
		$keep   = array();
		foreach ( $items as $it ) {
			$id = (int) $it->ID;
			$r  = $it->menu_item_parent ? $root( $id ) : 0;
			if ( $r && isset( $owner[ $r ] ) ) {
				if ( 'brands' === $owner[ $r ] && (int) $it->menu_item_parent === $r ) {
					$brands[ $id ] = $it;
				}
				continue;
			}
			$keep[] = $it;
		}
		$GLOBALS['acmm_brands'] = array_values( $brands );
		return $keep;
	},
	20
);

add_filter(
	'nav_menu_css_class',
	function ( $classes, $item ) {
		$k = acmm_on() ? acmm_kind( $item ) : '';
		if ( ! $k ) {
			return $classes;
		}
		$classes   = array_diff( $classes, array( 'menu-item-has-children', 'astra-megamenu-li', 'content-width-mega', 'full-width-mega', 'menu-container-width-mega', 'custom-width-mega', 'full-stretched-width-mega' ) );
		$classes[] = 'acmm-li';
		$classes[] = 'acmm-li--' . $k;
		return $classes;
	},
	99,
	2
);

add_filter(
	'walker_nav_menu_start_el',
	function ( $output, $item, $depth ) {
		$k = ( acmm_on() && ! $depth ) ? acmm_kind( $item ) : '';
		if ( ! $k ) {
			return $output;
		}
		if ( 'brands' === $k && empty( $GLOBALS['acmm_brands'] ) ) {
			return $output;
		}
		$panel = 'shop' === $k ? acmm_shop_panel( $item->url ) : acmm_brands_panel( $GLOBALS['acmm_brands'], $item->url );
		$label = wp_strip_all_tags( $item->title );
		$btn   = '<button type="button" class="acmm__open" aria-expanded="false" aria-label="' . esc_attr( acmm_opt( 'label_open' ) . ': ' . $label ) . '"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>';
		return $output . $btn . '<div class="acmm acmm--' . $k . '"><div class="acmm__wrap">' . $panel . '</div></div>';
	},
	99,
	3
);

/* ------------------------------------------------------------------------
 * Assets
 * --------------------------------------------------------------------- */

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! acmm_on() ) {
			return;
		}
		wp_enqueue_style( 'acmm', ACMM_URL . 'assets/mega-menu.css', array(), ACMM_VERSION );
		$accent = sanitize_hex_color( acmm_opt( 'accent' ) );
		$vars   = '.acmm-li{'
			. '--acmm-accent:' . ( $accent ? $accent : '#006D50' ) . ';'
			. '--acmm-width:' . max( 480, (int) acmm_opt( 'panel_width' ) ) . 'px;'
			. '--acmm-cols:' . min( 6, max( 1, (int) acmm_opt( 'columns' ) ) ) . ';}';
		wp_add_inline_style( 'acmm', $vars );
		wp_enqueue_script( 'acmm', ACMM_URL . 'assets/mega-menu.js', array(), ACMM_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	},
	40
);

// Keep the panels hidden until the stylesheet arrives, for caching plugins that load CSS late.
add_action(
	'wp_head',
	function () {
		if ( acmm_on() ) {
			echo '<style id="acmm-critical">.acmm,.acmm__open{display:none}.acmm__open svg{width:20px;height:20px}</style>' . "\n";
		}
	},
	2
);

// Astra Pro's mega menu styles are not needed once these panels replace the mega menu items.
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( acmm_on() && acmm_opt( 'hide_astra_mega' ) ) {
			wp_dequeue_style( 'astra-addon-megamenu-dynamic' );
			wp_deregister_style( 'astra-addon-megamenu-dynamic' );
		}
	},
	999
);

// Preview pages (?acmm) are never cached or indexed.
add_action(
	'template_redirect',
	function () {
		if ( 'preview' === acmm_mode() && acmm_on() ) {
			do_action( 'litespeed_control_set_nocache', 'acmm preview' );
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			header( 'X-Robots-Tag: noindex, nofollow' );
		}
	},
	1
);

if ( is_admin() ) {
	require_once ACMM_DIR . 'includes/settings.php';
}
