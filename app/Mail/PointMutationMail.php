<?php

namespace App\Mail;

use App\Models\MutasiPoin;
use App\Models\Pengguna;
use App\Services\AvailabilityService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Route;

class PointMutationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly MutasiPoin $mutasi,
        public readonly Pengguna $pengguna,
        public readonly int $saldoSebelum,
        public readonly int $saldoSesudah,
        public readonly ?string $kodeTransaksi = null,
        public readonly ?string $nomorInvoice = null,
    ) {}

    public function isAddition(): bool
    {
        return (int) $this->mutasi->perubahan_poin > 0;
    }

    public function deltaPoints(): int
    {
        return (int) $this->mutasi->perubahan_poin;
    }

    public function absPoints(): int
    {
        return abs($this->deltaPoints());
    }

    public function formattedDelta(): string
    {
        $prefix = $this->isAddition() ? '+' : '-';

        return $prefix.number_format($this->absPoints(), 0, ',', '.');
    }

    public function jenisLabel(): string
    {
        return match ($this->mutasi->jenis_mutasi) {
            'dapat' => 'Perolehan Poin',
            'tukar' => 'Penukaran Poin',
            'kembali_poin', 'kembalikan_refund' => 'Pengembalian Poin (Refund)',
            'penarikan_refund', 'tarik_refund' => 'Penarikan Poin (Refund)',
            'penyesuaian' => $this->isAddition() ? 'Penyesuaian Penambahan Poin' : 'Penyesuaian Pengurangan Poin',
            default => $this->isAddition() ? 'Penambahan Poin' : 'Pengurangan Poin',
        };
    }

    public function waktuWib(): string
    {
        $waktu = ($this->mutasi->waktu_kejadian ?? now())
            ->copy()
            ->timezone(AvailabilityService::OPERATIONAL_TZ)
            ->locale('id');

        return $waktu->translatedFormat('d M Y, H:i').' WIB';
    }

    public function riwayatPoinUrl(): string
    {
        return Route::has('customer.points')
            ? route('customer.points')
            : url('/dashboard/riwayat-point');
    }

    public function envelope(): Envelope
    {
        $formattedAbs = number_format($this->absPoints(), 0, ',', '.');
        $subject = $this->isAddition()
            ? "Pangrango Space — Penambahan +{$formattedAbs} Poin Reward"
            : "Pangrango Space — Pengurangan -{$formattedAbs} Poin Reward";

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.point-mutation',
            with: [
                'isAddition' => $this->isAddition(),
                'formattedDelta' => $this->formattedDelta(),
                'jenisLabel' => $this->jenisLabel(),
                'waktuWib' => $this->waktuWib(),
                'riwayatPoinUrl' => $this->riwayatPoinUrl(),
            ],
        );
    }
}
