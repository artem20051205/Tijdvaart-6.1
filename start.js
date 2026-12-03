// het startscherm: "Raak aan om te varen"
// tik ergens op het scherm en de film begint

const start = document.getElementById('start');

start.addEventListener('click', () => {
    start.hidden = true;
    film.play();
});

// laten zien (gebruikt door reset.js)
function toonStart() {
    start.hidden = false;
}
