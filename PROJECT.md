# WordPress Auto Social Share Plugin

Automatically share newly published WordPress posts to Facebook Pages and Instagram Business accounts.

---

## Project Overview

This plugin listens for new WordPress post publications and automatically shares them on connected social media platforms using the Meta Graph API.

### Supported Platforms
- Facebook Pages
- Instagram Business / Creator Accounts

---

## Requirements

### WordPress
- WordPress 6.0 or higher
- PHP 7.4+

### Social Media
- Facebook Page
- Instagram Business or Creator Account
- Facebook Page linked to Instagram
- Meta Developer Account

---

## Functional Requirements

- Auto-share on post publish
- Custom caption templates
- Enable/Disable Facebook or Instagram
- Secure token storage
- Error logging

---

## Non-Functional Requirements

- Secure OAuth authentication
- No performance impact on publishing
- Simple admin UI
- Meta API compliance

---

## Architecture Overview

WordPress Publish Event
→ Plugin Hook (publish_post)
→ Plugin Core Logic
→ Meta Graph API
→ Facebook / Instagram

---

## Folder Structure

wp-auto-social-share/
├── wp-auto-social-share.php
├── PROJECT.md
├── readme.txt
├── admin/
├── includes/
├── assets/
└── logs/

---

## Hooks Used

add_action('publish_post', 'auto_share_handler', 10, 2);

---

## Caption Template Variables

{title} – Post title  
{link} – Post permalink  
{excerpt} – Post excerpt  

---

## Security

- OAuth-based authentication
- Tokens stored in WordPress options
- Admin-only access to settings

---

## Error Handling

- API failures logged
- Token expiration detection
- Debug mode support

---

## Installation

1. Upload plugin folder
2. Activate plugin
3. Connect Meta account
4. Publish a post

---

## License

MIT License
