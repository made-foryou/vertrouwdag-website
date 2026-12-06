<?php

declare(strict_types=1);

use App\Cms\FooterMenu;
use App\Cms\StripCategory;

return [

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | Every CMS route is registered under this prefix and middleware group.
    |
    */

    'routes' => [
        'prefix' => 'made-cms',
        'middleware' => ['web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    |
    | Editors are CMS accounts of their own (the cms_editors table). They log
    | in through this session guard, which the package registers next to the
    | guards of the host. Logging in to the CMS never logs in to the site.
    | A remembered editor stays logged in for remember_days.
    |
    */

    'auth' => [
        'guard' => 'made-cms',
        'remember_days' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Login codes
    |--------------------------------------------------------------------------
    |
    | The one-time code an editor receives by e-mail to log in. After
    | max_attempts wrong tries the code stops working.
    |
    */

    'login_code' => [
        'length' => 6,
        'ttl_minutes' => 10,
        'max_attempts' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Mail
    |--------------------------------------------------------------------------
    |
    | The mails of the CMS go out through the host's mailer and from address,
    | under the sender name below. With a help_url, they link to help.
    |
    | After an update of the package, the owners of the site get one mail
    | about what is new, only in production and only for a released
    | version. Set updates to false to send none.
    |
    */

    'mail' => [
        'from_name' => 'Made CMS',
        'help_url' => env('MADE_CMS_HELP_URL'),
        'updates' => env('MADE_CMS_UPDATE_MAIL', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Two-factor authentication
    |--------------------------------------------------------------------------
    |
    | Editors who log in with a password can add an authenticator app. The
    | window is the number of 30 second periods a code may lag behind or
    | run ahead; recovery_codes is how many codes they get to save.
    |
    */

    'two_factor' => [
        'window' => 1,
        'recovery_codes' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Launcher
    |--------------------------------------------------------------------------
    |
    | The MADE tile in the bottom-right corner of every web page that opens
    | the CMS login panel. It is only shown to remembered editors and to
    | visitors from the allowed IP addresses (comma separated, CIDR allowed).
    | Showing the tile never grants access to the CMS.
    |
    */

    'launcher' => [
        'enabled' => filter_var(env('MADE_CMS_LAUNCHER_ENABLED', true), FILTER_VALIDATE_BOOL),
        'allowed_ips' => array_values(array_filter(array_map(
            trim(...),
            explode(',', (string) env('MADE_CMS_LAUNCHER_IPS', '')),
        ))),
        'locale' => (string) env('MADE_CMS_LOCALE', 'nl'),
        'except' => ['nova*', 'telescope*', 'horizon*', 'pulse*'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | A deleted page can be restored for keep_deleted_days. After that the
    | made-cms:prune command, which runs every day, removes it for good.
    |
    | A draft of a published page that is open longer than stale_draft_days
    | asks for attention on the screen of the page: visitors still see the
    | older text.
    |
    | Every publication of a page is a version an editor can put back as the
    | draft. made-cms:prune keeps the keep_versions newest of every page (at
    | least the one visitors see) and removes the older ones.
    |
    */

    'pages' => [
        'keep_deleted_days' => 30,
        'stale_draft_days' => 5,
        'keep_versions' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | Menus
    |--------------------------------------------------------------------------
    |
    | Every site has a main menu: it follows the tree of the pages, with the
    | pages under a page as its submenu. List the other menus of the site here,
    | a name per key, such as 'footer' => 'Footermenu'. Each holds pages in an
    | order of its own, one level deep, which editors set on the pages screen.
    | A key is lowercase letters, digits and dashes; main is the main menu.
    | The site reads a menu with ListMenuPages::run('footer').
    |
    | The site has the two columns of links in the footer as menus. It keeps
    | them in App\Cms\FooterMenu.
    |
    */

    'menus' => FooterMenu::names(),

    /*
    |--------------------------------------------------------------------------
    | Strips
    |--------------------------------------------------------------------------
    |
    | Editors build pages from the strip types the site defines: one class per
    | type that extends StripType. The catalogue finds every class in path and
    | its sub-folders; namespace is the namespace that path maps to (PSR-4).
    |
    | A type may name its category(); the catalogue shows the categories in
    | the order of categories. The site keeps them in App\Cms\StripCategory,
    | whose cases are that order.
    |
    */

    'strips' => [
        'path' => app_path('Cms/Strips'),
        'namespace' => 'App\\Cms\\Strips',
        'categories' => StripCategory::names(),
    ],

    /*
    |--------------------------------------------------------------------------
    | Media
    |--------------------------------------------------------------------------
    |
    | Uploaded files are stored on disk, which must give a url (the public
    | disk after storage:link, or a cloud disk). Only the types in
    | allowed_mimes up to max_upload_kb are accepted; the type is read from
    | the contents, never from the name. A photo is scaled down to max_width
    | and stored in format at quality with driver (gd or imagick); the
    | original is kept next to it. An svg and an animated gif stay as they are.
    |
    */

    'media' => [
        'disk' => (string) env('MADE_CMS_MEDIA_DISK', 'public'),
        'max_upload_kb' => 25600,
        'allowed_mimes' => [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/svg+xml',
            'application/pdf',
            'video/mp4',
        ],
        'image' => [
            'driver' => (string) env('MADE_CMS_IMAGE_DRIVER', 'gd'),
            'max_width' => 1920,
            'format' => 'webp',
            'quality' => 82,
            // The narrower sizes a photo also gets, for the srcset of the site: each width narrower than the photo.
            // Close together at the narrow end (#39): a polaroid on a phone needs 260 to 525 pixels, and between the
            // defaults of the package (480, 960, 1440) it often loaded a file of twice that.
            'variants' => [320, 480, 640, 960, 1440],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Meta
    |--------------------------------------------------------------------------
    |
    | share_image is the image a shared link shows (og:image) for a page
    | without one of its own (#23). It is a copy of a photo of the design in
    | public/, because the address must not change with every build, as the
    | addresses of Vite do.
    |
    */

    'meta' => [
        'share_image' => [
            'url' => '/deelafbeelding.jpg',
            'width' => 1100,
            'height' => 733,
            'alt' => 'Bruidspaar wandelt door een weids landschap',
        ],
    ],

];
