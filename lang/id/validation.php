<?php

return [
    'required' => ':Attribute wajib diisi.',
    'file' => ':Attribute harus berupa berkas.',
    'uploaded' => ':Attribute gagal diunggah. Ukurannya mungkin terlalu besar.',
    'mimes' => ':Attribute harus berjenis: :values.',
    'required_with' => ':Attribute wajib diisi bila :values diisi.',
    'string' => ':Attribute harus berupa teks.',
    'integer' => ':Attribute harus berupa angka.',
    'min' => ['numeric' => ':Attribute paling sedikit :min.'],
    'max' => ['numeric' => ':Attribute paling banyak :max.', 'array' => ':Attribute paling banyak :max.', 'string' => ':Attribute paling banyak :max karakter.', 'file' => ':Attribute paling besar :max KB.'],
    'in' => ':Attribute yang dipilih tidak sah.',
    'date_format' => 'Format :attribute tidak sah.',
    'after' => ':Attribute harus sesudah :date.',
    'after_or_equal' => ':Attribute tidak boleh sebelum :date.',
    'before_or_equal' => ':Attribute tidak boleh sesudah :date.',
    'attributes' => [
        'alasan' => 'alasan', 'mulai' => 'tanggal mulai', 'selesai' => 'tanggal selesai', 'jam_mulai' => 'jam mulai',
        'jam_selesai' => 'jam selesai', 'jenis' => 'jenis', 'guru_id' => 'guru', 'jurnal' => 'jurnal', 'lampiran' => 'lampiran', 'keterangan' => 'keterangan', 'siswa_id' => 'siswa', 'sampai' => 'tanggal kunci',
        'jendela_menit' => 'jendela mulai kelas', 'batas_alpa' => 'batas alpa', 'ip_sekolah' => 'alamat IP sekolah', 'item.*.nama' => 'nama item', 'pakaian_di' => 'waktu pemeriksaan pakaian',
    ],
];
