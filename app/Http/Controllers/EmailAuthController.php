<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Services\OtpService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class EmailAuthController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private readonly OtpService $otpService)
    { }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20|unique:users,phone',
            'password' => 'required|string|min:6|confirmed',
            'location' => 'nullable|string|max:255',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'location' => $data['location'] ?? null,
            'role' => 'user',
        ]);

        // Send OTP for email verification
        $this->otpService->send($user->email, 'register');

        return $this->successResponse([
            'user' => $user,
            'message' => __('messages.otp_sent'),
        ], __('messages.registered'), 201);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|string|email|max:255|exists:users,email',
            'code' => 'required|digits:6',
        ]);

        if(! $this->otpService->verify($data['email'], $data['code'],'register')){
            return $this->errorResponse('رمز التحقق غير صحيح أو منتهي الصلاحية.',422);
        }

        $user = User::where('email', $data['email'])->firstOrFail();
        $user->update(['email_verified_at' =>now()]);

        $token =$user->createToken('api-token')->plainTextToken;

        return $this->successResponse([
            'user' => $this->formatUser($user),
            'token' => $token,
        ], 'تم تأكيد البريد الإلكترةني بنجاح');
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required','email','exists:users,email'],
            'type' => ['required','in:register,reset_password'],
        ]);

        $user =User::where('email',$data['email'])->firstOrFail();

        if($data['type']==='register' && $user->email_verified_at){
            return $this->errorResponse('البريد الإلكتروني مؤكد بالفعل.',422);
        }

        $this->otpService->send($user->email,$data['type']);

        return $this->successResponse(null, 'تم إعادة إرسال رمز التحقق بنجاح.');
    }

    public function login(Request $request): JsonResponse{
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email',$data['email'])->first();

        if(! $user || ! Hash::check($data['password'], $user->password)){
            return $this->errorResponse('البريد الإلكتروني أو كلمة المرور غير صحيحة',401);
        }
        if($user->email_verified_at === null){
            return $this->errorResponse('يرجى تأكيد بريدك قبل تسجيل الدخول.',403);
        }

        $token = $user->createToken('api-token')->plainTextToken;
        return $this->successResponse([
            'user' => $this->formatUser($user),
            'token' => $token,
        ], __('messages.logged_in'));
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required','email','exists:users,email'],

        ]);

        $this->otpService->send($data['email'], 'reset_password');
        return $this->successResponse(null, 'تم إرسال رمز استعادة كلمة المرور إلى بريدك الإلكتروني.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email|exists:users,email',
            'code' => 'required|digits:6',
            'password' => ['required', 'string','min:6','confirmed'],
        ]);

        if(! $this->otpService->verify($data['email'],$data['code'],'reset_password')){
            return $this->errorResponse('رمز التحقق غير صحيح أو منتهي الصلاحية',422);

        }

        $user = User::where('email',$data['email'])->firstOrFail();
        $user->update(['password'=>Hash::make($data['password'])]);

        $user->tokens()->delete();
        return $this->successResponse(null,'تم تغيير كلمة المرور بنجاح، يمكنك تسجيل الدخول الأن.');
    }

    private function formatUser(User $user): array{
        return [
            'id' =>$user->id,
            'name' =>$user->name,
            'email' =>$user->email,
            'phone' =>$user->phone,
            'role' =>$user->role,
            'location' =>$user->location,
            'email_verified_at' => $user->email_verified_at,
        ];
    }
}