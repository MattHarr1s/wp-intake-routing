# Intake Routing

Someone reading a Spanish probate page clicks through to a contact form. They should land on the Spanish form with probate already selected, and they should still be able to change their mind.

## Install and configure

1. Copy `wp-intake-routing.php` into `wp-content/plugins/wp-intake-routing/` and activate Intake Routing. Use PHP 8+.
2. Put the intake form at `/contact/` and its Spanish version at `/es/contact/`. The paths are relative to the WordPress home URL. Adjust the paths in the route table if your slugs differ.
3. In Gravity Forms, enable dynamic population on the service dropdown and set the parameter name to `sandia_service`. Use stable choice values (`probate`, `estate-planning`, `mediation`) with translated labels. The form remains responsible for validating the submitted value.
4. Use a Shortcode block on the service page.

```text
[intake_link service="probate" lang="es"]
[intake_link service="mediation"]Talk to a mediator[/intake_link]
```

For different services, register the same keys you use in the dropdown.

```php
add_filter( 'sandia_intake_services', static fn() => [ 'repair', 'consultation' ] );
```

Unknown services keep the form default. Unknown languages fall back to English. Only the initial GET request can supply a default. No form entries are stored by this plugin. A service key is visible in browser history and server logs. Avoid sensitive categories. Exclude both contact pages from full-page caching or vary the cache by service.

## Verify

Use an isolated, installed WordPress 6.2+ instance with a disposable database and no other plugins. From this directory run

```sh
WP_ROOT=/path/to/wordpress php tests/integration.php
```

The script exercises the WordPress shortcode parser, HTML processor and filter dispatcher. It invokes the Gravity Forms hook directly and does not require the commercial plugin.

Before release, open one link per language with Gravity Forms active. Change the choice, leave another required field blank, and submit. Confirm the visitor’s choice survives validation. Open a fresh untagged form and verify its default. To roll back, replace the shortcodes with ordinary contact links and deactivate the plugin.
