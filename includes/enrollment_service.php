<?php
// includes/enrollment_service.php

function enrollment_get_ids_by_user(int $user_id, ?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("SELECT material_id FROM enrollments WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function enrollment_enroll(int $user_id, int $material_id, ?PDO $pdo = null): bool {
    $db = $pdo ?? $GLOBALS['pdo'];
    try {
        $stmt = $db->prepare("INSERT IGNORE INTO enrollments(user_id, material_id) VALUES(?, ?)");
        return $stmt->execute([$user_id, $material_id]);
    } catch (\PDOException $e) {
        error_log("Error in enrollment_enroll: " . $e->getMessage());
        return false;
    }
}

function enrollment_unenroll(int $user_id, int $material_id, ?PDO $pdo = null): bool {
    $db = $pdo ?? $GLOBALS['pdo'];
    try {
        $stmt = $db->prepare("DELETE FROM enrollments WHERE user_id = ? AND material_id = ?");
        return $stmt->execute([$user_id, $material_id]);
    } catch (\PDOException $e) {
        error_log("Error in enrollment_unenroll: " . $e->getMessage());
        return false;
    }
}

function enrollment_count_by_user(int $user_id, ?PDO $pdo = null): int {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}
