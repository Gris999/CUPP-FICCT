<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'email' => 'El campo :attribute debe ser un correo electronico valido.',
    'unique' => 'El campo :attribute ya ha sido registrado.',
    'confirmed' => 'La confirmacion de :attribute no coincide.',
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'max' => [
        'string' => 'El campo :attribute no debe superar los :max caracteres.',
    ],
    'password' => [
        'letters' => 'El campo :attribute debe contener al menos una letra.',
        'mixed' => 'El campo :attribute debe contener al menos una letra mayuscula y una minuscula.',
        'numbers' => 'El campo :attribute debe contener al menos un numero.',
        'symbols' => 'El campo :attribute debe contener al menos un caracter especial.',
        'uncompromised' => 'El valor del campo :attribute aparece en una filtracion de datos. Elige una contrasena diferente.',
    ],
    'attributes' => [
        'name' => 'nombres',
        'apellidos' => 'apellidos',
        'documento_identidad' => 'documento de identidad',
        'email' => 'correo electronico',
        'telefono' => 'telefono',
        'direccion' => 'direccion',
        'password' => 'contrasena',
        'password_confirmation' => 'confirmacion de la contrasena',
        'current_password' => 'contrasena actual',
    ],
];
