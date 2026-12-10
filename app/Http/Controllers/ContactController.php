<?php
namespace App\Http\Controllers;
use App\Http\Requests\ContactMessageRequest;use Illuminate\Http\Request; use Illuminate\Support\Facades\DB;
class ContactController extends Controller { public function index(){return view('pages.contact');} public function store(ContactMessageRequest $request){$data=$request->validated();DB::table('messages')->insert([...$data,'created_at'=>now(),'updated_at'=>now()]);return back()->with('success','Pesan Anda berhasil dikirim. Admin akan menindaklanjutinya.');} }
