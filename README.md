# YSE Resource Pull

## Introduction

This module shows content from another server, such as a list of courses, on
pages of your site. It fetches ready-made HTML from the server and gives it to
your Twig templates.

It provides:

- A Twig function, `get_yse_resource(type, key)`, which returns the HTML.
- A Twig filter, `ysestriptags`, which removes the HTML tags from a string.
- An optional paragraph type, *Resource Pull Courses by Specification*, and a
  template for it. See [The paragraph type](#the-paragraph-type).

The HTML is shown exactly as the server sends it, without any filtering. Only
connect to a server that you trust.


## Requirements

- Drupal 11.5 or later
- PHP 8.3 or later
- A resource server that answers over HTTPS

The paragraph type also needs the
[Paragraphs](https://www.drupal.org/project/paragraphs) module and core's
Taxonomy module.


## Installation

Install as you would normally install a contributed Drupal module. For further
information, see
[Installing Drupal Modules](https://www.drupal.org/docs/extending-drupal/installing-drupal-modules).


## Configuration

1. Go to Administration » Configuration » Development » YSE Resource Host and
   Path settings (`/admin/config/development/yse-resource-pull`). There is no
   menu link; the *Configure* link on the Extend page also goes there.
2. Enter the server's host name, without `https://` or a path.
3. Enter the API key, if the server needs one.
4. Save, and clear the caches so that pages use the new settings.

The API key is stored in the site's configuration, and is exported with it. To
keep it out of the export, set it in `settings.php` instead:

```php
$config['yse_resource_pull.settings']['resource_apikey'] = 'your-key';
```

### Resource types

These types are available:

| Type | Path on the server |
|---|---|
| `courses_full` | `/courses/full_hub_embed/` |
| `courses_faculty` | `/courses/faculty_hub_embed/` |
| `courses_specialization` | `/courses/specializations/program/` |

To add or change a type, export the configuration, edit `resource_paths` and
`resource_mimes` in `yse_resource_pull.settings.yml`, and import it again. The
settings page does not show them.

### Using the function

```twig
{{ get_yse_resource('courses_faculty', 'jane-doe') }}
```

This requests `https://<host>/courses/faculty_hub_embed/jane-doe`, followed by
`?apikey=<key>` if there is an API key. It returns nothing if the host, the type
or the key is missing.

To show only the text:

```twig
{{ get_yse_resource('courses_faculty', 'jane-doe')|ysestriptags }}
```

### When the content is updated

Pages keep the content they fetched. To fetch it again, save the page or clear
the caches.

If the server fails, visitors see nothing in that place. The page source has the
comment `<!-- Courses 4xx -->`, whatever the cause, and the log has the details.
The server is asked again after 5 minutes.

### The paragraph type

The paragraph type is added if Paragraphs is installed. Its field and displays
are only added if the site already has both of these:

- A vocabulary with the machine name `specializations`
- A field storage for paragraphs named `field_lc_specialization_tax_ref`

The module does not apply its template by itself. Copy
`templates/paragraph--yse-resourcepull-spec-courselist.html.twig` to your theme
and adapt it.

The template shows the courses for the term that the editor chose. It uses the
last part of the term's address as the key, and shows nothing unless that
address contains `tag`, as in `/tags/water-resources`.


## Maintainers

- [slattery](https://github.com/slattery)
