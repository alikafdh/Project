@php
    $patientsPayload = $allPatients->map(fn ($p) => [
        'id'               => $p->id,
        'nama_pasien'      => $p->nama_pasien,
        'nomor_wa'         => $p->nomor_wa,
        'tipe_interval'    => $p->tipe_interval,
        'hari_ke'          => $p->hari_ke,
        'tanggal_spesifik' => $p->tanggal_spesifik?->format('Y-m-d'),
        'jam_kirim'        => $p->jam_kirim ? substr($p->jam_kirim, 0, 5) : '08:00',
        'jadwal'           => $p->jadwal ?? '',
        'template_pesan'   => $p->template_pesan ?? '',
        'status'           => $p->status,
    ])->values();
@endphp

<x-admin-layout title="Jadwal & Template Reminder">
    <div class="space-y-6" x-data="{
        patients: {{ \Illuminate\Support\Js::from($patientsPayload) }},
        selectedPatientId: '',
        quickTestReminderId: '',
        quickTestPhone: '',
        selectedNamaPasien: 'Ibu/Bpk Pasien',
        tipeInterval: 'bulanan',
        hariKe: 24,
        tanggalSpesifik: '',
        jamKirim: '08:00',
        jadwalLabel: '',
        statusAktif: 'aktif',
        templatePesan: 'Halo Ibu/Bpk {nama_pasien}, mengingatkan kembali jadwal kontrol / posyandu Anda di {nama_puskesmas} pada {tanggal}. Mohon hadir tepat waktu. Terima kasih.',
        loadQuickTestPatient() {
            const found = this.patients.find(p => String(p.id) === String(this.quickTestReminderId));
            this.quickTestPhone = found ? (found.nomor_wa || '') : '';
        },
        loadSelectedPatient() {
            const found = this.patients.find(p => String(p.id) === String(this.selectedPatientId));
            if (!found) {
                this.selectedNamaPasien = 'Ibu/Bpk Pasien';
                return;
            }
            this.selectedNamaPasien = found.nama_pasien;
            this.tipeInterval = found.tipe_interval || 'bulanan';
            this.hariKe = found.hari_ke || '';
            this.tanggalSpesifik = found.tanggal_spesifik || '';
            this.jamKirim = found.jam_kirim || '08:00';
            this.jadwalLabel = found.jadwal || '';
            this.statusAktif = found.status || 'aktif';
            this.templatePesan = found.template_pesan || this.templatePesan;
        },
        get previewMessage() {
            return (this.templatePesan || '')
                .replaceAll('{nama_pasien}', this.selectedNamaPasien || 'Nama Pasien')
                .replaceAll('{tanggal}', '{{ now()->translatedFormat('d F Y') }}')
                .replaceAll('{nama_puskesmas}', 'UPTD Puskesmas Cilimus');
        },
        insertToken(token) {
            const textarea = document.getElementById('template_pesan_input');
            if (textarea) {
                const start = textarea.selectionStart ?? textarea.value.length;
                const end = textarea.selectionEnd ?? textarea.value.length;
                const text = textarea.value;
                textarea.value = text.substring(0, start) + token + text.substring(end);
                this.templatePesan = textarea.value;
                textarea.focus();
                textarea.setSelectionRange(start + token.length, start + token.length);
            } else {
                this.templatePesan += ' ' + token;
            }
        }
    }">
        <!-- Sub-Tabs Horizontal Navigation Bar -->
        <div class="flex items-center justify-between flex-wrap gap-4">
            <x-admin.reminder-nav active="schedules" />
        </div>

        <!-- Header Section -->
        <div class="space-y-1">
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Jadwal &amp; Template Reminder WhatsApp</h1>
            <p class="text-sm text-slate-500 max-w-3xl leading-relaxed">
                Atur konfigurasi jadwal pengiriman, sesuaikan template pesan pasien terdaftar, dan uji koneksi gateway WhatsApp Fonnte tanpa perlu menginput ulang data pasien.
            </p>
        </div>

        <!-- Status Koneksi Gateway Fonnte -->
        <div class="p-4 rounded-2xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $isFonnteConfigured ? 'bg-emerald-50/70 border-emerald-200' : 'bg-amber-50 border-amber-200' }}">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 {{ $isFonnteConfigured ? 'bg-[#2E7D32] text-white' : 'bg-amber-500 text-white' }}">
                    <span class="material-symbols-outlined text-[20px]">{{ $isFonnteConfigured ? 'verified' : 'warning' }}</span>
                </div>
                <div>
                    <div class="text-sm font-bold {{ $isFonnteConfigured ? 'text-emerald-950' : 'text-amber-950' }}">
                        Gateway WhatsApp Fonnte: {{ $isFonnteConfigured ? 'Token Terkonfigurasi' : 'Token Belum Diatur (.env)' }}
                    </div>
                    <p class="text-xs {{ $isFonnteConfigured ? 'text-emerald-800' : 'text-amber-800' }} mt-0.5">
                        @if($isFonnteConfigured)
                            Endpoint aktif: <span class="font-mono">{{ $apiUrl }}</span> • Zona waktu scheduler: <span class="font-semibold">{{ config('app.timezone') }} (WIB)</span>.
                        @else
                            Tambahkan <code class="font-mono font-semibold bg-white/70 px-1 rounded">WHATSAPP_API_KEY=token-fonnte-anda</code> pada file <code class="font-mono">.env</code> agar pengiriman WhatsApp berjalan ke nomor pasien nyata.
                        @endif
                    </p>
                </div>
            </div>
            <a href="{{ route('admin.reminders.patients') }}" class="text-xs font-semibold text-[#2E7D32] hover:underline whitespace-nowrap">
                Kelola Daftar Pasien →
            </a>
        </div>

        <!-- 4 Summary Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Jadwal Aktif</span>
                    <h3 class="text-2xl font-bold text-[#2E7D32] mt-1">{{ $totalSchedules }}</h3>
                    <p class="text-xs text-emerald-600 font-medium flex items-center gap-1 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> Automasi aktif
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-[#2E7D32]">
                    <span class="material-symbols-outlined text-[26px]">calendar_month</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Sasaran Pasien</span>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ $totalPatients }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Nomor WA terdaftar</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center text-slate-700">
                    <span class="material-symbols-outlined text-[26px]">groups</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Terkirim Bulan Ini</span>
                    <h3 class="text-2xl font-bold text-[#2E7D32] mt-1">{{ $totalSentThisMonth }}</h3>
                    <p class="text-xs text-emerald-600 font-medium flex items-center gap-1 mt-0.5">
                        <span class="material-symbols-outlined text-[14px]">mark_chat_read</span> Pesan berhasil
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-[#2E7D32]">
                    <span class="material-symbols-outlined text-[26px]">forward_to_inbox</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Tingkat Keberhasilan</span>
                    <h3 class="text-2xl font-bold text-emerald-700 mt-1">{{ $successRate }}%</h3>
                    <p class="text-xs text-emerald-600 font-medium flex items-center gap-1 mt-0.5">
                        <span class="material-symbols-outlined text-[14px]">verified</span> Dari total log
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600">
                    <span class="material-symbols-outlined text-[26px]">query_stats</span>
                </div>
            </div>
        </div>

        <!-- Ringkasan Antrean Terdekat & Uji Gateway Fonnte -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Kiri: Ringkasan Jadwal Terdekat & Sebaran Klaster -->
            <div class="lg:col-span-7 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Jadwal Terdekat &amp; Sebaran Klaster</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Ringkasan antrean pengiriman aktif berikutnya (kelola data pasien di tab Pasien Terdaftar).</p>
                    </div>
                    <a href="{{ route('admin.reminders.patients') }}" class="text-xs font-semibold text-[#2E7D32] hover:underline whitespace-nowrap">
                        Lihat Semua ({{ $totalPatients }})
                    </a>
                </div>

                <!-- Badges Sebaran Klaster -->
                <div class="flex flex-wrap gap-2">
                    @foreach($klasters as $klaster)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-50 border border-slate-200 text-xs text-slate-700">
                            <span class="font-medium">{{ $klaster->nama }}</span>
                            <span class="px-1.5 py-0.2 rounded-full bg-emerald-100 text-[#2E7D32] font-bold text-[11px]">{{ $klaster->reminders_count }}</span>
                        </span>
                    @endforeach
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50/90 border-b border-slate-200 text-slate-500 text-[11px] uppercase tracking-wider font-semibold">
                                <th class="py-3 px-3 text-center w-10">No</th>
                                <th class="py-3 px-3">Pasien</th>
                                <th class="py-3 px-3">Klaster</th>
                                <th class="py-3 px-3">Jadwal &amp; Jam</th>
                                <th class="py-3 px-3 whitespace-nowrap">Kirim Berikutnya</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($upcomingReminders as $index => $item)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3 px-3 text-center font-mono text-slate-400">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <div class="font-bold text-slate-800">{{ $item->nama_pasien }}</div>
                                        <div class="text-[11px] font-mono text-slate-400">{{ $item->nomor_wa }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        @if($item->klaster)
                                            <span class="font-medium text-slate-700">{{ $item->klaster->nama }}</span>
                                        @else
                                            <span class="text-slate-400">Umum</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <div class="font-semibold text-[#2E7D32]">{{ $item->jadwal ?? ucfirst($item->tipe_interval) }}</div>
                                        <div class="text-[11px] font-mono text-slate-500 mt-0.5">{{ $item->jam_kirim ? substr($item->jam_kirim, 0, 5) : '08:00' }} WIB</div>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap text-slate-600 font-mono text-[11px]">
                                        {{ $item->next_run_at ? $item->next_run_at->format('d M Y H:i') : '-' }}
                                    </td>
                                    <td class="py-3 px-3 text-right whitespace-nowrap">
                                        <button type="button"
                                                @click="selectedPatientId = '{{ $item->id }}'; loadSelectedPatient(); document.getElementById('form-buat-jadwal').scrollIntoView({ behavior: 'smooth' })"
                                                class="px-3 py-1.5 rounded-lg border border-emerald-200 text-xs font-semibold text-[#2E7D32] hover:bg-emerald-50 transition-colors whitespace-nowrap">
                                            Atur Jadwal
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 px-4 text-center text-xs text-slate-400">
                                        Belum ada jadwal reminder aktif. Daftarkan pasien melalui tab <strong>Pasien Terdaftar</strong>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Kanan: Uji Koneksi & Kirim Cepat Fonnte -->
            <div class="lg:col-span-5 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
                <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-[#2E7D32] flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]">send</span>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Uji Koneksi Fonnte Gateway</h2>
                        <p class="text-xs text-slate-400">Kirim pesan percobaan langsung ke nomor WhatsApp.</p>
                    </div>
                </div>

                <form action="{{ route('admin.reminders.sendTest') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="quick_test_reminder" class="text-xs font-bold text-slate-700 block mb-1">
                            Ambil Template dari Pasien (Opsional)
                        </label>
                        <select name="reminder_id"
                                id="quick_test_reminder"
                                x-model="quickTestReminderId"
                                @change="loadQuickTestPatient()"
                                class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                            <option value="">-- Kirim Pesan Uji Bebas --</option>
                            @foreach($allPatients as $patientOption)
                                <option value="{{ $patientOption->id }}">{{ $patientOption->nama_pasien }} ({{ $patientOption->nomor_wa }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="quick_test_phone" class="text-xs font-bold text-slate-700 block mb-1">
                            Nomor WhatsApp Tujuan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               name="target_phone"
                               id="quick_test_phone"
                               x-model="quickTestPhone"
                               required
                               placeholder="08xxxxxxxxxx atau +628..."
                               class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs font-mono focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>

                    <div>
                        <label for="quick_test_message" class="text-xs font-bold text-slate-700 block mb-1">
                            Isi Pesan Uji (Opsional bila pilih pasien)
                        </label>
                        <textarea name="message" id="quick_test_message" rows="3" placeholder="Halo, ini uji coba pengiriman WhatsApp Fonnte dari UPTD Puskesmas Cilimus." class="w-full p-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]"></textarea>
                    </div>

                    <button type="submit" class="w-full h-10 rounded-xl text-white text-xs font-bold shadow-sm hover:opacity-95 flex items-center justify-center gap-1.5" style="background-color: #2E7D32;">
                        <span class="material-symbols-outlined text-[17px]">send</span>
                        <span>Kirim Pesan Uji Fonnte</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- FORM KONFIGURASI JADWAL & TEMPLATE UNTUK PASIEN TERDAFTAR -->
        <div id="form-buat-jadwal" class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-[#2E7D32] flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]">tune</span>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Konfigurasi Jadwal &amp; Template Pesan Pasien</h2>
                        <p class="text-xs text-slate-400">Pilih pasien yang sudah terdaftar untuk mengatur atau memperbarui jadwal dan template pesannya.</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('admin.reminders.storeSchedule') }}" method="POST" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="sched_reminder_id" class="text-xs font-bold text-slate-700 block mb-1">
                            Pilih Pasien Terdaftar <span class="text-rose-500">*</span>
                        </label>
                        <select name="reminder_id"
                                id="sched_reminder_id"
                                x-model="selectedPatientId"
                                @change="loadSelectedPatient()"
                                required
                                class="w-full h-11 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                            <option value="">-- Pilih Pasien dari Daftar --</option>
                            @foreach($allPatients as $patientOption)
                                <option value="{{ $patientOption->id }}">
                                    {{ $patientOption->nama_pasien }} ({{ $patientOption->nomor_wa }}) — {{ $patientOption->klaster->nama ?? 'Umum' }}
                                </option>
                            @endforeach
                        </select>
                        @if($allPatients->isEmpty())
                            <p class="text-[11px] text-amber-600 mt-1">
                                Belum ada pasien terdaftar. Silakan daftarkan pasien terlebih dahulu di tab <a href="{{ route('admin.reminders.patients') }}" class="underline font-semibold">Pasien Terdaftar</a>.
                            </p>
                        @endif
                    </div>

                    <div>
                        <label for="sched_status" class="text-xs font-bold text-slate-700 block mb-1">Status Keaktifan</label>
                        <select name="status" id="sched_status" x-model="statusAktif" class="w-full h-11 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                            <option value="aktif">Aktif (Kirim otomatis)</option>
                            <option value="nonaktif">Nonaktif (Jeda sementara)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label for="sched_tipe_interval" class="text-xs font-bold text-slate-700 block mb-1">Tipe Frekuensi</label>
                        <select name="tipe_interval" id="sched_tipe_interval" x-model="tipeInterval" class="w-full h-11 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                            <option value="bulanan">Bulanan (Berulang)</option>
                            <option value="sekali">Sekali Jalan</option>
                        </select>
                    </div>

                    <div x-show="tipeInterval === 'bulanan'">
                        <label for="sched_hari_ke" class="text-xs font-bold text-slate-700 block mb-1">Tanggal Kirim Bulanan</label>
                        <input type="number" name="hari_ke" id="sched_hari_ke" x-model="hariKe" min="1" max="31" placeholder="Contoh: 24" class="w-full h-11 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>

                    <div x-show="tipeInterval === 'sekali'" x-cloak>
                        <label for="sched_tanggal_spesifik" class="text-xs font-bold text-slate-700 block mb-1">Tanggal Spesifik</label>
                        <input type="date" name="tanggal_spesifik" id="sched_tanggal_spesifik" x-model="tanggalSpesifik" class="w-full h-11 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>

                    <div>
                        <label for="sched_jam_kirim" class="text-xs font-bold text-slate-700 block mb-1">Jam Blast Otomatis (WIB) <span class="text-rose-500">*</span></label>
                        <input type="time" name="jam_kirim" id="sched_jam_kirim" x-model="jamKirim" required class="w-full h-11 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>

                    <div>
                        <label for="sched_jadwal" class="text-xs font-bold text-slate-700 block mb-1">Label Jadwal (Opsional)</label>
                        <input type="text" name="jadwal" id="sched_jadwal" x-model="jadwalLabel" placeholder="Contoh: Setiap Tgl 24 Posyandu" class="w-full h-11 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>
                </div>

                <!-- Template Pesan dengan Chip Token & Live Preview -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                    <div class="lg:col-span-7 space-y-2">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <label for="template_pesan_input" class="text-xs font-bold text-slate-700">
                                Konfigurasi Template Pesan Pengingat <span class="text-rose-500">*</span>
                            </label>

                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[11px] font-semibold text-slate-400">Sisipkan token:</span>
                                <button type="button"
                                        @click="insertToken('{nama_pasien}')"
                                        class="px-2.5 py-1 rounded-lg text-xs font-mono font-semibold bg-emerald-50 text-[#2E7D32] border border-emerald-200 hover:bg-emerald-100 transition-colors">
                                    + {nama_pasien}
                                </button>
                                <button type="button"
                                        @click="insertToken('{tanggal}')"
                                        class="px-2.5 py-1 rounded-lg text-xs font-mono font-semibold bg-emerald-50 text-[#2E7D32] border border-emerald-200 hover:bg-emerald-100 transition-colors">
                                    + {tanggal}
                                </button>
                                <button type="button"
                                        @click="insertToken('{nama_puskesmas}')"
                                        class="px-2.5 py-1 rounded-lg text-xs font-mono font-semibold bg-emerald-50 text-[#2E7D32] border border-emerald-200 hover:bg-emerald-100 transition-colors">
                                    + {nama_puskesmas}
                                </button>
                            </div>
                        </div>

                        <textarea name="template_pesan"
                                  id="template_pesan_input"
                                  x-model="templatePesan"
                                  rows="5"
                                  required
                                  class="w-full p-3.5 rounded-xl border-slate-200 text-xs text-slate-800 leading-relaxed focus:border-[#2E7D32] focus:ring-[#2E7D32] shadow-inner"></textarea>
                    </div>

                    <div class="lg:col-span-5 space-y-2">
                        <span class="text-xs font-bold text-slate-700 block">Pratinjau Pesan WhatsApp</span>
                        <div class="p-4 rounded-2xl bg-[#E8F5E9] border border-emerald-200 text-xs text-slate-800 leading-relaxed min-h-[124px] whitespace-pre-line" x-text="previewMessage"></div>
                        <p class="text-[11px] text-slate-400">Token variabel otomatis diganti saat pesan dikirim oleh Fonnte Gateway.</p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="submit" class="px-6 py-2.5 rounded-xl text-white text-xs font-bold shadow-md hover:opacity-95 transition-all flex items-center gap-2" style="background-color: #2E7D32;">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        <span>Simpan Jadwal &amp; Template</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
