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
        box.form.querySelectorAll('input[name*="password"]').forEach((input) => {
            input.type = box.checked ? 'text' : 'password';
        });
    });
});

// Halaman pembayaran: hitung mundur, total, dan info metode
(function () {
    const form = document.getElementById('paymentForm');
    if (!form) return;

    const timer = document.getElementById('countdown');
    const button = form.querySelector('button[type="submit"]');
    const end = Date.now() + Number(timer.dataset.seconds) * 1000;
    const pad = (n) => String(n).padStart(2, '0');
    const rupiah = (n) => 'Rp' + n.toLocaleString('id-ID');

    function tick() {
        const left = Math.max(0, Math.round((end - Date.now()) / 1000));
        timer.textContent = pad(Math.floor(left / 60)) + ':' + pad(left % 60);
        if (left === 0) {
            button.disabled = true;
            clearInterval(interval);
        }
    }

    function update() {
        // Sewa alat tidak punya pilihan asuransi
        const fee = form.insurance ? Number(form.insurance.selectedOptions[0].dataset.price) : 0;
        const total = Number(form.dataset.room) + fee;
        const feeBox = document.getElementById('insuranceFee');
        if (feeBox) feeBox.textContent = rupiah(fee);
        document.querySelectorAll('[data-total]').forEach((el) => { el.textContent = rupiah(total); });
        // Nominal yang dibayarkan mengikuti total, selama belum diubah manual
        const amount = document.getElementById('transferAmount');
        if (amount && !amount.dataset.touched) amount.value = total;
        document.querySelectorAll('[data-method]').forEach((el) => { el.hidden = el.dataset.method !== form.method_pay.value; });
    }

    const interval = setInterval(tick, 1000);
    const amountInput = document.getElementById('transferAmount');
    if (amountInput) amountInput.addEventListener('input', () => { amountInput.dataset.touched = '1'; });
    form.addEventListener('change', update);
    tick();
    update();
})();

// Edit profil: pratinjau, hapus foto, dan batalkan perubahan
(function () {
    const form = document.getElementById('profileForm');
    if (!form) return;

    const input = document.getElementById('photo');
    const preview = document.getElementById('photoPreview');
    const empty = document.getElementById('photoEmpty');
    const remove = document.getElementById('removePhoto');
    const original = preview.getAttribute('src');

    function show(src) {
        if (src) preview.src = src;
        preview.hidden = !src;
        empty.hidden = !!src;
    }

    input.addEventListener('change', () => {
        const file = input.files[0];
        if (file && (!/^image\/(jpeg|png|webp)$/.test(file.type) || file.size > 2 * 1024 * 1024)) {
            alert('Foto harus JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.');
            input.value = '';
        }
        remove.value = '0';
        show(input.files[0] ? URL.createObjectURL(input.files[0]) : original);
    });

    document.getElementById('deletePhoto').addEventListener('click', () => {
        input.value = '';
        remove.value = '1';
        show('');
    });

    form.addEventListener('reset', () => {
        remove.value = '0';
        show(original);
        form.querySelectorAll('input[name*="password"]').forEach((field) => { field.type = 'password'; });
    });

    form.addEventListener('submit', (event) => {
        if (form.password.value !== form.password_confirm.value) {
            event.preventDefault();
            alert('Konfirmasi password baru tidak sama.');
        }
    });
})();

// Ubah password: tombol lihat, indikator kekuatan, dan kecocokan konfirmasi
(function () {
    const form = document.getElementById('passwordForm');
    if (!form) return;

    form.querySelectorAll('.toggle-password').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.target);
            const hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';
            button.textContent = hidden ? 'Tutup' : 'Lihat';
        });
    });

    const bar = document.getElementById('strengthBar');
    const text = document.getElementById('strengthText');
    const match = document.getElementById('matchText');

    form.addEventListener('input', () => {
        const value = form.password.value;
        const score = [value.length >= 8, /[a-z]/.test(value) && /[A-Z]/.test(value), /\d/.test(value), /[^A-Za-z0-9]/.test(value)]
            .filter(Boolean).length;
        const level = !value ? 0 : (value.length < 8 || score <= 2 ? 1 : (score === 3 ? 2 : 3));

        bar.style.width = ['0', '33%', '66%', '100%'][level];
        bar.className = 'progress-bar ' + ['', 'bg-danger', 'bg-warning', 'bg-success'][level];
        text.textContent = ['Minimal 8 karakter.', 'Kekuatan: lemah', 'Kekuatan: sedang', 'Kekuatan: kuat'][level];

        const confirmValue = form.password_confirm.value;
        const same = confirmValue === value;
        match.textContent = !confirmValue ? '' : (same ? 'Password cocok.' : 'Password belum sama.');
        form.password_confirm.setCustomValidity(confirmValue && !same ? 'Password belum sama.' : '');
    });
})();

// FAQ: pencarian dan filter kategori
(function () {
    const search = document.getElementById('faqSearch');
    if (!search) return;

    const items = document.querySelectorAll('.faq-item');
    const buttons = document.querySelectorAll('.faq-filter');
    let category = '';

    function apply() {
        const keyword = search.value.trim().toLowerCase();
        let shown = 0;
        items.forEach((item) => {
            const match = (!category || item.dataset.category === category)
                && item.textContent.toLowerCase().includes(keyword);
            item.hidden = !match;
            if (match) shown++;
        });
        document.getElementById('faqEmpty').hidden = shown > 0;
    }

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            category = button.dataset.category;
            buttons.forEach((other) => {
                const active = other === button;
                other.classList.toggle('btn-travana', active);
                other.classList.toggle('btn-outline-travana', !active);
                other.setAttribute('aria-pressed', active);
            });
            apply();
        });
    });
    search.addEventListener('input', apply);
})();
