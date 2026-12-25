<?php
// config for Parhaaam/SendSms
return [

    'default' => 'kavenegar',
    'drivers' => [
        'kavenegar' => [
            'key'            => env('kavenegar_key', ''),
            'provider_class' => \Parhaaam\SendSms\Drivers\Kavenegar\KavenegarSmsProvider::class
        ],
        'smsir' => [
            'key'            => env('smsir_key', ''),
            'secret'         => env('smsir_key', ''),
            'provider_class' => \Parhaaam\SendSms\Drivers\SmsIr\SmsIr::class
        ],
        'farazsms' => [
            'key'            => env('farazsms_key', ''),
            'line_number'    => env('farazsms_line_number', ''),
            'number_format'  => env('farazsms_number_format', 'english'),
            'provider_class' => \Parhaaam\SendSms\Drivers\FarazSms\FarazSms::class
        ]
    ]
];
