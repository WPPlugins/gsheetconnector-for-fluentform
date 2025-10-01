<?php

if (!defined('ABSPATH'))
    exit;

include_once(plugin_dir_path(__FILE__) . 'vendor/autoload.php');
use Google\Service\Oauth2;

class GSC_FluentForm_GoogleSheet
{

    private $token;
    private $spreadsheet;
    private $worksheet;
    private static $instance;


    /**
     * Class constructor.
     *
     * Currently empty, used for initializing the class if needed later.
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function __construct()
    {
    }

    /**
     * Set the Google_Client instance.
     *
     * Stores the provided Google_Client object in a static property.
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public static function setInstance(Google_Client $instance = null)
    {
        self::$instance = $instance;
    }

    /**
     * Get the stored Google_Client instance.
     *
     * Returns the instance if set, otherwise throws an exception.
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public static function getInstance()
    {
        if (is_null(self::$instance)) {
            throw new LogicException("Invalid Client");
        }

        return self::$instance;
    }

    /**
     * Check access to a Google Sheet by its ID.
     *
     * Tries to fetch the sheet; returns status and message based on result.
     *
     * @param string $sheet_id Google Sheet ID
     * @return array Status and message indicating access result
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function check_sheet_access($sheet_id)
    {
        try {
            $client = self::getInstance();
            // Check if Spreadsheet is accessible
            $sheetsService = new Google_Service_Sheets($client);
            $spreadsheet = $sheetsService->spreadsheets->get($sheet_id);


            // If no exception thrown, sheet is accessible
            return [
                'status' => true,
                'message' => 'Sheet is accessible with the given ID.'
            ];
        } catch (Exception $e) {
            return [
                'status' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Pre-authorize and fetch access token using the authorization code.
     *
     * Sets up Google_Client with proper credentials, exchanges auth code for token,
     * and stores the access token.
     *
     * @param string $access_code Authorization code from Google OAuth
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public static function preauth($access_code)
    {
        // Fetch API creds
        if (is_multisite()) {
            // Fetch API creds
            $api_creds = get_site_option('gscfff_fluentform_free_api_creds');
        } else {
            // Fetch API creds
            $api_creds = get_option('gscfff_fluentform_free_api_creds');
        }

        $newClientSecret = get_option('gscfff_is_new_client_secret_fluentform_gscfree');
        $clientId = ($newClientSecret == 1) ? $api_creds['client_id_web'] : $api_creds['client_id_desk'];
        $clientSecret = ($newClientSecret == 1) ? $api_creds['client_secret_web'] : $api_creds['client_secret_desk'];

        $client = new Google_Client();
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri('https://oauth.gsheetconnector.com/auth-api.php');
        $client->setScopes(Google_Service_Sheets::SPREADSHEETS);
        $client->setScopes(Google_Service_Drive::DRIVE_FILE);
        $client->setScopes(Google_Service_Oauth2::USERINFO_EMAIL);
        $client->setAccessType('offline');
        $client->fetchAccessTokenWithAuthCode($access_code);
        $tokenData = $client->getAccessToken();
        self::updateToken($tokenData);
    }

    /**
     * Update and store the access token in WordPress options.
     *
     * Calculates token expiry, verifies required scopes, and saves token data.
     * Logs error if token update fails.
     *
     * @param array $tokenData Access token data from Google
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public static function updateToken($tokenData)
    {
        $expires_in = isset($tokenData['expires_in']) ? intval($tokenData['expires_in']) : 0;
        $tokenData['expire'] = time() + $expires_in;
        try {
            if (isset($tokenData['scope'])) {
                $permission = explode(" ", $tokenData['scope']);
                if ((in_array("https://www.googleapis.com/auth/drive.metadata.readonly", $permission) || in_array('https://www.googleapis.com/auth/drive.file', $permission)) && (in_array('https://www.googleapis.com/auth/spreadsheets', $permission))) {
                    $s = update_option('gscfff_fluentform_verify', 'valid');
                } else {
                    // update_option('gs_verify', 'Something went wrong! It looks you have not given the permission of Google Drive and Google Sheets from your google account.Please Deactivate Auth and Re-Authenticate again with the permissions.');
                    update_option('gscfff_fluentform_verify', 'invalid-auth');
                }
            }
            $tokenJson = json_encode($tokenData);
            update_option('gscfff_fluentform_token', $tokenJson);
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log("Token write fail! - " . $e->getMessage());
        }
    }

    /**
     * Authenticate and initialize the Google_Client instance.
     *
     * Handles both service account and OAuth2 authentication methods.
     * Loads saved tokens or service account credentials, sets scopes,
     * and refreshes the access token if needed.
     *
     * @access public
     * @since 1.0.0 Initial version
     *
     * @throws LogicException If authentication fails or credentials are missing/invalid.
     */

    public function auth()
    {
        $auth_method = get_option('gscfff_fluentform_auth_method', 'auto'); // 'auto', 'manual', or 'service'
        $tokenData = [];

        try {
            $client = new Google_Client();
            $client->setScopes([
                Google_Service_Sheets::SPREADSHEETS,
                Google_Service_Drive::DRIVE_FILE,
                Google_Service_Oauth2::USERINFO_EMAIL,
            ]);
            $client->setAccessType('offline');

            if ($auth_method === 'service') {
                // SERVICE ACCOUNT AUTH
                $json_key = get_option('gscfff_fluentform_service_account_json');
                if (empty($json_key)) {
                    throw new LogicException("Service account JSON not found.");
                }

                $decoded = json_decode($json_key, true);
                if (json_last_error() !== JSON_ERROR_NONE || empty($decoded['client_email'])) {
                    throw new LogicException("Invalid service account JSON.");
                }

                $client->setAuthConfig($decoded);
                GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('[Auth] Service account auth loaded.');

            } else {
                $maunal_setting = get_option('gscfff_fluentform_manual_setting') != "" ? get_option('gscfff_fluentform_manual_setting') : '0';

                if ($maunal_setting == '1')
                    // $tokenData = json_decode(get_option('fluentform_token_manual'), true);
                    // else
                    $tokenData = json_decode(get_option('gscfff_fluentform_token'), true);


                $tokenData = json_decode(get_option('gscfff_fluentform_token'), true);
                if (!isset($tokenData['refresh_token']) || empty($tokenData['refresh_token'])) {
                    throw new LogicException("Auth, Invalid OAuth2 access token");
                    exit();
                }

                if (is_multisite()) {
                    // Fetch API creds
                    $api_creds = get_site_option('gscfff_fluentform_free_api_creds');
                } else {
                    // Fetch API creds
                    $api_creds = get_option('gscfff_fluentform_free_api_creds');
                }

                $newClientSecret = get_option('gscfff_is_new_client_secret_fluentform_gscfree');
                $clientId = ($newClientSecret == 1) ? $api_creds['client_id_web'] : $api_creds['client_id_desk'];
                $clientSecret = ($newClientSecret == 1) ? $api_creds['client_secret_web'] : $api_creds['client_secret_desk'];

                $client = new Google_Client();
                $client->setClientId($clientId);
                $client->setClientSecret($clientSecret);

                $client->setScopes(Google_Service_Sheets::SPREADSHEETS);
                $client->setScopes(Google_Service_Drive::DRIVE_FILE);
                $client->setScopes(Google_Service_Oauth2::USERINFO_EMAIL);
                $client->refreshToken($tokenData['refresh_token']);
                $client->setAccessType('offline');
                GSC_FluentForm_GoogleSheet::updateToken($tokenData);
                self::setInstance($client);
                GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('[Auth] Auto auth loaded.');

            }

            self::setInstance($client);
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('[Auth] Google_Client initialized.');

        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('[Auth Exception]. ' . $e->getMessage());
            throw new LogicException('Auth error: ' . esc_html($e->getMessage()));
        }
    }

    /**
     * Set the Google Spreadsheet ID.
     *
     * @param string $id Spreadsheet ID
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function setSpreadsheetId($id)
    {
        $this->spreadsheet = $id;
    }

    /**
     * Get the current Google Spreadsheet ID.
     *
     * @return string Spreadsheet ID
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function getSpreadsheetId()
    {

        return $this->spreadsheet;
    }

    /**
     * Set the worksheet (tab) ID of the Google Spreadsheet.
     *
     * @param string|int $id Worksheet ID
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function setWorkTabId($id)
    {
        $this->worksheet = $id;
    }

    /**
     * Get the current worksheet (tab) ID of the Google Spreadsheet.
     *
     * @return string|int Worksheet ID
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function getWorkTabId()
    {
        return $this->worksheet;
    }

    /**
     * Append a row of data to the specified Google Sheet.
     *
     * Matches worksheet by ID, normalizes headers and data keys,
     * prepares a new row, and appends it using Google Sheets API.
     *
     * @param string $spreadsheet_id Google Spreadsheet ID
     * @param string $sheet_title Sheet (tab) title
     * @param array $data Key-value pairs of row data to insert
     * @param bool $append Whether to append (default: true)
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function add_row_feed($spreadsheet_id, $sheet_title, $data, $append = true)
    {
        try {
            $client = self::getInstance();
            $service = new Google_Service_Sheets($client);
            $work_sheets = $service->spreadsheets->get($spreadsheet_id)->getSheets();

            // Normalize: lowercase + remove non-alphanumerics
            $normalize_string = function ($str) {
                return strtolower(preg_replace('/[^a-z0-9]/', '', $str));
            };

            if (!empty($work_sheets) && !empty($data)) {
                foreach ($work_sheets as $sheet) {
                    $properties = $sheet->getProperties();
                    $sheet_id = $properties->getSheetId();
                    $worksheet_id = $this->getWorkTabId();

                    if ($sheet_id == $worksheet_id) {
                        // Get header row (1st row)
                        $worksheetCell = $service->spreadsheets_values->get($spreadsheet_id, $sheet_title . '!1:1');
                        if (!isset($worksheetCell->values[0])) {
                            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('[GSheet] No headers found in sheet: ' . $sheet_title);
                            return;
                        }

                        $headers = $worksheetCell->values[0];
                        // Normalize input data keys
                        $normalized_data_keys = [];
                        foreach ($data as $key => $val) {
                            $norm_key = $normalize_string($key);
                            $normalized_data_keys[$norm_key] = is_array($val) ? implode(', ', $val) : $val;
                        }
                        // Prepare normalized header map
                        $header_map = [];
                        foreach ($headers as $header) {
                            $header_map[$normalize_string($header)] = $header;
                        }

                        // Prepare row to insert
                        $insert_data = [];
                        foreach ($headers as $header) {
                            $norm_header = $normalize_string($header);
                            $insert_data[] = $normalized_data_keys[$norm_header] ?? '';
                        }
                        // Append to sheet
                        $valueRange = new Google_Service_Sheets_ValueRange();
                        $valueRange->setValues([$insert_data]);

                        $params = [
                            'valueInputOption' => 'USER_ENTERED',
                            'insertDataOption' => 'INSERT_ROWS'
                        ];

                        $service->spreadsheets_values->append(
                            $spreadsheet_id,
                            $sheet_title,
                            $valueRange,
                            $params
                        );
                    }
                }
            }
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log("[GSheet] Error appending data: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Append a row of data to the selected worksheet in the Google Sheet.
     *
     * Matches the worksheet by ID, maps the data to headers,
     * and appends it as a new row using the Google Sheets API.
     *
     * @param array $data Key-value pair data to insert
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function add_row($data)
    {
        try {
            $client = self::getInstance();
            $service = new Google_Service_Sheets($client);
            $spreadsheetId = $this->getSpreadsheetId();
            $work_sheets = $service->spreadsheets->get($spreadsheetId);

            if (!empty($work_sheets) && !empty($data)) {
                foreach ($work_sheets as $sheet) {
                    $properties = $sheet->getProperties();

                    $sheet_id = $properties->getSheetId();
                    $worksheet_id = $this->getWorkTabId();

                    if ($sheet_id == $worksheet_id) {
                        $worksheet_id = $properties->getTitle();
                        $worksheetCell = $service->spreadsheets_values->get($spreadsheetId, $worksheet_id . '!1:1');

                        $insert_data = array();
                        if (isset($worksheetCell->values[0])) {
                            $insert_data_index = 0;
                            foreach ($worksheetCell->values[0] as $k => $name) {
                                if ($insert_data_index == 0) {
                                    if (isset($data[$name]) && $data[$name] != '') {
                                        $insert_data[] = $data[$name];
                                    } else {
                                        $insert_data[] = '';
                                    }
                                } elseif (isset($data[$name]) && $data[$name] != '') {
                                    $insert_data[] = $data[$name];
                                } else {
                                    $insert_data[] = '';
                                }
                                ++$insert_data_index;
                            }
                        }
                        $range_new = $worksheet_id;

                        // Create the value range Object
                        $valueRange = new Google_Service_Sheets_ValueRange();

                        // set values of inserted data
                        $valueRange->setValues(array('values' => $insert_data));

                        // Add two values
                        // Then you need to add configuration
                        $conf = array('valueInputOption' => 'USER_ENTERED');

                        // append the spreadsheet(add new row in the sheet)
                        $result = $service->spreadsheets_values->append($spreadsheetId, $range_new, $valueRange, $conf);
                    }
                }
            }
        } catch (Exception $e) {
            return null;
            exit();
        }
    }

    /**
     * Authenticate and fetch the connected Google account email.
     *
     * Stores the email in the options table if retrieved successfully.
     *
     * @return string|null Google account email or fallback message
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function gsheet_print_google_account_email()
    {
        try {
            $gscfff_google_sheet = new GSC_FluentForm_GoogleSheet();
            $s = $gscfff_google_sheet->auth();

            $email = $gscfff_google_sheet->gsheet_get_google_account_email();


            if ($email) {
                update_option('gscfff_fluentform_email_account', $email);
            }

            return $email ?: 'Email not retrieved';
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('Google Account Email Fetch Error: ' . $e->getMessage());
            // return 'Error fetching email';
        }
    }

    /**
     * Get the email of the connected Google account.
     *
     * Uses the Google OAuth2 service to fetch user info and return the email.
     *
     * @return string Email address or empty string if not found
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    // public function gsheet_get_google_account_email()
    // {
    //     $gscfff_google_account = $this->gsheet_get_google_account();

    //     if ($gscfff_google_account) {
    //         return $gscfff_google_account->email;
    //     } else {
    //         return "";
    //     }
    // }
    public function gsheet_get_google_account_email()
    {

        $gscfff_google_account = $this->gsheet_get_google_account();

        if ($gscfff_google_account && isset($gscfff_google_account->email)) {
            return $gscfff_google_account->email;
        }

        return "";
    }

    /**
     * Get the Google account information of the authenticated user.
     *
     * Uses the Google OAuth2 service to fetch user info.
     *
     * @return object|false User info object or false on failure
     *
     * @access public
     * @since 1.0.0 Initial version
     */
    public function gsheet_get_google_account()
    {
        try {
            $client = $this->getInstance();

            if (!$client) {
                return false;
            }

            // Updated namespace
            $service = new Oauth2($client);

            // Fetch user info
            $userInfo = $service->userinfo->get();

            return $userInfo;
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
                __METHOD__ . " Error in fetching user info: \n " . $e->getMessage()
            );
            return false;
        }
    }

    // public function gsheet_get_google_account()
    // {

    //     try {
    //         $client = $this->getInstance();

    //         if (!$client) {
    //             return false;
    //         }

    //         $service = new Google_Service_Oauth2($client);
    //         $user = $service->userinfo->get();
    //     } catch (Exception $e) {
    //         GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(__METHOD__ . " Error in fetching user info: \n " . $e->getMessage());
    //         return false;
    //     }

    //     return $user;
    // }

    /**
     * Revoke the access token for the Google Sheets API.
     *
     * Uses the Google_Client to revoke the token based on the provided access code.
     * Logs an error if revocation fails.
     *
     * @param string $access_code Access code to revoke
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public static function revokeToken_auto($access_code)
    {
        try {
            if (is_multisite()) {
                $api_creds = get_site_option('gscfff_fluentform_free_api_creds');
            } else {
                $api_creds = get_option('gscfff_fluentform_free_api_creds');
            }

            if (empty($api_creds)) {
                throw new Exception('API credentials not found.');
            }

            $newClientSecret = get_option('gscfff_is_new_client_secret_fluentform_gscfree');
            $clientId = ($newClientSecret == 1) ? $api_creds['client_id_web'] : $api_creds['client_id_desk'];
            $clientSecret = ($newClientSecret == 1) ? $api_creds['client_secret_web'] : $api_creds['client_secret_desk'];

            if (empty($clientId) || empty($clientSecret)) {
                throw new Exception('Client ID or Secret missing.');
            }

            $client = new Google_Client();
            $client->setClientId($clientId);
            $client->setClientSecret($clientSecret);

            $tokendecode = json_decode($access_code);

            if (!isset($tokendecode->access_token)) {
                throw new Exception('Access token not found in access_code.');
            }

            $token = $tokendecode->access_token;
            $client->revokeToken($token);
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('Token revocation failed: ' . $e->getMessage());
        }
    }
}
