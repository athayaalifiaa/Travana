<?php if (($layout ?? 'public') === 'dashboard'): ?>
    </main>
</div>
<?php else: ?>
</main>
<footer class="footer-travana">
    <div class="container">
        <div class="row gy-4">
            <div class="col-md-4">
                <div class="brand mb-2">travana.</div>
                <p class="mb-0">Explore &middot; Stay &middot; Enjoy</p>
            </div>
            <div class="col-md-4" id="tentang">
                <h6>Tentang Kami</h6>
                <p class="mb-2">Platform booking glamping dan penyewaan perlengkapan camping.</p>
                <a class="link-light" href="<?= url('public/about.php') ?>">Selengkapnya</a>
            </div>
            <div class="col-md-4" id="kontak">
                <h6>Kontak</h6>
                <p class="mb-2">halo@travana.test<br>0812-0000-0000</p>
                <a class="link-light" href="<?= url('public/contact.php') ?>">Hubungi Kami</a>
            </div>
        </div>
        <hr>
        <p class="small text-center mb-0">&copy; <?= date('Y') ?> Travana &middot;
            <a class="link-light" href="<?= url('public/admin-login.php') ?>">Admin Portal</a></p>
    </div>
</footer>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/script.js') ?>"></script>
</body>
</html>
