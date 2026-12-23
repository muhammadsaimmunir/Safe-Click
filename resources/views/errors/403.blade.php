@include('errors.layout', [
    'code' => '403',
    'label' => 'Access Denied',
    'icon' => 'shield-off',
    'heading' => 'You do not have permission to access this page',
    'message' => 'This assessment record or administrative panel is restricted to authorized roles. Contact your institution administrator if you believe this is an error.',
])
