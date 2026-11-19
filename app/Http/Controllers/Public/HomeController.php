<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        // Hanya string pendek yang dipakai untuk mengisi ulang form; array/aneh diabaikan.
        $input = [];
        foreach (['min', 'max', 'keperluan'] as $key) {
            $value = $request->query($key);
            $input[$key] = is_string($value) ? mb_substr($value, 0, 40) : null;
        }

        return view('public.home', ['input' => $input]);
    }
}