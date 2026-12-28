/* Student name: __________ | University ID: __________ */
import 'bootstrap/dist/css/bootstrap.min.css';
import '../css/university.css';
import $ from 'jquery';

const search = $('#register-search');
let timer;
let pending;
function loadGrid(url) {
    pending?.abort();
    pending = $.get(url, search.serialize())
        .done(html => $('#register-grid').html(html))
        .fail((_, status) => {
            if (status !== 'abort') $('#search-message').text('Search failed. Submit the filters to retry.');
        });
}
search.on('input change', () => {
    clearTimeout(timer);
    timer = setTimeout(() => loadGrid(search.attr('action')), 200);
});
search.on('submit', event => {
    event.preventDefault();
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
