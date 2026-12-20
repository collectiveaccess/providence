<?php
/* ----------------------------------------------------------------------
 * includes/ActionController.php : base class for action controller
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2007-2026 Whirl-i-Gig
 *
 * For more information visit http://www.CollectiveAccess.org
 *
 * This program is free software; you may redistribute it and/or modify it under
 * the terms of the provided license as published by Whirl-i-Gig
 *
 * CollectiveAccess is distributed in the hope that it will be useful, but
 * WITHOUT ANY WARRANTIES whatsoever, including any implied warranty of 
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  
 *
 * This source code is free and modifiable under the terms of 
 * GNU General Public License. (http://www.gnu.org/copyleft/gpl.html). See
 * the "license.txt" file for details, or visit the CollectiveAccess web site at
 * http://www.CollectiveAccess.org
 *
 * ----------------------------------------------------------------------
 */
require_once(__CA_LIB_DIR__.'/WidgetManager.php');
require_once(__CA_LIB_DIR__.'/Auth/AuthenticationManager.php');

class AuthController extends ActionController {
	# -------------------------------------------------------
	/**
	 * Actions requiring a POST request with a valid CSRF token (see ActionController::requestRequiresCSRFToken())
	 */
	protected static $csrf_protected_actions = ['DoLogin', 'DoVerify', 'SendCode', 'RequestPassword', 'DoReset', 'Logout'];
	# -------------------------------------------------------
	
	# -------------------------------------------------------
	/**
	 *
	 */
	public function __construct(&$request, &$response, $view_paths=null) {
		parent::__construct($request, $response, $view_paths);
		if (AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_USE_ADAPTER_LOGIN_FORM__) && !in_array($this->request->getAction(), ['logout', 'callback'])) {
			$response->setRedirect($request->getBaseUrlPath().'/'.$request->getScriptName().'/'.$request->config->get("auth_login_welcome_path"));
			$response->sendResponse();
			exit;
		}
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function Login() {
		global $g_ui_locale;
		if (isset($_COOKIE['CA_'.__CA_APP_NAME__.'_ui_locale'])) {
			if(!initializeLocale($_COOKIE['CA_'.__CA_APP_NAME__.'_ui_locale'])) die("Error loading locale ".$g_ui_locale);
		}
		// Starting over abandons any login waiting for two-factor authentication
		$this->request->cancelPendingMFALogin();

		// Redirect to the default action
		$redirect = $this->_getRedirectUrl();

		$this->getView()->setVar('redirect', $redirect);
		$this->render('login_html.php');
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function DoLogin() {
		if (!caValidateCSRFToken($this->request, null, ['notifications' => $this->notification])) {
			$this->view->setVar('notifications', $this->notification->getNotifications());
			$this->render('login_html.php');
			return;
		}
		global $g_ui_locale;
		
		$redirect_url = $this->_getRedirectUrl();
		if (!$this->request->doAuthentication(array('dont_redirect_to_login' => true, 'redirect' => $redirect_url, 'noPublicUsers' => true, 'user_name' => $this->request->getParameter('username', pString, null, ['legacyPurify' => true]), 'password' => $this->request->getParameter('password', pString, null, ['legacyPurify' => true])))) {
			$this->notification->addNotification(_t("Login was invalid"), __NOTIFICATION_TYPE_ERROR__);
			
			$this->view->setVar('notifications', $this->notification->getNotifications());
			if (isset($_COOKIE['CA_'.__CA_APP_NAME__.'_ui_locale'])) {
				if(!initializeLocale($_COOKIE['CA_'.__CA_APP_NAME__.'_ui_locale'])) die("Error loading locale ".$g_ui_locale);
			}
			$this->render('login_html.php');
		} else {
			$this->_loginSucceeded($redirect_url);
		}
	}
	# -------------------------------------------------------
	/**
	 * Show form for entering second factor, after password has been accepted
	 */
	public function Verify() {
		global $g_ui_locale;
		if (!($pending = $this->request->getPendingMFALogin())) {
			$this->notification->addNotification(_t("Your login has expired. Please log in again."), __NOTIFICATION_TYPE_ERROR__);
			$this->view->setVar('notifications', $this->notification->getNotifications());
			$this->Login();
			return;
		}
		if (isset($_COOKIE['CA_'.__CA_APP_NAME__.'_ui_locale'])) {
			if(!initializeLocale($_COOKIE['CA_'.__CA_APP_NAME__.'_ui_locale'])) die("Error loading locale ".$g_ui_locale);
		}
		$this->view->setVar('can_email_code', UserMFA::emailFallbackEnabled() && UserMFA::hasUsableEmail(new ca_users((int)$pending['user_id'])));
		$this->view->setVar('notifications', $this->notification->getNotifications());
		$this->render('login_verify_html.php');
	}
	# -------------------------------------------------------
	/**
	 * Check second factor and finish logging in
	 */
	public function DoVerify() {
		if (!caValidateCSRFToken($this->request, null, ['notifications' => $this->notification])) {
			$this->Verify();
			return;
		}
		$pending = $this->request->getPendingMFALogin();

		switch($this->request->completePendingMFALogin($this->request->getParameter('code', pString))) {
			case UserMFA::RESULT_OK:
				// Usually the request has already been redirected by this point
				$this->_loginSucceeded($pending['redirect'] ?? null);
				return;
			case UserMFA::RESULT_RATE_LIMITED:
				$this->notification->addNotification(_t("Too many incorrect codes. Please wait a while before logging in again."), __NOTIFICATION_TYPE_ERROR__);
				$this->view->setVar('notifications', $this->notification->getNotifications());
				$this->Login();
				return;
			case UserMFA::RESULT_NOT_ENABLED:
				// No pending login (it expired) or two-factor authentication was turned off in the meantime
				$this->Verify();
				return;
			default:
				$this->notification->addNotification(_t("The code was not valid"), __NOTIFICATION_TYPE_ERROR__);
				$this->Verify();
				return;
		}
	}
	# -------------------------------------------------------
	/**
	 * Email a code to user waiting to log in, when they don't have their authenticator app
	 */
	public function SendCode() {
		if (!caValidateCSRFToken($this->request, null, ['notifications' => $this->notification])) {
			$this->Verify();
			return;
		}
		if (!($pending = $this->request->getPendingMFALogin())) {
			$this->Verify();
			return;
		}
		switch(UserMFA::sendEmailCode(new ca_users((int)$pending['user_id']))) {
			case UserMFA::RESULT_OK:
				$this->notification->addNotification(_t("A code was sent to the email address on your account. Enter it below."), __NOTIFICATION_TYPE_INFO__);
				break;
			case UserMFA::RESULT_RATE_LIMITED:
				$this->notification->addNotification(_t("A code was sent recently. Please check your email or wait before requesting another."), __NOTIFICATION_TYPE_ERROR__);
				break;
			default:
				$this->notification->addNotification(_t("A code could not be sent by email. Use a recovery code or contact your administrator."), __NOTIFICATION_TYPE_ERROR__);
				break;
		}
		$this->Verify();
	}
	# -------------------------------------------------------
	/**
	 * Set up UI for newly logged in user and show welcome page or redirect
	 *
	 * @param string|null $redirect_url
	 */
	private function _loginSucceeded(?string $redirect_url) {
		//
		// Reset locale globals
		//
		global $g_ui_locale_id, $g_ui_locale, $g_ui_units_pref, $_, $_locale;
		$g_ui_locale_id = $this->request->user->getPreferredUILocaleID();			// get current UI locale as locale_id	 			(available as global)
		$g_ui_locale = $this->request->user->getPreferredUILocale();				// get current UI locale as locale string 			(available as global)
		$g_ui_units_pref = $this->request->user->getPreference('units');			// user's selected display units for measurements 	(available as global)

		if(!initializeLocale($g_ui_locale)) die("Error loading locale ".$g_ui_locale);
		MemoryCache::flush('translation');
		AppNavigation::clearMenuBarCache($this->request);	// want to clear menu bar on login

		// Notify the user of the good news
		$this->notification->addNotification(_t("You are now logged in"), __NOTIFICATION_TYPE_INFO__);

		// Jump to redirect if set
		if ($redirect_url) $this->redirect($redirect_url);
		$this->render('welcome_html.php');
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function Welcome() {
		AppNavigation::clearMenuBarCache($this->request);	// clear menu bar cache on welcome (stealth debugging tool)
		
		$this->render('welcome_html.php');
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function Logout() {
		$this->request->deauthenticate();
		
		AppNavigation::clearMenuBarCache($this->request);	// clear menu bar cache on logout just in case
		$this->notification->addNotification(_t("You are now logged out"), __NOTIFICATION_TYPE_INFO__);
		$this->view->setVar('notifications', $this->notification->getNotifications());
		$this->render('logged_out_html.php');
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function Forgot() {
		if(!AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_RESET_PASSWORDS__)) { $this->Login(); return; }

		$this->render('forgot_password_html.php');
	}
	# -------------------------------------------------------
	public function RequestPassword() {
		if(!AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_RESET_PASSWORDS__)) { $this->Login(); return; }
		if (caValidateCSRFToken($this->request, null, ['notifications' => $this->notification])) {
			$username = $this->getRequest()->getParameter('username', pString, null, ['legacyPurify' => true]);
			$t_user = new ca_users();

			if($t_user->load($username)) {
				$t_user->requestPasswordReset();
			} else {
				sleep(2);
			}
		}
		// render the same static view no matter if something was actually done.
		// otherwise you could figure out which user names exist and which don't
		$this->render('password_reset_instructions_html.php');
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function InitReset() {
		if(!AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_RESET_PASSWORDS__)) { $this->Login(); return; }

		$token = $this->getRequest()->getParameter('token',pString);
		$username = $this->getRequest()->getParameter('username', pString, null, ['legacyPurify' => true]);
		$t_user = new ca_users();

		$vb_render_form = false;
		if($t_user->load($username)) {
			if($t_user->isValidToken($token)) {
				$vb_render_form = true;
			}
		}

		$this->view->setVar('renderForm', $vb_render_form);
		$this->view->setVar('token', $token);
		$this->view->setVar('username', $username);

		$this->render('password_reset_form_html.php');
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function DoReset() {
		if(!AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_RESET_PASSWORDS__)) { $this->Login(); return; }
		if (!caValidateCSRFToken($this->request, null, ['notifications' => $this->notification])) {
			$this->Login();
			return;
		}

		$token = $this->getRequest()->getParameter('token',pString);
		$username = $this->getRequest()->getParameter('username', pString, null, ['legacyPurify' => true]);
		$t_user = new ca_users();

		$pw = $this->getRequest()->getParameter('password', pString, null, ['legacyPurify' => true]);
		$pw_check = $this->getRequest()->getParameter('password2', pString, null, ['legacyPurify' => true]);


		if($t_user->load($username)) {
			if($t_user->isValidToken($token)) {
				// no password match
				if($pw !== $pw_check) {

					$this->notification->addNotification(_t("Passwords did not match. Please try again."), __NOTIFICATION_TYPE_ERROR__);
					$this->view->setVar('notifications', $this->notification->getNotifications());

					$this->view->setVar('renderForm', true);
					$this->view->setVar('token', $token);
					$this->view->setVar('username', $username);

					$this->render('password_reset_form_html.php');
				} else {
					$t_user->set('password', $pw);
					$t_user->setMode(ACCESS_WRITE);
					$t_user->update();

					$this->notification->addNotification(_t("Password was successfully changed. You can now log in with your new password."), __NOTIFICATION_TYPE_INFO__);
					$this->view->setVar('notifications', $this->notification->getNotifications());

					$this->Login();
				}
			}
		}

	}
	# -------------------------------------------------------
	# Authentication callback handler
	# 	Passes control to authentication manager callback handler
	#	Authentication adapters for schemes like Okta can use this to 
	#	implement required control flow elements
	# -------------------------------------------------------
	/**
	 *
	 */
	public function callback() {
		try {
			AuthenticationManager::callback();
		} catch (Exception $e) {
			$this->notification->addNotification($e->getMessage(), __NOTIFICATION_TYPE_ERROR__);
			$this->view->setVar('notifications', $this->notification->getNotifications());
			$this->render('auth_error_html.php');
		}
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	private function _getRedirectUrl() {
		$host = $_SERVER['REQUEST_SCHEME'].'://'.$_SERVER['HTTP_HOST'];
		$redirect_url = $this->request->getParameter('redirect', pString, null, ['forcePurify' => true]) ?: caNavUrl($this->request, null, null, null);
		
		$redirect_url = preg_replace("![^A-Za-z0-9/:\?\._\*\+\-]+.*!", '', $redirect_url);
		if(!preg_match('!^'.preg_quote("{$host}/", '!').'!', $redirect_url)) {
			$redirect_url = null;
		}
		return $redirect_url;
	}
	# -------------------------------------------------------
}
