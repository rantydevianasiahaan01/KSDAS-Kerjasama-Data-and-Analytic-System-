<div class="card-body">
    <a href="" class="text-nowrap logo-img text-center mb-4 d-block w-100">
        <img src="/img/logo-dark-text.png" class="dark-logo" style="height: 72px;" alt="Logo-dark" />
    </a>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($qrCode != null): ?>
        <div>
            <div class="position-relative text-center">
                <p class="mb-0 fs-4 px-3 d-inline-block bg-body text-dark z-index-5 position-relative">
                    QRCODE-TOTP
                </p>
                <span class="border-top w-100 position-absolute top-50 start-50 translate-middle"> </span>
            </div>

            <div class="text-center">
                Scan QRCode berikut pada smartphone kamu, menggunakan aplikasi Authenticator seperti <a
                    class="text-primary" href="https://play.google.com/store/apps/details?id=com.azure.authenticator"
                    target="_blank">Microsoft
                    Authenticator</a>
                atau <a class="text-primary"
                    href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2"
                    target="_blank">Google Authenticator</a>
            </div>

            <div class="mb-4 text-center">
                <img src="<?php echo e($qrCode); ?>" alt="QR Code" class="img-fluid rounded-2" style="max-width: 100%;">
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>


    <div class="position-relative text-center">
        <p class="mb-0 fs-4 px-3 d-inline-block bg-body text-dark z-index-5 position-relative">
            Verifikasi-TOTP
        </p>
        <span class="border-top w-100 position-absolute top-50 start-50 translate-middle"></span>
    </div>

    <div class="mb-4 text-center">Silahkan menyelesaikan verifikasi 2 langkah dengan memasukkan kode yang ditampilkan
        pada
        aplikasi Authenticator untuk melanjutkan.</div>

    <form wire:submit.prevent="submit">
        <div class="mb-3">
            <label class="form-label">Token</label>
            <input type="number" class="form-control <?php $__errorArgs = ['token'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" wire:model="token">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['token'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <div>
                    <span class="text-danger"><?php echo e($message); ?></span>
                </div>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-8 rounded-2">
            Kirim
        </button>

        <hr>

        <a onclick="onLogout()" class="btn btn-danger w-100 py-8 mb-4 rounded-2">
            Keluar
        </a>

    </form>
</div>


<?php $__env->startSection('others-js'); ?>
    <script>
        document.addEventListener("livewire:initialized", () => {
            hidePreloader();
        });
    </script>
<?php $__env->stopSection(); ?>
<?php /**PATH C:\Users\deonb\OneDrive\Desktop\kelompok 3\KSDAS-Kerjasama-Data-and-Analytic-System-\resources\views/features/auth/totp-livewire.blade.php ENDPATH**/ ?>