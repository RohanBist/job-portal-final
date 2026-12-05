<?php
// notification_helper.php

// Make sure $db is always available
if (!isset($db) || $db === null) {
    require_once __DIR__ . '/../autoload.php'; // adjust path if your autoload.php is elsewhere
    $db = Database::instantiate();
}

function sendNotification($userId, $title, $message, $relatedId = null, $type = null) {
    global $db;
    
    try {
        $data = [
            'user_id'   => $userId,
            'title'     => $title,
            'message'   => $message,
            'related_id'=> $relatedId,
            'type'      => $type,
            'is_read'   => 0
        ];
        
        return $db->insert('notifications', $data);
    } catch (Exception $e) {
        error_log("Error sending notification: " . $e->getMessage());
        return false;
    }
}

function getUserNotifications($userId, $unreadOnly = false, $limit = null) {
    global $db;
    
    try {
        $where = $unreadOnly ? "user_id = ? AND is_read = 0" : "user_id = ?";
        $order = "ORDER BY created_at DESC";
        
        if ($limit) {
            $order .= " LIMIT " . (int)$limit;
        }
        
        return $db->select('notifications', '*', $where, [$userId], $order);
    } catch (Exception $e) {
        error_log("Error getting notifications: " . $e->getMessage());
        return [];
    }
}

function getUnreadNotificationCount($userId) {
    global $db;
    
    try {
        $result = $db->select(
            'notifications',
            'COUNT(*) as count',
            "user_id = ? AND is_read = 0",
            [$userId]
        );
        return $result ? $result[0]->count : 0;
    } catch (Exception $e) {
        error_log("Error counting notifications: " . $e->getMessage());
        return 0;
    }
}

function markNotificationAsRead($notificationId, $userId) {
    global $db;
    
    try {
        return $db->update(
            'notifications',
            ['is_read' => 1],
            "id = ? AND user_id = ?",
            [$notificationId, $userId]
        );
    } catch (Exception $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
        return false;
    }
}

function markAllNotificationsAsRead($userId) {
    global $db;
    
    try {
        return $db->update(
            'notifications',
            ['is_read' => 1],
            "user_id = ?",
            [$userId]
        );
    } catch (Exception $e) {
        error_log("Error marking all notifications as read: " . $e->getMessage());
        return false;
    }
}
