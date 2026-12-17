<?php
require_once __DIR__ . '/../src/db.php';
$pdo = getPdo();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $masterId = (int)($_POST['master_id'] ?? 0);
    $date     = $_POST['work_date'] ?? '';
    $start    = $_POST['start_time'] ?? '';
    $end      = $_POST['end_time'] ?? '';

    if ($masterId > 0 && $date && $start && $end) {
        $stmt = $pdo->prepare("INSERT INTO master_schedules (master_id, work_date, start_time, end_time) VALUES (?, ?, ?, ?)");
        try {
            $stmt->execute([$masterId, $date, $start, $end]);
            $message = "График успешно добавлен!";
        } catch (Exception $e) {
            $message = "Ошибка (возможно, дубликат): " . $e->getMessage();
        }
    }
}

$masters = $pdo->query("SELECT id, full_name FROM employees WHERE is_master = 1 ORDER BY full_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>График работы</title></head>
<body>
    <h2>Добавить график работы</h2>
    <p><a href="index.php">← На главную</a></p>
    <?php if ($message): ?><p style="color:green"><b><?= e($message) ?></b></p><?php endif; ?>

    <form method="post">
        <p>Мастер:
            <select name="master_id" required>
                <option value="">-- Выберите --</option>
                <?php foreach ($masters as $m): ?>
                    <option value="<?= e((string)$m['id']) ?>"><?= e($m['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>Дата: <input type="date" name="work_date" required></p>
        <p>Начало: <input type="time" name="start_time" required></p>
        <p>Конец: <input type="time" name="end_time" required></p>
        <p><button type="submit">Добавить</button></p>
    </form>
</body>
</html>