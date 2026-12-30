<?php

namespace App\Modules\Authentication\Services;

use App\Modules\Notifications\Models\MessageTemplate;
use App\Modules\Users\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(private readonly SmsSender $sms) {}

    /**
     * Génère et envoie un code OTP. Invalide les codes précédents non utilisés.
     */
    public function send(string $phone, string $purpose = 'login', ?string $ip = null): OtpCode
    {
        $recent = OtpCode::where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->where('created_at', '>', now()->subSeconds((int) config('plechap.otp.resend_cooldown_seconds')))
            ->exists();

        if ($recent) {
            throw ValidationException::withMessages([
                'phone' => ['Veuillez attendre avant de demander un nouveau code.'],
            ]);
        }

        OtpCode::where('phone', $phone)->where('purpose', $purpose)->whereNull('verified_at')->delete();

        $length = (int) config('plechap.otp.length', 6);
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        $otp = OtpCode::create([
            'phone' => $phone,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'max_attempts' => (int) config('plechap.otp.max_attempts', 5),
            'expires_at' => now()->addMinutes((int) config('plechap.otp.ttl_minutes', 10)),
            'ip_address' => $ip,
        ]);

        $template = MessageTemplate::where('key', 'otp_code')->where('channel', 'sms')->first();
        $message = $template
            ? $template->render(['code' => $code, 'minutes' => config('plechap.otp.ttl_minutes')])
            : "Pléchap : votre code de vérification est {$code}.";

        $this->sms->send($phone, $message);

        return $otp;
    }

    /**
     * Vérifie un code OTP et le marque comme utilisé.
     */
    public function verify(string $phone, string $code, string $purpose = 'login'): OtpCode
    {
        $otp = OtpCode::where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $otp || $otp->isExpired()) {
            throw ValidationException::withMessages([
                'code' => ['Code invalide ou expiré.'],
            ]);
        }

        if ($otp->attempts >= $otp->max_attempts) {
            throw ValidationException::withMessages([
                'code' => ['Trop de tentatives. Demandez un nouveau code.'],
            ]);
        }

        $otp->increment('attempts');

        if (! Hash::check($code, $otp->code_hash)) {
            throw ValidationException::withMessages([
                'code' => ['Code incorrect.'],
            ]);
        }

        $otp->update(['verified_at' => now()]);

        return $otp;
    }
}
