<?php
declare(strict_types=1);

require dirname(__DIR__) . '/students.php';

function html(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$groups = [];
$students = [];
$selectedGroup = null;
$errorMessage = null;
try {
    $database = openStudentDatabase();
    $groups = findGroupNumbers($database);
    $selectedGroup = validateGroupNumber($_GET['group'] ?? '', $groups);
    $students = findStudents($database, $selectedGroup);
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    $errorMessage = $error->getMessage();
} catch (Throwable $error) {
    http_response_code(500);
    error_log($error->getMessage());
    $errorMessage = 'Не удалось прочитать базу. Проверь запуск init_db.php и расширения PHP.';
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Студенты ФМиИТ</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f5f9; color: #172342; font: 1rem/1.5 system-ui, sans-serif; }
        main { max-width: 76rem; margin: auto; padding: 2rem clamp(1rem, 4vw, 3rem); }
        h1 { font-size: clamp(1.75rem, 4vw, 2.75rem); margin: 0 0 1rem; }
        form { display: flex; flex-wrap: wrap; align-items: end; gap: .75rem; margin-bottom: 1rem; }
        label { display: grid; gap: .25rem; font-weight: 600; }
        select, button { font: inherit; border: 1px solid #53689a; border-radius: .375rem; padding: .5rem .75rem; }
        select { background: white; color: inherit; }
        button { background: #263d75; color: white; cursor: pointer; }
        .table-wrap { overflow-x: auto; border: 1px solid #cdd5e5; border-radius: .5rem; }
        table { border-collapse: collapse; width: 100%; background: white; }
        th, td { padding: .65rem .85rem; text-align: left; vertical-align: top; }
        th { background: #e6ecf8; }
        td { border-top: 1px solid #e0e5ef; }
        td:nth-child(5), td:nth-child(6) { white-space: nowrap; }
        [role="alert"] { color: #96231d; }
    </style>
</head>
<body>
<main>
    <h1>Студенты ФМиИТ</h1>
    <form method="get">
        <label for="group">Группа
            <select id="group" name="group">
                <option value="">Все группы</option>
                <?php foreach ($groups as $group): ?>
                    <option value="<?= html($group) ?>"<?= $group === $selectedGroup ? ' selected' : '' ?>><?= html($group) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Показать</button>
    </form>

    <?php if ($errorMessage !== null): ?>
        <p role="alert"><?= html($errorMessage) ?></p>
    <?php elseif ($students === []): ?>
        <p>Студенты не найдены.</p>
    <?php else: ?>
        <p>Найдено студентов: <?= count($students) ?></p>
        <div class="table-wrap">
            <table aria-label="Список студентов">
                <thead>
                <tr>
                    <?php foreach (STUDENT_COLUMNS as $heading): ?>
                        <th scope="col"><?= html($heading) ?></th>
                    <?php endforeach; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <?php foreach (array_keys(STUDENT_COLUMNS) as $column): ?>
                            <td><?= html($student[$column]) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
