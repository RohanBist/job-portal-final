
<?php

// chatbot/api/history.php

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');

// Load project configuration
require_once dirname(__DIR__, 2) . '/configs/bootstrap.php';

// Start existing Job Portal session
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_SESSION');
    session_start();
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Only GET requests are allowed.'
    ]);
    exit;
}

// Identify logged-in user
$user = $_SESSION['user'] ?? null;

if (
    is_array($user) &&
    !empty($user['logged_in']) &&
    in_array($user['user_type'] ?? '', ['seeker', 'employer', 'admin'], true) &&
    !empty($user['id'])
) {
    $userId = (int) $user['id'];
    $userRole = $user['user_type'];
} else {
    $userId = null;
    $userRole = 'guest';
}

// Load chat history functions
require_once dirname(__DIR__) . '/includes/chat-history.php';

try {

    // Find or create conversation
    $conversationId = getChatConversation($userId, $userRole);

    if (!$conversationId) {
        throw new Exception('Could not load conversation.');
    }

    // Retrieve previous messages
    $messages = getChatHistory($conversationId);

    $history = [];

    if (!empty($messages)) {
        foreach ($messages as $message) {
            $history[] = [
                'sender' => $message->sender,
                'message' => $message->message,
                'created_at' => $message->created_at
            ];
        }
    }

    echo json_encode([
        'success' => true,
        'user_role' => $userRole,
        'history' => $history
    ]);

} catch (Throwable $e) {

    error_log('Chatbot history error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Could not load chat history.'
    ]);
}

exit;
