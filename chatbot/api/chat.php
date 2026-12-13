
<?php

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');

// Load project configuration
require_once dirname(__DIR__, 2) . '/configs/bootstrap.php';

// Start the existing Job Portal session
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_SESSION');
    session_start();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Only POST requests are allowed.'
    ]);
    exit;
}

// Read JSON request
$input = json_decode(file_get_contents('php://input'), true);
$question = trim($input['message'] ?? '');

if ($question === '' || strlen($question) > 1000) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid message.'
    ]);
    exit;
}

// Identify logged-in user
$user = $_SESSION['user'] ?? null;

if (
    is_array($user) &&
    !empty($user['logged_in']) &&
    in_array($user['user_type'] ?? '', ['seeker', 'employer', 'admin'], true)
) {
    $userId = (int) $user['id'];
    $userRole = $user['user_type'];
} else {
    $userId = null;
    $userRole = 'guest';
}

// Load chatbot functions
require_once dirname(__DIR__) . '/includes/knowledge-base.php';
require_once dirname(__DIR__) . '/includes/chat-history.php';

try {

    // Find or create conversation
    $conversationId = getChatConversation($userId, $userRole);

    if (!$conversationId) {
        throw new Exception('Could not create chat conversation.');
    }

    // Save user's message
    saveChatMessage($conversationId, 'user', $question);

    // Generate assistant response
    $answer = getKnowledgeBaseResponse($question, $userRole);

    // Save assistant response
    saveChatMessage($conversationId, 'assistant', $answer);

    // Return response
    echo json_encode([
        'success' => true,
        'reply' => $answer,
        'user_role' => $userRole
    ]);

} catch (Throwable $e) {

    error_log('Chatbot API error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Sorry, something went wrong. Please try again.'
    ]);
}

exit;
