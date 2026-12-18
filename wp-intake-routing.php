<?php
/**
 * Plugin Name: Intake Routing
 * Description: Link English and Spanish service pages to a shared inquiry form with the right service selected.
 * Version: 1.0.0
 * Requires PHP: 8.0
 */

namespace Sandia\Intake;

defined( 'ABSPATH' ) || exit;

const ROUTES = [
    'en' => [ 'path' => '/contact/',    'label' => 'Request a consultation' ],
    'es' => [ 'path' => '/es/contact/', 'label' => 'Solicitar una consulta' ],
];

/** Keys travel in URLs. Display labels and private form data never do. */
function service_key( mixed $candidate ): string {
    $keys = apply_filters( 'sandia_intake_services', [ 'probate', 'estate-planning', 'mediation' ] );
    if ( ! is_string( $candidate ) || ! preg_match( '/^[a-z][a-z0-9-]{0,47}$/D', $candidate ) ) {
        return '';
    }
    return is_array( $keys ) && in_array( $candidate, $keys, true ) ? $candidate : '';
}

function service_link( $attributes, $content = null ): string {
    $args = shortcode_atts( [ 'lang' => 'en', 'service' => '' ], $attributes );
    $lang = is_string( $args['lang'] ) && isset( ROUTES[ $args['lang'] ] ) ? $args['lang'] : 'en';
    $route = ROUTES[ $lang ];
    $url = home_url( $route['path'] );
    $key = service_key( $args['service'] );
    if ( '' !== $key ) {
        $url = add_query_arg( 'service', $key, $url );
    }

    $label = trim( wp_strip_all_tags( (string) $content ) );
    return sprintf(
        '<a href="%s" hreflang="%s">%s</a>',
        esc_url( $url ),
        esc_attr( $lang ),
        esc_html( '' === $label ? $route['label'] : $label )
    );
}

/** Dynamic population is a first-render hint. Never override a visitor's edit on validation. */
function initial_service( $default ) {
    if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
        return $default;
    }
    $key = service_key( $_GET['service'] ?? null );
    return '' === $key ? $default : $key;
}

add_shortcode( 'intake_link', __NAMESPACE__ . '\\service_link' );
add_filter( 'gform_field_value_sandia_service', __NAMESPACE__ . '\\initial_service' );
