<?php
/**
 * Plugin Name:       AI uses Human Labour and Planetary Resources (AI-HL-PR) label
 * Plugin URI:        https://github.com/AI-HL-PR/label
 * Description:       Adds the AI-HL-PR attribution label, a disclosure statement and machine-readable metadata to posts and pages made with AI.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Jamie Cross, University of Glasgow
 * Author URI:        https://orcid.org/0000-0002-0721-0786
 * License:           GPL-2.0-or-later (code); CC BY 4.0 (label artwork)
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-hl-pr
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AIHLPR_VERSION', '1.2.0' );
define( 'AIHLPR_PHRASE', 'AI uses Human Labour and Planetary Resources' );
define( 'AIHLPR_PHRASE_US', 'AI uses Human Labor and Planetary Resources' );
define( 'AIHLPR_SPEC', 'https://github.com/AI-HL-PR/label' );
define( 'AIHLPR_VOCAB', 'https://github.com/AI-HL-PR/label/blob/main/METADATA.md#' );

/* -------------------------------------------------------------------------
 * Vocabulary
 * ---------------------------------------------------------------------- */

function aihlpr_variants() {
	// 'file' is the UK file; the US file adds -us before .svg unless 'shared'.
	return array(
		'banner'          => array( 'file' => 'label-banner.svg', 'height' => 40, 'name' => __( 'Banner (B)', 'ai-hl-pr' ) ),
		'banner-reversed' => array( 'file' => 'label-banner-reversed.svg', 'height' => 48, 'name' => __( 'Reversed banner (C)', 'ai-hl-pr' ) ),
		'text'            => array( 'file' => 'label-text.svg', 'height' => 40, 'name' => __( 'Icon and text (A)', 'ai-hl-pr' ) ),
		'strip'           => array( 'file' => 'label-strip.svg', 'height' => 40, 'name' => __( 'Web strip (D)', 'ai-hl-pr' ) ),
		'badge'           => array( 'file' => 'badge.svg', 'height' => 20, 'name' => __( 'Badge', 'ai-hl-pr' ) ),
		'badge-light'     => array( 'file' => 'badge-light.svg', 'height' => 20, 'name' => __( 'Badge (light)', 'ai-hl-pr' ) ),
		'icon'            => array( 'file' => 'icon-black.svg', 'height' => 40, 'name' => __( 'Icon only', 'ai-hl-pr' ), 'shared' => true ),
	);
}

function aihlpr_file( $variant, $spelling ) {
	$v = aihlpr_variants()[ $variant ];
	if ( 'us' === $spelling && empty( $v['shared'] ) ) {
		return substr( $v['file'], 0, -4 ) . '-us.svg';
	}
	return $v['file'];
}

function aihlpr_phrase( $spelling ) {
	return 'us' === $spelling ? AIHLPR_PHRASE_US : AIHLPR_PHRASE;
}

function aihlpr_involvements() {
	return array(
		'assisted'  => __( 'AI-assisted', 'ai-hl-pr' ),
		'modified'  => __( 'Partly AI-modified', 'ai-hl-pr' ),
		'generated' => __( 'Fully AI-generated', 'ai-hl-pr' ),
	);
}

/* EU mode: the European Commission's icon for each kind of involvement. The
 * files are the Commission's, copied into assets/eu/ by tools/build_assets.py
 * when they are present in the repository. */
function aihlpr_eu_kind( $involvement ) {
	$map = array( 'assisted' => 'basic', 'modified' => 'modified', 'generated' => 'generated' );
	return isset( $map[ $involvement ] ) ? $map[ $involvement ] : 'basic';
}

function aihlpr_eu_alt( $kind ) {
	$alt = array( 'basic' => 'Made with AI', 'modified' => 'Modified with AI', 'generated' => 'Generated with AI' );
	return $alt[ $kind ];
}

function aihlpr_eu_file( $kind, $colour ) {
	foreach ( array( 'svg', 'png' ) as $ext ) {
		$f = 'eu/eu-ai-' . $kind . '-' . $colour . '.' . $ext;
		if ( file_exists( plugin_dir_path( __FILE__ ) . 'assets/' . $f ) ) {
			return $f;
		}
	}
	return '';
}

function aihlpr_iptc( $involvement ) {
	$map = array(
		'assisted'  => 'http://cv.iptc.org/newscodes/digitalsourcetype/composite',
		'modified'  => 'http://cv.iptc.org/newscodes/digitalsourcetype/compositeWithTrainedAlgorithmicMedia',
		'generated' => 'http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia',
	);
	return isset( $map[ $involvement ] ) ? $map[ $involvement ] : '';
}

function aihlpr_defaults() {
	return array(
		'variant'   => 'banner',
		'position'  => 'bottom',
		'labour'    => 'data annotators, content moderators and the creators of training data',
		'resources' => 'energy, water, minerals and land',
		'kind'      => 'post',
		'spelling'  => 'uk',
		'eu'        => 'no',
	);
}

function aihlpr_option( $key ) {
	$opts     = get_option( 'aihlpr_settings', array() );
	$defaults = aihlpr_defaults();
	if ( isset( $opts[ $key ] ) && '' !== $opts[ $key ] ) {
		return $opts[ $key ];
	}
	return isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
}

/* -------------------------------------------------------------------------
 * Statement and metadata
 * ---------------------------------------------------------------------- */

/**
 * Build the disclosure statement. $a keys: involvement, tools, tasks, parts,
 * reviewer, review (verified|checked|none), kind, labour, resources.
 */
function aihlpr_statement( $a ) {
	$kind  = $a['kind'];
	$tools = '' !== $a['tools'] ? ' (' . $a['tools'] . ')' : '';
	switch ( $a['involvement'] ) {
		case 'generated':
			$out = sprintf( 'This %s was generated with AI%s.', $kind, $tools );
			break;
		case 'modified':
			$out = sprintf( 'This %s was partly modified with AI%s.', $kind, $tools );
			break;
		default:
			$out = sprintf( 'This %s was produced with the assistance of AI%s.', $kind, $tools );
	}
	if ( '' !== $a['tasks'] ) {
		$out .= ' AI was used for ' . $a['tasks'] . ( '' !== $a['parts'] ? ', in ' . $a['parts'] : '' ) . '.';
	} elseif ( '' !== $a['parts'] ) {
		$out .= ' AI was used in ' . $a['parts'] . '.';
	}
	$who = '' !== $a['reviewer'] ? $a['reviewer'] : 'the author';
	if ( 'verified' === $a['review'] ) {
		$out .= sprintf( ' The output was edited and verified by %s, who takes responsibility for the %s.', $who, $kind );
	} elseif ( 'checked' === $a['review'] ) {
		$out .= sprintf( ' The output was checked by %s.', $who );
	} else {
		$out .= ' The AI output was not reviewed after generation.';
	}
	$out .= sprintf(
		' AI uses human %s, including the often invisible work of %s, and planetary resources, including %s. We acknowledge these contributions and costs.',
		'us' === $a['spelling'] ? 'labor' : 'labour',
		$a['labour'],
		$a['resources']
	);
	return $out;
}

function aihlpr_alt( $a ) {
	$how = array(
		'assisted'  => 'produced with the assistance of AI',
		'modified'  => 'partly modified with AI',
		'generated' => 'generated with AI',
	);
	$h = isset( $how[ $a['involvement'] ] ) ? $how[ $a['involvement'] ] : $how['assisted'];
	return aihlpr_phrase( $a['spelling'] ) . ': this ' . $a['kind'] . ' was ' . $h;
}

function aihlpr_split_list( $s ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\s*;\s*/', (string) $s ) ) ) );
}

function aihlpr_jsonld( $a, $post = null ) {
	$o = array(
		'@context'                => array( 'https://schema.org', array( 'aihlpr' => AIHLPR_VOCAB ) ),
		'@type'                   => 'CreativeWork',
		'usageInfo'               => AIHLPR_SPEC,
		'aihlpr:label'            => aihlpr_phrase( $a['spelling'] ),
		'aihlpr:version'          => '1.0',
		'aihlpr:involvement'      => $a['involvement'],
	);
	if ( $post ) {
		$o['name'] = get_the_title( $post );
		$o['url']  = get_permalink( $post );
	}
	$iptc = aihlpr_iptc( $a['involvement'] );
	if ( $iptc ) {
		$o['aihlpr:digitalSourceType'] = $iptc;
	}
	if ( '' !== $a['tools'] ) {
		$o['aihlpr:tools'] = aihlpr_split_list( $a['tools'] );
	}
	if ( '' !== $a['tasks'] ) {
		$o['aihlpr:tasks'] = $a['tasks'];
	}
	if ( '' !== $a['parts'] ) {
		$o['aihlpr:parts'] = $a['parts'];
	}
	if ( 'yes' === $a['eu'] ) {
		$o['aihlpr:euIcon'] = aihlpr_eu_kind( $a['involvement'] );
	}
	$o['aihlpr:review']    = $a['review'];
	$o['aihlpr:statement'] = aihlpr_statement( $a );
	return wp_json_encode( $o, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
}

/* -------------------------------------------------------------------------
 * Rendering
 * ---------------------------------------------------------------------- */

function aihlpr_normalise( $atts, $post = null ) {
	$involvements = aihlpr_involvements();
	$variants     = aihlpr_variants();
	$a            = shortcode_atts(
		array(
			'involvement' => 'assisted',
			'variant'     => aihlpr_option( 'variant' ),
			'tools'       => '',
			'tasks'       => '',
			'parts'       => '',
			'reviewer'    => '',
			'review'      => 'verified',
			'kind'        => aihlpr_option( 'kind' ),
			'labour'      => aihlpr_option( 'labour' ),
			'resources'   => aihlpr_option( 'resources' ),
			'statement'   => 'yes',
			'spelling'    => aihlpr_option( 'spelling' ),
			'eu'          => aihlpr_option( 'eu' ),
			'eu_colour'   => 'black',
		),
		$atts,
		'aihlpr'
	);
	if ( ! isset( $involvements[ $a['involvement'] ] ) ) {
		$a['involvement'] = 'assisted';
	}
	if ( ! isset( $variants[ $a['variant'] ] ) ) {
		$a['variant'] = 'banner';
	}
	if ( 'us' !== $a['spelling'] ) {
		$a['spelling'] = 'uk';
	}
	$a['eu'] = in_array( $a['eu'], array( 'yes', '1', 'true' ), true ) ? 'yes' : 'no';
	if ( ! in_array( $a['eu_colour'], array( 'black', 'white', 'black-50', 'white-50' ), true ) ) {
		$a['eu_colour'] = 'black';
	}
	if ( ! in_array( $a['review'], array( 'verified', 'checked', 'none' ), true ) ) {
		$a['review'] = 'verified';
	}
	if ( '' === $a['reviewer'] && $post ) {
		$a['reviewer'] = get_the_author_meta( 'display_name', $post->post_author );
	}
	foreach ( $a as $k => $v ) {
		$a[ $k ] = trim( wp_strip_all_tags( (string) $v ) );
	}
	return $a;
}

function aihlpr_render( $a ) {
	$variants = aihlpr_variants();
	$v        = $variants[ $a['variant'] ];
	$src      = plugins_url( 'assets/' . aihlpr_file( $a['variant'], $a['spelling'] ), __FILE__ );
	$label    = '<a href="' . esc_url( AIHLPR_SPEC ) . '" rel="noopener">'
		. '<img src="' . esc_url( $src ) . '" height="' . (int) $v['height'] . '" alt="' . esc_attr( aihlpr_alt( $a ) ) . '" loading="lazy" decoding="async">'
		. '</a>';
	$html = '<figure class="ai-hl-pr ai-hl-pr--' . esc_attr( $a['variant'] ) . '">';
	$eu   = 'yes' === $a['eu'] ? aihlpr_eu_file( aihlpr_eu_kind( $a['involvement'] ), $a['eu_colour'] ) : '';
	if ( 'yes' === $a['eu'] && '' === $eu ) {
		$html .= '<!-- AI-HL-PR: EU mode is on, but the European Commission\'s icon files are not in assets/eu/. -->';
	}
	if ( '' !== $eu ) {
		$kind  = aihlpr_eu_kind( $a['involvement'] );
		$html .= '<div class="ai-hl-pr__row">'
			. '<img class="ai-hl-pr__eu" src="' . esc_url( plugins_url( 'assets/' . $eu, __FILE__ ) ) . '" height="' . (int) max( 32, $v['height'] ) . '" alt="' . esc_attr( aihlpr_eu_alt( $kind ) ) . '">'
			. $label . '</div>';
	} else {
		$html .= $label;
	}
	if ( 'no' !== $a['statement'] ) {
		$html .= '<figcaption class="ai-hl-pr__statement">' . esc_html( aihlpr_statement( $a ) ) . '</figcaption>';
	}
	$html .= '</figure>';
	return $html;
}

/* Shortcode: [aihlpr involvement="assisted" variant="banner" tools="..." tasks="..."] */
function aihlpr_shortcode( $atts ) {
	$post = get_post();
	$a    = aihlpr_normalise( $atts, $post );
	return aihlpr_render( $a );
}
add_shortcode( 'aihlpr', 'aihlpr_shortcode' );

/* -------------------------------------------------------------------------
 * Per-post settings
 * ---------------------------------------------------------------------- */

function aihlpr_post_atts( $post ) {
	if ( ! $post || ! get_post_meta( $post->ID, '_aihlpr_enabled', true ) ) {
		return null;
	}
	$atts = array();
	foreach ( array( 'involvement', 'tools', 'tasks', 'parts', 'review', 'variant', 'eu' ) as $k ) {
		$val = get_post_meta( $post->ID, '_aihlpr_' . $k, true );
		if ( '' !== $val && null !== $val ) {
			$atts[ $k ] = $val;
		}
	}
	$atts['kind'] = 'page' === $post->post_type ? 'page' : aihlpr_option( 'kind' );
	return aihlpr_normalise( $atts, $post );
}

function aihlpr_the_content( $content ) {
	if ( ! in_the_loop() || ! is_main_query() || ! is_singular() ) {
		return $content;
	}
	$post = get_post();
	$a    = aihlpr_post_atts( $post );
	if ( ! $a || has_shortcode( $content, 'aihlpr' ) ) {
		return $content;
	}
	$label = aihlpr_render( $a );
	return 'top' === aihlpr_option( 'position' ) ? $label . $content : $content . $label;
}
add_filter( 'the_content', 'aihlpr_the_content', 20 );

function aihlpr_head() {
	if ( ! is_singular() ) {
		return;
	}
	$post = get_post();
	$a    = aihlpr_post_atts( $post );
	if ( ! $a && $post && has_shortcode( $post->post_content, 'aihlpr' ) ) {
		// Parse the first shortcode on the page for metadata.
		if ( preg_match( '/' . get_shortcode_regex( array( 'aihlpr' ) ) . '/', $post->post_content, $m ) ) {
			$a = aihlpr_normalise( shortcode_parse_atts( $m[3] ), $post );
		}
	}
	if ( ! $a ) {
		return;
	}
	echo "\n<meta name=\"ai-hl-pr\" content=\"" . esc_attr( aihlpr_phrase( $a['spelling'] ) ) . "\">\n";
	echo '<meta name="ai-hl-pr:involvement" content="' . esc_attr( $a['involvement'] ) . "\">\n";
	if ( 'yes' === $a['eu'] ) {
		echo '<meta name="ai-hl-pr:eu-icon" content="' . esc_attr( aihlpr_eu_kind( $a['involvement'] ) ) . "\">\n";
	}
	echo '<meta name="ai-hl-pr:spec" content="' . esc_url( AIHLPR_SPEC ) . "\">\n";
	echo '<script type="application/ld+json">' . aihlpr_jsonld( $a, $post ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON_HEX_TAG encoded.
}
add_action( 'wp_head', 'aihlpr_head' );

function aihlpr_styles() {
	wp_register_style( 'ai-hl-pr', false, array(), AIHLPR_VERSION );
	wp_enqueue_style( 'ai-hl-pr' );
	wp_add_inline_style(
		'ai-hl-pr',
		'.ai-hl-pr{margin:2em 0 1em;padding-top:1em;border-top:1px solid rgba(0,0,0,.15)}'
		. '.ai-hl-pr img{height:auto;max-width:100%;display:block}'
		. '.ai-hl-pr__row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.ai-hl-pr__row a{flex:1 1 auto;min-width:0}.ai-hl-pr__eu{flex:none;width:auto}'
		. '.ai-hl-pr--badge img,.ai-hl-pr--badge-light img{height:20px;width:auto}'
		. '.ai-hl-pr__statement{font-size:.85em;line-height:1.5;margin-top:.75em;opacity:.85}'
	);
}
add_action( 'wp_enqueue_scripts', 'aihlpr_styles' );

/* Meta box ------------------------------------------------------------------ */

function aihlpr_add_meta_box() {
	foreach ( array( 'post', 'page' ) as $type ) {
		add_meta_box( 'aihlpr', __( 'AI use (AI-HL-PR label)', 'ai-hl-pr' ), 'aihlpr_meta_box', $type, 'side' );
	}
}
add_action( 'add_meta_boxes', 'aihlpr_add_meta_box' );

function aihlpr_meta_box( $post ) {
	wp_nonce_field( 'aihlpr_save', 'aihlpr_nonce' );
	$get = function ( $k, $d = '' ) use ( $post ) {
		$v = get_post_meta( $post->ID, '_aihlpr_' . $k, true );
		return '' === $v ? $d : $v;
	};
	$enabled = $get( 'enabled' );
	echo '<p><label><input type="checkbox" name="aihlpr_enabled" value="1" ' . checked( $enabled, '1', false ) . '> ' . esc_html__( 'Add the AI-HL-PR label', 'ai-hl-pr' ) . '</label></p>';

	echo '<p><label for="aihlpr_involvement">' . esc_html__( 'How AI was involved', 'ai-hl-pr' ) . '</label><br><select id="aihlpr_involvement" name="aihlpr_involvement" style="width:100%">';
	foreach ( aihlpr_involvements() as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $get( 'involvement', 'assisted' ), $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></p>';

	$fields = array(
		'tools' => __( 'Tools or models (separate with ;)', 'ai-hl-pr' ),
		'tasks' => __( 'Used for (e.g. drafting and editing)', 'ai-hl-pr' ),
		'parts' => __( 'Which parts (optional)', 'ai-hl-pr' ),
	);
	foreach ( $fields as $k => $label ) {
		echo '<p><label for="aihlpr_' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label><input type="text" id="aihlpr_' . esc_attr( $k ) . '" name="aihlpr_' . esc_attr( $k ) . '" value="' . esc_attr( $get( $k ) ) . '" style="width:100%"></p>';
	}

	echo '<p><label for="aihlpr_review">' . esc_html__( 'Human review', 'ai-hl-pr' ) . '</label><br><select id="aihlpr_review" name="aihlpr_review" style="width:100%">';
	$reviews = array(
		'verified' => __( 'Edited and verified by the author', 'ai-hl-pr' ),
		'checked'  => __( 'Checked by the author', 'ai-hl-pr' ),
		'none'     => __( 'Not reviewed', 'ai-hl-pr' ),
	);
	foreach ( $reviews as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $get( 'review', 'verified' ), $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></p>';

	echo '<p><label><input type="checkbox" name="aihlpr_eu" value="1" ' . checked( $get( 'eu' ), 'yes', false ) . '> ' . esc_html__( 'Show the EU icon (Article 50)', 'ai-hl-pr' ) . '</label></p>';

	echo '<p><label for="aihlpr_variant">' . esc_html__( 'Label style', 'ai-hl-pr' ) . '</label><br><select id="aihlpr_variant" name="aihlpr_variant" style="width:100%">';
	echo '<option value="">' . esc_html__( 'Site default', 'ai-hl-pr' ) . '</option>';
	foreach ( aihlpr_variants() as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $get( 'variant' ), $k, false ) . '>' . esc_html( $v['name'] ) . '</option>';
	}
	echo '</select></p>';
}

function aihlpr_save_post( $post_id ) {
	if ( ! isset( $_POST['aihlpr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aihlpr_nonce'] ) ), 'aihlpr_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, '_aihlpr_enabled', isset( $_POST['aihlpr_enabled'] ) ? '1' : '' );
	update_post_meta( $post_id, '_aihlpr_eu', isset( $_POST['aihlpr_eu'] ) ? 'yes' : '' );
	foreach ( array( 'involvement', 'tools', 'tasks', 'parts', 'review', 'variant' ) as $k ) {
		$val = isset( $_POST[ 'aihlpr_' . $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'aihlpr_' . $k ] ) ) : '';
		update_post_meta( $post_id, '_aihlpr_' . $k, $val );
	}
}
add_action( 'save_post', 'aihlpr_save_post' );

/* Settings page ------------------------------------------------------------- */

function aihlpr_settings_init() {
	register_setting(
		'aihlpr',
		'aihlpr_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'aihlpr_sanitize_settings',
			'default'           => aihlpr_defaults(),
		)
	);
}
add_action( 'admin_init', 'aihlpr_settings_init' );

function aihlpr_sanitize_settings( $in ) {
	$out      = array();
	$variants = aihlpr_variants();
	$out['variant']   = isset( $in['variant'], $variants[ $in['variant'] ] ) ? $in['variant'] : 'banner';
	$out['position']  = isset( $in['position'] ) && 'top' === $in['position'] ? 'top' : 'bottom';
	$out['spelling']  = isset( $in['spelling'] ) && 'us' === $in['spelling'] ? 'us' : 'uk';
	$out['eu']        = ! empty( $in['eu'] ) ? 'yes' : 'no';
	foreach ( array( 'labour', 'resources', 'kind' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
	}
	return $out;
}

function aihlpr_settings_menu() {
	add_options_page( 'AI-HL-PR label', 'AI-HL-PR label', 'manage_options', 'aihlpr', 'aihlpr_settings_page' );
}
add_action( 'admin_menu', 'aihlpr_settings_menu' );

function aihlpr_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$d = aihlpr_defaults();
	echo '<div class="wrap"><h1>' . esc_html( AIHLPR_PHRASE ) . '</h1>';
	echo '<p>' . esc_html__( 'Defaults for the AI-HL-PR label. Turn the label on for each post or page in its "AI use" panel, or place the [aihlpr] shortcode anywhere.', 'ai-hl-pr' ) . '</p>';
	echo '<form method="post" action="options.php">';
	settings_fields( 'aihlpr' );
	echo '<table class="form-table" role="presentation">';

	echo '<tr><th scope="row"><label for="aihlpr_variant_d">' . esc_html__( 'Default style', 'ai-hl-pr' ) . '</label></th><td><select id="aihlpr_variant_d" name="aihlpr_settings[variant]">';
	foreach ( aihlpr_variants() as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( aihlpr_option( 'variant' ), $k, false ) . '>' . esc_html( $v['name'] ) . '</option>';
	}
	echo '</select></td></tr>';

	echo '<tr><th scope="row">' . esc_html__( 'Spelling', 'ai-hl-pr' ) . '</th><td>';
	foreach ( array( 'uk' => 'UK: Human Labour', 'us' => 'US: Human Labor' ) as $k => $label ) {
		echo '<label style="margin-right:1em"><input type="radio" name="aihlpr_settings[spelling]" value="' . esc_attr( $k ) . '" ' . checked( aihlpr_option( 'spelling' ), $k, false ) . '> ' . esc_html( $label ) . '</label>';
	}
	echo '</td></tr>';

	echo '<tr><th scope="row">' . esc_html__( 'EU icon', 'ai-hl-pr' ) . '</th><td><label><input type="checkbox" name="aihlpr_settings[eu]" value="1" ' . checked( aihlpr_option( 'eu' ), 'yes', false ) . '> ' . esc_html__( 'Show the European Commission\'s icon first by default (EU mode, Article 50)', 'ai-hl-pr' ) . '</label>';
	if ( ! aihlpr_eu_file( 'basic', 'black' ) ) {
		echo '<p class="description">' . esc_html__( 'The Commission\'s icon files are not in this copy of the plugin (assets/eu/). Until they are added, the label is shown without them.', 'ai-hl-pr' ) . '</p>';
	}
	echo '</td></tr>';

	echo '<tr><th scope="row">' . esc_html__( 'Position', 'ai-hl-pr' ) . '</th><td>';
	foreach ( array( 'top' => __( 'Before the content', 'ai-hl-pr' ), 'bottom' => __( 'After the content', 'ai-hl-pr' ) ) as $k => $label ) {
		echo '<label style="margin-right:1em"><input type="radio" name="aihlpr_settings[position]" value="' . esc_attr( $k ) . '" ' . checked( aihlpr_option( 'position' ), $k, false ) . '> ' . esc_html( $label ) . '</label>';
	}
	echo '</td></tr>';

	$texts = array(
		'kind'      => array( __( 'Call each post a', 'ai-hl-pr' ), $d['kind'] ),
		'labour'    => array( __( 'Human labour acknowledged', 'ai-hl-pr' ), $d['labour'] ),
		'resources' => array( __( 'Planetary resources acknowledged', 'ai-hl-pr' ), $d['resources'] ),
	);
	foreach ( $texts as $k => $t ) {
		echo '<tr><th scope="row"><label for="aihlpr_' . esc_attr( $k ) . '_d">' . esc_html( $t[0] ) . '</label></th><td><input class="large-text" type="text" id="aihlpr_' . esc_attr( $k ) . '_d" name="aihlpr_settings[' . esc_attr( $k ) . ']" value="' . esc_attr( aihlpr_option( $k ) ) . '" placeholder="' . esc_attr( $t[1] ) . '"></td></tr>';
	}
	echo '</table>';
	submit_button();
	echo '</form>';
	echo '<p>' . esc_html__( 'This label does not show compliance with Article 50 of the EU AI Act. If you have obligations under it, use the European Commission\'s icons as well.', 'ai-hl-pr' ) . '</p>';
	echo '<p><a href="' . esc_url( AIHLPR_SPEC ) . '">' . esc_html( AIHLPR_SPEC ) . '</a></p></div>';
}
