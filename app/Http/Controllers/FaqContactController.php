<?php

namespace App\Http\Controllers;

use App\Mail\FaqContactMail;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class FaqContactController extends Controller
{
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        // Honeypot anti-spam sederhana (field tersembunyi harus tetap kosong)
        $honeypot = $request->input('website');
        if (is_string($honeypot) && trim($honeypot) !== '') {
            $okMessage = 'Terima kasih! Pesan Anda berhasil dikirim ke tim Pangrango Space.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'message' => $okMessage]);
            }

            return redirect(route('faq').'#kontak')->with('contact_success', $okMessage);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 2 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'subject.required' => 'Subjek pesan wajib diisi.',
            'subject.min' => 'Subjek pesan minimal 3 karakter.',
            'message.required' => 'Isi pesan wajib diisi.',
            'message.min' => 'Isi pesan minimal 5 karakter.',
        ]);

        $senderName = trim((string) $validated['name']);
        $senderEmail = trim((string) $validated['email']);
        $subjectLine = trim((string) $validated['subject']);
        $messageBody = trim((string) $validated['message']);

        $recipient = trim((string) config('mail.contact_to'));
        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $recipient = trim((string) config('mail.from.address', 'PangrangoSpace@gmail.com'));
        }

        $sentAtWib = Carbon::now('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('l, j F Y · H:i').' WIB';

        try {
            Mail::to($recipient)->send(new FaqContactMail(
                senderName: $senderName,
                senderEmail: $senderEmail,
                subjectLine: $subjectLine,
                messageBody: $messageBody,
                sentAtWib: $sentAtWib,
            ));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email kontak FAQ.', [
                'recipient' => $recipient,
                'sender_email' => $senderEmail,
                'error' => $e->getMessage(),
            ]);

            $failMsg = 'Maaf, email gagal dikirim karena gangguan server email. Silakan coba beberapa saat lagi atau hubungi kami via WhatsApp 0895-1882-9438.';
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $failMsg,
                ], 500);
            }

            return redirect(route('faq').'#kontak')
                ->withInput()
                ->with('contact_error', $failMsg);
        }

        $successMessage = 'Terima kasih! Pesan Anda berhasil dikirim via email ke tim Pangrango Space. Kami akan segera membalas ke '.$senderEmail.'.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $successMessage,
            ]);
        }

        return redirect(route('faq').'#kontak')->with('contact_success', $successMessage);
    }
}
