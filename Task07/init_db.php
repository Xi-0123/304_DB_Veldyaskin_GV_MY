<?php
declare(strict_types=1);

require __DIR__ . '/students.php';

try {
    if (file_exists(DATABASE_PATH)) {
        fwrite(STDOUT, "students.sqlite уже существует.\n");
        exit(0);
    }

    $seedPath = dirname(__DIR__) . '/Task06/db_init.sql';
    if (!is_file($seedPath)) {
        throw new RuntimeException('Не найден файл Task06/db_init.sql.');
    }
    $seedSql = file_get_contents($seedPath);
    if ($seedSql === false) {
        throw new RuntimeException('Не удалось прочитать Task06/db_init.sql.');
    }

    $database = openDatabase(':memory:');
    $database->exec($seedSql);
    $database->exec(<<<'SQL'
        CREATE TABLE student_cards (
            student_id INTEGER PRIMARY KEY REFERENCES students(student_id) ON DELETE CASCADE,
            card_number TEXT NOT NULL UNIQUE CHECK (length(trim(card_number)) > 0)
        );

        INSERT INTO student_cards (student_id, card_number)
        SELECT student_id, printf('TEST-%06d', student_id)
        FROM students;
        SQL);

    $save = $database->prepare('VACUUM INTO :path');
    $save->execute(['path' => DATABASE_PATH]);
    fwrite(STDOUT, "Создана база students.sqlite.\n");
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
