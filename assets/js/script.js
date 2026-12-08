// Konfirmasi untuk tombol atau link yang punya atribut data-confirm
document.addEventListener('click', function (event) {
    const target = event.target.closest('[data-confirm]');
    if (target && !confirm(target.dataset.confirm)) {
        event.preventDefault();
    }
});

// Estimasi total di panel booking
(function () {
    const form = document.getElementById('booking');
    const output = document.getElementById('estimate');
    if (!form || !output) return;

    function update() {
        const start = new Date(form.checkin.value);
        const end = new Date(form.checkout.value);
        if (!(end > start)) {
            output.textContent = '-';
            return;
        }
        const nights = Math.round((end - start) / 86400000) + 1;
        const room = Number(form.room_type.selectedOptions[0].dataset.price);
        const insurance = Number(form.insurance.selectedOptions[0].dataset.price);
        output.textContent = 'Rp' + (room * nights + insurance).toLocaleString('id-ID');
    }

    form.addEventListener('input', update);
    update();
})();
