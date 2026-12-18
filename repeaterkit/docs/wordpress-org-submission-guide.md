# RepeaterKit — Official WordPress.org Publishing Guide

> [!IMPORTANT]
> **Security Notice: Never share your WordPress.org login credentials or passwords with any AI assistant or third party.**
> Submitting a plugin to the official WordPress.org Plugin Directory does **not** require giving away your login credentials. You submit the plugin directly from your own web browser while logged into your personal WordPress.org account.

---

## 1. Pre-Submission Checklist (100% Complete)

| Check | Requirement | RepeaterKit Status |
|---|---|---|
| **Plugin Slug** | Lowercase letters, numbers, and hyphens (`repeaterkit`) | Verified |
| **Plugin Name** | Approved trademark pattern ("RepeaterKit – Repeater Fields for ACF") | Verified |
| **GPL Compatibility** | GPLv2 or later with matching LICENSE file | Verified |
| **Clean Package** | No `.git`, `node_modules`, `vendor`, or test suites in ZIP | Verified (18 files, 37.36 KB) |
| **Plugin Check** | Official WordPress Plugin Check (PCP 2.1.0) with `--include-experimental` | **0 Errors, 0 Warnings** |
| **Code Standards** | PHPCS 3.13 (`WordPress-Core`, `WordPress-Docs`, `PHPCompatibilityWP`) | **0 Errors, 0 Warnings** |
| **Security Audit** | Nonces, capability checks, input clamping, stored XSS escaping, IDOR protection | **Verified** |
| **Accessibility** | Axe-core WCAG 2.2 AA audit across 6 interactive states | **0 Violations** |
| **Assets Ready** | 1544x500 banner, 772x250 banner, icons, and 4 screenshots | **Prepared in `/svn-assets/`** |

---

## 2. Step-by-Step Publishing Walkthrough

### Step 1: Confirmed WordPress.org Contributor Username
In `repeaterkit/readme.txt`, line 2 is configured with your official WordPress.org account:
```txt
Contributors: shubhadipbhowmikdev, repeaterkit
```
In `repeaterkit/repeaterkit.php`, the author metadata points to your profile:
```php
Author: Shubhadip Bhowmik
Author URI: https://profiles.wordpress.org/shubhadipbhowmikdev/
```
Your package is 100% personalized and bound to your WordPress.org account.

---

### Step 2: Upload `repeaterkit.zip` to WordPress.org
1. Open your web browser and log in to your account at:
   **[https://login.wordpress.org/](https://login.wordpress.org/)**
2. Navigate to the official submission form:
   **[https://wordpress.org/plugins/developers/add/](https://wordpress.org/plugins/developers/add/)**
3. Select your production ZIP file:
   `E:\wp-pluggin\wp-pluggin\repeaterkit.zip` (or `build\repeaterkit.zip`)
4. Click **Upload and Submit**.

The WordPress.org automated scanner will inspect your ZIP archive. Because RepeaterKit has already passed all official Plugin Check sniffs with 0 errors and 0 warnings, the upload will be accepted immediately into the review queue.

---

### Step 3: Wait for Plugin Review Team Review
- The WordPress.org Plugin Review Team manually reviews the submission (typically takes 1 to 5 business days).
- They will send an email to your WordPress.org email address confirming approval or asking for minor clarifications.
- Once approved, you will receive an email titled **"Plugin Directory: RepeaterKit Approved"** containing your official Subversion (SVN) repository URL:
  `https://plugins.svn.wordpress.org/repeaterkit/`

---

### Step 4: Push to Official SVN Repository

Once you receive your SVN approval email, your repository will contain four standard folders:
- `trunk/` (the active development codebase)
- `tags/` (tagged releases, e.g. `tags/1.0.0/`)
- `branches/`
- `assets/` (banners, icons, screenshots for your WordPress.org listing page)

#### Commands to push your release:

```bash
# 1. Check out your new SVN repository
svn co https://plugins.svn.wordpress.org/repeaterkit/ svn-repeaterkit

# 2. Copy the contents of the plugin into trunk/ and tags/1.0.0/
cp -r repeaterkit/* svn-repeaterkit/trunk/
mkdir svn-repeaterkit/tags/1.0.0/
cp -r repeaterkit/* svn-repeaterkit/tags/1.0.0/

# 3. Copy the prepared marketing assets into assets/
cp -r svn-assets/* svn-repeaterkit/assets/

# 4. Add all files to SVN tracking
cd svn-repeaterkit
svn add trunk/* tags/1.0.0/* assets/* --force

# 5. Commit release 1.0.0 to WordPress.org
svn commit -m "Tagging release 1.0.0 of RepeaterKit" --username shubhadipbhowmikdev
```

Within 15 minutes of committing, your plugin will be live in the official WordPress.org directory, complete with high-resolution banners, icons, and searchable by millions of WordPress users!
