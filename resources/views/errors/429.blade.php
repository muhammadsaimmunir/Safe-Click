@include('errors.layout', [
    'code' => '429',
    'label' => 'Too Many Requests',
    'icon' => 'clock',
    'heading' => 'Too many requests received',
    'message' => 'For account security, repeated attempts are temporarily limited. Please wait a moment and try again.',
])
