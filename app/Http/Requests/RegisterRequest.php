<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;use Illuminate\Validation\Rules\Password;
class RegisterRequest extends FormRequest {public function authorize():bool{return true;}public function rules():array{return ['name'=>['required','string','max:80'],'email'=>['required','email','max:255','unique:users,email'],'password'=>['required','confirmed',Password::min(8)]];}public function messages():array{return ['name.required'=>'Nama wajib diisi.','email.required'=>'Email wajib diisi.','email.email'=>'Format email tidak valid.','email.unique'=>'Email sudah terdaftar.','password.required'=>'Password wajib diisi.','password.confirmed'=>'Konfirmasi password tidak sama.','password.min'=>'Password minimal 8 karakter.'];}}
