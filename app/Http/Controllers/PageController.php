<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function home() { return view('site.home'); }
    public function features() { return view('site.features'); }
    public function pricing() { return view('site.pricing', ['plans' => Plan::orderBy('price')->get()]); }
    public function vatGuide() { return view('site.vat-guide'); }
    public function accountants() { return view('site.accountants'); }
    public function about() { return view('site.about'); }
    public function contact() { return view('site.contact'); }
    public function contactStore(Request $request) { return redirect()->route('contact')->with('success', 'Message sent. We reply within one working day.'); }
    public function support() { return view('site.support'); }
    public function privacy() { return view('site.legal.privacy'); }
    public function terms() { return view('site.legal.terms'); }
    public function refund() { return view('site.legal.refund'); }
    public function cookies() { return view('site.legal.cookies'); }
}
