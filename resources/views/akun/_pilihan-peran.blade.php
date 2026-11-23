<fieldset class="fieldset">
    <legend class="fieldset-label">Peran akun</legend>
    <div class="pilihan-grup">
        @foreach (App\Enums\Peran::bisaDiberikan() as $peran)
            <label class="pilihan">
                <input type="radio" name="peran" value="{{ $peran->value }}" @checked($terpilih === $peran) required> {{ $peran->label() }}
            </label>
        @endforeach
    </div>
</fieldset>
