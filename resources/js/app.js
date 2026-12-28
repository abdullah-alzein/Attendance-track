/* Student name: __________ | University ID: __________ */
import 'bootstrap/dist/css/bootstrap.min.css';
import '../css/university.css';
import Offcanvas from 'bootstrap/js/dist/offcanvas';
import $ from 'jquery';

const search = $('#register-search');
let timer;
let pending;
function loadGrid(url) {
    pending?.abort();
    const message = $('#search-message').empty();
    const from = search.find('[name="date_from"]').val();
    const to = search.find('[name="date_to"]').val();
    if (from && to && from > to) {
        message.text('The end date must be on or after the start date.');
        return;
    }
    pending = $.get(url, search.serialize())
        .done(html => $('#register-grid').html(html))
        .fail((response, status) => {
            if (status !== 'abort') message.text(response.responseJSON?.message || 'Search failed. Submit the filters to retry.');
        });
}
search.on('input change', () => {
    clearTimeout(timer);
    timer = setTimeout(() => loadGrid(search.attr('action')), 200);
});
search.on('submit', event => {
    event.preventDefault();
    clearTimeout(timer);
    loadGrid(search.attr('action'));
});
document.querySelectorAll('[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
}));
document.querySelectorAll('input[name=password_confirmation]').forEach(input => {
    const password = input.form.elements.password;
    function validate() { input.setCustomValidity(input.value === password.value ? '' : 'Passwords must match.'); }
    input.addEventListener('input', validate);
    password.addEventListener('input', validate);
});

const birthDate = document.querySelector('[data-teacher-min]');
if (birthDate) {
    const department = birthDate.form.elements.department_id;
    function updateAgeLimit() {
        birthDate.min = department.selectedOptions[0]?.hasAttribute('data-teaching') ? birthDate.dataset.teacherMin : '';
    }
    department.addEventListener('change', updateAgeLimit);
    updateAgeLimit();
}

const course = document.querySelector('select[name="course_id"]:has(option[data-instructor])');
if (course) {
    const instructor = course.form.elements.instructor_id;
    function validateInstructor() {
        const assigned = course.selectedOptions[0]?.dataset.instructor;
        const mismatch = assigned && instructor.value && instructor.value !== assigned;
        instructor.setCustomValidity(mismatch ? 'Select the instructor assigned to this course.' : '');
    }
    course.addEventListener('change', () => {
        instructor.value = course.selectedOptions[0]?.dataset.instructor || '';
        validateInstructor();
    });
    instructor.addEventListener('change', validateInstructor);
    validateInstructor();
}

const maximum = document.querySelector('input[name="max_grade"]');
if (maximum) {
    const minimum = maximum.form.elements.min_grade;
    function validateGradeRange() {
        minimum.setCustomValidity(minimum.valueAsNumber >= maximum.valueAsNumber
            ? 'The passing grade must be below the maximum grade.' : '');
    }
    maximum.addEventListener('input', validateGradeRange);
    minimum.addEventListener('input', validateGradeRange);
    validateGradeRange();
}

const sectionLinks = document.querySelectorAll('.sidebar-links a[href^="#"]');
if (sectionLinks.length) {
    const sidebar = document.getElementById('sidebar');
    const dashboard = sidebar.querySelector('.sidebar-links > a');
    function highlightSection() {
        dashboard.removeAttribute('aria-current');
        let current = dashboard;
        for (const link of sectionLinks) {
            link.removeAttribute('aria-current');
            if (link.hash === location.hash) current = link;
        }
        current.setAttribute('aria-current', current === dashboard ? 'page' : 'location');
    }
    for (const link of sectionLinks) {
        link.addEventListener('click', () => Offcanvas.getInstance(sidebar)?.hide());
    }
    window.addEventListener('hashchange', highlightSection);
    highlightSection();
}
