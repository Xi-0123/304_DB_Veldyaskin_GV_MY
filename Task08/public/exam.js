const fields = document.querySelector('.card').elements;
const group = fields.group_id;
const student = fields.student_id;
const date = fields.exam_date;
const subject = fields.discipline_id;
const students = Array.from(student.options);
const subjects = Array.from(subject.options);
const today = date.max;

function updateSubjects(previous) {
    const info = group.selectedOptions[0].dataset;
    const [year, month] = date.value.split('-').map(Number);
    const course = year - Number(info.year) + (month >= 9 ? 1 : 0);
    const valid = date.value && date.validity.valid;
    document.querySelector('#course').textContent = valid
        ? 'Курс на дату сдачи — ' + course
        : 'Выберите дату с ' + date.min + ' по ' + date.max;
    const matches = subjects.filter(option => valid &&
        option.dataset.program === info.program && Number(option.dataset.course) === course);
    subject.replaceChildren(subjects[0], ...matches);
    subject.value = matches.some(option => option.value === previous) ? previous : '';
}

function updateGroup(previous) {
    const info = group.selectedOptions[0].dataset;
    const selected = student.value;
    const matches = students.filter(option => option.dataset.group === group.value);
    student.replaceChildren(...matches);
    if (matches.some(option => option.value === selected)) student.value = selected;
    if (!matches.length) student.add(new Option('В группе нет студентов', ''));
    date.min = info.year + '-09-01';
    const end = (Number(info.year) + Number(info.years)) + '-08-31';
    date.max = end < today ? end : today;
    updateSubjects(previous);
}

group.addEventListener('change', () => updateGroup(''));
date.addEventListener('input', () => updateSubjects(subject.value));
updateGroup(document.currentScript.dataset.subject);
