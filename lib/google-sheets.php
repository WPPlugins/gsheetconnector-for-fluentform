<?php

if (!defined('ABSPATH'))
    exit;

// The Google Sheets integration now talks to the REST API v4 directly via
// wp_remote_* (see add_row_feed / sheets_api_request), so the Google API PHP
// client library is intentionally not required here.
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Backward compatibility.
class GSC_FluentForm_GoogleSheet
{

    private $token;
    private $spreadsheet;
    private $worksheet;
    private static $instance;

    /**
     * GET GOOGLE CREDS
     *
     * @since 1.0.0
     */
    private static function creds()
    {
        // Stored encrypted since 1.1.3; plaintext from older versions passes through.
        return GSCFFF_Credential_Crypto::decrypt_array(
            is_multisite()
                ? get_site_option('gscfff_fluentform_free_api_creds')
                : get_option('gscfff_fluentform_free_api_creds')
        );
    }

    /**
     * Authenticate Google API using the authorization code.
     *
     * This method exchanges the provided OAuth authorization
     * code for an access token using the Google Client library.
     * It retrieves stored API credentials from the database,
     * initializes the Google client, and fetches the access token.
     *
     * The obtained token data is then saved for future API
     * requests to interact with Google Sheets and Google Drive.
     *
     * In case of an authentication error, the failure message
     * is logged using the plugin debug logger.
     *
     * @param string $access_code OAuth authorization code received from Google.
     *
     * @return void
     */

    public static function preauth($code)
    {
        try {
            $creds = self::creds();
            if (!$creds) return;

            $response = wp_remote_post(
                'https://oauth2.googleapis.com/token',
                [
                    'body' => [
                        'code'          => $code,
                        'client_id'     => $creds['client_id_web'],
                        'client_secret' => $creds['client_secret_web'],
                        'redirect_uri'  => 'https://oauth.gsheetconnector.com/auth-api.php',
                        'grant_type'    => 'authorization_code'
                    ]
                ]
            );
            if (is_wp_error($response)) {
                return false;
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);
            if (!is_array($body)) {
                $body = [];
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);


            if (empty($body['access_token'])) {
                self::updateToken($body);
                return false;
            }

            self::updateToken($body);
            return true;
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('[Auth Exception]. ' . $e->getMessage());
            throw new LogicException('Auth error: ' . esc_html($e->getMessage()));
        }
    }
    /**
     * GET GOOGLE USER EMAIL FROM ACCESS TOKEN
     *
     * This method retrieves the authenticated Google user's email address
     * using the provided OAuth access token.
     *
     * Workflow:
     * 1. Validate access token exists
     * 2. Send request to Google UserInfo API
     * 3. Decode API response
     * 4. Extract and return user email if available
     *
     * If the request fails or email is not found, an empty string is returned.
     *
     * @since 1.0.0
     * @param string $token Google OAuth access token
     * @return string User email or empty string on failure
     */

    private function get_google_user_email($token)
    {
        try {
            if (!$token) {
                return '';
            }

            $response = wp_remote_get(
                'https://www.googleapis.com/oauth2/v2/userinfo',
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $token
                    ]
                ]
            );

            if (is_wp_error($response)) {
                return '';
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);

            if (!empty($body['email'])) {
                return $body['email'];
            }

            return '';
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
                __METHOD__ . " Error in fetching user info: \n " . $e->getMessage()
            );
            return false;
        }
    }
    /**
     * avd_googlesheet_pro::gsheet_print_google_account_email
     *
     * Retrieve the connected Google account email automatically.
     * This function authenticates with Google and fetches the
     * authorized account email, then stores it in WordPress options.
     *
     * @since 3.1
     *
     * @return string|bool Google account email on success, false on failure.
     */

    public function gsheet_print_google_account_email()
    {
        // P1: request-static cache — never resolve the email more than once per
        // request, even if several UI components ask for it during one render.
        static $request_cache = null;
        if (null !== $request_cache) {
            return $request_cache;
        }

        // P1: persistent cache — only successful lookups are cached (never cache
        // failed API responses). This avoids a blocking Google userinfo call on
        // every admin render once the cache is warm.
        $cached_email = get_transient('gscfff_connected_email');
        if (is_string($cached_email) && '' !== $cached_email) {
            $request_cache = $cached_email;
            return $cached_email;
        }

        try {

            $token = $this->token();

            if (!$token) {

                $this->maybe_update_email_option('');

                $request_cache = false;
                return false;
            }

            $email = $this->get_google_user_email($token);

            if (empty($email)) {

                $auth_method = get_option(
                    'gscfff_fluentform_manual_setting',
                    '0'
                );

                if ($auth_method === '0') {

                    $this->maybe_update_email_option('');

                    if (class_exists('gsff_error_logs')) {

                        gsff_error_logs::log_to_db(
                            'Google_User_Email_Empty',
                            403,
                            'Google user email could not be retrieved (Existing Method)',
                            [
                                'error_type' => 'connected_email_empty',
                                'authentication_method' => 'Existing',
                                'message' => 'Failed to retrieve the connected Google account email address.',
                            ]
                        );
                    }
                }

                $request_cache = false;
                return false;
            }

            // Success: cache the value and only touch the DB when it changed.
            set_transient('gscfff_connected_email', $email, DAY_IN_SECONDS);
            $this->maybe_update_email_option($email);

            $request_cache = $email;
            return $email;
        } catch (Exception $e) {

            // Do not cache failures; keep the stored option in sync only if it changed.
            $this->maybe_update_email_option('');

            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
                __METHOD__ .
                    ' Error fetching email: ' .
                    $e->getMessage()
            );

            $request_cache = false;
            return false;
        }
    }

    /**
     * Update the stored connected-email option only when the value changed.
     *
     * Avoids a redundant DB write on every admin render (P1).
     *
     * @since 1.1.2
     * @param string $email Email to persist ('' clears it).
     * @return void
     */
    private function maybe_update_email_option($email)
    {
        if (get_option('gscfff_fluentform_email_account') !== $email) {
            update_option('gscfff_fluentform_email_account', $email, false);
        }
    }
    /**
     * GET ACCESS TOKEN
     *
     * @since 1.0.0
     */

    private function token()
    {
        try {
            // Stored encrypted since 1.1.3; plaintext from older versions passes through.
            $tokenJson = GSCFFF_Credential_Crypto::decrypt(get_option('gscfff_fluentform_token'));
            $tokenData = json_decode((string) $tokenJson, true);

            if (empty($tokenData)) {
                return false;
            }


            if (!isset($tokenData['expire'])) {

                update_option('gscfff_fluentform_email_account', '');

                return false;
            }

            if (time() > intval($tokenData['expire'])) {

                $newToken = $this->refresh($tokenData);

                if (!empty($newToken['access_token'])) {

                    self::updateToken($newToken);

                    return $newToken['access_token'];
                }

                update_option('gscfff_fluentform_email_account', '');

                return false;
            }

            return $tokenData['access_token'];
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
                "Error in getting auto token " . $e->getMessage()
            );
        }
    }
    /**
     * REFRESH ACCESS TOKEN USING GOOGLE OAUTH
     *
     * This function refreshes the expired OAuth access token using the stored refresh token.
     * It calls Google's OAuth token endpoint and updates the WordPress option with the new token data.
     *
     * Steps:
     * 1. Validate refresh token exists
     * 2. Get client credentials
     * 3. Send request to Google OAuth API
     * 4. Validate response
     * 5. Store new access token + expiry time in database
     * 6. Return new access token
     *
     * @since 1.0.0
     */

    private function refresh($token)
    {
        try {
            if (empty($token['refresh_token'])) {
                return false;
            }
            $creds = self::creds();

            $response = wp_remote_post(
                'https://oauth2.googleapis.com/token',
                [
                    'body' => [
                        'client_id'     => $creds['client_id_web'],
                        'client_secret' => $creds['client_secret_web'],
                        'refresh_token' => $token['refresh_token'] ?? '',
                        'grant_type'    => 'refresh_token'
                    ]
                ]
            );
            if (is_wp_error($response)) {
                return false;
            }
            $body = json_decode(wp_remote_retrieve_body($response), true);


            if (!empty($body['access_token'])) {
                $body['refresh_token'] = $token['refresh_token'];
            }

            return $body;
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log("Refresh Auto Token fail! - " . $e->getMessage());
        }
    }
    /**
     * Store and update Google OAuth token for manual authentication.
     *
     * This function saves the token data returned by Google OAuth
     * and validates the permission scopes before storing them
     * in WordPress options.
     *
     * @since 3.0
     *
     * @param array $tokenData Google OAuth token data.
     *
     * @return void
     */

    public static function updateToken($tokenData)
    {

        // Invalid token response
        if (empty($tokenData['access_token'])) {

            update_option('gscfff_fluentform_email_account', '');

            update_option(
                'gscfff_fluentform_token',
                GSCFFF_Credential_Crypto::encrypt(wp_json_encode($tokenData)),
                false
            );

            if (class_exists('gsff_error_logs')) {

                gsff_error_logs::log_to_db(
                    'Google_Access_Token_Invalid_Existing',
                    403,
                    'Google access token is invalid or expired (Existing Method)',
                    [
                        'error_type' => 'invalid_token',
                        'authentication_method' => 'Existing',
                        'message' => 'Authentication failed. The stored Google access token is invalid, expired, or refresh token is no longer valid. Please re-authenticate your Google account.',
                    ]
                );
            }

            return;
        }

        if (isset($tokenData['expires_in'])) {
            $tokenData['expire'] = time() + intval($tokenData['expires_in']);
        }

        try {
            if (isset($tokenData['scope'])) {
                $permission = explode(" ", $tokenData['scope']);
                if ((in_array("https://www.googleapis.com/auth/drive.metadata.readonly", $permission) || in_array('https://www.googleapis.com/auth/drive.file', $permission)) && (in_array('https://www.googleapis.com/auth/spreadsheets', $permission))) {
                    update_option('gscfff_fluentform_verify', 'valid');
                } else {

                    update_option('gscfff_fluentform_verify', 'invalid');
                    $verify = get_option('gscfff_fluentform_verify');

                    // Log permission error to error logs
                    if (class_exists('gsff_error_logs')) {
                        gsff_error_logs::log_to_db(
                            'Google_Auth_Permission_Error',
                            403,
                            'Google Drive and Google Sheets permissions not granted',
                            [
                                'error_type' => 'Missing Permissions',
                                'message' => 'User did not grant Google Drive and/or Google Sheets permissions during OAuth authentication',
                                'granted_scopes' => $tokenData['scope'] ?? '',
                                'required_drive_scope' => 'https://www.googleapis.com/auth/drive.file OR https://www.googleapis.com/auth/drive.metadata.readonly',
                                'required_sheets_scope' => 'https://www.googleapis.com/auth/spreadsheets',
                            ]
                        );
                    }
                }
            }
            $tokenJson = wp_json_encode($tokenData);
            // Non-autoloaded storage for the sensitive token value (SEC-I1).
            update_option('gscfff_fluentform_token', GSCFFF_Credential_Crypto::encrypt($tokenJson), false);
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log($e->getMessage());
            return;
        }
    }
    /**
     * AUTHENTICATE GOOGLE CLIENT FOR API ACCESS
     *
     * This method handles authentication for Google API access by retrieving
     * a valid access token using the configured authentication method.
     *
     * Supported authentication modes:
     * 1. Manual OAuth authentication (client ID/secret based token)
     * 2. Service Account authentication (JSON credentials based token)
     * 3. Default OAuth authentication (plugin-managed token system)
     *
     * The method:
     * - Retrieves a valid access token from the active authentication flow
     * - Ensures token is refreshed automatically if required (handled internally)
     * - Returns the valid token for API usage
     *
     * If authentication fails, the error is logged and false is returned.
     *
     * @since 1.0.0
     * @return string|false Valid access token or false on failure
     */

    public function auth()
    {
        try {
            $token = $this->get_active_token();

            if (!$token) {
                return false;
            }

            return $token;
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
                __METHOD__ . " Error in Auth: \n " . $e->getMessage()
            );
            return false;
        }
    }
    /**
     * Get the active Google API access token based on selected auth mode
     *
     * Modes:
     * 1 = Manual OAuth Token
     * 2 = Service Account
     * Default = Existing/Auto token method
     * @since 1.0.0
     */

    public function get_active_token()
    {
        try {
            $mode = get_option('gscfff_fluentform_manual_setting');

            if ($mode == '2') {
                return;
            }

            if ($mode == '1') {
                return;
            }

            return $this->token();
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
                __METHOD__ . " Error in Getting token: \n " . $e->getMessage()
            );
            return false;
        }
    }
    /**
     * Set the active Google Spreadsheet ID.
     *
     * This method assigns the spreadsheet ID that will be used
     * for performing Google Sheets API operations such as
     * reading or writing data.
     *
     * @param string $id Google Spreadsheet ID.
     *
     * @return void
     */

    public function setSpreadsheetId($id)
    {
        $this->spreadsheet = $id;
    }

    /**
     * Retrieve the active Google Spreadsheet ID.
     *
     * This method returns the currently stored spreadsheet ID
     * used by the plugin for Google Sheets operations.
     *
     * @return string|null Returns the spreadsheet ID if set.
     */

    public function getSpreadsheetId()
    {

        return $this->spreadsheet;
    }

    /**
     * Set the worksheet (tab) ID of the spreadsheet.
     *
     * This method assigns the specific worksheet or tab
     * inside the Google Spreadsheet where the data
     * operations will be performed.
     *
     * @param string|int $id Worksheet or tab identifier.
     *
     * @return void
     */

    public function setWorkTabId($id)
    {
        $this->worksheet = $id;
    }

    /**
     * Retrieve the worksheet (tab) ID.
     *
     * This method returns the currently stored worksheet
     * or tab identifier associated with the spreadsheet.
     *
     * @return string|int|null Returns the worksheet ID if set.
     */

    public function getWorkTabId()
    {
        return $this->worksheet;
    }

    /**
     * Append a row to a Google Sheet tab using the Google Sheets REST API v4.
     *
     * This deliberately uses wp_remote_* (REST) instead of the Google API PHP
     * client, so the plugin carries no heavy vendored dependency and works on a
     * standalone install. Every failure path is logged (never silent), and
     * transient errors are retried with a bounded backoff.
     *
     * @since 1.0.0
     * @param string $spreadsheet_id Google Spreadsheet ID.
     * @param string $sheet_title    Fallback tab (worksheet) title from the feed.
     * @param array  $data           Associative array of label => value.
     * @param bool   $append         Reserved for API/back-compat; append is always used.
     * @return bool True on success, false on any failure.
     */
    public function add_row_feed($spreadsheet_id, $sheet_title, $data, $append = true)
    {
        try {

            $token = $this->get_active_token();
            if (!$token) {
                GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
                    '[GSheet] Append aborted: no valid Google access token.'
                );
                return false;
            }

            $worksheet_id = (string) $this->getWorkTabId();
            $base         = 'https://sheets.googleapis.com/v4/spreadsheets/';

            // 1. Resolve the target tab title from its gid (sheetId) — cached (P2).
            $target_title = $this->get_cached_tab_title($spreadsheet_id, $worksheet_id, $token);

            // Fall back to the tab title saved on the feed.
            if ('' === $target_title) {
                $target_title = (string) $sheet_title;
            }

            if ('' === $target_title) {
                GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
                    '[GSheet] Append aborted: could not resolve a tab for gid ' . $worksheet_id . '.'
                );
                return false;
            }

            // 2. Read the header row (row 1) of the target tab — always live, so
            //    columns added/reordered in Google Sheets are picked up at once.
            $headers = $this->get_header_row($spreadsheet_id, $worksheet_id, $target_title, $token);

            if (empty($headers)) {
                GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
                    '[GSheet] Append aborted: header row is empty/unavailable in tab "' . $target_title . '".'
                );
                return false;
            }

            // 3. Deterministic (exact, collision-free) header -> value matching.
            $insert_data = $this->map_row_to_headers($headers, $data);

            // 4. Append the row.
            $append_url = $base . rawurlencode($spreadsheet_id) . '/values/' . rawurlencode($target_title)
                . ':append?valueInputOption=USER_ENTERED&insertDataOption=INSERT_ROWS';

            $result = $this->sheets_api_request(
                'POST',
                $append_url,
                $token,
                array('values' => array($insert_data))
            );

            return (false !== $result);
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('[GSheet] Error appending data: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Map submission data onto the sheet's header row using deterministic
     * matching (exact match on a normalized key). No fuzzy/substring matching,
     * so similarly named fields can never collide. Unmatched headers become an
     * empty cell; the first occurrence of a normalized key wins.
     *
     * @since 1.1.1
     * @param array $headers Header cells from row 1.
     * @param array $data    Associative array of label => value.
     * @return array Ordered row values aligned to $headers.
     */
    private function map_row_to_headers($headers, $data)
    {
        $normalize = static function ($str) {
            return strtolower(preg_replace('/[^a-z0-9]/', '', trim((string) $str)));
        };

        // Build a normalized lookup; first occurrence wins (deterministic).
        $lookup = array();
        foreach ($data as $key => $val) {
            $norm = $normalize($key);
            if ('' === $norm || array_key_exists($norm, $lookup)) {
                continue;
            }
            $lookup[$norm] = is_array($val) ? implode(', ', $val) : (string) $val;
        }

        $row = array();
        foreach ($headers as $header) {
            $norm  = $normalize($header);
            $row[] = ('' !== $norm && array_key_exists($norm, $lookup)) ? $lookup[$norm] : '';
        }

        return $row;
    }

    /**
     * Transient key for a spreadsheet's gid => tab-title map (P2).
     *
     * @since 1.1.2
     * @param string $spreadsheet_id Spreadsheet ID.
     * @return string
     */
    private static function meta_cache_key($spreadsheet_id)
    {
        return 'gscfff_sheet_meta_' . md5((string) $spreadsheet_id);
    }

    /**
     * Transient key for a specific tab's header row (P2).
     *
     * @since 1.1.2
     * @param string $spreadsheet_id Spreadsheet ID.
     * @param string $worksheet_id   Tab gid.
     * @return string
     */
    private static function headers_cache_key($spreadsheet_id, $worksheet_id)
    {
        return 'gscfff_sheet_hdr_' . md5((string) $spreadsheet_id . '|' . (string) $worksheet_id);
    }

    /**
     * Resolve a tab title from its gid, caching the spreadsheet's tab map for
     * 12 hours so repeated submissions do not re-fetch metadata (P2). Only
     * successful lookups are cached.
     *
     * @since 1.1.2
     * @param string $spreadsheet_id Spreadsheet ID.
     * @param string $worksheet_id   Tab gid.
     * @param string $token          OAuth access token.
     * @return string Tab title, or '' if unresolved.
     */
    private function get_cached_tab_title($spreadsheet_id, $worksheet_id, $token)
    {
        $key = self::meta_cache_key($spreadsheet_id);
        $map = get_transient($key);

        if (!is_array($map)) {
            $meta = $this->sheets_api_request(
                'GET',
                'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($spreadsheet_id)
                    . '?fields=sheets.properties(sheetId,title)',
                $token
            );

            if (false === $meta) {
                return ''; // Do not cache a failed lookup.
            }

            $map = array();
            if (!empty($meta['sheets']) && is_array($meta['sheets'])) {
                foreach ($meta['sheets'] as $sheet) {
                    $props = isset($sheet['properties']) ? $sheet['properties'] : array();
                    if (isset($props['sheetId'])) {
                        $map[(string) $props['sheetId']] = isset($props['title']) ? $props['title'] : '';
                    }
                }
            }

            set_transient($key, $map, 12 * HOUR_IN_SECONDS);
        }

        return isset($map[$worksheet_id]) ? (string) $map[$worksheet_id] : '';
    }

    /**
     * Fetch a tab's header row (row 1) live on every call.
     *
     * Previously cached for 12 hours, which silently misaligned every appended
     * row whenever a column was added or reordered in Google Sheets.
     *
     * @since 1.1.2
     * @param string $spreadsheet_id Spreadsheet ID.
     * @param string $worksheet_id   Tab gid (used to purge any legacy cache entry).
     * @param string $tab_title      Tab title (used for the A1 range).
     * @param string $token          OAuth access token.
     * @return array Header cells (empty array if unavailable).
     */
    private function get_header_row($spreadsheet_id, $worksheet_id, $tab_title, $token)
    {
        // Deliberately NOT cached. The header row decides which column each
        // value lands in, so a stale copy does not merely cost freshness — it
        // silently writes every value into the wrong column. Header edits are
        // made in Google Sheets, where the plugin has no way to learn about
        // them, so the only safe read is a live one. Cost is a single-row GET.
        $resp = $this->sheets_api_request(
            'GET',
            'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($spreadsheet_id)
                . '/values/' . rawurlencode($tab_title . '!1:1'),
            $token
        );

        if (false === $resp || empty($resp['values'][0]) || !is_array($resp['values'][0])) {
            return array();
        }

        // Drop any previously cached row so upgrades cannot resurrect a stale layout.
        delete_transient(self::headers_cache_key($spreadsheet_id, $worksheet_id));

        return $resp['values'][0];
    }

    /**
     * Invalidate cached metadata/headers for a spreadsheet (and optionally a
     * specific tab). Call this when a feed's sheet configuration changes so the
     * next submission picks up the new tab/headers (P2).
     *
     * @since 1.1.2
     * @param string      $spreadsheet_id Spreadsheet ID.
     * @param string|null $worksheet_id   Tab gid, or null to only clear metadata.
     * @return void
     */
    public static function clear_sheet_cache($spreadsheet_id, $worksheet_id = null)
    {
        if (empty($spreadsheet_id)) {
            return;
        }

        delete_transient(self::meta_cache_key($spreadsheet_id));

        if (null !== $worksheet_id && '' !== (string) $worksheet_id) {
            delete_transient(self::headers_cache_key($spreadsheet_id, $worksheet_id));
        }
    }

    /**
     * Perform a Google Sheets REST API request with a timeout and bounded retry
     * on transient failures (network errors, HTTP 429 and 5xx). Non-retryable
     * client errors fail fast. All failures are logged so nothing fails silently.
     *
     * @since 1.1.1
     * @param string     $method      GET|POST.
     * @param string     $url         Full endpoint URL.
     * @param string     $token       OAuth bearer token.
     * @param array|null $body        JSON body for POST requests.
     * @param int        $max_retries Retries after the first attempt.
     * @return array|false Decoded JSON body (array) on success, false on failure.
     */
    private function sheets_api_request($method, $url, $token, $body = null, $max_retries = 2)
    {
        $args = array(
            'method'  => $method,
            'timeout' => 15,
            'headers' => array(
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
            ),
        );

        if (null !== $body) {
            $args['body'] = wp_json_encode($body);
        }

        $attempt   = 0;
        $last_note = '';

        do {
            $response = wp_remote_request($url, $args);

            if (is_wp_error($response)) {
                $last_note = $response->get_error_message();
            } else {
                $code = (int) wp_remote_retrieve_response_code($response);
                $raw  = wp_remote_retrieve_body($response);

                if ($code >= 200 && $code < 300) {
                    $decoded = json_decode($raw, true);
                    return is_array($decoded) ? $decoded : array();
                }

                // Non-retryable client errors (except 429) fail fast.
                if ($code < 500 && 429 !== $code) {
                    GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
                        '[GSheet] API ' . $method . ' ' . $code . ': ' . wp_strip_all_tags($raw)
                    );
                    return false;
                }

                $last_note = 'HTTP ' . $code . ' ' . wp_strip_all_tags($raw);
            }

            $attempt++;
            if ($attempt <= $max_retries) {
                // Bounded linear backoff (200ms, 400ms) to limit request latency.
                usleep($attempt * 200000);
            }
        } while ($attempt <= $max_retries);

        GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
            '[GSheet] API ' . $method . ' failed after ' . ($max_retries + 1) . ' attempts: ' . $last_note
        );

        return false;
    }
}
