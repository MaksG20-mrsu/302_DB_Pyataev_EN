<?php
/**
 * Task07. Веб-приложение: список услуг, оказанных мастерами СТО.
 * Шаблонизатор: без echo, альтернативный синтаксис (if: endif; foreach: endforeach;).
 * Подключение к БД — PDO, запросы — подготовленные.
 */

declare(strict_types=1);

// ---------- Конфигурация ----------
const DB_PATH = __DIR__ . '/stoa.db';

// ---------- Подключение к БД ----------
function connectDatabase(string $dbPath): PDO
{
    if (!is_file($dbPath)) {
        throw new RuntimeException("Файл базы данных не найден: {$dbPath}. Создайте БД командой: sqlite3 stoa.db < db_init.sql");
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    return $pdo;
}

// ---------- Список мастеров из БД ----------
/**
 * @return array<int, array{id:int, full_name:string}>
 */
function fetchMasters(PDO $pdo): array
{
    $sql = <<<SQL
        SELECT DISTINCT e.id, e.full_name
        FROM employees e
        JOIN work_orders wo ON wo.master_id = e.id
        ORDER BY e.full_name
    SQL;

    return $pdo->query($sql)->fetchAll();
}

// ---------- Список оказанных услуг ----------
/**
 * @return array<int, array{master_id:int, master_name:string, performed_at:string, service_name:string, price:float}>
 */
function fetchServices(PDO $pdo, ?int $masterId): array
{
    $baseSql = <<<SQL
        SELECT
            e.id              AS master_id,
            e.full_name       AS master_name,
            wo.performed_at   AS performed_at,
            s.name            AS service_name,
            wos.price_at_time AS price
        FROM work_orders wo
        JOIN employees e            ON e.id = wo.master_id
        JOIN work_order_services wos ON wos.work_order_id = wo.id
        JOIN services s             ON s.id = wos.service_id
    SQL;

    if ($masterId !== null) {
        $sql = $baseSql . ' WHERE wo.master_id = :master_id ORDER BY e.full_name, wo.performed_at';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':master_id' => $masterId]);
    } else {
        $sql = $baseSql . ' ORDER BY e.full_name, wo.performed_at';
        $stmt = $pdo->query($sql);
    }

    return $stmt->fetchAll();
}

// ---------- Разбор GET-параметра ----------
/**
 * @param array<int, array{id:int, full_name:string}> $masters
 */
function resolveMasterFilter(array $masters): ?int
{
    $raw = $_GET['master_id'] ?? '';
    if ($raw === '' || !ctype_digit((string)$raw)) {
        return null;
    }

    $id        = (int)$raw;
    $validIds  = array_map(static fn(array $m): int => (int)$m['id'], $masters);

    return in_array($id, $validIds, true) ? $id : null;
}

// ---------- Подготовка данных ----------
$error          = null;
$masters        = [];
$rows           = [];
$selectedMaster = null;

try {
    $pdo            = connectDatabase(DB_PATH);
    $masters        = fetchMasters($pdo);
    $selectedMaster = resolveMasterFilter($masters);
    $rows           = fetchServices($pdo, $selectedMaster);
} catch (Throwable $e) {
    $error = $e->getMessage();
}

// ---------- Экранирование ----------
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Услуги мастеров СТО</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem; color: #222; }
        h1   { font-size: 1.4rem; }
        table { border-collapse: collapse; margin-top: 1rem; }
        th, td { border: 1px solid #999; padding: .4rem .7rem; }
        th { background: #eee; text-align: left; }
        td.num, th.num { text-align: right; }
        form { margin: 1rem 0; }
        select { padding: .3rem; min-width: 18rem; }
        .error { color: #b00; padding: .5rem; border: 1px solid #b00; }
        .empty { color: #666; font-style: italic; }
    </style>
</head>
<body>

<h1>Услуги, оказанные мастерами СТО</h1>

<?php if ($error !== null) : ?>
    <div class="error">Ошибка: <?= e($error) ?></div>
<?php else : ?>

    <form method="get" action="">
        <label for="master_id">Мастер:</label>
        <select name="master_id" id="master_id" onchange="this.form.submit()">
            <option value="">— Все мастера —</option>
            <?php foreach ($masters as $master) : ?>
                <option value="<?= e((string)$master['id']) ?>"
                    <?php if ($selectedMaster === (int)$master['id']) : ?>selected<?php endif; ?>
                ><?= e($master['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit">Показать</button></noscript>
    </form>

    <?php if (count($rows) === 0) : ?>
        <p class="empty">Нет данных по выбранному мастеру.</p>
    <?php else : ?>
        <table>
            <thead>
                <tr>
                    <th>№ мастера</th>
                    <th>ФИО</th>
                    <th>Дата работы</th>
                    <th>Услуга</th>
                    <th class="num">Стоимость</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row) : ?>
                    <tr>
                        <td class="num"><?= e((string)$row['master_id']) ?></td>
                        <td><?= e($row['master_name']) ?></td>
                        <td><?= e($row['performed_at']) ?></td>
                        <td><?= e($row['service_name']) ?></td>
                        <td class="num"><?= e(number_format((float)$row['price'], 2, '.', ' ')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p>Всего строк: <?= e((string)count($rows)) ?></p>
    <?php endif; ?>

<?php endif; ?>

</body>
</html>