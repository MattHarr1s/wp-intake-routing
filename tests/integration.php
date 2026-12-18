<?php
// Run against an isolated WordPress installation, never a production database.
if ( PHP_SAPI !== 'cli' ) {
    exit;
}
$root = getenv( 'WP_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) {
    fwrite( STDERR, "Set WP_ROOT to a local WordPress install.\n" );
    exit( 2 );
}
$_SERVER['HTTP_HOST'] = 'example.test';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
require $root . '/wp-load.php';
require_once dirname( __DIR__ ) . '/wp-intake-routing.php';

function expect_same( $expected, $actual, string $case ): void {
    if ( $expected !== $actual ) {
        throw new RuntimeException( $case . ': ' . var_export( [ $expected, $actual ], true ) );
    }
    echo "ok - $case\n";
}

add_filter( 'home_url', static fn( $url, $path ) => 'https://example.test/office' . $path, 10, 2 );
$_GET = [ 'name' => 'private', 'next' => 'https://elsewhere.test/' ];
$html = do_shortcode( '[intake_link lang="es" service="probate"]' );
expect_same(
    '<a href="https://example.test/office/es/contact/?service=probate" hreflang="es">Solicitar una consulta</a>',
    $html,
    'Spanish route respects a subdirectory and drops unrelated query data'
);
$tag = new WP_HTML_Tag_Processor( $html );
$tag->next_tag( 'a' );
parse_str( wp_parse_url( $tag->get_attribute( 'href' ), PHP_URL_QUERY ), $_GET );
$populate = static fn() => apply_filters( 'gform_field_value_sandia_service', 'default' );
expect_same( 'probate', $populate(), 'service survives the trip from link to field' );

$_SERVER['REQUEST_METHOD'] = 'POST';
expect_same( 'default', $populate(), 'validation retry leaves the field alone' );
$_SERVER['REQUEST_METHOD'] = 'GET';
foreach ( [ null, '', 'unknown', [ 'probate' ], 'Probate', 'probate ', "probate\n", 'pro<b>bate', '../probate' ] as $i => $input ) {
    $_GET['service'] = $input;
    expect_same( 'default', $populate(), "ignore invalid selection $i" );
}
expect_same(
    '<a href="https://example.test/office/contact/" hreflang="en">A &amp; B</a>',
    do_shortcode( '[intake_link lang="../" service="other"]<b>A & B</b>[/intake_link]' ),
    'invalid route falls back to a usable link with escaped text'
);
add_filter( 'sandia_intake_services', static fn() => [ 'new-service' ] );
$_GET['service'] = 'new-service';
expect_same( 'new-service', $populate(), 'site-defined service values' );
$_GET['service'] = 'mediation';
expect_same( 'default', $populate(), 'removed service no longer selected' );
