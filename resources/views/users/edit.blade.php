<x-app-layout>
    <x-slot name="title">Edit Pengguna - {{ $user->name }}</x-slot>

    <div class="user-edit-container" data-animate="panel">
        <!-- Breadcrumb -->
        <div class="breadcrumb mb-3">
            <a href="{{ route('users.index') }}"><x-lucide-users style="font-size:12px;" /> Data Pengguna</a>
            <span class="breadcrumb-sep"><x-lucide-chevron-right style="font-size:10px;" /></span>
            <span style="color:#1e293b;font-weight:600;">Edit Pengguna</span>
        </div>

        <!-- Header Profile Banner -->
        <div class="card mb-4 user-profile-banner">
            <div class="card-body" style="padding: 20px 24px;">
                <div class="user-banner-flex">
                    <div class="user-avatar-badge">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    <div class="user-banner-info">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <h2 class="user-banner-title" data-animate="header">{{ $user->name }}</h2>
                            @if($user->is_active)
                                <span class="badge badge-success"><x-lucide-circle-check style="font-size:10px;" /> Akun Aktif</span>
                            @else
                                <span class="badge badge-danger"><x-lucide-circle-x style="font-size:10px;" /> Nonaktif</span>
                            @endif
                        </div>
                        <div class="user-banner-meta">
                            <span><x-lucide-mail class="text-muted" /> {{ $user->email }}</span>
                            <span class="meta-dot">&bull;</span>
                            <span><x-lucide-id-card class="text-muted" /> ID: #{{ $user->id }}</span>
                            @if($user->roles->count() > 0)
                                <span class="meta-dot">&bull;</span>
                                <span class="text-primary fw-600"><x-lucide-shield /> {{ $user->roles->pluck('name')->implode(', ') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="user-banner-action">
                        <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">
                            <x-lucide-arrow-left /> Kembali
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Card -->
        <div class="card shadow-sm user-form-card">
            <div class="card-header user-form-header">
                <div class="flex items-center gap-2">
                    <div class="icon-circle icon-circle-warning">
                        <x-lucide-user-pen />
                    </div>
                    <div>
                        <span class="card-title" style="font-size:16px;">Formulir Perubahan Data</span>
                        <p class="text-muted" style="font-size:12px;margin:2px 0 0 0;">Perbarui data identitas, kredensial, hak akses, dan gudang operasional.</p>
                    </div>
                </div>
            </div>

            <div class="card-body user-form-body">
                @if (isset($errors) && $errors->any())
                    <div class="alert alert-danger mb-4" style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:14px;border-radius:10px;">
                        <strong style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">
                            <x-lucide-triangle-alert /> Terdapat kesalahan pada pengisian form:
                        </strong>
                        <ul style="margin:0;padding-left:22px;font-size:13px;line-height:1.5;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('users.update', $user) }}" id="editUserForm">
                    @csrf 
                    @method('PUT')

                    <!-- SECTION 1: IDENTITAS UTAMA -->
                    <div class="form-section mb-4">
                        <div class="section-title-wrap">
                            <x-lucide-user class="text-primary" />
                            <h3 class="section-title">Informasi Akun</h3>
                        </div>

                        <div class="grid grid-2 responsive-grid">
                            <div class="mb-3">
                                <label class="form-label" for="userName">
                                    Nama Lengkap <span class="text-danger">*</span>
                                </label>
                                <div class="input-icon-wrap">
                                    <x-lucide-user class="input-icon" />
                                    <input type="text" id="userName" name="name" value="{{ old('name', $user->name) }}" class="form-control with-icon" placeholder="Contoh: Budi Santoso" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="userEmail">
                                    Alamat Email <span class="text-danger">*</span>
                                </label>
                                <div class="input-icon-wrap">
                                    <x-lucide-mail class="input-icon" />
                                    <input type="email" id="userEmail" name="email" value="{{ old('email', $user->email) }}" class="form-control with-icon" placeholder="nama@arsikon.co.id" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3" style="max-width: 320px;">
                            <label class="form-label" for="userActive">
                                Status Akun
                            </label>
                            <div class="input-icon-wrap">
                                <x-lucide-toggle-right class="input-icon" />
                                <select id="userActive" name="is_active" class="form-control with-icon">
                                    <option value="1" {{ old('is_active', $user->is_active ? '1' : '0') == '1' ? 'selected' : '' }}>🟢 Aktif (Bisa Login)</option>
                                    <option value="0" {{ old('is_active', $user->is_active ? '1' : '0') == '0' ? 'selected' : '' }}>🔴 Nonaktif (Akses Ditutup)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-divider"></div>

                    <!-- SECTION 2: KEAMANAN & PASSWORD -->
                    <div class="form-section mb-4">
                        <div class="section-title-wrap">
                            <x-lucide-lock class="text-warning" />
                            <h3 class="section-title">Keamanan & Password</h3>
                        </div>
                        <p class="text-muted" style="font-size:12.5px;margin-bottom:14px;background:#f8fafc;padding:8px 12px;border-radius:6px;border-left:3px solid #f59e0b;">
                            <x-lucide-info class="text-warning" /> Biarkan kedua kolom di bawah <strong>kosong</strong> apabila pengguna tidak ingin mengubah kata sandi saat ini.
                        </p>

                        <div class="grid grid-2 responsive-grid">
                            <div class="mb-3">
                                <label class="form-label" for="userPassword">
                                    Password Baru
                                </label>
                                <div class="input-icon-wrap">
                                    <x-lucide-key-round class="input-icon" />
                                    <input type="password" id="userPassword" name="password" class="form-control with-icon with-eye" placeholder="Minimal 8 karakter">
                                    <button type="button" class="password-eye-btn" onclick="toggleUserPassword('userPassword', this)" aria-label="Tampilkan password" title="Lihat / sembunyikan password">
                                        <span class="eye-open"><x-lucide-eye class="w-4 h-4" /></span>
                                        <span class="eye-closed" style="display:none;"><x-lucide-eye-off class="w-4 h-4" /></span>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="userPasswordConfirm">
                                    Konfirmasi Password Baru
                                </label>
                                <div class="input-icon-wrap">
                                    <x-lucide-check-check class="input-icon" />
                                    <input type="password" id="userPasswordConfirm" name="password_confirmation" class="form-control with-icon with-eye" placeholder="Ulangi password baru">
                                    <button type="button" class="password-eye-btn" onclick="toggleUserPassword('userPasswordConfirm', this)" aria-label="Tampilkan konfirmasi password" title="Lihat / sembunyikan password">
                                        <span class="eye-open"><x-lucide-eye class="w-4 h-4" /></span>
                                        <span class="eye-closed" style="display:none;"><x-lucide-eye-off class="w-4 h-4" /></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-divider"></div>

                    <!-- SECTION 3: ROLE & JABATAN -->
                    <div class="form-section mb-4">
                        <div class="flex items-center justify-between flex-wrap gap-2 mb-2">
                            <div class="section-title-wrap mb-0">
                                <x-lucide-shield class="text-purple" />
                                <h3 class="section-title">Role / Jabatan Pengguna <span class="text-danger">*</span></h3>
                            </div>
                            @if(auth()->user()->hasAnyRole(['Admin Pusat', 'Owner']))
                            <a href="{{ route('roles.index') }}" target="_blank" class="role-manage-link" title="Buka kelola jabatan di tab baru">
                                <x-lucide-sliders-horizontal /> Kelola Jabatan
                            </a>
                            @endif
                        </div>
                        <p class="text-muted" style="font-size:12.5px;margin-bottom:12px;">Pilih peran yang diberikan. Satu pengguna dapat memiliki lebih dari satu peran operasional jika dibutuhkan.</p>

                        @php $userRoles = $user->roles->pluck('name')->toArray(); @endphp
                        <div class="roles-grid">
                            @foreach($roles as $role)
                            @php
                                $roleConfig = match($role->name) {
                                    'Owner' => ['icon' => 'crown', 'color' => '#7c3aed', 'bg' => 'rgba(124,58,237,0.1)', 'desc' => 'Pemilik Sistem (Akses penuh tanpa batas ke seluruh modul)'],
                                    'Admin Pusat' => ['icon' => 'shield-check', 'color' => '#d97706', 'bg' => 'rgba(217,119,6,0.1)', 'desc' => 'Kantor Pusat (Full kontrol user, gudang, jabatan, master data & logistik)'],
                                    'Admin Logistik Pusat' => ['icon' => 'warehouse', 'color' => '#2563eb', 'bg' => 'rgba(37,99,235,0.1)', 'desc' => 'Sentral Logistik Jakarta (Kelola material, alat, stok gudang pusat, distribusi)'],
                                    'Admin Logistik Proyek' => ['icon' => 'hard-hat', 'color' => '#0891b2', 'bg' => 'rgba(8,145,178,0.1)', 'desc' => 'Site Proyek (Penerimaan kiriman, stok site, peminjaman alat & pemakaian)'],
                                    'Admin Pengadaan' => ['icon' => 'file-spreadsheet', 'color' => '#059669', 'bg' => 'rgba(5,150,105,0.1)', 'desc' => 'Pengadaan Pusat & Purchase Order (Pemasok, harga resmi, pembayaran vendor)'],
                                    'Admin Pengadaan Proyek' => ['icon' => 'receipt', 'color' => '#0284c7', 'bg' => 'rgba(2,132,199,0.1)', 'desc' => 'Site Proyek - Khusus Pengisian Nota Harian (Bon belanja toko, harga PO dirahasiakan)'],
                                    'Site Engineer' => ['icon' => 'user-check', 'color' => '#475569', 'bg' => 'rgba(71,85,105,0.1)', 'desc' => 'Staff Operasional (Mengajukan peminjaman alat & PO Lapangan)'],
                                    default => ['icon' => 'id-card', 'color' => '#64748b', 'bg' => 'rgba(100,116,139,0.1)', 'desc' => 'Hak akses jabatan khusus'],
                                };
                                $isChecked = in_array($role->name, old('roles', $userRoles));
                            @endphp
                            <label class="role-card-item {{ $isChecked ? 'active' : '' }}">
                                <div class="role-card-checkbox">
                                    <input type="checkbox" name="roles[]" value="{{ $role->name }}" 
                                        {{ $isChecked ? 'checked' : '' }} onchange="this.closest('.role-card-item').classList.toggle('active', this.checked)">
                                </div>
                                <div class="role-card-icon" style="background:{{ $roleConfig['bg'] }};color:{{ $roleConfig['color'] }};">
                                    <x-dynamic-component :component="'lucide-'.$roleConfig['icon']" class="w-4 h-4" />
                                </div>
                                <div class="role-card-details">
                                    <div class="role-card-name">{{ $role->name }}</div>
                                    <div class="role-card-desc">{{ $roleConfig['desc'] }}</div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="form-divider"></div>

                    <!-- SECTION 4: PENUGASAN GUDANG AKSES -->
                    <div class="form-section mb-4">
                        <div class="section-title-wrap">
                            <x-lucide-boxes class="text-info" />
                            <h3 class="section-title">Penugasan Akses Gudang</h3>
                        </div>
                        <p class="text-muted" style="font-size:12.5px;margin-bottom:12px;">Pilih lokasi gudang yang diizinkan untuk dikelola atau dilihat oleh pengguna ini.</p>

                        @php $assignedWarehouses = $user->warehouses->pluck('id')->toArray(); @endphp
                        <div class="warehouses-selection-grid">
                            @forelse($warehouses as $wh)
                            @php
                                $isWhChecked = in_array($wh->id, old('warehouse_ids', $assignedWarehouses));
                                $isCentral = $wh->is_central || in_array($wh->type, ['central', 'main', 'pusat']);
                            @endphp
                            <label class="wh-select-card {{ $isWhChecked ? 'active' : '' }}">
                                <input type="checkbox" name="warehouse_ids[]" value="{{ $wh->id }}"
                                    {{ $isWhChecked ? 'checked' : '' }} onchange="this.closest('.wh-select-card').classList.toggle('active', this.checked)">
                                <div class="wh-select-body">
                                    <div class="wh-select-header">
                                        <span class="wh-name">{{ $wh->name }}</span>
                                        @if($isCentral)
                                            <span class="badge badge-primary wh-badge"><x-lucide-building-2 /> Pusat</span>
                                        @else
                                            <span class="badge badge-info wh-badge"><x-lucide-hard-hat /> Proyek</span>
                                        @endif
                                    </div>
                                    <div class="wh-location text-muted">
                                        <x-lucide-map-pin style="font-size:11px;" /> {{ $wh->address ?: 'Lokasi Sentral Jakarta' }}
                                    </div>
                                </div>
                            </label>
                            @empty
                            <div class="p-3 text-muted" style="background:#f8fafc;border-radius:8px;font-size:13px;">
                                Belum ada data gudang yang terdaftar di sistem.
                            </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- FORM FOOTER ACTIONS -->
                    <div class="form-actions-bar">
                        <div class="flex items-center gap-2 flex-wrap form-buttons-wrapper">
                            <button type="submit" class="btn btn-primary btn-submit-form">
                                <x-lucide-save /> Simpan Perubahan
                            </button>
                            <a href="{{ route('users.index') }}" class="btn btn-secondary btn-cancel-form">
                                <x-lucide-x /> Batal
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('styles')
    <style>
        .user-edit-container {
            width: 100%;
        }

        /* Profile Banner */
        .user-profile-banner {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }

        .user-banner-flex {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .user-avatar-badge {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
            color: #ffffff;
            font-size: 22px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.25);
            flex-shrink: 0;
        }

        .user-banner-info {
            flex: 1;
            min-width: 220px;
        }

        .user-banner-title {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
            line-height: 1.2;
        }

        .user-banner-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 13px;
            color: #64748b;
            margin-top: 4px;
        }

        .meta-dot {
            color: #cbd5e1;
        }

        .user-banner-action {
            flex-shrink: 0;
        }

        /* Form Card */
        .user-form-card {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 4px 16px rgba(0,0,0,0.04);
            overflow: hidden;
        }

        .user-form-header {
            padding: 18px 24px;
            background: #ffffff;
            border-bottom: 1px solid #f1f5f9;
        }

        .icon-circle {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        .icon-circle-warning {
            background: rgba(245, 158, 11, 0.12);
            color: #d97706;
        }

        .user-form-body {
            padding: 24px;
        }

        /* Section Titles */
        .section-title-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
        }

        .section-title {
            font-size: 14.5px;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }

        .form-divider {
            height: 1px;
            background: #f1f5f9;
            margin: 24px 0;
        }

        /* Input With Icon */
        .input-icon-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-wrap .input-icon {
            position: absolute;
            left: 12px;
            color: #94a3b8;
            font-size: 14px;
            pointer-events: none;
            transition: color 0.2s;
        }

        .input-icon-wrap .form-control.with-icon {
            padding-left: 36px;
        }

        .input-icon-wrap .form-control.with-eye {
            padding-right: 40px;
        }

        .password-eye-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            cursor: pointer;
            border-radius: 6px;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .password-eye-btn:hover {
            color: #2563eb;
            background: rgba(37, 99, 235, 0.08);
        }

        .input-icon-wrap .form-control:focus + .input-icon,
        .input-icon-wrap:focus-within .input-icon {
            color: #2563eb;
        }

        /* Roles Grid */
        .role-manage-link {
            font-size: 12px;
            font-weight: 600;
            color: #2563eb;
            text-decoration: none;
            background: rgba(37,99,235,0.08);
            padding: 4px 10px;
            border-radius: 6px;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .role-manage-link:hover {
            background: #2563eb;
            color: #ffffff;
        }

        .roles-grid {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .role-card-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 14px;
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
            user-select: none;
        }

        .role-card-item:hover {
            border-color: #cbd5e1;
            background: #f8fafc;
            transform: translateY(-1px);
        }

        .role-card-item.active {
            border-color: #3b82f6;
            background: rgba(59, 130, 246, 0.03);
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.08);
        }

        .role-card-checkbox input[type="checkbox"] {
            width: 17px;
            height: 17px;
            cursor: pointer;
            accent-color: #2563eb;
            border-radius: 4px;
            margin: 0;
            display: block;
        }

        .role-card-icon {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            flex-shrink: 0;
        }

        .role-card-details {
            flex: 1;
            min-width: 0;
        }

        .role-card-name {
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
        }

        .role-card-desc {
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
            line-height: 1.35;
        }

        /* Warehouse Selection Grid */
        .warehouses-selection-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .wh-select-card {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 12px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 9px;
            cursor: pointer;
            transition: all 0.2s ease;
            user-select: none;
        }

        .wh-select-card:hover {
            border-color: #cbd5e1;
            background: #ffffff;
        }

        .wh-select-card.active {
            border-color: #2563eb;
            background: rgba(37,99,235,0.03);
        }

        .wh-select-card input[type="checkbox"] {
            margin-top: 3px;
            width: 16px;
            height: 16px;
            accent-color: #2563eb;
            cursor: pointer;
            flex-shrink: 0;
        }

        .wh-select-body {
            flex: 1;
            min-width: 0;
        }

        .wh-select-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 2px;
        }

        .wh-name {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wh-badge {
            font-size: 9.5px;
            padding: 1px 6px;
            flex-shrink: 0;
        }

        .wh-location {
            font-size: 11.5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Form Actions Bar */
        .form-actions-bar {
            margin-top: 30px;
            padding-top: 18px;
            border-top: 1px solid #f1f5f9;
        }

        .btn-submit-form {
            padding: 10px 22px;
            font-size: 14px;
            font-weight: 700;
        }

        .btn-cancel-form {
            padding: 10px 18px;
            font-size: 14px;
        }

        /* RESPONSIVE MOBILE TWEAKS */
        @media (max-width: 768px) {
            .user-edit-container {
                max-width: 100%;
            }

            .user-banner-flex {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .user-banner-action {
                width: 100%;
            }

            .user-banner-action .btn {
                width: 100%;
                justify-content: center;
            }

            .user-form-body {
                padding: 16px;
            }

            .responsive-grid {
                grid-template-columns: 1fr !important;
                gap: 0;
            }

            .warehouses-selection-grid {
                grid-template-columns: 1fr !important;
            }

            .form-buttons-wrapper {
                flex-direction: column;
                width: 100%;
            }

            .btn-submit-form,
            .btn-cancel-form {
                width: 100%;
                justify-content: center;
                padding: 12px;
            }
        }
    </style>
    @endpush

    @push('scripts')
    <script>
        function toggleUserPassword(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input || !btn) return;
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            const eyeOpen = btn.querySelector('.eye-open');
            const eyeClosed = btn.querySelector('.eye-closed');
            if (eyeOpen && eyeClosed) {
                eyeOpen.style.display = isPassword ? 'none' : 'inline-flex';
                eyeClosed.style.display = isPassword ? 'inline-flex' : 'none';
            }
            btn.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
        }
    </script>
    @endpush
</x-app-layout>
