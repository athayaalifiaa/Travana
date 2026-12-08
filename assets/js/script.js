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
        const nights = Math.round((end - start) / 86400000);
        const room = Number(form.room_type.selectedOptions[0].dataset.price);
        const insurance = Number(form.insurance.selectedOptions[0].dataset.price);
        output.textContent = 'Rp' + (room * nights + insurance).toLocaleString('id-ID');
    }

    form.addEventListener('input', update);
    update();
})();

// Halaman checkout: total mengikuti asuransi, dan wajib cek ulang jika jadwal diubah
(function () {
    const form = document.getElementById('orderForm');
    const availability = document.getElementById('availability');
    if (!form || !availability) return;

    const rupiah = (n) => 'Rp' + n.toLocaleString('id-ID');
    const total = document.getElementById('total');

    function update() {
        const fee = Number(form.insurance.selectedOptions[0].dataset.price);
        document.getElementById('insuranceFee').textContent = rupiah(fee);
        total.textContent = rupiah(Number(total.dataset.subtotal) + fee);
    }

    form.insurance.addEventListener('change', update);
    availability.addEventListener('input', () => { form.hidden = true; });
    update();
})();

// Tampilkan atau sembunyikan password
document.querySelectorAll('[data-show-password]').forEach((box) => {
    box.addEventListener('change', () => {
        box.form.querySelectorAll('input[name^="password"]').forEach((input) => {
            input.type = box.checked ? 'text' : 'password';
        });
    });
});
