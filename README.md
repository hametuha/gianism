# Gianism 

Contributors: hametuha, Takahashi_Fumiki  
Tags: facebook,twitter,google,social,sns  
Tested up to: 7.2  
Stable Tag: nightly  
License:  GPL2 or Later  
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect user accounts with significant web services like Facebook, Twitter, etc. Stand on the shoulders of giants!

##  Description 

This plugin enables users to log in/register with major Web service accounts. Below are supported services.

If your site needs a user's login action, **signing up is the most difficult step**. With this plugin, users can sign up without inputting their email or password.

### Log in Flow Video

https://youtu.be/JXl3EMPmXkY

###  Supported Web services

* [Facebook](https://www.facebook.com)
* [X(formerly known as twitter)](https://x.com)
* [Google](https://google.com)
* [LINE](https://line.me) *NEW* since 3.2.0

###  Acknowledgements  

* Use [Abraham Williams' twitteroauth](https://github.com/abraham/twitteroauth).
* Use [Facebook's official PHP SDK](https://github.com/facebook/facebook-php-sdk). 
* Use [Google API PHP Client](http://code.google.com/p/google-api-php-client/).
* Use [Ligature Symbols](http://kudakurage.com/ligature_symbols/) (Web font).

Gianism awes a lot to these open source projects. Thanks, lots!

##  Installation 

Install itself is easy. Auto installation from the admin panel is recommended. Search with `gianism`.

1. Download and unpack the plugin file, and upload `gianims` folder to `/wp-content/plugins` directory.
2. Activate it from admin panel.

### Use latest source on GitHub

You can get this plugin from [github](https://github.com/fumikito/Gianism/). Clone it and run `composer install && npm install && npm start`. About composer and npm, google it.

###  How to set up 

After the plugin's activation, you have to set it up. Every setup has 2 steps. One is on SNS, the other is on your site.

For example, if you use Facebook, register a new app on Facebook, then input the app ID and token on the WordPress admin panel. Every SNS requires **registration of Apps** and **credentials related to it**.

For more details, please refer to the setting screen's instructions or our site [gianism.info](https://gianism.info/).

##  Frequently Asked Questions 

### Can I use this in English?

Maybe yes. Translations are welcomed.

### Found bug. It sucks.

Sorry for that. Please refer to our support site [gianism.info](http://wordpress.org/support/plugin/gianism) or send a pull request to [repository on Github](https://github.com/fumikito/Gianism/).

### Where do I report security bugs found in this plugin?

Please report security bugs found in the source code of the Gianism plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/8e46559c-a928-4631-a865-3f136106dfd2). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

##  Screenshots 

1. Buttons on Login/registration screen.
2. Show connection status on the profile screen. Registered users can connect accounts here.
3. Suit to plugins that customize login screen, e.g., [Theme My Login](http://wordpress.org/extend/plugins/theme-my-login/).

##  Changelog 

Here is a list of change logs.

### 6.0.5

* **Security:** Fix stored XSS in the confirmation dialog of login buttons. Please update as soon as possible.
* **Security:** Fix open redirect after SNS login. If you redirect users to another host after login, please allow it with the [allowed_redirect_hosts](https://developer.wordpress.org/reference/hooks/allowed_redirect_hosts/) filter hook.
* **Security:** Google login now verifies the `state` parameter to prevent CSRF.
* Harden output escaping on admin screens.
* The `get_response()` method for custom services now verifies SSL certificates.
* Fix a deprecation notice in PHP 8.5. Thanks [@trailwww-cell](https://github.com/hametuha/gianism/pull/214)!
* Update bundled libraries (guzzle, promises, psr7, phpseclib).
* The security issues above were found in our own review following the report fixed in 6.0.4. Thanks again to Yukou Tashiro and Patchstack!

### 6.0.4

* **Security:** Fix stored XSS in the `gianism_limit` shortcode. Sites using the X bot are affected. Please update as soon as possible. Thanks to Yukou Tashiro and Patchstack for reporting.
* The `placeholder` attribute of `gianism_limit` now accepts only `%s` for the rest time, and HTML tags in it are escaped.

### 6.0.3

* **Security:** Fix missing authorization in the Google Analytics token handling. Please update as soon as possible. Thanks to Elieve and Patchstack for reporting.
* Session cookies are now signed. Users in the middle of SNS login during the update need to start over.
* Connecting Facebook API as an administrator now requires the `manage_options` capability.
* Fix a deprecation notice in PHP 8.4 and over. Thanks [@trailwww-cell](https://github.com/hametuha/gianism/pull/209)!
* Update bundled libraries.

### 6.0.2

* **Text domain is changed from `wp-gianism` to `gianism`** to match the WordPress.org slug. Translations are now served from [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/gianism/). The bundled Japanese translation is used as a fallback for strings missing in language packs. If your code customizes Gianism's strings with the `gettext` filter, please update the text domain.
* LINE login now verifies the `nonce` of the ID token to prevent replay attacks.
* LINE login logs the error returned by LINE when it fails to get an access token, for easier troubleshooting.
* Show a clear message when the email address from SNS is already registered on sign up (X, Google, LINE, and Facebook). Previously, X showed a misleading "try again later" message.
* Fix PHP warnings on X API errors and media upload failures.
* Update links to LINE Developers.
* Fix untranslated strings and update the Japanese translation.
* Fix security vulnerabilities in bundled libraries (guzzle, psr7, phpseclib).

### 6.0.1

* Harden output escaping and input sanitization across several code paths to reduce XSS risk.

### 6.0.0

* Add workspace limited feature for Google. You can limit the user registration only from your Google Workspace.
* Remove login button styles to follow brands' guideline.
* Add new block **SNS Login Block**

### 5.3.0

* Bump minimum PHP requirements to PHP7.4
* Fix warning on PHP 8.1
* Update certs for archived Facebook PHP SDK 

### 5.2.2

* Fix JS bug.
* Add SNS icon on user list screen in favor of users' connections.

### 5.2.0

* Fix XSS vulnerability.

### 5.1.0

* Supporting twitter API v2.
* Drop some functions like "Follow me", "Sending DM", "Get user's timeline", and so on. The free plan only can post tweet.

### 5.0.2

* Fix the build script to deploy properly.

### 5.0.1

* Bugfix for LINE login. Thanks [Makoto Nakao](https://free-leaf.org/)!

### 5.0.0

* Drop support for Instagram because META denies using Instagram API as login credentials.
* Requires PHP 7.2 and over. Partially supports PHP 8.0.

----

Please refer [changelog.md](https://github.com/fumikito/Gianism/blob/master/changelog.md) for older change logs, 
