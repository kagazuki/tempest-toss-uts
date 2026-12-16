/**
 * Tempest University - Frontend Presentation Script
 * Fully client-side interactive experience for Pemrograman Web UTS
 */

// User Profiles Database (Mock in LocalStorage)
const DEFAULT_USERS = {
    student: {
        role: 'student',
        role_label: 'Mahasiswa',
        full_name: 'Arya Pertamax',
        email: 'aryapertamax@student.tempest.ac.id',
        phone_number: '081234567890',
        nim: '1301213045',
        program_name: 'S1 Informatika - Kampus Jakarta',
        faculty_name: 'Fakultas Informatika',
        academic_status: 'Aktif',
        enrollment_year: '2021'
    },
    coordinator: {
        role: 'coordinator',
        role_label: 'Koordinator',
        full_name: 'Dr. Ir. Nguyenn, M.T.',
        email: 'nguyenn@tempest.ac.id',
        phone_number: '081198765432',
        nim: 'NIP: 198504122010121002',
        program_name: 'Layanan Kemahasiswaan & Akademik',
        faculty_name: 'Fakultas Informatika',
        academic_status: 'Dosen / Koordinator',
        enrollment_year: '2010'
    },
    admin: {
        role: 'admin',
        role_label: 'Administrator',
        full_name: 'Bambang Widodoh, S.Kom.',
        email: 'admin.layanan@tempest.ac.id',
        phone_number: '081387654321',
        nim: 'NIP: 198207152008011003',
        program_name: 'Biro Administrasi Akademik',
        faculty_name: 'Direktorat Sistem Informasi',
        academic_status: 'Staf Administrasi',
        enrollment_year: '2008'
    }
};

function getActiveUser() {
    const saved = localStorage.getItem('tempest_frontend_user');
    if (saved) {
        try { return JSON.parse(saved); } catch (e) {}
    }
    return DEFAULT_USERS.student;
}

function setActiveUser(user) {
    localStorage.setItem('tempest_frontend_user', JSON.stringify(user));
}

// Initialize Theme & User on Load
$(function () {
    // Theme Management
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
        localStorage.setItem('tempest_theme', theme);
        $('[data-theme-toggle]').each(function () {
            $(this).html(theme === 'dark' ? 
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>' : 
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>')
                   .attr('title', theme === 'dark' ? 'Ganti ke Mode Terang' : 'Ganti ke Mode Gelap');
        });
    }

    const currentTheme = localStorage.getItem('tempest_theme') || 
        (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    applyTheme(currentTheme);

    $(document).on('click', '[data-theme-toggle]', function () {
        const nextTheme = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        applyTheme(nextTheme);
    });

    // Populate Active User Info in Navigation
    const activeUser = getActiveUser();
    $('.user-nav-name').text(activeUser.full_name);
    $('.user-nav-role').text(activeUser.role_label);
    $('.user-nav-avatar').text(activeUser.full_name.charAt(0));

    // Simple Login Logic
    $('#login-form').on('submit', function (e) {
        e.preventDefault();
        const role = $('#sso-role').val() || 'student';
        const user = DEFAULT_USERS[role];
        setActiveUser(user);

        // Show Impressive Animated Loading Screen
        const loading = $('#login-loading-screen');
        loading.addClass('active');

        setTimeout(function () {
            $('#loading-progress-bar').css('width', '75%');
            $('#loading-status-text').text('Memverifikasi kredensial akun SSO...');
        }, 350);

        setTimeout(function () {
            $('#loading-progress-bar').css('width', '95%');
            $('#loading-status-text').text('Menyiapkan sesi portal terpadu...');
        }, 750);

        setTimeout(function () {
            sessionStorage.setItem('just_logged_in', 'true');
            window.location.href = 'dashboard.html';
        }, 1200);
    });

    // 1-Click Fast Login Buttons
    $('[data-fast-login]').on('click', function () {
        const role = $(this).data('fast-login');
        $('#sso-role').val(role);
        $('#login-form').trigger('submit');
    });

    // Welcome Splash on Dashboard
    if (sessionStorage.getItem('just_logged_in') === 'true') {
        sessionStorage.removeItem('just_logged_in');
        const welcome = $('#welcome-splash-screen');
        if (welcome.length) {
            welcome.css('display', 'flex');
            setTimeout(function () {
                welcome.remove();
            }, 2100);
        }
    }

    // Service Search Filter on Dashboard
    $('[data-service-search]').on('input', function () {
        const query = $(this).val().toLowerCase().trim();
        const cards = $('[data-service-card]');
        let count = 0;

        cards.each(function () {
            const match = $(this).data('search').toLowerCase().includes(query);
            $(this).prop('hidden', !match);
            if (match) count++;
        });

        $('.service-search-empty').prop('hidden', count > 0);
        $('.service-count').text(count + ' / ' + cards.length);
    });

    // Application Status Filter on Applications Page
    $('[data-status-filter]').on('click', function () {
        $('[data-status-filter]').removeClass('btn-primary').addClass('btn-light');
        $(this).removeClass('btn-light').addClass('btn-primary');

        const status = $(this).data('status-filter');
        const rows = $('[data-app-row]');
        let visibleCount = 0;

        rows.each(function () {
            if (status === 'all' || $(this).data('status') === status) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        $('#empty-filter-state').toggle(visibleCount === 0);
    });

    // Profile Edit Form Handler
    $('#profile-form').on('submit', function (e) {
        e.preventDefault();
        const updated = {
            ...activeUser,
            full_name: $('#full_name').val(),
            email: $('#email').val(),
            phone_number: $('#phone_number').val()
        };
        setActiveUser(updated);

        $('#profile-success-alert').fadeIn();
        setTimeout(function () {
            window.location.reload();
        }, 800);
    });

    // Simulate Decision (Coordinator / Admin on Detail Page)
    $('[data-decision-btn]').on('click', function () {
        const decision = $(this).data('decision-btn');
        const note = $('#review-note').val() || 'Telah ditinjau dan diverifikasi.';

        if (decision === 'approved') {
            $('#live-status-badge').removeClass().addClass('status-badge status-approved').text('Disetujui');
            $('#official-letter-section').slideDown();
            $('#review-card').slideUp();
            alert('✓ Permohonan surat berhasil disetujui! Berkas resmi PDF kini siap diunduh.');
        } else {
            $('#live-status-badge').removeClass().addClass('status-badge status-rejected').text('Ditolak');
            $('#review-card').slideUp();
            alert('Catatan penolakan telah disimpan.');
        }
    });
});

