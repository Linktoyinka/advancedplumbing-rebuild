<?php
/**
 * Builds the Advanced Plumbing site from the converted content.
 *
 * Run from the WordPress root:  wp eval-file /path/to/seed/seed.php
 * Expects next to this file:    content/ (pages, posts, menus.json, reviews.json, images.json) and media/ (WebP files, video)
 *
 * Safe to re-run: media are matched by their original URL, pages and posts by path,
 * so a second run updates instead of duplicating.
 *
 * @package advanced-plumbing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run with wp eval-file\n" );
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/post.php';

// wp eval-file runs this file inside a function, so paths are constants, not globals.
define( 'AP_SEED_DIR', getenv( 'AP_SEED_DIR' ) ? rtrim( getenv( 'AP_SEED_DIR' ), '/' ) : dirname( __FILE__ ) );
define( 'AP_SEED_CONTENT', AP_SEED_DIR . '/content' );
define( 'AP_SEED_MEDIA', AP_SEED_DIR . '/media' );
$ap_only  = getenv( 'AP_ONLY' ) ? explode( ',', getenv( 'AP_ONLY' ) ) : array();
$ap_steps = array( 'settings', 'media', 'reviews', 'pages', 'posts', 'menus', 'widgets', 'customizer' );

/**
 * Log a line.
 *
 * @param string $m Message.
 */
function ap_log( $m ) {
	echo $m . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Read a JSON file.
 *
 * @param string $f Path.
 */
function ap_json( $f ) {
	return json_decode( (string) file_get_contents( $f ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/* ------------------------------------------------------------------ settings */

function ap_seed_settings() {
	update_option( 'blogname', 'Advanced Plumbing & Drain' );
	update_option( 'blogdescription', 'Plumbers in San Francisco, CA' );
	update_option( 'timezone_string', 'America/Los_Angeles' );
	update_option( 'date_format', 'F j, Y' );
	update_option( 'blog_public', 0 );
	update_option( 'posts_per_page', 12 );
	update_option( 'default_comment_status', 'closed' );
	update_option( 'uploads_use_yearmonth_folders', 1 );

	// Page Builder: pages and posts, full-width rows stretch to the body, CSS in the head.
	$pb                        = (array) get_option( 'siteorigin_panels_settings', array() );
	$pb['post-types']          = array( 'page', 'post' );
	$pb['full-width-container'] = 'body';
	$pb['mobile-width']        = 780;
	$pb['tablet-width']        = 1024;
	$pb['margin-bottom']       = 30;
	$pb['margin-sides']        = 30;
	$pb['responsive']          = true;
	$pb['inline-css']          = true;
	update_option( 'siteorigin_panels_settings', $pb );

	// Widgets Bundle: the SiteOrigin widgets the pages use.
	$active = (array) get_option( 'siteorigin_widgets_active', array() );
	foreach ( array( 'headline', 'features', 'image', 'editor', 'button', 'post-carousel' ) as $w ) {
		$active[ $w ] = true;
	}
	update_option( 'siteorigin_widgets_active', $active );

	// Pretty links.
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' );
	update_option( 'rewrite_rules', '' );

	// Remove the starter content.
	foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $type ) {
		$p = get_page_by_path( $slug, OBJECT, $type );
		if ( $p ) {
			wp_delete_post( $p->ID, true );
		}
	}
	$priv = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $priv && 'draft' === get_post_status( $priv ) ) {
		wp_delete_post( $priv, true );
		update_option( 'wp_page_for_privacy_policy', 0 );
	}
	ap_log( 'settings done' );
}

/* ------------------------------------------------------------------ media */

/**
 * Attachment ID for an original image URL (imports the WebP copy on first use).
 *
 * @param string $url Original URL on advancedplumbingsf.com.
 * @param string $alt Alt text (kept if the attachment has none yet).
 */
function ap_media_id( $url, $alt = '' ) {
	static $ap_media_cache = array();
	$ap_mdir = AP_SEED_MEDIA;
	if ( ! $url ) {
		return 0;
	}
	if ( isset( $ap_media_cache[ $url ] ) ) {
		$id = $ap_media_cache[ $url ];
	} else {
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'any',
				'meta_key'       => '_ap_source_url', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $url, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		$id = $found ? (int) $found[0] : 0;
		if ( ! $id ) {
			$rel  = explode( '/wp-content/uploads/', $url )[1] ?? basename( $url );
			$base = str_replace( '/', '__', $rel );
			$ext  = strtolower( pathinfo( $base, PATHINFO_EXTENSION ) );
			$file = 'svg' === $ext ? $ap_mdir . '/' . $base : $ap_mdir . '/' . preg_replace( '/\.[a-z0-9]+$/i', '.webp', $base );
			if ( ! file_exists( $file ) ) {
				ap_log( '  missing media file for ' . $url );
				$ap_media_cache[ $url ] = 0;
				return 0;
			}
			$tmp = wp_tempnam( basename( $file ) );
			copy( $file, $tmp );
			$name = preg_replace( '/^\d{4}__\d{2}__/', '', basename( $file ) );
			$id   = media_handle_sideload(
				array(
					'name'     => $name,
					'tmp_name' => $tmp,
				),
				0,
				null,
				array( 'post_title' => ucfirst( trim( preg_replace( '/[-_]+/', ' ', pathinfo( $name, PATHINFO_FILENAME ) ) ) ) )
			);
			if ( is_wp_error( $id ) ) {
				ap_log( '  media error ' . $url . ': ' . $id->get_error_message() );
				$ap_media_cache[ $url ] = 0;
				return 0;
			}
			update_post_meta( $id, '_ap_source_url', $url );
		}
		$ap_media_cache[ $url ] = $id;
	}
	if ( $id && $alt && ! get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
		update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
	}
	return $id;
}

function ap_seed_media() {
	$ap_cdir = AP_SEED_CONTENT;
	$n = 0;
	foreach ( ap_json( $ap_cdir . '/images.json' ) as $url ) {
		if ( ap_media_id( $url ) ) {
			++$n;
		}
	}
	ap_log( "media ready: $n" );
}

/**
 * Replace {{img:URL}} with attachment IDs and {{url:URL}} / bare upload URLs with new URLs, everywhere in a value.
 *
 * @param mixed $v Value.
 */
function ap_resolve( $v ) {
	if ( is_array( $v ) ) {
		// Carry an image widget's alt text to the attachment.
		$alt = isset( $v['alt'] ) && is_string( $v['alt'] ) ? $v['alt'] : '';
		foreach ( $v as $k => $x ) {
			if ( 'image' === $k && is_string( $x ) && preg_match( '/^\{\{img:(.+)\}\}$/', $x, $m ) ) {
				$v[ $k ] = ap_media_id( $m[1], $alt );
			} else {
				$v[ $k ] = ap_resolve( $x );
			}
		}
		return $v;
	}
	if ( ! is_string( $v ) ) {
		return $v;
	}
	if ( preg_match( '/^\{\{img:(.+)\}\}$/', $v, $m ) ) {
		return ap_media_id( $m[1] );
	}
	if ( str_contains( $v, '{{url:' ) ) {
		$v = preg_replace_callback(
			'/\{\{url:([^}]+)\}\}/',
			function ( $m ) {
				$id = ap_media_id( $m[1] );
				return $id ? wp_get_attachment_image_url( $id, 'large' ) : $m[1];
			},
			$v
		);
	}
	if ( str_contains( $v, 'advancedplumbingsf.com/wp-content/uploads/' ) ) {
		$v = preg_replace_callback(
			'#https?://advancedplumbingsf\.com/wp-content/uploads/[^"\'\s)]+\.(?:jpe?g|png|gif|webp)#i',
			function ( $m ) {
				$orig = preg_replace( '/-\d+x\d+(\.[a-z]+)$/i', '$1', $m[0] );
				$id   = ap_media_id( $orig );
				return $id ? wp_get_attachment_image_url( $id, 'large' ) : $m[0];
			},
			$v
		);
	}
	return $v;
}

/* ------------------------------------------------------------------ reviews */

function ap_seed_reviews() {
	$ap_cdir = AP_SEED_CONTENT;
	$data = ap_json( $ap_cdir . '/reviews.json' );
	foreach ( $data['reviews'] as $i => $r ) {
		$existing = get_page_by_title( $r['name'], OBJECT, 'ap_review' ); // phpcs:ignore WordPress.WP.DeprecatedFunctions
		$id       = wp_insert_post(
			array(
				'ID'           => $existing ? $existing->ID : 0,
				'post_type'    => 'ap_review',
				'post_status'  => 'publish',
				'post_title'   => $r['name'],
				'post_content' => $r['text'],
				'menu_order'   => $i,
			)
		);
		update_post_meta( $id, '_ap_rating', (int) $r['rating'] );
		update_post_meta( $id, '_ap_source', 'Google' );
	}
	update_option( 'ap_reviews_summary', $data['summary'] );
	ap_log( 'reviews: ' . count( $data['reviews'] ) );
}

/* ------------------------------------------------------------------ pages */

/**
 * New Page Builder widget instance (panels_info filled by ap_layout()).
 *
 * @param string $class Widget class.
 * @param array  $inst  Instance.
 * @param array  $style Widget style.
 */
function ap_widget( $class, $inst, $style = array() ) {
	$inst['panels_info'] = array(
		'class' => $class,
		'style' => $style,
	);
	return $inst;
}

/**
 * Prepend rows to a panels_data array, re-indexing grids and widgets.
 *
 * @param array $data  panels_data.
 * @param array $rows  Rows: [ 'style' => [], 'cells' => [ [ 'weight' => 1, 'widgets' => [...] ] ] ].
 */
function ap_prepend_rows( $data, $rows ) {
	$shift = count( $rows );
	foreach ( $data['grid_cells'] as &$c ) {
		$c['grid'] += $shift;
	}
	unset( $c );
	foreach ( $data['widgets'] as &$w ) {
		$w['panels_info']['grid'] += $shift;
	}
	unset( $w );
	$new = array(
		'widgets'    => array(),
		'grids'      => array(),
		'grid_cells' => array(),
	);
	foreach ( $rows as $gi => $row ) {
		$new['grids'][] = array(
			'cells' => count( $row['cells'] ),
			'style' => $row['style'] ?? array(),
		);
		foreach ( $row['cells'] as $ci => $cell ) {
			$new['grid_cells'][] = array(
				'grid'   => $gi,
				'index'  => $ci,
				'weight' => $cell['weight'],
				'style'  => array(),
			);
			foreach ( $cell['widgets'] as $w ) {
				$w['panels_info']['grid'] = $gi;
				$w['panels_info']['cell'] = $ci;
				$new['widgets'][]         = $w;
			}
		}
	}
	$data['grids']      = array_merge( $new['grids'], $data['grids'] );
	$data['grid_cells'] = array_merge( $new['grid_cells'], $data['grid_cells'] );
	$data['widgets']    = array_merge( $new['widgets'], $data['widgets'] );
	foreach ( $data['widgets'] as $i => &$w ) {
		$w['panels_info']['id']        = $i;
		$w['panels_info']['widget_id'] = $w['panels_info']['widget_id'] ?? wp_generate_uuid4();
	}
	unset( $w );
	return $data;
}

/**
 * Create or update a page by its path.
 *
 * @param array $p Page data from the converter.
 */
function ap_upsert_page( $p, $parent_id ) {
	$path     = $p['parent'] ? str_replace( '__', '/', $p['parent'] ) . '/' . $p['slug'] : $p['slug'];
	$existing = get_page_by_path( $path, OBJECT, 'page' );
	$title    = $p['title'];
	if ( 'home' === $p['key'] ) {
		$title = 'Home';
	}
	$id = wp_insert_post(
		array(
			'ID'             => $existing ? $existing->ID : 0,
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => $title,
			'post_name'      => $p['slug'],
			'post_parent'    => $parent_id,
			'post_content'   => isset( $p['content'] ) ? ap_resolve( $p['content'] ) : '',
			'comment_status' => 'closed',
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		ap_log( '  page error ' . $p['key'] . ': ' . $id->get_error_message() );
		return 0;
	}
	if ( ! empty( $p['panels_data'] ) ) {
		$data = ap_resolve( $p['panels_data'] );
		if ( ! empty( $p['hero'] ) ) {
			$h    = $p['hero'];
			$data = ap_prepend_rows(
				$data,
				array(
					array(
						'style' => array(
							'row_stretch'   => 'full-stretched',
							'bottom_margin' => '0px',
						),
						'cells' => array(
							array(
								'weight'  => 1,
								'widgets' => array(
									ap_widget(
										'AP_Hero_Slider_Widget',
											array_merge(
												array_diff_key( $h, array( 'slides' => 1 ) ),
												array(
													'slides'   => array_map(
														fn( $s ) => array(
															'image' => ap_resolve( $s['image'] ),
															'alt'   => $s['alt'],
														),
														$h['slides']
													),
													'interval' => 7,
												)
											)
									),
								),
							),
						),
					),
				)
			);
		}
		update_post_meta( $id, 'panels_data', wp_slash( $data ) );
	} else {
		delete_post_meta( $id, 'panels_data' );
	}
	update_post_meta( $id, '_ap_seo_title', $p['seo']['title'] );
	update_post_meta( $id, '_ap_seo_description', $p['seo']['description'] );
	if ( ! empty( $p['seo']['og_image'] ) ) {
		$img = ap_media_id( $p['seo']['og_image'] );
		if ( $img ) {
			set_post_thumbnail( $id, $img );
		}
	}
	return $id;
}

function ap_seed_pages() {
	$ap_cdir = AP_SEED_CONTENT;
	$pages = array();
	foreach ( glob( $ap_cdir . '/pages/*.json' ) as $f ) {
		$p                  = ap_json( $f );
		$pages[ $p['key'] ] = $p;
	}
	// Parents before children.
	uksort( $pages, fn( $a, $b ) => substr_count( $a, '__' ) <=> substr_count( $b, '__' ) ?: strcmp( $a, $b ) );
	$ids = array();
	foreach ( $pages as $key => $p ) {
		$parent      = $p['parent'] ? ( $ids[ $p['parent'] ] ?? 0 ) : 0;
		$ids[ $key ] = ap_upsert_page( $p, $parent );
	}

	// Reviews page (the live footer links to /reviews/): Google reviews and the home page testimonials.
	$home_data = get_post_meta( $ids['home'], 'panels_data', true );
	$testi     = array_values( array_filter( $home_data['widgets'], fn( $w ) => 'AP_Testimonials_Widget' === $w['panels_info']['class'] ) );
	$reviews   = array(
		'widgets'    => array(),
		'grids'      => array(),
		'grid_cells' => array(),
	);
	$rows      = array(
		array(
			'style' => array( 'bottom_margin' => '60px' ),
			'cells' => array(
				array(
					'weight'  => 1,
					'widgets' => array(
						ap_widget(
							'AP_Google_Reviews_Widget',
							array(
								'title'      => 'What our customers say on Google',
								'count'      => 20,
								'summary'    => get_option( 'ap_reviews_summary', '480 Google reviews' ),
								'review_url' => 'https://search.google.com/local/writereview?placeid=ChIJU1-Ztct_j4ARWwn9E-DJyQs',
							)
						),
					),
				),
			),
		),
	);
	if ( $testi ) {
		$t = $testi[0];
		unset( $t['panels_info'] );
		$t['title'] = 'Yelp testimonials';
		$rows[]     = array(
			'style' => array(),
			'cells' => array(
				array(
					'weight'  => 1,
					'widgets' => array( ap_widget( 'AP_Testimonials_Widget', $t ) ),
				),
			),
		);
	}
	$reviews     = ap_prepend_rows( $reviews, $rows );
	$existing    = get_page_by_path( 'reviews' );
	$rid         = wp_insert_post(
		array(
			'ID'          => $existing ? $existing->ID : 0,
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Reviews',
			'post_name'   => 'reviews',
		)
	);
	update_post_meta( $rid, 'panels_data', wp_slash( $reviews ) );
	update_post_meta( $rid, '_ap_seo_title', 'Reviews | Advanced Plumbing & Drain San Francisco' );
	update_post_meta( $rid, '_ap_seo_description', 'Read Google and Yelp reviews of Advanced Plumbing & Drain, the 24/7 plumbers serving San Francisco and the Bay Area.' );
	$ids['reviews'] = $rid;

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $ids['home'] );
	update_option( 'page_for_posts', 0 );
	update_option( 'ap_page_ids', $ids );
	ap_log( 'pages: ' . count( $ids ) );
}

/* ------------------------------------------------------------------ posts */

function ap_seed_posts() {
	$ap_cdir = AP_SEED_CONTENT;
	$n = 0;
	foreach ( glob( $ap_cdir . '/posts/*.json' ) as $f ) {
		$p        = ap_json( $f );
		$existing = get_page_by_path( $p['slug'], OBJECT, 'post' );
		$cats     = array();
		foreach ( $p['categories'] as $c ) {
			$t      = term_exists( $c, 'category' );
			$t      = $t ? $t : wp_insert_term( $c, 'category' );
			$cats[] = (int) ( is_array( $t ) ? $t['term_id'] : $t );
		}
		$date = $p['date'] ? gmdate( 'Y-m-d H:i:s', strtotime( $p['date'] ) ) : current_time( 'mysql', true );
		$id   = wp_insert_post(
			array(
				'ID'                => $existing ? $existing->ID : 0,
				'post_type'         => 'post',
				'post_status'       => 'publish',
				'post_title'        => $p['title'],
				'post_name'         => $p['slug'],
				'post_content'      => ap_resolve( $p['content'] ),
				'post_date_gmt'     => $date,
				'post_date'         => get_date_from_gmt( $date ),
				'post_category'     => $cats,
				'tags_input'        => $p['tags'],
				'comment_status'    => 'closed',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			ap_log( '  post error ' . $p['slug'] . ': ' . $id->get_error_message() );
			continue;
		}
		update_post_meta( $id, '_ap_author_name', $p['author'] );
		update_post_meta( $id, '_ap_seo_title', $p['seo']['title'] );
		update_post_meta( $id, '_ap_seo_description', $p['seo']['description'] );
		$img = ap_media_id( $p['featured'] ? $p['featured'] : $p['seo']['og_image'], $p['featured_alt'] );
		if ( $img ) {
			set_post_thumbnail( $id, $img );
		}
		++$n;
	}
	// "Uncategorized" stays only if it is used.
	$unc = get_term_by( 'slug', 'uncategorized', 'category' );
	if ( $unc && ! $unc->count ) {
		wp_update_term( $unc->term_id, 'category', array( 'name' => 'General', 'slug' => 'general' ) );
	}
	ap_log( "posts: $n" );
}

/* ------------------------------------------------------------------ menus */

/**
 * Add menu items recursively.
 *
 * @param int   $menu   Menu ID.
 * @param array $items  Items.
 * @param int   $parent Parent item ID.
 */
function ap_menu_items( $menu, $items, $parent = 0 ) {
	foreach ( $items as $pos => $it ) {
		$url  = $it['url'];
		$args = array(
			'menu-item-title'     => $it['title'],
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => $parent,
			'menu-item-position'  => $pos + 1,
		);
		$page = ( str_starts_with( $url, '/' ) && '/' !== $url ) ? get_page_by_path( trim( $url, '/' ) ) : null;
		if ( '/' === $url ) {
			$page = get_post( (int) get_option( 'page_on_front' ) );
		}
		if ( $page ) {
			$args['menu-item-object']    = 'page';
			$args['menu-item-object-id'] = $page->ID;
			$args['menu-item-type']      = 'post_type';
		} else {
			$args['menu-item-type'] = 'custom';
			$args['menu-item-url']  = '#' === $url ? '#' : $url;
		}
		$id = wp_update_nav_menu_item( $menu, 0, $args );
		if ( ! empty( $it['children'] ) ) {
			ap_menu_items( $menu, $it['children'], $id );
		}
	}
}

function ap_seed_menus() {
	$ap_cdir = AP_SEED_CONTENT;
	$menus = ap_json( $ap_cdir . '/menus.json' );
	$names = array(
		'main'    => 'Main menu',
		'footer'  => 'Footer services',
		'company' => 'Footer company',
	);
	$locs  = array();
	foreach ( $names as $key => $name ) {
		$old = wp_get_nav_menu_object( $name );
		if ( $old ) {
			wp_delete_nav_menu( $old->term_id );
		}
		$id = wp_create_nav_menu( $name );
		ap_menu_items( $id, $menus[ $key ] );
		$locs[ $key ] = $id;
	}
	set_theme_mod( 'nav_menu_locations', $locs );
	ap_log( 'menus done' );
}

/* ------------------------------------------------------------------ widgets */

function ap_seed_widgets() {
	$ids     = array();
	$sidebar = array( 'wp_inactive_widgets' => array() );
	$store   = array();
	$add     = function ( $sidebar_id, $base, $inst ) use ( &$sidebar, &$store ) {
		$store[ $base ]           = $store[ $base ] ?? array( '_multiwidget' => 1 );
		$n                        = count( $store[ $base ] );
		$store[ $base ][ $n ]     = $inst;
		$sidebar[ $sidebar_id ][] = $base . '-' . $n;
	};

	$phone = get_theme_mod( 'ap_phone', '+14157444944' );
	$add( 'header', 'ap-icon-box', array( 'icon' => 'phone', 'title' => 'Call us 24/7', 'subtitle' => '(415) 744-4944', 'url' => 'tel:' . $phone ) );
	$add( 'header', 'ap-booking-button', array( 'text' => 'Book online', 'align' => 'left' ) );

	$logo = (int) get_theme_mod( 'custom_logo' );
	$src  = $logo ? wp_get_attachment_image_url( $logo, 'full' ) : '';
	$add(
		'footer-1',
		'text',
		array(
			'title'  => '',
			'filter' => true,
			'visual' => true,
			'text'   => ( $src ? '<p><img src="' . esc_url( $src ) . '" alt="Advanced Plumbing &amp; Drain" width="225" height="82" loading="lazy"></p>' : '' )
				. '<p>Advanced Plumbing &amp; Drain provides reliable plumbing solutions in San Francisco, CA, with licensed professionals committed to quality workmanship and dependable service.</p>'
				. '<p><strong>Advanced Plumbing &amp; Drain, Inc.</strong><br><a href="https://maps.app.goo.gl/YjjGMFGsbQwB9gKc8" target="_blank" rel="noopener">3450 Sacramento St #204, San Francisco, CA 94118, United States</a><br><a href="tel:+14157444944">(415) 744-4944</a><br>License #1009195<br><a href="/sitemap/">Sitemap</a></p>',
		)
	);
	$locs = get_theme_mod( 'nav_menu_locations', array() );
	$add( 'footer-2', 'nav_menu', array( 'title' => 'Services', 'nav_menu' => (int) ( $locs['footer'] ?? 0 ) ) );
	$add( 'footer-3', 'nav_menu', array( 'title' => 'Company', 'nav_menu' => (int) ( $locs['company'] ?? 0 ) ) );
	$add(
		'footer-4',
		'text',
		array(
			'title'  => 'Hours',
			'filter' => true,
			'visual' => true,
			'text'   => '<p><strong>Open 24 hours</strong><br>Monday to Sunday, including holidays.</p><p>Free estimates on every job.</p>',
		)
	);
	$add( 'footer-4', 'ap-social-icons', array( 'title' => '' ) );
	$add(
		'before-footer',
		'ap-visit',
		array(
			'eyebrow'    => 'Visit or call us',
			'title'      => 'Advanced Plumbing & Drain',
			'text'       => 'Advanced Plumbing & Drain is a trusted plumbing company in San Francisco, serving residential and commercial clients in San Francisco, San Mateo County, and surrounding areas in the Bay Area with comprehensive plumbing services and repairs, drain cleaning, and water heater expertise. With over 20 years of experience as professional plumbers, we are dedicated to delivering reliable and timely solutions.',
			'map_embed'  => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3153.0848043952674!2d-122.4495079!3d37.7880523!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x808f7fcbb5995f53%3A0xbc9c9e013fd095b!2sAdvanced%20Plumbing%20%26%20Drain!5e0!3m2!1sen!2sus!4v1720704953701!5m2!1sen!2sus',
			'details'    => true,
			'directions' => true,
		)
	);

	foreach ( $store as $base => $instances ) {
		update_option( 'widget_' . $base, $instances );
	}
	$sidebar['array_version'] = 3;
	update_option( 'sidebars_widgets', $sidebar );
	ap_log( 'widgets done' );
}

/* ------------------------------------------------------------------ customizer */

function ap_seed_customizer() {
	$ap_mdir = AP_SEED_MEDIA;
	$logo = ap_media_id( 'https://advancedplumbingsf.com/wp-content/uploads/2018/08/Advanced-Plumbing-Drain-logo.png', 'Advanced Plumbing & Drain' );
	if ( $logo ) {
		set_theme_mod( 'custom_logo', $logo );
	}
	foreach ( array(
		'ap_video'        => 'advanced-plumbing-brand-video.mp4',
		'ap_video_poster' => 'advanced-plumbing-brand-video-poster.webp',
	) as $mod => $file ) {
		$url = 'local:' . $file;
		$id  = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'any',
				'meta_key'    => '_ap_source_url', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $url, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'      => 'ids',
			)
		);
		$id = $id ? (int) $id[0] : 0;
		if ( ! $id && file_exists( $ap_mdir . '/' . $file ) ) {
			$tmp = wp_tempnam( $file );
			copy( $ap_mdir . '/' . $file, $tmp );
			$id = media_handle_sideload(
				array(
					'name'     => $file,
					'tmp_name' => $tmp,
				),
				0
			);
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_ap_source_url', $url );
			}
		}
		if ( $id && ! is_wp_error( $id ) ) {
			set_theme_mod( $mod, $id );
		}
	}
	// Page title band photo: the team van slide.
	$bg = ap_media_id( 'https://advancedplumbingsf.com/wp-content/uploads/2018/08/advanced-plumbing-drain-sewer-slide.jpg', 'Advanced Plumbing & Drain service van' );
	if ( $bg ) {
		set_theme_mod( 'ap_header_bg', $bg );
	}
	set_theme_mod( 'ap_noindex', true );
	ap_log( 'customizer done' );
}

/* ------------------------------------------------------------------ run */

foreach ( $ap_steps as $step ) {
	if ( $ap_only && ! in_array( $step, $ap_only, true ) ) {
		continue;
	}
	call_user_func( 'ap_seed_' . $step );
}
// Customizer runs before widgets need the logo on a first run.
if ( ! $ap_only ) {
	ap_seed_widgets();
}
flush_rewrite_rules( false );
if ( class_exists( 'SiteOrigin_Widgets_Bundle' ) && method_exists( 'SiteOrigin_Widgets_Bundle', 'single' ) ) {
	SiteOrigin_Widgets_Bundle::single()->clear_file_cache( true );
}
ap_log( 'seed finished' );
