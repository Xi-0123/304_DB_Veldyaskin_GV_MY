<?php
declare(strict_types=1);

require __DIR__ . '/students.php';

function printStudentTable(array $students): void
{
    if ($students === []) {
        fwrite(STDOUT, "Студенты не найдены.\n");
        return;
    }

    $rows = [array_values(STUDENT_COLUMNS)];
    foreach ($students as $student) {
        $rows[] = array_map(static fn(string $column): string => (string) $student[$column],
            array_keys(STUDENT_COLUMNS));
    }

    $widths = array_fill(0, count(STUDENT_COLUMNS), 0);
    foreach ($rows as $row) {
        foreach ($row as $index => $cell) {
            $widths[$index] = max($widths[$index], mb_strwidth($cell, 'UTF-8'));
        }
    }

    $rules = array_map(static fn(int $width): string => str_repeat('─', $width + 2), $widths);
    fwrite(STDOUT, '┌' . implode('┬', $rules) . '┐' . PHP_EOL);
    foreach ($rows as $index => $row) {
        foreach ($row as $column => $cell) {
            $row[$column] = $cell . str_repeat(' ', $widths[$column] - mb_strwidth($cell, 'UTF-8'));
        }
        fwrite(STDOUT, '│ ' . implode(' │ ', $row) . ' │' . PHP_EOL);
        if ($index === 0) {
            fwrite(STDOUT, '├' . implode('┼', $rules) . '┤' . PHP_EOL);
        }
    }
    fwrite(STDOUT, '└' . implode('┴', $rules) . '┘' . PHP_EOL);
}

try {
    $database = openStudentDatabase();
    $groups = findGroupNumbers($database);
    if ($groups === []) {
        fwrite(STDOUT, "Группы по условию задания не найдены.\n");
        exit(0);
    }

    fwrite(STDOUT, 'Доступные группы: ' . implode(', ', $groups) . PHP_EOL);
    while (true) {
        fwrite(STDOUT, 'Номер группы (Enter — все группы): ');
        $input = fgets(STDIN);
        if ($input === false) {
            fwrite(STDERR, PHP_EOL . "Ввод завершён.\n");
            exit(1);
        }
        try {
            $selectedGroup = validateGroupNumber($input, $groups);
            break;
        } catch (InvalidArgumentException $error) {
            fwrite(STDOUT, $error->getMessage() . PHP_EOL);
        }
    }
    printStudentTable(findStudents($database, $selectedGroup));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
