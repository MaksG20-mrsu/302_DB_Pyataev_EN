<?php
/**
 * Task07. Консольное приложение: список услуг, оказанных мастерами СТО.
 * Подключение к БД — PDO, запросы — подготовленные.
 */

declare(strict_types=1);

// ---------- Конфигурация ----------
const DB_PATH = __DIR__ . '/stoa.db';

// ---------- Подключение к БД ----------
function connectDatabase(string $dbPath): PDO
{
    if (!is_file($dbPath)) {
        fwrite(STDERR, "Ошибка: файл базы данных не найден: {$dbPath}\n");
        fwrite(STDERR, "Создайте БД командой: sqlite3 stoa.db < db_init.sql\n");
        exit(1);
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

// ---------- Ввод номера мастера ----------
/**
 * @param array<int, array{id:int, full_name:string}> $masters
 */
function promptMasterId(array $masters): ?int
{
    echo "Доступные мастера:\n";
    foreach ($masters as $m) {
        echo sprintf("  %d — %s\n", $m['id'], $m['full_name']);
    }

    $validIds = array_map(static fn(array $m): int => (int)$m['id'], $masters);

    while (true) {
        echo "\nВведите номер мастера для фильтра (или Enter для вывода всех): ";
        $input = trim((string)fgets(STDIN));

        if ($input === '') {
            return null;
        }

        if (!ctype_digit($input)) {
            echo "Ошибка: номер должен быть целым положительным числом. Попробуйте снова.\n";
            continue;
        }

        $id = (int)$input;
        if (!in_array($id, $validIds, true)) {
            echo "Ошибка: мастера с номером {$id} нет в списке. Попробуйте снова.\n";
            continue;
        }

        return $id;
    }
}

// ---------- Псевдографика ----------
/**
 * @param array<int, array<string, mixed>> $rows
 */
function printTable(array $rows): void
{
    $headers = ['№ мастера', 'ФИО', 'Дата работы', 'Услуга', 'Стоимость'];

    $data = array_map(static function (array $r): array {
        return [
            (string)$r['master_id'],
            (string)$r['master_name'],
            (string)$r['performed_at'],
            (string)$r['service_name'],
            number_format((float)$r['price'], 2, '.', ' '),
        ];
    }, $rows);

    // Ширина каждой колонки = максимум из заголовка и значений
    $widths = [];
    foreach ($headers as $i => $h) {
        $widths[$i] = mb_strlen($h);
    }
    foreach ($data as $row) {
        foreach ($row as $i => $cell) {
            $widths[$i] = max($widths[$i], mb_strlen($cell));
        }
    }

    $line = static function () use ($widths): string {
        $parts = array_map(static fn(int $w): string => str_repeat('─', $w + 2), $widths);
        return '┌' . implode('┬', $parts) . '┐';
    };
    $midLine = static function () use ($widths): string {
        $parts = array_map(static fn(int $w): string => str_repeat('─', $w + 2), $widths);
        return '├' . implode('┼', $parts) . '┤';
    };
    $bottom = static function () use ($widths): string {
        $parts = array_map(static fn(int $w): string => str_repeat('─', $w + 2), $widths);
        return '└' . implode('┴', $parts) . '┘';
    };
   $rowLine = static function (array $cells) use ($widths): string {
    $padded = [];
    foreach ($cells as $i => $cell) {
        $pad = max(0, $widths[$i] - mb_strlen($cell));
        $padded[] = ' ' . $cell . str_repeat(' ', $pad) . ' ';
    }
    return '│' . implode('│', $padded) . '│';
};

    echo $line() . PHP_EOL;
    echo $rowLine($headers) . PHP_EOL;
    echo $midLine() . PHP_EOL;
    foreach ($data as $row) {
        echo $rowLine($row) . PHP_EOL;
    }
    echo $bottom() . PHP_EOL;
    echo 'Всего строк: ' . count($data) . PHP_EOL;
}

// ---------- main ----------
function main(): void
{
    $pdo = connectDatabase(DB_PATH);

    $masters = fetchMasters($pdo);
    if ($masters === []) {
        fwrite(STDERR, "В базе нет мастеров с выполненными работами.\n");
        exit(0);
    }

    $masterId = promptMasterId($masters);
    $rows     = fetchServices($pdo, $masterId);

    echo PHP_EOL;
    if ($rows === []) {
        echo "Нет данных по выбранному мастеру.\n";
        return;
    }

    printTable($rows);
}

main();