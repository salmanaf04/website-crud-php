<?php
$status_saat_ini = $status_pemasaran_ui ?? 'Tersedia';
$is_tersedia_ui  = ($status_saat_ini === 'Tersedia');
$on_checked      = !empty($use_online);
$off_checked     = !empty($use_offline);
?>
<div id="wrap_pemasaran" class="subclass-form mb-3<?= $is_tersedia_ui ? '' : ' d-none'; ?>" style="display: <?= $is_tersedia_ui ? 'block' : 'none'; ?>;">
    <h6 class="subclass-title"><i class="bi bi-megaphone" aria-hidden="true"></i> Info Saluran Pemasaran</h6>
    <p class="marketing-helper-text">Pilih satu atau kedua saluran pemasaran yang aktif untuk properti ini.</p>

    <div class="marketing-channel-group">
        <div class="form-check marketing-check-card">
            <input class="form-check-input" type="checkbox" name="saluran_online" id="cb_saluran_online" value="1" <?= $on_checked ? 'checked' : ''; ?>>
            <label class="form-check-label" for="cb_saluran_online">
                <i class="bi bi-globe2 text-teal" aria-hidden="true"></i>
                <span>Saluran Online</span>
            </label>
        </div>
        <div id="wrap_saluran_online" class="marketing-subfield<?= ($is_tersedia_ui && $on_checked) ? '' : ' d-none'; ?>" style="display: <?= ($is_tersedia_ui && $on_checked) ? 'block' : 'none'; ?>;">
            <label class="form-label" for="nama_platform">Nama Platform Online <span class="text-danger">*</span></label>
            <input type="text" name="nama_platform" id="nama_platform" class="form-control" maxlength="50" placeholder="Contoh: Tokopedia, Facebook, OLX" value="<?= htmlspecialchars((string)($nama_platform ?? '')); ?>" <?= ($is_tersedia_ui && $on_checked) ? 'required' : 'disabled'; ?>>
        </div>
    </div>

    <div class="marketing-channel-group mb-2">
        <div class="form-check marketing-check-card">
            <input class="form-check-input" type="checkbox" name="saluran_offline" id="cb_saluran_offline" value="1" <?= $off_checked ? 'checked' : ''; ?>>
            <label class="form-check-label" for="cb_saluran_offline">
                <i class="bi bi-telephone-outbound text-navy" aria-hidden="true"></i>
                <span>Saluran Offline</span>
            </label>
        </div>
        <div id="wrap_saluran_offline" class="marketing-subfield<?= ($is_tersedia_ui && $off_checked) ? '' : ' d-none'; ?>" style="display: <?= ($is_tersedia_ui && $off_checked) ? 'block' : 'none'; ?>;">
            <label class="form-label" for="nomor_kontak">Nomor Kontak Pemasaran Offline <span class="text-danger">*</span></label>
            <input type="text" name="nomor_kontak" id="nomor_kontak" class="form-control" maxlength="13" pattern="[0-9]{10,13}" placeholder="Contoh: 08123456789" value="<?= htmlspecialchars((string)($nomor_kontak ?? '')); ?>" <?= ($is_tersedia_ui && $off_checked) ? 'required' : 'disabled'; ?>>
            <div class="form-text">Masukkan 10–13 digit nomor telepon aktif tanpa spasi atau tanda hubung.</div>
        </div>
    </div>
</div>

<script>
function toggleSubSaluran(checkboxId, wrapId, inputId, isTersedia) {
    const cb = document.getElementById(checkboxId);
    const wrap = document.getElementById(wrapId);
    const input = document.getElementById(inputId);
    if (!cb || !wrap || !input) return;

    const aktif = isTersedia && cb.checked;
    wrap.classList.toggle('d-none', !aktif);
    wrap.style.display = aktif ? 'block' : 'none';
    input.disabled = !aktif;
    input.required = aktif;
}

function togglePemasaran() {
    const statusEl = document.getElementById('status_ketersediaan');
    const wrap = document.getElementById('wrap_pemasaran');
    if (!statusEl || !wrap) return;

    const isTersedia = (statusEl.value === 'Tersedia');
    wrap.classList.toggle('d-none', !isTersedia);
    wrap.style.display = isTersedia ? 'block' : 'none';
    if (isTersedia) {
        void wrap.offsetWidth;
        wrap.classList.add('is-visible');
    } else {
        wrap.classList.remove('is-visible');
    }

    toggleSubSaluran('cb_saluran_online', 'wrap_saluran_online', 'nama_platform', isTersedia);
    toggleSubSaluran('cb_saluran_offline', 'wrap_saluran_offline', 'nomor_kontak', isTersedia);
}

document.addEventListener('DOMContentLoaded', function () {
    const statusEl = document.getElementById('status_ketersediaan');
    const cbOnline = document.getElementById('cb_saluran_online');
    const cbOffline = document.getElementById('cb_saluran_offline');

    if (statusEl) {
        statusEl.addEventListener('change', togglePemasaran);
    }
    if (cbOnline) {
        cbOnline.addEventListener('change', togglePemasaran);
    }
    if (cbOffline) {
        cbOffline.addEventListener('change', togglePemasaran);
    }
    togglePemasaran();
});
window.addEventListener('pageshow', togglePemasaran);
</script>
