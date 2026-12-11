<?php

use App\Enums\JenisLampiran;

return [
    'private_disk' => 'private',
    'sla_hari_kerja' => 2,
    'jenis' => [
        'keterangan' => [
            'label' => 'Surat Keterangan',
            'deskripsi' => 'Ajukan surat keterangan untuk keperluan administrasi.',
            'ikon' => 'document-text',
            'aktif' => true,
            'lampiran' => [
                JenisLampiran::Ktp->value => [
                    'label' => JenisLampiran::Ktp->label(),
                    'wajib' => true,
                ],
                JenisLampiran::Kk->value => [
                    'label' => JenisLampiran::Kk->label(),
                    'wajib' => true,
                ],
            ],
            'bidang' => [
                'jenis_keterangan_id' => [
                    'label' => 'Jenis keterangan',
                    'tipe' => 'select',
                    'wajib' => true,
                    'sumber' => 'jenis_surat_keterangan',
                ],
                'keperluan' => [
                    'label' => 'Keperluan',
                    'tipe' => 'textarea',
                    'wajib' => true,
                    'maksimum' => 5000,
                ],
            ],
        ],
        'domisili' => [
            'label' => 'Keterangan Domisili',
            'deskripsi' => 'Ajukan surat keterangan tempat tinggal.',
            'ikon' => 'map-pin',
            'aktif' => true,
            'lampiran' => [
                JenisLampiran::Ktp->value => [
                    'label' => JenisLampiran::Ktp->label(),
                    'wajib' => true,
                ],
                JenisLampiran::Kk->value => [
                    'label' => JenisLampiran::Kk->label(),
                    'wajib' => true,
                ],
                JenisLampiran::Pbb->value => [
                    'label' => JenisLampiran::Pbb->label(),
                    'wajib' => false,
                ],
            ],
            'bidang' => [
                'alamat' => [
                    'label' => 'Alamat domisili',
                    'tipe' => 'textarea',
                    'wajib' => true,
                    'maksimum' => 5000,
                ],
                'alamat_asal' => [
                    'label' => 'Alamat asal',
                    'tipe' => 'textarea',
                    'wajib' => false,
                    'maksimum' => 5000,
                ],
                'tinggal_sejak' => [
                    'label' => 'Tinggal sejak',
                    'tipe' => 'date',
                    'wajib' => false,
                ],
            ],
        ],
        'kelahiran' => [
            'label' => 'Keterangan Kelahiran',
            'deskripsi' => 'Pengajuan surat kelahiran belum tersedia.',
            'ikon' => 'sparkles',
            'aktif' => false,
            'lampiran' => [],
            'bidang' => [],
        ],
        'pindah' => [
            'label' => 'Keterangan Pindah',
            'deskripsi' => 'Pengajuan surat pindah belum tersedia.',
            'ikon' => 'arrow-right',
            'aktif' => false,
            'lampiran' => [],
            'bidang' => [],
        ],
        'nikah' => [
            'label' => 'Keterangan Nikah',
            'deskripsi' => 'Pengajuan surat nikah belum tersedia.',
            'ikon' => 'heart',
            'aktif' => false,
            'lampiran' => [],
            'bidang' => [],
        ],
    ],
];
