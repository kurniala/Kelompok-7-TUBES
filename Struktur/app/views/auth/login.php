<?php
$scriptName = isset($_SERVER['SCRIPT_NAME']) ? (string) $_SERVER['SCRIPT_NAME'] : '';
$scriptDir = str_replace('\\', '/', dirname($scriptName));
$baseUrl = rtrim($scriptDir, '/');
if (in_array($baseUrl, ['/', '.'], true)) {
    $baseUrl = '';
}

$loginAction = $baseUrl . '/login';

$oldUsername = '';
if (isset($_SESSION['_old']['username'])) {
    $oldUsername = (string) $_SESSION['_old']['username'];
    unset($_SESSION['_old']['username']);
} elseif (!empty($_POST['username'])) {
    $oldUsername = (string) $_POST['username'];
}

$errorMessage = '';
if (!empty($error)) {
    $errorMessage = (string) $error;
} elseif (isset($_SESSION['flash'])) {
    $flashData = $_SESSION['flash'];
    unset($_SESSION['flash']);
    if (is_array($flashData)) {
        if (!empty($flashData['message'])) {
            $errorMessage = (string) $flashData['message'];
        } elseif (!empty($flashData['msg'])) {
            $errorMessage = (string) $flashData['msg'];
        }
    } else {
        $errorMessage = (string) $flashData;
    }
}
?>
<style>
    body.auth-body {
        min-height: 100vh;
        margin: 0;
        padding: 28px 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #fdfbf7;
        background-image:
            radial-gradient(circle at 10% 15%, rgba(253, 230, 138, 0.5) 0%, transparent 36%),
            radial-gradient(circle at 90% 85%, rgba(254, 243, 199, 0.75) 0%, transparent 40%),
            radial-gradient(circle at 50% 50%, #ffffff 0%, #faf5ea 100%);
    }

    .login-shell {
        width: 100%;
        max-width: 920px;
    }

    .login-split-card {
        display: grid;
        grid-template-columns: 1.05fr 1fr;
        background: #ffffff;
        border: 1px solid #efe7d6;
        border-radius: 26px;
        box-shadow:
            0 24px 60px rgba(92, 64, 24, 0.08),
            0 4px 16px rgba(217, 119, 6, 0.05);
        overflow: hidden;
    }

    /* Sisi Kiri: Brand Showcase */
    .login-showcase {
        position: relative;
        padding: 44px 40px;
        background: linear-gradient(155deg, #fffdf9 0%, #fef7e4 52%, #fdecc8 100%);
        border-right: 1px solid #f3e8d2;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        overflow: hidden;
    }

    .login-showcase::before {
        content: "";
        position: absolute;
        width: 260px;
        height: 260px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(245, 158, 11, 0.16) 0%, transparent 70%);
        top: -75px;
        right: -75px;
        pointer-events: none;
    }

    .login-showcase::after {
        content: "";
        position: absolute;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(217, 119, 6, 0.12) 0%, transparent 70%);
        bottom: -70px;
        left: -60px;
        pointer-events: none;
    }

    .showcase-top {
        position: relative;
        z-index: 1;
    }

    .showcase-brand-row {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 26px;
    }

    .showcase-logo {
        width: 58px;
        height: 58px;
        border-radius: 17px;
        background: #ffffff;
        border: 1.5px solid #f6dfa8;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 22px rgba(217, 119, 6, 0.14);
        flex-shrink: 0;
    }

    .showcase-logo svg {
        width: 36px;
        height: 36px;
    }

    .showcase-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 11px;
        border-radius: 999px;
        background: #ffffff;
        border: 1px solid #f4e2bc;
        color: #b45309;
        font-family: var(--font-display);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        margin-bottom: 4px;
    }

    .showcase-pill-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #d97706;
    }

    .showcase-brand-name {
        font-family: var(--font-display);
        font-size: 20px;
        font-weight: 800;
        color: #292018;
        line-height: 1.2;
    }

    .showcase-headline {
        font-family: var(--font-display);
        font-size: 24px;
        font-weight: 800;
        color: #3d2814;
        line-height: 1.3;
        margin: 0 0 10px;
    }

    .showcase-desc {
        font-size: 13.5px;
        color: #6e5c49;
        line-height: 1.6;
        margin: 0 0 28px;
    }

    .showcase-features {
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
        gap: 13px;
    }

    .showcase-feature-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.82);
        border: 1px solid rgba(243, 226, 188, 0.9);
        backdrop-filter: blur(6px);
    }

    .feature-icon-box {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #fef3c7;
        color: #b45309;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .feature-icon-box svg {
        width: 17px;
        height: 17px;
    }

    .feature-text-title {
        font-family: var(--font-display);
        font-size: 13px;
        font-weight: 700;
        color: #292018;
        margin-bottom: 2px;
    }

    .feature-text-sub {
        font-size: 12px;
        color: #6e6359;
        line-height: 1.45;
    }

    /* Sisi Kanan: Form Login */
    .login-form-pane {
        padding: 46px 42px;
        background: #ffffff;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .login-kicker {
        font-family: var(--font-display);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: #d97706;
        margin-bottom: 6px;
    }

    .login-heading {
        font-family: var(--font-display);
        font-size: 26px;
        font-weight: 800;
        color: #292018;
        margin: 0 0 8px;
        line-height: 1.2;
    }

    .login-sub {
        font-size: 13.5px;
        color: #6e6359;
        margin: 0 0 26px;
        line-height: 1.55;
    }

    .login-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        border-radius: 12px;
        background: #fdf0f3;
        border: 1px solid #f7cad6;
        color: #c8375d;
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 20px;
    }

    .login-field {
        margin-bottom: 18px;
    }

    .login-field label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: #3d3228;
        margin-bottom: 7px;
    }

    .input-icon-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    .input-leading-icon {
        position: absolute;
        left: 14px;
        width: 17px;
        height: 17px;
        color: #9c8f80;
        pointer-events: none;
        transition: color 0.16s ease;
    }

    .input-icon-wrap input {
        width: 100%;
        height: 46px;
        padding: 0 42px 0 42px;
        border-radius: 12px;
        border: 1px solid #e6dec8;
        background-color: #fcfaf5;
        color: #292018;
        font-size: 14px;
        transition: all 0.18s ease;
    }

    .input-icon-wrap input:focus {
        outline: none;
        background-color: #ffffff;
        border-color: #f59e0b;
        box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.14);
    }

    .input-icon-wrap:focus-within .input-leading-icon {
        color: #d97706;
    }

    .pwd-toggle-btn {
        position: absolute;
        right: 10px;
        width: 32px;
        height: 32px;
        border: none;
        border-radius: 8px;
        background: transparent;
        color: #9c8f80;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        transition: all 0.15s ease;
    }

    .pwd-toggle-btn:hover {
        background: #fef3c7;
        color: #b45309;
    }

    .pwd-toggle-btn svg {
        width: 17px;
        height: 17px;
    }

    .login-btn {
        width: 100%;
        height: 48px;
        margin-top: 8px;
        border: none;
        border-radius: 13px;
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #ffffff;
        font-family: var(--font-display);
        font-size: 14.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        box-shadow: 0 10px 22px rgba(217, 119, 6, 0.26);
        transition: all 0.18s ease;
    }

    .login-btn:hover {
        background: linear-gradient(135deg, #e58e07 0%, #b45309 100%);
        transform: translateY(-1px);
        box-shadow: 0 14px 26px rgba(217, 119, 6, 0.34);
    }

    .login-btn svg {
        width: 17px;
        height: 17px;
    }

    .login-footer-note {
        margin-top: 24px;
        padding-top: 16px;
        border-top: 1px solid #f4efe4;
        text-align: center;
        font-size: 12px;
        color: #9c8f80;
    }

    @media (max-width: 820px) {
        .login-split-card {
            grid-template-columns: 1fr;
            max-width: 440px;
            margin: 0 auto;
        }
        .login-showcase {
            padding: 28px 26px 24px;
            border-right: none;
            border-bottom: 1px solid #f3e8d2;
        }
        .showcase-features,
        .showcase-desc {
            display: none;
        }
        .showcase-brand-row {
            margin-bottom: 12px;
        }
        .showcase-headline {
            font-size: 19px;
            margin-bottom: 0;
        }
        .login-form-pane {
            padding: 30px 26px 32px;
        }
    }
</style>

<div class="login-shell">
    <div class="login-split-card">
        <!-- PANEL KIRI: IDENTITAS & FITUR -->
        <section class="login-showcase" aria-label="Tentang Kue Mama Kembar">
            <div class="showcase-top">
                <div class="showcase-brand-row">
                    <div class="showcase-logo" aria-hidden="true">
                        <svg viewBox="0 0 48 48" fill="none">
                            <path d="M24 6.5c2.2 2.3 2.2 4.8 0 7-2.2-2.2-2.2-4.7 0-7Z" fill="#f59e0b"/>
                            <path d="M24 13.5v4" stroke="#4a2e1b" stroke-width="2.2" stroke-linecap="round"/>
                            <circle cx="16.5" cy="15.5" r="1.4" fill="#fbbf24"/>
                            <circle cx="31.5" cy="15.5" r="1.4" fill="#fbbf24"/>
                            <rect x="13" y="17.5" width="22" height="8.5" rx="3.2" fill="#fde68a" stroke="#4a2e1b" stroke-width="2"/>
                            <path d="M13 21.5c2.2 2 4.4 2 6.6 0 2.2 2 4.4 2 6.6 0 2.2 2 4.4 2 6.6 0 1 .9 1.6 1.1 2.2.8" stroke="#d97706" stroke-width="2" stroke-linecap="round"/>
                            <rect x="9" y="26" width="30" height="11.5" rx="3.8" fill="#fef3c7" stroke="#4a2e1b" stroke-width="2"/>
                            <path d="M9 31c2.5 2 5 2 7.5 0s5 2 7.5 0 5 2 7.5 0 5 2 7.5 0" stroke="#d97706" stroke-width="2" stroke-linecap="round"/>
                            <path d="M6 38h36" stroke="#4a2e1b" stroke-width="2.2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <div class="showcase-pill">
                            <span class="showcase-pill-dot"></span>
                            Admin UMKM
                        </div>
                        <div class="showcase-brand-name">Kue Mama Kembar</div>
                    </div>
                </div>

                <h2 class="showcase-headline">Kelola Etalase &amp; Pesanan Pre-Order Lebih Rapi.</h2>
                <p class="showcase-desc">
                    Sistem pencatatan harian untuk memantau stok kue etalase, jadwal penggorengan PO WhatsApp, dan rekap laba kotor secara akurat.
                </p>
            </div>

            <div class="showcase-features">
                <div class="showcase-feature-item">
                    <div class="feature-icon-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3 2"/>
                        </svg>
                    </div>
                    <div>
                        <div class="feature-text-title">Jadwal Goreng &amp; Ambil PO</div>
                        <div class="feature-text-sub">Pengingat otomatis 2 jam sebelum pesanan diambil pelanggan.</div>
                    </div>
                </div>

                <div class="showcase-feature-item">
                    <div class="feature-icon-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 4.5A2.5 2.5 0 0 1 7.5 2h9A2.5 2.5 0 0 1 19 4.5v16.2a.8.8 0 0 1-1.26.65L15.5 19.8l-2.24 1.55a.8.8 0 0 1-.92 0L10.1 19.8l-2.24 1.55A.8.8 0 0 1 6.6 20.7V4.5Z"/>
                            <path d="M9 8h6M9 12h4"/>
                        </svg>
                    </div>
                    <div>
                        <div class="feature-text-title">Nota Digital &amp; Pantau DP</div>
                        <div class="feature-text-sub">Cetak nota transaksi dan cek sisa tagihan pelanggan dengan cepat.</div>
                    </div>
                </div>

                <div class="showcase-feature-item">
                    <div class="feature-icon-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/>
                            <polyline points="16 7 22 7 22 13"/>
                        </svg>
                    </div>
                    <div>
                        <div class="feature-text-title">Laporan Laba Harian</div>
                        <div class="feature-text-sub">Rekap otomatis omzet masuk dibandingkan belanja bahan baku.</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- PANEL KANAN: FORM LOGIN -->
        <section class="login-form-pane" aria-label="Form Masuk Admin">
            <div class="login-kicker">Selamat Datang Kembali</div>
            <h1 class="login-heading">Masuk ke Dashboard</h1>
            <p class="login-sub">Gunakan akun pengelola untuk mencatat transaksi dan melihat laporan harian.</p>

            <?php if ($errorMessage !== ''): ?>
                <div class="login-alert" role="alert">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 8v4M12 16h.01"/>
                    </svg>
                    <span><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= htmlspecialchars($loginAction, ENT_QUOTES, 'UTF-8') ?>" autocomplete="on">
                <?php if (class_exists('Csrf')): ?>
                    <input type="hidden" name="_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

                <div class="login-field">
                    <label for="username">Username</label>
                    <div class="input-icon-wrap">
                        <svg class="input-leading-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 20c0-3.8 3.6-6.5 8-6.5s8 2.7 8 6.5"/>
                        </svg>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= htmlspecialchars($oldUsername, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Masukkan username"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <div class="login-field">
                    <label for="password">Password</label>
                    <div class="input-icon-wrap">
                        <svg class="input-leading-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="4" y="11" width="16" height="10" rx="2.5"/>
                            <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                        </svg>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            required
                        >
                        <button type="button" class="pwd-toggle-btn" id="toggleLoginPwd" aria-label="Tampilkan atau sembunyikan password" title="Lihat password">
                            <svg id="eyeIconShow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg id="eyeIconHide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                                <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.2 0-10-7-10-7a18.45 18.45 0 0 1 5.06-5.94"/>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.2 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19"/>
                                <path d="m1 1 22 22"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-btn">
                    <span>Masuk ke Sistem</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"/>
                        <path d="m13 6 6 6-6 6"/>
                    </svg>
                </button>
            </form>

            <div class="login-footer-note">
                Sistem Pencatatan Penjualan &amp; Pre-Order &middot; Kue Mama Kembar
            </div>
        </section>
    </div>
</div>

<script>
(function () {
    var btn = document.getElementById('toggleLoginPwd');
    var input = document.getElementById('password');
    var iconShow = document.getElementById('eyeIconShow');
    var iconHide = document.getElementById('eyeIconHide');
    if (btn && input) {
        btn.addEventListener('click', function () {
            var isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            if (iconShow && iconHide) {
                iconShow.style.display = isHidden ? 'none' : 'block';
                iconHide.style.display = isHidden ? 'block' : 'none';
            }
        });
    }
})();
</script>