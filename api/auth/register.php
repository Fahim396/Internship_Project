<?php
/**
 * POST /api/auth/register.php
 * Public self-registration is disabled.
 */

require_once __DIR__ . '/../../includes/auth.php';

json_response(false, 'Public self-registration is disabled. Please contact your administrator.', [], 403);
