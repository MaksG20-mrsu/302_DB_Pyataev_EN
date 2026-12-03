<?php
require_once __DIR__ . '/../src/db.php';
$pdo = getPdo();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $serviceIds = $_POST['services'] ?? [];

    if ($fullName !== '') {
        $pdo->beginTransaction();
        try {
            // 1. Добавляем мастера
            $stmt = $pdo->prepare("INSERT INTO employees (full_name, phone, is_master, master_percent) VALUES (?, ?, 1, 30.0)");
            $stmt->execute([$fullName, $phone]);
            $masterId = (int)$pdo->lastInsertId();

            // 2. Привязываем услуги
            $stmtSrv = $pdo->prepare("INSERT INTO master_services (master_id, service_id) VALUES (?, ?)");
            foreach ($serviceIds as $srvId) {
                $stmtSrv->execute([$masterId, (int)$srvId]);
            }

            $pdo->commit();
            $message = "Мастер успешно добавлен!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Ошибка: " . $e->getMessage();
        }
    }
}

$services = $pdo->query("SELECT id, name FROM services ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Добавление мастера</title></head>
<body>
    <h2>Добавить мастера</h2>
    <p><a href="index.php">← На главную</a></p>
    <?php if ($message): ?><p style="color:green"><b><?= e($message) ?></b></p><?php endif; ?>

    <form method="post">
        <p>ФИО мастера:<br><input type="text" name="full_name" required></p>
        <p>Телефон:<br><input type="text" name="phone"></p>
        <p>Какие услуги оказывает:</p>
        <?php foreach ($services as $srv): ?>
            <label>
                <input type="checkbox" name="services[]" value="<?= e((string)$srv['id']) ?>">
                <?= e($srv['name']) ?>
            </label><br>
        <?php endforeach; ?>
        <p><button type="submit">Сохранить</button></p>
    </form>
</body>
</html>