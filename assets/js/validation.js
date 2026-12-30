// Quick browser checks. PHP repeats all of them on the server.
const start = document.querySelector('[name="start_time"]');
const end = document.querySelector('[name="end_time"]');
if (start && end) {
    start.addEventListener('change', () => { end.min = start.value; });
}
