<?php
require dirname(__DIR__).'/app.php';
$today = date('Y-m-d');
$filter = (int)($_GET['group'] ?? 0);
?>
<!doctype html>
<html lang="ru">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Успеваемость студентов</title>
<link rel="stylesheet" href="style.css">
<header><a href="./">ФМиИТ / Студенты</a></header>
<main>
<?php if ($page === 'list'): ?>
<h1>Список студентов</h1>
<form method="get">
<label>Группа
<select name="group"><option value="">Все группы</option>
<?php foreach (array_unique(array_column($groups,'group_number')) as $number): ?>
<option <?= $filter == $number ? 'selected' : '' ?>><?= $number ?></option>
<?php endforeach ?>
</select></label>
<button>Показать</button> <a href="./">Сбросить</a>
</form>
<div class="scroll"><table>
<tr><th>Группа<th>ФИО<th>Дата рождения<th>Пол<th>Действия</tr>
<?php $count = 0;
foreach ($students as $s):
    if ($filter && $filter != $s['group_number']) continue;
    $key = $s['student_id'];
    $count++;
?>
<tr><td><?= $s['group_number'] ?><td><?= h(fullName($s)) ?><td><?= date('d.m.Y',strtotime($s['birth_date'])) ?><td><?= h($s['sex']) ?>
<td><a href="?page=results&amp;student=<?= $key ?>">Результаты экзаменов</a>
<a href="?page=student&amp;student=<?= $key ?>">Редактировать</a>
<a class="danger" href="?page=deleteStudent&amp;student=<?= $key ?>">Удалить</a></tr>
<?php endforeach ?>
<?php if (!$count): ?><tr><td colspan="5">В группе пока нет студентов.</tr><?php endif ?>
</table></div>
<a class="button" href="?page=student">Добавить</a>

<?php elseif ($page === 'results'): ?>
<h1>Результаты экзаменов</h1>
<p><?= h(fullName($student)) ?> · группа <?= $student['group_number'] ?></p>
<?php $rows = queryDb('SELECT * FROM exams JOIN disciplines USING(discipline_id) WHERE student_id=? ORDER BY exam_date, name', [$sid])->fetchAll(); ?>
<div class="scroll"><table>
<tr><th>Дата<th>Курс<th>Дисциплина<th>Баллы<th>Оценка<th>Действия</tr>
<?php foreach ($rows as $row): ?>
<tr><td><?= date('d.m.Y',strtotime($row['exam_date'])) ?><td><?= course($groups[$student['group_id']],$row['exam_date']) ?>
<td><?= h($row['name']) ?><td><?= $row['points'] ?><td><?= $row['grade'] ?>
<td><a href="?page=exam&amp;id=<?= $row['id'] ?>">Редактировать</a>
<a class="danger" href="?page=deleteExam&amp;id=<?= $row['id'] ?>">Удалить</a></tr>
<?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="6">Экзамены пока не добавлены.</tr><?php endif ?>
</table></div>
<a class="button" href="?page=exam&amp;student=<?= $sid ?>">Добавить</a>
<a href="./">К списку студентов</a>

<?php else: ?>
<form method="post" class="card">
<input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>">
<?php if ($error): ?><p role="alert" class="danger"><?= h($error) ?></p><?php endif ?>
<?php if ($page === 'deleteStudent' || $page === 'deleteExam'): ?>
<h1><?= $exam ? 'Удалить результат экзамена?' : 'Удалить студента?' ?></h1>
<p><?= h(fullName($student)) ?></p>
<p><?= $exam ? h($exam['name'].' · '.$exam['exam_date'].' · оценка '.$exam['grade']) : 'Все результаты экзаменов этого студента тоже будут удалены.' ?></p>
<button class="remove">Удалить</button>
<?php else: ?>
<h1><?= $page === 'student' ? ($sid ? 'Редактирование студента' : 'Новый студент') : ($id ? 'Редактирование экзамена' : 'Новый экзамен') ?></h1>
<label>Группа и год поступления
<select name="group_id" required>
<?php foreach ($groups as $g): ?>
<option value="<?= $g['group_id'] ?>" data-year="<?= $g['admission_year'] ?>" data-program="<?= $g['program_id'] ?>" data-years="<?= $g['duration_years'] ?>"
<?= ($form['group_id'] ?? $student['group_id'] ?? '') == $g['group_id'] ? 'selected' : '' ?>>
<?= h($g['group_number'].' · '.$g['admission_year'].' · '.$g['name']) ?></option>
<?php endforeach ?>
</select></label>
<?php if ($page === 'student'): ?>
<?php foreach (['last_name'=>'Фамилия','first_name'=>'Имя','patronymic'=>'Отчество (при наличии)'] as $field=>$label): ?>
<label><?= $label ?><input name="<?= $field ?>" value="<?= h($form[$field] ?? '') ?>" <?= $field !== 'patronymic' ? 'required' : '' ?>></label>
<?php endforeach ?>
<label>Дата рождения<input type="date" name="birth_date" required max="<?= $today ?>" value="<?= h($form['birth_date'] ?? '') ?>"></label>
<fieldset><legend>Пол</legend>
<?php foreach (['М'=>'Мужской','Ж'=>'Женский'] as $sex=>$label): ?>
<label><input type="radio" name="sex" required value="<?= $sex ?>" <?= ($form['sex'] ?? '') === $sex ? 'checked' : '' ?>><?= $label ?></label>
<?php endforeach ?>
</fieldset>
<?php else: ?>
<label>Студент<select name="student_id" required>
<?php foreach ($students as $s): ?>
<option data-group="<?= $s['group_id'] ?>" value="<?= $s['student_id'] ?>" <?= ($form['student_id'] ?? $sid) == $s['student_id'] ? 'selected' : '' ?>><?= h(fullName($s)) ?></option>
<?php endforeach ?>
</select></label>
<label>Дата экзамена<input type="date" required name="exam_date" max="<?= $today ?>" value="<?= h($form['exam_date'] ?? '') ?>"></label>
<output id="course"></output>
<label>Дисциплина<select name="discipline_id" required>
<option value="">Выберите дисциплину</option>
<?php foreach (queryDb('SELECT * FROM plan JOIN disciplines USING(discipline_id) ORDER BY name') as $d): ?>
<option data-program="<?= $d['program_id'] ?>" data-course="<?= $d['course'] ?>" value="<?= $d['discipline_id'] ?>"><?= h($d['name']) ?></option>
<?php endforeach ?>
</select></label>
<label>Баллы (0–100)<input type="number" min="0" max="100" required name="points" value="<?= h($form['points'] ?? '') ?>"></label>
<label>Оценка<select name="grade" required><option value="">Выберите оценку</option>
<?php foreach ([2,3,4,5] as $grade): ?>
<option <?= ($form['grade'] ?? '') == $grade ? 'selected' : '' ?>><?= $grade ?></option>
<?php endforeach ?>
</select></label>
<script src="exam.js" defer data-subject="<?= h($form['discipline_id'] ?? '') ?>"></script>
<?php endif ?>
<button>Сохранить</button>
<?php endif ?>
<a href="<?= h($back) ?>">Отмена</a>
</form>
<?php endif ?>
</main>
</html>
