<x-admin-layout title="Pasien Reminder WhatsApp">
    <div class="space-y-6" x-data="{
        registerModalOpen: false,
        editModalOpen: false,
        deleteModalOpen: false,
        testModalOpen: false,
        createInterval: 'bulanan',
        editUrl: '',
        editForm: {
            id: '',
            nama_pasien: '',
            nomor_wa: '',
            klaster_id: '',
            tipe_interval: 'bulanan',
            hari_ke: 1,
            tanggal_spesifik: '',
            jam_kirim: '08:00',
            jadwal: '',
            template_pesan: '',
            status: 'aktif'
        },
        deleteUrl: '',
        deleteName: '',
        selectedReminder: null,
        targetPhone: '',
        openRegisterModal() {
            this.createInterval = 'bulanan';
            this.registerModalOpen = true;
        },
        openEditModal(patient, url) {
            this.editUrl = url;
            this.editForm = {
                id: patient.id,
                nama_pasien: patient.nama_pasien,
                nomor_wa: patient.nomor_wa,
                klaster_id: String(patient.klaster_id ?? ''),
                tipe_interval: patient.tipe_interval || 'bulanan',
                hari_ke: patient.hari_ke ?? '',
                tanggal_spesifik: patient.tanggal_spesifik ?? '',
                jam_kirim: patient.jam_kirim ? patient.jam_kirim.substring(0, 5) : '08:00',
                jadwal: patient.jadwal ?? '',
                template_pesan: patient.template_pesan ?? '',
                status: patient.status || 'aktif'
            };
            this.editModalOpen = true;
        },
        openDeleteModal(url, name) {
            this.deleteUrl = url;
            this.deleteName = name;
            this.deleteModalOpen = true;
        },
        openTestModal(reminder) {
            this.selectedReminder = reminder;
            this.targetPhone = reminder.nomor_wa;
            this.testModalOpen = true;
        },
        appendToken(fieldId, token, isEdit = false) {
            const el = document.getElementById(fieldId);
            if (!el) {
                return;
            }
            const start = el.selectionStart ?? el.value.length;
            const end = el.selectionEnd ?? el.value.length;
            el.value = el.value.substring(0, start) + token + el.value.substring(end);
            if (isEdit) {
                this.editForm.template_pesan = el.value;
            }
            el.focus();
            el.setSelectionRange(start + token.length, start + token.length);
        }
    }">
        <!-- Sub-Tabs Horizontal Navigation Bar -->
        <div class="flex items-center justify-between flex-wrap gap-4">
            <x-admin.reminder-nav active="patients" />

            <button type="button"
                    @click="openRegisterModal()"
                    class="h-11 px-5 rounded-xl text-white font-bold text-xs flex items-center gap-2 shadow-sm transition-all hover:opacity-95"
                    style="background-color: #2E7D32;">
                <span class="material-symbols-outlined text-[18px]">person_add</span>
                <span>+ Daftarkan Pasien Baru</span>
            </button>
        </div>

        <!-- Header Section -->
        <div class="space-y-1">
            <div class="flex items-center gap-1.5 text-xs text-slate-500 font-medium">
                <span>Admin Portal</span>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span>Kelola Reminder WhatsApp</span>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-[#2E7D32] font-semibold">Pasien Terdaftar</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Daftar Pasien Reminder WhatsApp</h1>
            <p class="text-sm text-slate-500 max-w-3xl leading-relaxed">
                Pusat pengelolaan data pasien, jadwal pengiriman otomatis, serta template pesan reminder WhatsApp UPTD Puskesmas Cilimus.
            </p>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800">
                <div class="flex items-center gap-2 font-bold text-sm">
                    <span class="material-symbols-outlined text-[20px]">error</span>
                    <span>Terdapat kesalahan pengisian formulir:</span>
                </div>
                <ul class="mt-2 list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 4 Summary Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Pasien Terdaftar</span>
                    <h3 class="text-2xl font-bold text-[#2E7D32] mt-1">{{ $totalPatients }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Pasien sasaran notifikasi</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-[#2E7D32]">
                    <span class="material-symbols-outlined text-[26px]">groups</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Pasien Status Aktif</span>
                    <h3 class="text-2xl font-bold text-emerald-700 mt-1">{{ $activePatients }}</h3>
                    <p class="text-xs text-emerald-600 font-medium flex items-center gap-1 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> Siap dikirimi pesan
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600">
                    <span class="material-symbols-outlined text-[26px]">check_circle</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Pasien Nonaktif</span>
                    <h3 class="text-2xl font-bold text-slate-600 mt-1">{{ $inactivePatients }}</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Dijeda sementara</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500">
                    <span class="material-symbols-outlined text-[26px]">pause_circle</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Jadwal Hari Ini</span>
                    <h3 class="text-2xl font-bold text-[#2E7D32] mt-1">{{ $scheduledThisWeek }}</h3>
                    <p class="text-xs text-emerald-600 font-medium flex items-center gap-1 mt-0.5">
                        <span class="material-symbols-outlined text-[14px]">today</span> Jatuh tempo hari ini
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-[#2E7D32]">
                    <span class="material-symbols-outlined text-[26px]">notifications_active</span>
                </div>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <form method="GET" action="{{ route('admin.reminders.patients') }}" class="flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-3">
                <div class="relative flex-1">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[20px]">search</span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama pasien, nomor WhatsApp, atau jadwal..."
                           class="w-full h-11 pl-10 pr-4 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-[#2E7D32] focus:ring-[#2E7D32] transition-all">
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="min-w-[180px]">
                        <select name="klaster_id" class="w-full h-11 px-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:bg-white focus:border-[#2E7D32] focus:ring-[#2E7D32] cursor-pointer">
                            <option value="">Semua Klaster ILP</option>
                            @foreach($klasters as $klaster)
                                <option value="{{ $klaster->id }}" {{ (string) request('klaster_id') === (string) $klaster->id ? 'selected' : '' }}>
                                    {{ $klaster->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-[130px]">
                        <select name="tipe_interval" class="w-full h-11 px-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:bg-white focus:border-[#2E7D32] focus:ring-[#2E7D32] cursor-pointer">
                            <option value="">Semua Interval</option>
                            <option value="bulanan" {{ request('tipe_interval') === 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                            <option value="sekali" {{ request('tipe_interval') === 'sekali' ? 'selected' : '' }}>Sekali Jalan</option>
                        </select>
                    </div>

                    <div class="min-w-[130px]">
                        <select name="status" class="w-full h-11 px-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:bg-white focus:border-[#2E7D32] focus:ring-[#2E7D32] cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Status Aktif</option>
                            <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>

                    <button type="submit" class="h-11 px-4 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 transition-colors flex items-center gap-1.5 shadow-sm">
                        <span class="material-symbols-outlined text-[16px]">filter_list</span>
                        <span>Filter</span>
                    </button>

                    @if(request()->anyFilled(['search', 'klaster_id', 'tipe_interval', 'status']))
                        <a href="{{ route('admin.reminders.patients') }}" class="h-11 px-3 rounded-xl border border-slate-200 text-xs font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-50 flex items-center transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Data Pasien -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
            <div class="overflow-x-auto w-full">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wider font-semibold">
                            <th class="py-4 px-4 w-12 text-center">No</th>
                            <th class="py-4 px-4">Nama Pasien</th>
                            <th class="py-4 px-3">Nomor WhatsApp</th>
                            <th class="py-4 px-3">Klaster Sasaran</th>
                            <th class="py-4 px-3">Jadwal &amp; Jam Blast</th>
                            <th class="py-4 px-4">Template Pesan</th>
                            <th class="py-4 px-3 text-center">Status</th>
                            <th class="py-4 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($patients as $index => $patient)
                            <tr class="hover:bg-slate-50/70 transition-colors group">
                                <td class="py-4 px-4 text-center text-xs font-mono text-slate-400">
                                    {{ $patients->firstItem() + $index }}
                                </td>

                                <td class="py-4 px-4 font-bold text-slate-800 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-full bg-emerald-100 text-[#2E7D32] flex items-center justify-center font-bold text-xs flex-shrink-0">
                                            {{ strtoupper(substr($patient->nama_pasien, 0, 2)) }}
                                        </div>
                                        <div>
                                            <div>{{ $patient->nama_pasien }}</div>
                                            <div class="text-[11px] text-slate-400 font-normal">ID: #RM-{{ str_pad($patient->id, 4, '0', STR_PAD_LEFT) }}</div>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-4 px-3 whitespace-nowrap">
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $patient->nomor_wa) }}" target="_blank" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-mono font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 transition-colors">
                                        <span class="material-symbols-outlined text-[15px] text-[#2E7D32]">chat</span>
                                        <span>{{ $patient->nomor_wa }}</span>
                                    </a>
                                </td>

                                <td class="py-4 px-3 whitespace-nowrap">
                                    @if($patient->klaster)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $patient->klaster->nama }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-50 text-slate-400">
                                            Umum
                                        </span>
                                    @endif
                                </td>

                                <td class="py-4 px-3 whitespace-nowrap text-xs text-slate-600">
                                    <div class="font-semibold text-slate-800">{{ $patient->jadwal ?? ucfirst($patient->tipe_interval) }}</div>
                                    <div class="text-[11px] text-slate-400 flex items-center gap-1 mt-0.5">
                                        <span class="material-symbols-outlined text-[12px]">schedule</span>
                                        <span>{{ $patient->jam_kirim ? substr($patient->jam_kirim, 0, 5) : '08:00' }} WIB</span>
                                        <span class="uppercase text-[10px] px-1.5 py-0.2 rounded bg-slate-100 text-slate-500">{{ $patient->tipe_interval }}</span>
                                    </div>
                                </td>

                                <td class="py-4 px-4 min-w-[220px] max-w-xs text-xs text-slate-500">
                                    <p class="line-clamp-2 leading-relaxed bg-slate-50 p-2 rounded-lg border border-slate-100">
                                        {{ $patient->template_pesan }}
                                    </p>
                                </td>

                                <td class="py-4 px-3 text-center whitespace-nowrap">
                                    <form action="{{ route('admin.reminders.toggle', $patient) }}" method="POST" class="inline-block">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                title="Klik untuk ubah status"
                                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold border transition-colors {{ $patient->status === 'aktif' ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                            @if($patient->status === 'aktif')
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                                <span>Aktif</span>
                                            @else
                                                <span>Nonaktif</span>
                                            @endif
                                        </button>
                                    </form>
                                </td>

                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1 justify-end">
                                        <button type="button"
                                                @click="openTestModal({ id: {{ $patient->id }}, nama_pasien: '{{ addslashes($patient->nama_pasien) }}', nomor_wa: '{{ $patient->nomor_wa }}' })"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-emerald-200 text-xs font-semibold text-[#2E7D32] hover:bg-emerald-50 transition-colors"
                                                title="Uji coba kirim pesan WhatsApp">
                                            <span class="material-symbols-outlined text-[15px]">send</span>
                                            <span>Tes Kirim</span>
                                        </button>

                                        <button type="button"
                                                @click="openEditModal({
                                                    id: {{ $patient->id }},
                                                    nama_pasien: @js($patient->nama_pasien),
                                                    nomor_wa: @js($patient->nomor_wa),
                                                    klaster_id: {{ $patient->klaster_id }},
                                                    tipe_interval: @js($patient->tipe_interval),
                                                    hari_ke: @js($patient->hari_ke),
                                                    tanggal_spesifik: @js($patient->tanggal_spesifik?->format('Y-m-d')),
                                                    jam_kirim: @js($patient->jam_kirim),
                                                    jadwal: @js($patient->jadwal),
                                                    template_pesan: @js($patient->template_pesan),
                                                    status: @js($patient->status)
                                                }, '{{ route('admin.reminders.update', $patient) }}')"
                                                class="p-2 rounded-lg text-slate-500 hover:text-[#2E7D32] hover:bg-emerald-50 transition-colors"
                                                title="Edit Data &amp; Jadwal Pasien">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </button>

                                        <button type="button"
                                                @click="openDeleteModal('{{ route('admin.reminders.destroy', $patient) }}', '{{ addslashes($patient->nama_pasien) }}')"
                                                class="p-2 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                title="Hapus Data Pasien">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 px-6 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                                            <span class="material-symbols-outlined text-[26px]">person_off</span>
                                        </div>
                                        <p class="font-semibold text-slate-600">Belum ada pasien reminder terdaftar.</p>
                                        <p class="text-xs text-slate-400 mt-1">Gunakan tombol "+ Daftarkan Pasien Baru" di atas untuk mendaftarkan nomor WhatsApp pasien.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($patients->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $patients->links() }}
                </div>
            @endif
        </div>

        <!-- MODAL DAFTARKAN PASIEN BARU -->
        <div x-show="registerModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="registerModalOpen = false" class="bg-white w-full max-w-lg rounded-2xl p-6 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 text-[#2E7D32] flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">person_add</span>
                        </div>
                        <h3 class="text-base font-bold text-slate-800">Daftarkan Pasien Reminder Baru</h3>
                    </div>
                    <button type="button" @click="registerModalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form action="{{ route('admin.reminders.storePatient') }}" method="POST" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label for="nama_pasien" class="text-xs font-bold text-slate-700 block mb-1">
                            Nama Lengkap Pasien <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="nama_pasien" id="nama_pasien" required placeholder="Contoh: Ny. Siti Rahmawati" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="nomor_wa" class="text-xs font-bold text-slate-700 block mb-1">
                                Nomor WhatsApp (E.164) <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="nomor_wa" id="nomor_wa" required placeholder="08xxxxxxxxxx atau +628..." class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs font-mono focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        </div>

                        <div>
                            <label for="klaster_id" class="text-xs font-bold text-slate-700 block mb-1">
                                Klaster ILP <span class="text-rose-500">*</span>
                            </label>
                            <select name="klaster_id" id="klaster_id" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                                <option value="">-- Pilih Klaster --</option>
                                @foreach($klasters as $klaster)
                                    <option value="{{ $klaster->id }}">{{ $klaster->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="tipe_interval" class="text-xs font-bold text-slate-700 block mb-1">Interval</label>
                            <select name="tipe_interval" id="tipe_interval" x-model="createInterval" class="w-full h-10 px-2.5 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                                <option value="bulanan">Bulanan</option>
                                <option value="sekali">Sekali Jalan</option>
                            </select>
                        </div>
                        <div x-show="createInterval === 'bulanan'">
                            <label for="hari_ke" class="text-xs font-bold text-slate-700 block mb-1">Tanggal Bulanan</label>
                            <input type="number" name="hari_ke" id="hari_ke" min="1" max="31" placeholder="Tgl 1-31" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        </div>
                        <div x-show="createInterval === 'sekali'" x-cloak>
                            <label for="tanggal_spesifik" class="text-xs font-bold text-slate-700 block mb-1">Tanggal Kirim</label>
                            <input type="date" name="tanggal_spesifik" id="tanggal_spesifik" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        </div>
                        <div>
                            <label for="jam_kirim" class="text-xs font-bold text-slate-700 block mb-1">Jam Blast (WIB)</label>
                            <input type="time" name="jam_kirim" id="jam_kirim" value="08:00" class="w-full h-10 px-2.5 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between flex-wrap gap-1 mb-1">
                            <label for="template_pesan" class="text-xs font-bold text-slate-700">
                                Template Pesan WhatsApp <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="appendToken('template_pesan', '{nama_pasien}')" class="px-1.5 py-0.5 rounded bg-emerald-50 text-[#2E7D32] border border-emerald-200 text-[10px] font-mono font-semibold hover:bg-emerald-100">+{nama_pasien}</button>
                                <button type="button" @click="appendToken('template_pesan', '{tanggal}')" class="px-1.5 py-0.5 rounded bg-emerald-50 text-[#2E7D32] border border-emerald-200 text-[10px] font-mono font-semibold hover:bg-emerald-100">+{tanggal}</button>
                                <button type="button" @click="appendToken('template_pesan', '{nama_puskesmas}')" class="px-1.5 py-0.5 rounded bg-emerald-50 text-[#2E7D32] border border-emerald-200 text-[10px] font-mono font-semibold hover:bg-emerald-100">+{nama_puskesmas}</button>
                            </div>
                        </div>
                        <textarea name="template_pesan" id="template_pesan" rows="4" required class="w-full p-3 rounded-xl border-slate-200 text-xs text-slate-700 focus:border-[#2E7D32] focus:ring-[#2E7D32]">Halo Ibu/Bpk {nama_pasien}, mengingatkan kembali jadwal pemeriksaan rutin Anda di {nama_puskesmas} pada {tanggal}. Mohon hadir tepat waktu. Terima kasih.</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="jadwal_create" class="text-xs font-bold text-slate-700 block mb-1">Label Jadwal (Opsional)</label>
                            <input type="text" name="jadwal" id="jadwal_create" placeholder="Otomatis bila dikosongkan" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        </div>
                        <div>
                            <label for="status" class="text-xs font-bold text-slate-700 block mb-1">Status Keaktifan</label>
                            <select name="status" id="status" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                                <option value="aktif">Aktif (Kirim otomatis)</option>
                                <option value="nonaktif">Nonaktif (Jeda sementara)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                        <button type="button" @click="registerModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-white text-xs font-bold shadow-md hover:opacity-95" style="background-color: #2E7D32;">
                            Simpan Pasien
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL EDIT DATA & JADWAL PASIEN -->
        <div x-show="editModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="editModalOpen = false" class="bg-white w-full max-w-lg rounded-2xl p-6 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 text-[#2E7D32] flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">edit</span>
                        </div>
                        <h3 class="text-base font-bold text-slate-800">Ubah Data &amp; Jadwal Pasien</h3>
                    </div>
                    <button type="button" @click="editModalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form :action="editUrl" method="POST" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="edit_nama_pasien" class="text-xs font-bold text-slate-700 block mb-1">
                            Nama Lengkap Pasien <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="nama_pasien" id="edit_nama_pasien" x-model="editForm.nama_pasien" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="edit_nomor_wa" class="text-xs font-bold text-slate-700 block mb-1">
                                Nomor WhatsApp (E.164) <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="nomor_wa" id="edit_nomor_wa" x-model="editForm.nomor_wa" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs font-mono focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        </div>

                        <div>
                            <label for="edit_klaster_id" class="text-xs font-bold text-slate-700 block mb-1">
                                Klaster ILP <span class="text-rose-500">*</span>
                            </label>
                            <select name="klaster_id" id="edit_klaster_id" x-model="editForm.klaster_id" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                                @foreach($klasters as $klaster)
                                    <option value="{{ $klaster->id }}">{{ $klaster->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="edit_tipe_interval" class="text-xs font-bold text-slate-700 block mb-1">Interval</label>
                            <select name="tipe_interval" id="edit_tipe_interval" x-model="editForm.tipe_interval" class="w-full h-10 px-2.5 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                                <option value="bulanan">Bulanan</option>
                                <option value="sekali">Sekali Jalan</option>
                            </select>
                        </div>
                        <div x-show="editForm.tipe_interval === 'bulanan'">
                            <label for="edit_hari_ke" class="text-xs font-bold text-slate-700 block mb-1">Tanggal Bulanan</label>
                            <input type="number" name="hari_ke" id="edit_hari_ke" x-model="editForm.hari_ke" min="1" max="31" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        </div>
                        <div x-show="editForm.tipe_interval === 'sekali'" x-cloak>
                            <label for="edit_tanggal_spesifik" class="text-xs font-bold text-slate-700 block mb-1">Tanggal Kirim</label>
                            <input type="date" name="tanggal_spesifik" id="edit_tanggal_spesifik" x-model="editForm.tanggal_spesifik" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        </div>
                        <div>
                            <label for="edit_jam_kirim" class="text-xs font-bold text-slate-700 block mb-1">Jam Blast (WIB)</label>
                            <input type="time" name="jam_kirim" id="edit_jam_kirim" x-model="editForm.jam_kirim" class="w-full h-10 px-2.5 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between flex-wrap gap-1 mb-1">
                            <label for="edit_template_pesan" class="text-xs font-bold text-slate-700">
                                Template Pesan WhatsApp <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="appendToken('edit_template_pesan', '{nama_pasien}', true)" class="px-1.5 py-0.5 rounded bg-emerald-50 text-[#2E7D32] border border-emerald-200 text-[10px] font-mono font-semibold hover:bg-emerald-100">+{nama_pasien}</button>
                                <button type="button" @click="appendToken('edit_template_pesan', '{tanggal}', true)" class="px-1.5 py-0.5 rounded bg-emerald-50 text-[#2E7D32] border border-emerald-200 text-[10px] font-mono font-semibold hover:bg-emerald-100">+{tanggal}</button>
                                <button type="button" @click="appendToken('edit_template_pesan', '{nama_puskesmas}', true)" class="px-1.5 py-0.5 rounded bg-emerald-50 text-[#2E7D32] border border-emerald-200 text-[10px] font-mono font-semibold hover:bg-emerald-100">+{nama_puskesmas}</button>
                            </div>
                        </div>
                        <textarea name="template_pesan" id="edit_template_pesan" x-model="editForm.template_pesan" rows="4" required class="w-full p-3 rounded-xl border-slate-200 text-xs text-slate-700 focus:border-[#2E7D32] focus:ring-[#2E7D32]"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="edit_jadwal" class="text-xs font-bold text-slate-700 block mb-1">Label Jadwal (Opsional)</label>
                            <input type="text" name="jadwal" id="edit_jadwal" x-model="editForm.jadwal" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        </div>
                        <div>
                            <label for="edit_status" class="text-xs font-bold text-slate-700 block mb-1">Status Keaktifan</label>
                            <select name="status" id="edit_status" x-model="editForm.status" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-white text-xs font-bold shadow-md hover:opacity-95" style="background-color: #2E7D32;">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL KONFIRMASI HAPUS -->
        <div x-show="deleteModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="deleteModalOpen = false" class="bg-white w-full max-w-md rounded-2xl p-6 shadow-2xl border border-slate-100">
                <div class="flex items-start gap-4">
                    <div class="w-11 h-11 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined text-[24px]">warning</span>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-800">Hapus Pasien Reminder?</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Data pasien dan seluruh riwayat log pengirimannya akan dihapus permanen.
                        </p>
                        <div class="mt-3 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 truncate" x-text="deleteName"></div>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button type="button" @click="deleteModalOpen = false" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Batal
                    </button>
                    <form :action="deleteUrl" method="POST" class="inline-block">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">delete</span>
                            <span>Ya, Hapus</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL UJI COBA KIRIM WHATSAPP -->
        <div x-show="testModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="testModalOpen = false" class="bg-white w-full max-w-md rounded-2xl p-6 shadow-2xl border border-slate-100">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-[#2E7D32] text-[20px]">send</span>
                        <span>Uji Coba Kirim Pesan WA</span>
                    </h3>
                    <button type="button" @click="testModalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form action="{{ route('admin.reminders.sendTest') }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="reminder_id" :value="selectedReminder?.id">

                    <div>
                        <label class="text-xs font-bold text-slate-700 block mb-1">Sasaran Pasien:</label>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 font-semibold" x-text="selectedReminder?.nama_pasien"></div>
                    </div>

                    <div>
                        <label for="test_phone" class="text-xs font-bold text-slate-700 block mb-1">
                            Nomor WhatsApp Tujuan:
                        </label>
                        <input type="text" name="target_phone" id="test_phone" x-model="targetPhone" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs font-mono focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        <span class="text-[11px] text-slate-400 mt-1 block">Anda dapat mengganti dengan nomor WhatsApp Anda untuk pengujian.</span>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                        <button type="button" @click="testModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-white text-xs font-bold shadow-md hover:opacity-95 flex items-center gap-1.5" style="background-color: #2E7D32;">
                            <span class="material-symbols-outlined text-[16px]">send</span>
                            <span>Kirim Sekarang</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
