<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DemoData;

class UsersController extends Controller
{
    public function index() { return view('admin.users.index', ['users' => DemoData::users()]); }
}
