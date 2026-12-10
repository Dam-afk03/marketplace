<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class TestimonialRequest extends FormRequest {public function authorize():bool{return true;}public function rules():array{return ['rating'=>'required|integer|min:1|max:5','isi'=>'required|string|min:5|max:1500'];}public function messages():array{return ['rating.required'=>'Pilih rating.','rating.min'=>'Rating minimal 1 bintang.','rating.max'=>'Rating maksimal 5 bintang.','isi.required'=>'Isi testimoni wajib diisi.','isi.min'=>'Testimoni minimal 5 karakter.'];}}
