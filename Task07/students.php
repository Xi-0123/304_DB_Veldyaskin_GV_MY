<?php
declare(strict_types=1);

const DATABASE_PATH = __DIR__ . '/students.sqlite';

function openDatabase(string $path): PDO
{
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    $database = PHP_VERSION_ID >= 80400
        ? PDO::connect('sqlite:' . $path, options: $options)
        : new PDO('sqlite:' . $path, options: $options);
    $database->exec('PRAGMA foreign_keys = ON');
    return $database;
}

function openStudentDatabase(): PDO
{
    if (!is_file(DATABASE_PATH)) {
        throw new RuntimeException('Сначала выполни php init_db.php.');
    }

    return openDatabase(DATABASE_PATH);
}

// Действующие группы включают выпускников текущего календарного года.
const ELIGIBLE_GROUPS_SQL = <<<'SQL'
WITH eligible_groups AS (
    SELECT cg.group_id, cg.group_number, p.name AS program_name
    FROM current_groups AS cg
    JOIN programs AS p USING (program_id)
    WHERE cg.admission_year + p.duration_years
          >= CAST(strftime('%Y', 'now', 'localtime') AS INTEGER)
)
SQL;

function findGroupNumbers(PDO $database): array
{
    $statement = $database->prepare(ELIGIBLE_GROUPS_SQL . "
        SELECT DISTINCT group_number FROM eligible_groups ORDER BY group_number
    ");
    $statement->execute();
    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
}

function validateGroupNumber(mixed $value, array $groupNumbers): ?int
{
    if (is_string($value) && trim($value) === '') {
        return null;
    }

    if (is_string($value) && preg_match('/\A[1-9][0-9]{2}\z/', trim($value))) {
        $number = (int) trim($value);
        if (in_array($number, $groupNumbers, true)) {
            return $number;
        }
    }

    throw new InvalidArgumentException('Выбери номер группы из списка.');
}

function findStudents(PDO $database, ?int $groupNumber): array
{
    $compareNames = static function (string $left, string $right): int {
        $normalize = static fn(string $name): string =>
            str_replace('ё', 'е', mb_strtolower($name, 'UTF-8'));
        return strcmp($normalize($left), $normalize($right));
    };
    if ($database instanceof Pdo\Sqlite) {
        $database->createCollation('russian_name', $compareNames);
    } else {
        $database->sqliteCreateCollation('russian_name', $compareNames);
    }

    $statement = $database->prepare(ELIGIBLE_GROUPS_SQL . "
        SELECT g.group_number, g.program_name,
               s.last_name || ' ' || s.first_name ||
                   COALESCE(' ' || s.patronymic, '') AS full_name,
               s.sex, strftime('%d.%m.%Y', s.birth_date) AS birth_date,
               c.card_number
        FROM eligible_groups AS g
        JOIN students AS s USING (group_id)
        JOIN student_cards AS c USING (student_id)
        WHERE (:group_number IS NULL OR g.group_number = :group_number)
        ORDER BY g.group_number, s.last_name COLLATE russian_name,
                 s.first_name COLLATE russian_name, s.student_id
    ");
    $statement->bindValue(':group_number', $groupNumber, $groupNumber === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

const STUDENT_COLUMNS = [
    'group_number' => 'Группа',
    'program_name' => 'Направление подготовки',
    'full_name' => 'ФИО',
    'sex' => 'Пол',
    'birth_date' => 'Дата рождения',
    'card_number' => '№ студ. билета',
];
