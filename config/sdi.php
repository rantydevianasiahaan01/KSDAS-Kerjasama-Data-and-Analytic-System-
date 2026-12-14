<?php

return [
    // API
    'api_users_url' => env('API_USERS_URL', ''),
    'api_kurikulum_url' => env('API_KURIKULUM_URL', ''),
    'osm_tile_url' => env('OSM_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
    'osm_attribution' => env('OSM_ATTRIBUTION', '&copy; OpenStreetMap contributors'),
    // SSO
    'sso_client_id' => env('SSO_CLIENT_ID', ''),
    'sso_client_secret' => env('SSO_CLIENT_SECRET', ''),
    'sso_token_url' => env('SSO_TOKEN_URL', ''),
    'sso_authorize_url' => env('SSO_AUTHORIZATION_URL', ''),
    // OpenID Connect (SDI): Authorization Code + PKCE
    'oidc_issuer' => env('OIDC_ISSUER', 'https://sdi.del.ac.id/api/openId'),
    'oidc_client_id' => env('OIDC_CLIENT_ID', ''),
    'oidc_client_secret' => env('OIDC_CLIENT_SECRET', ''),
    'oidc_redirect_uri' => env('OIDC_REDIRECT_URI', ''),
    'oidc_scope' => env('OIDC_SCOPE', 'openid email profile groups'),
    'oidc_client_auth' => env('OIDC_CLIENT_AUTH', 'post'), // post | basic
    // Berkas CA untuk verifikasi HTTPS; kosong = bawaan PHP. Perlu diisi bila PHP Windows tidak punya curl.cainfo.
    'http_ca_bundle' => env('HTTP_CA_BUNDLE', ''),
    // Drive
    'drive_api_url' => env('DRIVE_API_URL', ''),
    'drive_token' => env('DRIVE_TOKEN', ''),
    // FORCE HTTPS
    'force_https' => env('FORCE_HTTPS', false),
];
