<?php
/**
 * Plugin Name:       Voxtrics Feedback
 * Description:       Shows your Voxtrics Feedback surveys: a popup or chat survey on every page, and any survey wherever you add the Voxtrics survey block or the [voxtrics_survey] shortcode.
 * Version:           0.1.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Voxtrics
 * Author URI:        https://feedback.voxtrics.io
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       voxtrics-feedback
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VOXTRICS_FEEDBACK_VERSION = '0.1.0';
const VOXTRICS_FEEDBACK_OPTION  = 'voxtrics_feedback_survey_id';

// No locale is passed, same as the embed snippet: the backend has no fallback for a language the
// survey lacks, so sending the site's language would blank out every survey that doesn't have it.
function voxtrics_feedback_render( $survey_id, $container_id = null ) {
	// In the footer, so a shortcode's container is already in the page when its init runs.
	wp_enqueue_script( 'voxtrics-feedback', 'https://feedback.voxtrics.io/assets/prod/index.iife.js', array(), VOXTRICS_FEEDBACK_VERSION, true );

	if ( null === $container_id ) {
		wp_add_inline_script(
			'voxtrics-feedback',
			sprintf( 'window.SiteUtilsFeedback.initiateFeedbackModule({formId: %s});', wp_json_encode( $survey_id ) )
		);
		return;
	}
	// The widget mounts on <body> when the container is null. A theme that renders the shortcode
	// only to throw the HTML away (for a meta description, say) would get a second survey there.
	wp_add_inline_script(
		'voxtrics-feedback',
		sprintf(
			'(function (container) { if (container) window.SiteUtilsFeedback.initiateFeedbackModule({formId: %s, container: container}); })(document.getElementById(%s));',
			wp_json_encode( $survey_id ),
			wp_json_encode( $container_id )
		)
	);
}

add_action( 'wp_enqueue_scripts', 'voxtrics_feedback_render_site_survey' );
function voxtrics_feedback_render_site_survey() {
	$survey_id = get_option( VOXTRICS_FEEDBACK_OPTION, '' );
	if ( wp_is_uuid( $survey_id ) ) {
		voxtrics_feedback_render( $survey_id );
	}
}

// One counter for shortcodes and blocks, so ids stay unique on a page that has both.
function voxtrics_feedback_mount( $survey_id ) {
	static $count = 0;

	$container_id = 'voxtrics-survey-' . ( ++$count );
	voxtrics_feedback_render( $survey_id, $container_id );
	return $container_id;
}

add_shortcode( 'voxtrics_survey', 'voxtrics_feedback_shortcode' );
function voxtrics_feedback_shortcode( $atts ) {
	$survey_id = trim( shortcode_atts( array( 'id' => '' ), $atts, 'voxtrics_survey' )['id'] );
	if ( ! wp_is_uuid( $survey_id ) ) {
		return '';
	}
	return '<div id="' . esc_attr( voxtrics_feedback_mount( $survey_id ) ) . '"></div>';
}

add_action( 'init', 'voxtrics_feedback_register_block' );
function voxtrics_feedback_register_block() {
	register_block_type( __DIR__ . '/block', array( 'render_callback' => 'voxtrics_feedback_render_block' ) );
}

function voxtrics_feedback_render_block( $attributes ) {
	$survey_id = trim( $attributes['surveyId'] );
	if ( ! wp_is_uuid( $survey_id ) ) {
		return '';
	}
	return '<div ' . get_block_wrapper_attributes( array( 'id' => voxtrics_feedback_mount( $survey_id ) ) ) . '></div>';
}

add_action( 'admin_init', 'voxtrics_feedback_register_setting' );
function voxtrics_feedback_register_setting() {
	register_setting(
		'voxtrics_feedback',
		VOXTRICS_FEEDBACK_OPTION,
		array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'voxtrics_feedback_sanitize_survey_id',
		)
	);
}

function voxtrics_feedback_sanitize_survey_id( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value || wp_is_uuid( $value ) ) {
		return $value;
	}
	add_settings_error(
		VOXTRICS_FEEDBACK_OPTION,
		'invalid-survey-id',
		__( 'That is not a survey ID. Copy the formId value from the survey\'s embed code.', 'voxtrics-feedback' )
	);
	return get_option( VOXTRICS_FEEDBACK_OPTION, '' );
}

add_action( 'admin_menu', 'voxtrics_feedback_add_settings_page' );
function voxtrics_feedback_add_settings_page() {
	add_options_page( 'Voxtrics Feedback', 'Voxtrics Feedback', 'manage_options', 'voxtrics-feedback', 'voxtrics_feedback_render_settings_page' );
}

function voxtrics_feedback_render_settings_page() {
	?>
	<div class="wrap">
		<h1>Voxtrics Feedback</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'voxtrics_feedback' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="voxtrics-feedback-survey-id"><?php esc_html_e( 'Survey on every page', 'voxtrics-feedback' ); ?></label>
					</th>
					<td>
						<input type="text" id="voxtrics-feedback-survey-id" class="regular-text code" aria-describedby="voxtrics-feedback-survey-id-description"
							name="<?php echo esc_attr( VOXTRICS_FEEDBACK_OPTION ); ?>" value="<?php echo esc_attr( get_option( VOXTRICS_FEEDBACK_OPTION, '' ) ); ?>">
						<p class="description" id="voxtrics-feedback-survey-id-description">
							<?php esc_html_e( 'The ID of a popup or chat survey. Leave empty for none.', 'voxtrics-feedback' ); ?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Surveys in posts, pages and templates', 'voxtrics-feedback' ); ?></h2>
		<p>
			<?php
			printf(
				/* translators: %s: the shortcode */
				esc_html__( 'Add the Voxtrics survey block where the survey should appear: in a post, a page, a template part such as the footer, or a widget area. In the classic editor, use %s. An inline form shows in its place; a popup or chat survey shows on the pages that have it.', 'voxtrics-feedback' ),
				'<code>[voxtrics_survey id="…"]</code>'
			);
			?>
		</p>
		<p>
			<?php
			printf(
				/* translators: %s: this site's host name */
				esc_html__( 'A survey\'s ID is the formId in its embed code in Voxtrics Feedback. Surveys load only on their own domain, so the survey must belong to %s there.', 'voxtrics-feedback' ),
				'<code>' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</code>'
			);
			?>
		</p>
	</div>
	<?php
}
