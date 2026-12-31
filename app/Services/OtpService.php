<?php
namespace App\Services;

use App\Mail\OtpMail;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public function send(string $email, string $type): void {
        OtpCode::where('email',$email)
        ->where('type',$type)
        ->whereNull('used_at')
        ->delete();

        $code = (string) random_int(100000,999999);

        OtpCode::create([
            'email'=> $email,
            'code'=>Hash::make($code),
            'type'=>$type,
            'expires_at'=>now()->addMinutes(10),
        ]);
        Mail::to($email)->send(new OtpMail($code,$type));
    }

    public function verify(string $email, string $code, string $type): bool{
        $otp = OtpCode::where('email',$email)
        ->where('type',$type)
        ->whereNull('used_at')
        ->where('expires_at','>',now())
        ->latest('id')
        ->first();

        if(! $otp || ! Hash::check($code,$otp->code)){
            return false;
        }
        $otp->update(['used_at'=>now()]);
        return true;
    }
}