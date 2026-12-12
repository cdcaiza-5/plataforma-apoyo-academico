<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class UsuarioController extends Controller
{
    public function index()
    {
        return view('admin.usuarios', [
            'usuarios' => User::orderBy('name')->orderBy('id')->paginate(20),
        ]);
    }
}
