
<?php

/**
 * Chat History Management
 * Creates conversations and stores/retrieves messages.
 */

/**
 * Get existing conversation or create a new one.
 */
function getChatConversation($userId, $userRole)
{
    $db = Database::instantiate();
    $currentSessionId = session_id();

    if ($userId !== null) {
    // Logged-in user's conversation
    $conversations = $db->select(
        'chat_conversations',
        'id',
        'user_id = ? AND user_role = ?',
        [$userId, $userRole],
        'ORDER BY id DESC LIMIT 1'
    );

    } else {
        // Guest conversation
        $conversations = $db->select(
            'chat_conversations',
            'id',
            'session_id = ? AND user_id IS NULL AND user_role = ?',
            [$currentSessionId, 'guest'],
            'ORDER BY id DESC LIMIT 1'
        );
    }

    if (!empty($conversations)) {
        return (int) $conversations[0]->id;
    }

    // Create a new conversation
    $conversationId = $db->insert('chat_conversations', [
        'user_id' => $userId,
        'session_id' => $currentSessionId,
        'user_role' => $userRole
    ]);

    return $conversationId ? (int) $conversationId : false;
}


/**
 * Save a user or assistant message.
 */
function saveChatMessage($conversationId, $sender, $message)
{
    $db = Database::instantiate();

    return $db->insert('chat_messages', [
        'conversation_id' => $conversationId,
        'sender' => $sender,
        'message' => $message
    ]);
}


/**
 * Retrieve conversation history.
 */
function getChatHistory($conversationId)
{
    $db = Database::instantiate();

    return $db->select(
        'chat_messages',
        'sender, message, created_at',
        'conversation_id = ?',
        [$conversationId],
        'ORDER BY id ASC LIMIT 100'
    );
}
