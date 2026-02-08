=== WP Auto Social Share ===
Contributors: vikash
Tags: social share, facebook, instagram, auto share, meta api
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Automatically share newly published WordPress posts to Facebook Pages and Instagram Business accounts.

== Description ==

WP Auto Social Share automatically shares your newly published WordPress posts to your connected Facebook Page and Instagram Business account using the Meta Graph API.

**Features:**

* Auto-share on post publish
* Custom caption templates with variables ({title}, {link}, {excerpt})
* Enable/Disable Facebook or Instagram independently
* Secure OAuth-based token storage
* Error logging with debug mode
* Connection status dashboard
* Simple and clean admin UI

**Supported Platforms:**

* Facebook Pages
* Instagram Business / Creator Accounts

== Installation ==

1. Upload the `wp-auto-social-share` folder to `/wp-content/plugins/`
2. Activate the plugin through the "Plugins" menu in WordPress
3. Go to Settings → Auto Social Share
4. Enter your Meta App ID, App Secret, and Access Token
5. Configure your Facebook Page ID and Instagram Business Account ID
6. Enable the platforms you want to share to
7. Publish a post and it will be automatically shared!

== Setup Guide ==

1. Create a Meta Developer App at https://developers.facebook.com/
2. Add the "Facebook Login" and "Instagram Graph API" products
3. Generate a User Access Token with `pages_manage_posts`, `pages_read_engagement`, `instagram_basic`, and `instagram_content_publish` permissions
4. Exchange for a long-lived token
5. Get your Page Access Token from the /me/accounts endpoint
6. Find your Instagram Business Account ID from the Page's instagram_business_account field

== Frequently Asked Questions ==

= What permissions are needed? =

You need: `pages_manage_posts`, `pages_read_engagement`, `instagram_basic`, `instagram_content_publish`

= Does it work with Instagram personal accounts? =

No, only Instagram Business or Creator accounts linked to a Facebook Page are supported.

= Does it share when I update an existing post? =

No, it only shares when a post transitions from non-published to published for the first time.

= Can I customize what gets shared? =

Yes, use the caption template with variables: {title}, {link}, {excerpt}

= Does Instagram require an image? =

Yes, Instagram posts require a featured image to be set on the WordPress post.

== Changelog ==

= 1.0.0 =
* Initial release
* Facebook Page sharing
* Instagram Business sharing
* Caption templates
* Admin settings panel
* Error logging
