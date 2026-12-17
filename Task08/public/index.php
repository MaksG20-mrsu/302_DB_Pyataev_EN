<?php require_once __DIR__ . '/../src/db.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>СТО - Панель управления</title>
    <style>
        body { font-family: sans-serif; margin: 2rem; }
        ul { line-height: 2; }
    </style>
</head>
<body>
    <h1>Панель управления СТО</h1>
    <ul>
        <li><a href="master_form.php">Добавить мастера и привязать услуги</a></li>
        <li><a href="schedule_form.php">Добавить график работы мастера</a></li>
        <li><a href="appointment_form.php">Оформить предварительную запись</a></li>
    </ul>
</body>
</html>