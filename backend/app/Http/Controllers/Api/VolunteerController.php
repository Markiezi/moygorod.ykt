<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VolunteerSignup;
use Illuminate\Http\Request;

class VolunteerController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'name.required' => 'Укажите имя.',
            'email.required' => 'Укажите электронную почту.',
            'email.email' => 'Почта указана неверно.',
            'message.required' => 'Напишите, чем вы готовы помочь.',
        ]);

        VolunteerSignup::create($data);

        return response()->json(['ok' => true], 201);
    }
}
