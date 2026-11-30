<x-layouts.app title="Kelola Akun">
    <section class="page-heading">
        <div>
            <p class="eyebrow">Manajemen pengguna</p>
            <h1>Kelola Akun</h1>
            <p class="subtitle">Tambah, setujui, dan nonaktifkan akun tim apotek.</p>
        </div>
        <x-button data-modal-open="modal-tambah-akun"><x-icon name="plus" /> Tambah Akun</x-button>
    </section>

    @if ($errors->any())
        <x-alert tone="error">{{ $errors->first() }}</x-alert>
    @endif

    <section class="panel">
        <form method="GET" action="{{ route('akun.index') }}" class="table-toolbar">
            <div class="search-box">
                <label class="sr-only" for="cari-akun">Cari akun berdasarkan nama atau email</label>
                <x-icon name="search" />
                <input id="cari-akun" name="cari" value="{{ $cari }}" placeholder="Cari nama atau email akun...">
            </div>
            <div class="toolbar-filter">
                <label class="toolbar-filter-label" for="filter-status-akun">Status</label>
                <select id="filter-status-akun" name="status" class="filter-select" onchange="this.form.submit()">
                    <option value="">Semua</option>
                    @foreach (App\Enums\StatusAkun::cases() as $pilihan)
                        <option value="{{ $pilihan->value }}" @selected($status === $pilihan)>{{ $pilihan->label() }}</option>
                    @endforeach
                </select>
            </div>
            <p class="toolbar-count" role="status">{{ $daftarAkun->count() }} dari {{ $totalAkun }} akun</p>
        </form>

        <div class="table-scroll" role="region" aria-label="Daftar akun pengguna" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarAkun as $akun)
                        @php
                            $id = $akun->getKey();
                            $diriSendiri = $akun->is(auth()->user());
                            $aktif = $akun->status === App\Enums\StatusAkun::Aktif;
                        @endphp
                        <tr>
                            <td><strong>{{ $akun->nama }}</strong>@if ($diriSendiri)<span class="cell-note"> (akun Anda)</span>@endif</td>
                            <td>{{ $akun->email }}</td>
                            <td>{{ $akun->peran->label() }}</td>
                            <td><span class="status-pill {{ $akun->status->tone() }}"><i aria-hidden="true"></i>{{ $akun->status->label() }}</span></td>
                            <td>
                                <div class="row-actions">
                                    @if ($akun->status === App\Enums\StatusAkun::Menunggu)
                                        <button type="button" class="action-link" data-modal-open="modal-setujui-{{ $id }}" aria-label="Setujui akun {{ $akun->email }}"><x-icon name="user-check" /> Setujui</button>
                                        <button type="button" class="action-link danger" data-modal-open="modal-tolak-{{ $id }}" aria-label="Tolak akun {{ $akun->email }}"><x-icon name="user-x" /> Tolak</button>
                                    @elseif ($diriSendiri || $akun->isOwner())
                                        <span class="cell-note">Tidak bisa diubah dari halaman ini</span>
                                    @else
                                        <button type="button" class="action-link" data-modal-open="modal-peran-{{ $id }}" aria-label="Ubah peran {{ $akun->email }}"><x-icon name="shield-check" /> Ubah Peran</button>
                                        <button type="button" @class(['action-link', 'danger' => $aktif]) data-modal-open="modal-status-{{ $id }}" aria-label="{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $akun->email }}">
                                            <x-icon :name="$aktif ? 'user-x' : 'user-check'" /> {{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                        <button type="button" class="action-link" data-modal-open="modal-password-{{ $id }}" aria-label="Reset password {{ $akun->email }}"><x-icon name="key-round" /> Reset Password</button>
                                    @endif
                                </div>

                                @if ($akun->status === App\Enums\StatusAkun::Menunggu)
                                    <x-modal id="modal-setujui-{{ $id }}" title="Setujui Akun" description="Pilih peran untuk {{ $akun->nama }}. Akun langsung aktif setelah disetujui.">
                                        <form method="POST" action="{{ route('akun.setujui', $akun) }}" class="modal-form">
                                            @csrf @method('PATCH')
                                            @include('akun._pilihan-peran', ['terpilih' => App\Enums\Peran::Staff])
                                            <div class="modal-actions">
                                                <x-button variant="secondary" data-modal-close>Batal</x-button>
                                                <x-button type="submit">Setujui Akun</x-button>
                                            </div>
                                        </form>
                                    </x-modal>

                                    <x-modal id="modal-tolak-{{ $id }}" title="Tolak Permintaan Akun" description="Permintaan {{ $akun->nama }} akan ditolak dan datanya dihapus.">
                                        <form method="POST" action="{{ route('akun.tolak', $akun) }}" class="modal-form">
                                            @csrf @method('DELETE')
                                            <p class="modal-text">Tindakan ini tidak bisa dibatalkan. Akun <strong>{{ $akun->nama }}</strong> ({{ $akun->email }}) akan dihapus dari daftar akun.</p>
                                            <div class="modal-actions">
                                                <x-button variant="secondary" data-modal-close>Batal</x-button>
                                                <x-button type="submit">Tolak dan Hapus</x-button>
                                            </div>
                                        </form>
                                    </x-modal>
                                @elseif (! $diriSendiri && ! $akun->isOwner())
                                    <x-modal id="modal-peran-{{ $id }}" title="Ubah Peran" description="Pilih peran baru untuk {{ $akun->nama }}.">
                                        <form method="POST" action="{{ route('akun.peran', $akun) }}" class="modal-form">
                                            @csrf @method('PATCH')
                                            @include('akun._pilihan-peran', ['terpilih' => $akun->peran])
                                            <div class="modal-actions">
                                                <x-button variant="secondary" data-modal-close>Batal</x-button>
                                                <x-button type="submit">Simpan Peran</x-button>
                                            </div>
                                        </form>
                                    </x-modal>

                                    <x-modal id="modal-status-{{ $id }}" :title="$aktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun'"
                                        :description="$aktif ? 'Sesi '.$akun->nama.' akan diakhiri dan tidak bisa masuk lagi.' : $akun->nama.' akan bisa masuk kembali ke aplikasi.'">
                                        <form method="POST" action="{{ route('akun.status', $akun) }}" class="modal-form">
                                            @csrf @method('PATCH')
                                            <p class="modal-text">{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }} akun <strong>{{ $akun->nama }}</strong> ({{ $akun->email }})?</p>
                                            <div class="modal-actions">
                                                <x-button variant="secondary" data-modal-close>Batal</x-button>
                                                <x-button type="submit">{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                                            </div>
                                        </form>
                                    </x-modal>

                                    <x-modal id="modal-password-{{ $id }}" title="Reset Password" description="Buat password baru untuk {{ $akun->nama }}, lalu sampaikan langsung kepadanya.">
                                        <form method="POST" action="{{ route('akun.password', $akun) }}" class="modal-form">
                                            @csrf @method('PATCH')
                                            <label class="field"><span>Password baru (minimal 8 karakter)</span>
                                                <input type="password" name="password" autocomplete="new-password" required minlength="8"></label>
                                            <label class="field"><span>Konfirmasi password</span>
                                                <input type="password" name="password_confirmation" autocomplete="new-password" required></label>
                                            <div class="modal-actions">
                                                <x-button variant="secondary" data-modal-close>Batal</x-button>
                                                <x-button type="submit">Reset Password</x-button>
                                            </div>
                                        </form>
                                    </x-modal>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="obat-kosong" colspan="5">Tidak ada akun yang cocok dengan filter dan pencarian ini. <a class="link-button" href="{{ route('akun.index') }}">Reset filter</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <x-modal id="modal-tambah-akun" title="Tambah Akun" description="Akun baru langsung berstatus aktif dan bisa masuk."
        :data-buka="$errors->tambahAkun->any() ? 'true' : null">
        <form method="POST" action="{{ route('akun.store') }}" class="modal-form">
            @csrf
            <label class="field"><span>Nama lengkap</span>
                <input name="nama" value="{{ old('nama') }}" placeholder="Nama lengkap pengguna" required></label>
            <label class="field"><span>Email</span>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="contoh@healti.id" required></label>
            <label class="field"><span>Peran akun</span>
                <select name="peran" required>
                    @foreach (App\Enums\Peran::bisaDiberikan() as $peran)
                        <option value="{{ $peran->value }}" @selected(old('peran') === $peran->value)>{{ $peran->label() }}</option>
                    @endforeach
                </select></label>
            <label class="field"><span>Password awal (minimal 8 karakter)</span>
                <input type="password" name="password" autocomplete="new-password" required minlength="8"></label>
            <label class="field"><span>Konfirmasi password</span>
                <input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            <div aria-live="assertive" aria-atomic="true">
                @if ($errors->tambahAkun->any())
                    <p class="form-error"><x-icon name="user-x" /> {{ $errors->tambahAkun->first() }}</p>
                @endif
            </div>
            <div class="modal-actions">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit">Simpan Akun</x-button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
