<?php
require_once 'config/Database.php';
try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    echo "EXAMS TABLE:\n";
    $stmt = $pdo->query("DESCRIBE exams");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
    
    echo "\nQUESTIONS TABLE:\n";
    $stmt = $pdo->query("DESCRIBE questions");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
