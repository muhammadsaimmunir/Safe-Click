@include('errors.layout', [
    'code' => '500',
    'label' => 'Service Error',
    'icon' => 'alert-triangle',
    'heading' => 'We encountered an unexpected issue',
    'message' => 'The system could not complete your request right now. Please try again in a moment.',
])
