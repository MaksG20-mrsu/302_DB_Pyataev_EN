<?php
require_once __DIR__ . '/../src/db.php';
$pdo = getPdo();
$message = '';

// Текущие выбранные значения (из GET или POST)
$serviceId = isset($_REQUEST['service_id']) ? (int)$_REQUEST['service_id'] : 0;
$masterId  = isset($_REQUEST['master_id']) ? (int)$_REQUEST['master_id'] : 0;
$date      = $_REQUEST['work_date'] ?? '';

// Обработка сохранения записи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_appointment'])) {
    $clientName = trim($_POST['client_name'] ?? '');
    $clientPhone = trim($_POST['client_phone'] ?? '');
    $slot = $_POST['slot'] ?? ''; // Формат: "2026-12-10 10:00|11:00"

    if ($clientName && $clientPhone && $slot && $serviceId && $masterId) {
        list($startDt, $endTime) = explode('|', $slot);
        $endDt = substr($startDt, 0, 11) . $endTime;

        $pdo->beginTransaction();
        try {
            // 1. Создаём клиента
            $stmt = $pdo->prepare("INSERT INTO clients (full_name, phone) VALUES (?, ?)");
            $stmt->execute([$clientName, $clientPhone]);
            $clientId = (int)$pdo->lastInsertId();

            // 2. Создаём запись
            $stmt = $pdo->prepare("INSERT INTO appointments (client_id, master_id, start_datetime, end_datetime) VALUES (?, ?, ?, ?)");
            $stmt->execute([$clientId, $masterId, $startDt, $endDt]);
            $appId = (int)$pdo->lastInsertId();

            // 3. Привязываем услугу
            $stmt = $pdo->prepare("INSERT INTO appointment_services (appointment_id, service_id) VALUES (?, ?)");
            $stmt->execute([$appId, $serviceId]);

            $pdo->commit();
            $message = "Клиент успешно записан!";
            // Сбрасываем поля после успеха
            $serviceId = 0; $masterId = 0; $date = '';
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Ошибка: " . $e->getMessage();
        }
    }
}

// 1. Получаем все услуги для первого списка
$services = $pdo->query("SELECT id, name FROM services ORDER BY name")->fetchAll();

// 2. Если выбрана услуга, ищем мастеров, которые её оказывают
$masters = [];
if ($serviceId > 0) {
    $stmt = $pdo->prepare("SELECT e.id, e.full_name FROM employees e JOIN master_services ms ON ms.master_id = e.id WHERE ms.service_id = ? ORDER BY e.full_name");
    $stmt->execute([$serviceId]);
    $masters = $stmt->fetchAll();
}

// 3. Если выбраны мастер и дата, ищем доступное время
$availableSlots = [];
if ($masterId > 0 && $date) {
    // Получаем график мастера на эту дату
    $stmt = $pdo->prepare("SELECT start_time, end_time FROM master_schedules WHERE master_id = ? AND work_date = ?");
    $stmt->execute([$masterId, $date]);
    $schedule = $stmt->fetch();

    if ($schedule) {
        // Получаем уже занятые слоты (записи) мастера на эту дату
        $stmt = $pdo->prepare("SELECT start_datetime, end_datetime FROM appointments WHERE master_id = ? AND date(start_datetime) = ? AND status != 'cancelled'");
        $stmt->execute([$masterId, $date]);
        $booked = $stmt->fetchAll();

        // Генерируем слоты с шагом в 1 час
        $start = strtotime($date . ' ' . $schedule['start_time']);
        $end   = strtotime($date . ' ' . $schedule['end_time']);

        for ($time = $start; $time < $end; $time += 3600) {
            $slotStart = date('Y-m-d H:i', $time);
            $slotEnd   = date('H:i', $time + 3600);

            // Проверяем, не занят ли слот
            $isFree = true;
            foreach ($booked as $b) {
                $bStart = strtotime($b['start_datetime']);
                $bEnd   = strtotime($b['end_datetime']);
                // Если наши границы пересекаются с занятыми
                if ($time < $bEnd && ($time + 3600) > $bStart) {
                    $isFree = false;
                    break;
                }
            }
            if ($isFree) {
                $availableSlots[] = ['start' => $slotStart, 'end' => $slotEnd];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Запись к мастеру</title></head>
<body>
    <h2>Предварительная запись</h2>
    <p><a href="index.php">← На главную</a></p>
    <?php if ($message): ?><p style="color:blue"><b><?= e($message) ?></b></p><?php endif; ?>

    <!-- Форма 1: Выбор услуги, мастера и даты -->
    <!-- Обратите внимание: скрытые input удалены, всё передаётся через name у select -->
    <form method="get" style="background:#f0f0f0; padding:15px; margin-bottom:20px;">
        <p>
            <b>1. Выберите услугу:</b><br>
            <select name="service_id" onchange="this.form.submit()">
                <option value="0">-- Выберите услугу --</option>
                <?php foreach ($services as $srv): ?>
                    <option value="<?= e((string)$srv['id']) ?>" <?php if ($serviceId === (int)$srv['id']) echo 'selected'; ?>><?= e($srv['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>

        <?php if ($serviceId > 0): ?>
            <p>
                <b>2. Выберите мастера (только те, кто оказывает услугу):</b><br>
                <select name="master_id" onchange="this.form.submit()">
                    <option value="0">-- Выберите мастера --</option>
                    <?php foreach ($masters as $m): ?>
                        <option value="<?= e((string)$m['id']) ?>" <?php if ($masterId === (int)$m['id']) echo 'selected'; ?>><?= e($m['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
        <?php endif; ?>

        <?php if ($masterId > 0): ?>
            <p>
                <b>3. Выберите дату:</b><br>
                <input type="date" name="work_date" value="<?= e($date) ?>" onchange="this.form.submit()">
            </p>
        <?php endif; ?>
    </form>

    <!-- Форма 2: Выбор времени и данные клиента -->
    <?php if ($masterId > 0 && $date): ?>
        <form method="post" style="background:#eef; padding:15px;">
            <input type="hidden" name="service_id" value="<?= e((string)$serviceId) ?>">
            <input type="hidden" name="master_id" value="<?= e((string)$masterId) ?>">
            <input type="hidden" name="work_date" value="<?= e($date) ?>">
            
            <b>4. Доступное время:</b><br>
            <?php if (empty($availableSlots)): ?>
                <p style="color:red">Нет свободных слотов на эту дату.</p>
            <?php else: ?>
                <?php foreach ($availableSlots as $slot): ?>
                    <label style="display:block; margin:5px 0;">
                        <input type="radio" name="slot" value="<?= e($slot['start']) ?>|<?= e($slot['end']) ?>" required>
                        <?= e($slot['start']) ?> — <?= e($slot['end']) ?>
                    </label>
                <?php endforeach; ?>

                <hr>
                <p><b>5. Данные клиента:</b></p>
                <p>ФИО: <input type="text" name="client_name" required></p>
                <p>Телефон: <input type="text" name="client_phone" required></p>
                <input type="hidden" name="save_appointment" value="1">
                <p><button type="submit">Записать клиента</button></p>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</body>
</html>