<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

class OpenPlay extends Model
{
    protected $fillable = [
        'user_id',
        'judul',
        'judul_aktivitas',
        'deskripsi',
        'lokasi',
        'nama_lokasi',
        'jam_main',
        'status',
        'tipe_kuota',
        'kuota_maksimal',
        'peserta_ids',
        'ditutup_manual',
    ];

    protected function casts(): array
    {
        return [
            'jam_main' => 'datetime',
            'kuota_maksimal' => 'integer',
            'peserta_ids' => 'array',
            'ditutup_manual' => 'boolean',
        ];
    }

    public function getIdString(): string
    {
        return (string) $this->getKey();
    }

    public function getJudulAktivitasAttribute(): ?string
    {
        return $this->attributes['judul'] ?? null;
    }

    public function setJudulAktivitasAttribute(?string $value): void
    {
        $this->attributes['judul'] = $value;
    }

    public function getNamaLokasiAttribute(): ?string
    {
        return $this->attributes['lokasi'] ?? null;
    }

    public function setNamaLokasiAttribute(?string $value): void
    {
        $this->attributes['lokasi'] = $value;
    }

    public function getPesertaIdsNormalized(): array
    {
        $participants = $this->peserta_ids;

        if (!is_array($participants)) {
            return [];
        }

        $normalized = [];
        foreach ($participants as $participantId) {
            $participantId = (string) $participantId;
            if ($participantId !== '' && !in_array($participantId, $normalized, true)) {
                $normalized[] = $participantId;
            }
        }

        return $normalized;
    }

    public function getJumlahPeserta(): int
    {
        return count($this->getPesertaIdsNormalized());
    }

    public function getTipeKuotaNormalized(): string
    {
        $type = $this->tipe_kuota;

        return $type === 'terbatas' ? 'terbatas' : 'bebas';
    }

    public function getKuotaMaksimalNormalized(): ?int
    {
        if ($this->getTipeKuotaNormalized() !== 'terbatas') {
            return null;
        }

        $quota = $this->kuota_maksimal;
        if (!is_numeric($quota)) {
            $quota = $this->kuota_maksimal;
        }

        if (!is_numeric($quota)) {
            return null;
        }

        $quota = (int) $quota;

        return $quota >= 1 && $quota <= 100 ? $quota : null;
    }

    public function isDitutupManual(): bool
    {
        return (bool) $this->ditutup_manual;
    }

    public function getJamMainWib(): ?CarbonInterface
    {
        $value = $this->getRawOriginal('jam_main');

        if ($value === null) {
            $value = $this->jam_main;
        }

        if ($value instanceof CarbonInterface) {
            return Carbon::instance($value)->setTimezone('Asia/Jakarta');
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->setTimezone('Asia/Jakarta');
        }

        if (is_string($value) && trim($value) !== '') {
            return Carbon::parse($value, 'UTC')->setTimezone('Asia/Jakarta');
        }

        return null;
    }

    public function isLewat(): bool
    {
        $jamMain = $this->getJamMainWib();

        return !$jamMain || $jamMain->lessThanOrEqualTo(Carbon::now('Asia/Jakarta'));
    }

    public function isFull(): bool
    {
        $quota = $this->getKuotaMaksimalNormalized();

        return $this->getTipeKuotaNormalized() === 'terbatas'
            && $quota !== null
            && $this->getJumlahPeserta() >= $quota;
    }

    public function isPemilik(string $userId): bool
    {
        return (string) $this->user_id === (string) $userId;
    }

    public function isPeserta(string $userId): bool
    {
        return in_array((string) $userId, $this->getPesertaIdsNormalized(), true);
    }

    public function getStatusEfektif(): string
    {
        if ($this->isLewat()) {
            return 'lewat';
        }

        if ($this->isDitutupManual()) {
            return 'ditutup';
        }

        if ((string) $this->status === 'full' || $this->isFull()) {
            return 'full';
        }

        return 'open';
    }

    public function cekKelayakanGabung(string $userId): array
    {
        if ($this->isLewat()) {
            return ['boleh' => false, 'pesan' => 'Open play sudah lewat dan tidak dapat diikuti.'];
        }

        if ($this->isPemilik($userId)) {
            return ['boleh' => false, 'pesan' => 'Pembuat open play tidak perlu bergabung sebagai peserta.'];
        }

        if ($this->isPeserta($userId)) {
            return ['boleh' => false, 'pesan' => 'Anda sudah tergabung dalam open play ini.'];
        }

        if ($this->isDitutupManual()) {
            return ['boleh' => false, 'pesan' => 'Open play ini ditutup secara manual.'];
        }

        if ($this->isFull()) {
            return ['boleh' => false, 'pesan' => 'Kuota open play sudah penuh.'];
        }

        if ((string) $this->status !== 'open') {
            return ['boleh' => false, 'pesan' => 'Open play ini sudah ditutup.'];
        }

        return ['boleh' => true, 'pesan' => null];
    }

    public function getLabelStatus(): string
    {
        return match ($this->getStatusEfektif()) {
            'lewat' => 'Lewat',
            'ditutup' => 'Ditutup',
            'full' => 'Full',
            default => 'Open',
        };
    }

    public function getLabelKuota(): string
    {
        if ($this->getTipeKuotaNormalized() === 'bebas') {
            return $this->getJumlahPeserta() . ' Ikut · Bebas';
        }

        $quota = $this->getKuotaMaksimalNormalized();

        return $this->getJumlahPeserta() . '/' . ($quota ?? '-') . ' Peserta';
    }
}
