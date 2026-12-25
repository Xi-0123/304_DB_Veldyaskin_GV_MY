<?php
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(24));
$db = new PDO('sqlite:' . __DIR__ . '/data/students.sqlite', null, null, [
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);
$db->exec('PRAGMA foreign_keys=ON');

function queryDb($sql, $args = []) {
    global $db;
    $q = $db->prepare($sql);
    $q->execute($args);
    return $q;
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function checkInput($condition, $message) {
    if (!$condition) {
        throw new InvalidArgumentException($message);
    }
}

function validDate($date) {
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $day && $day->format('Y-m-d') === $date && $date >= '1900-01-01' && $date <= date('Y-m-d');
}

function course($group, $date) {
    return (int)substr($date, 0, 4) - $group['admission_year'] + (substr($date, 5, 2) >= '09' ? 1 : 0);
}

function checkSubject($group, $date, $subject) {
    $ok = queryDb('SELECT 1 FROM plan WHERE program_id=? AND course=? AND discipline_id=?',
        [$group['program_id'], course($group, $date), $subject])->fetchColumn();
    checkInput($ok, 'Дисциплина не входит в план этой группы на дату экзамена.');
}

function fullName($s) {
    return trim($s['last_name'].' '.$s['first_name'].' '.$s['patronymic']);
}

$groups = [];
foreach (queryDb('SELECT g.*, p.name, duration_years FROM current_groups g JOIN programs p USING(program_id) ORDER BY group_number, admission_year') as $g) {
    $groups[$g['group_id']] = $g;
}
$students = [];
foreach (queryDb('SELECT s.*, group_number FROM students s JOIN current_groups USING(group_id)
    ORDER BY group_number, last_name, first_name, patronymic') as $s) {
    $students[$s['student_id']] = $s;
}

$page = $_GET['page'] ?? 'list';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?? 0;
$exam = null;
if (in_array($page, ['exam','deleteExam'], true) && $id) {
    $exam = queryDb('SELECT * FROM exams JOIN disciplines USING(discipline_id) WHERE id=?', [$id])->fetch();
}
$sid = $exam['student_id'] ?? (int)($_GET['student'] ?? 0);
$student = $students[$sid] ?? null;
if (!in_array($page, ['list','student','deleteStudent','results','exam','deleteExam'], true)
    || $id === false || ($id && !$exam) || ($page === 'deleteExam' && !$exam)
    || ($page !== 'list' && !($page === 'student' && !$sid) && !$student)) {
    http_response_code(404);
    exit('Запись не найдена. <a href="./">К списку</a>');
}

$back = in_array($page, ['exam','deleteExam']) ? "?page=results&student=$sid" : './';
$error = '';
$form = $exam ?: ($student ?: []);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['token'] ?? '') !== $_SESSION['token'] || array_filter($_POST, 'is_array')) {
        http_response_code(403);
        exit('Откройте форму заново.');
    }
    $form = array_map('trim', $_POST);
    try {
        $db->beginTransaction();
        if ($page === 'deleteStudent') {
            queryDb('DELETE FROM students WHERE student_id=?', [$sid]);
        } elseif ($page === 'deleteExam') {
            queryDb('DELETE FROM exams WHERE id=?', [$id]);
        } else {
            $gid = $form['group_id'] ?? '';
            $group = $groups[$gid] ?? null;
            checkInput($group, 'Выберите группу.');
            if ($page === 'student') {
                $birth = $form['birth_date'] ?? '';
                checkInput(validDate($birth) && $birth < $group['admission_year'].'-09-01', 'Проверьте дату рождения.');
                checkInput(in_array($form['sex'] ?? '', ['М','Ж'], true), 'Выберите пол.');
                checkInput(($form['last_name'] ?? '') !== '' && ($form['first_name'] ?? '') !== '', 'Введите фамилию и имя.');
                $args = [$gid, $group['program_id'], $form['last_name'], $form['first_name'],
                    ($form['patronymic'] ?? '') ?: null, $birth, $form['sex']];
                if ($sid) {
                    foreach (queryDb('SELECT * FROM exams WHERE student_id=?', [$sid]) as $e) {
                        checkSubject($group, $e['exam_date'], $e['discipline_id']);
                    }
                    queryDb('UPDATE students SET group_id=?,program_id=?,last_name=?,first_name=?,patronymic=?,birth_date=?,sex=? WHERE student_id=?', [...$args,$sid]);
                } else {
                    queryDb('INSERT INTO students(group_id,program_id,last_name,first_name,patronymic,birth_date,sex) VALUES(?,?,?,?,?,?,?)', $args);
                }
            } elseif ($page === 'exam') {
                $target = $form['student_id'] ?? '';
                checkInput(isset($students[$target]) && $students[$target]['group_id'] == $gid, 'Выберите студента этой группы.');
                $date = $form['exam_date'] ?? '';
                checkInput(validDate($date), 'Проверьте дату экзамена.');
                $subject = $form['discipline_id'] ?? '';
                checkSubject($group, $date, $subject);
                $grade = $form['grade'] ?? '';
                $points = $form['points'] ?? '';
                checkInput(in_array($grade, ['2','3','4','5'], true) && preg_match('/^(100|[0-9]{1,2})$/D', $points), 'Проверьте оценку и баллы.');
                $args = [$target,$subject,$date,$grade,$points];
                if ($id) {
                    queryDb('UPDATE exams SET student_id=?, discipline_id=?, exam_date=?, grade=?, points=? WHERE id=?', [...$args,$id]);
                } else {
                    queryDb('INSERT INTO exams(student_id,discipline_id,exam_date,grade,points) VALUES(?,?,?,?,?)', $args);
                }
                $back = "?page=results&student=$target";
            } else {
                throw new InvalidArgumentException('Неверная операция.');
            }
        }
        $db->commit();
        header("Location: $back", true, 303);
        exit;
    } catch (InvalidArgumentException | PDOException $ex) {
        if ($db->inTransaction()) $db->rollBack();
        $error = $ex instanceof InvalidArgumentException ? $ex->getMessage()
            : (str_contains($ex->getMessage(), 'UNIQUE') ? 'Этот экзамен уже записан на указанную дату.' : 'Ошибка сохранения в базе данных.');
    }
}
