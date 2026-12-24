<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Security Settings Language Lines
    |--------------------------------------------------------------------------
    */

    'title' => 'Security settings',
    'description' => 'Manage your security preferences, password, two-factor authentication, and passkeys',
    'update_password' => 'Update password',
    'update_password_description' => 'Ensure your account is using a long, random password to stay secure',
    'current_password' => 'Current password',
    'current_password_placeholder' => 'Current password',
    'new_password' => 'New password',
    'new_password_placeholder' => 'New password',
    'confirm_password' => 'Confirm password',
    'confirm_password_placeholder' => 'Confirm password',
    'save_password' => 'Save',
    'password_updated' => 'Password updated.',

    // Two-factor authentication
    'two_factor_title' => 'Two-factor authentication',
    'two_factor_description' => 'Manage your two-factor authentication settings',
    'two_factor_disabled_description' => 'When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.',
    'continue_setup' => 'Continue setup',
    'enable_2fa' => 'Enable 2FA',
    'two_factor_enabled_description' => 'You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.',
    'disable_2fa' => 'Disable 2FA',

    // Recovery codes
    'recovery_codes_title' => '2FA recovery codes',
    'recovery_codes_description' => 'Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.',
    'view_recovery_codes' => 'View recovery codes',
    'hide_recovery_codes' => 'Hide recovery codes',
    'regenerate_codes' => 'Regenerate codes',
    'recovery_codes_notice' => 'Each recovery code can be used once to access your account and will be removed after use. If you need more, click Regenerate codes above.',

    // Two-factor setup modal
    'two_factor_enabled_title' => 'Two-factor authentication enabled',
    'two_factor_enabled_modal_desc' => 'Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.',
    'verify_code_title' => 'Verify authentication code',
    'verify_code_description' => 'Enter the 6-digit code from your authenticator app',
    'enable_two_factor_title' => 'Enable two-factor authentication',
    'enable_two_factor_modal_desc' => 'To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app',
    'close' => 'Close',
    'continue' => 'Continue',
    'back' => 'Back',
    'confirm' => 'Confirm',
    'enter_code_manually' => 'or, enter the code manually',

    // Passkeys
    'passkeys_title' => 'Passkeys',
    'passkeys_description' => 'Manage your passkeys for passwordless sign-in',
    'no_passkeys_title' => 'No passkeys yet',
    'no_passkeys_description' => 'Add a passkey to sign in without a password',
    'passkeys_not_supported' => 'Passkeys are not supported in this browser.',
    'add_passkey' => 'Add passkey',
    'passkey_name' => 'Passkey name',
    'passkey_name_placeholder' => 'e.g., MacBook Pro, iPhone',
    'passkey_name_help' => 'A name helps you identify this passkey later.',
    'register_passkey' => 'Register passkey',
    'registering' => 'Registering...',
    'cancel' => 'Cancel',
    'remove' => 'Remove',
    'remove_passkey_title' => 'Remove passkey',
    'remove_passkey_confirm' => 'Are you sure you want to remove the ":name" passkey? You will no longer be able to use it to sign in.',
    'removing' => 'Removing...',
    'remove_passkey_button' => 'Remove passkey',
    'added' => 'Added :time',
    'last_used' => 'Last used :time',

    'fetch_qr_failed' => 'Failed to fetch QR code',
    'fetch_key_failed' => 'Failed to fetch a setup key',
    'fetch_recovery_failed' => 'Failed to fetch recovery codes',
    'copy_setup_key' => 'Copy setup key',
];
