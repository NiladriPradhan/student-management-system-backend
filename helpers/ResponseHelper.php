<?php

class ResponseHelper
{
    public static function success(
        $message = "",
        $data = [],
        $statusCode = 200
    ) {

        http_response_code($statusCode);

        echo json_encode([
            "success" => true,
            "message" => $message,
            "data" => $data
        ]);

        exit;
    }

    public static function error(
        $message = "",
        $statusCode = 400
    ) {

        http_response_code($statusCode);

        echo json_encode([
            "success" => false,
            "message" => $message
        ]);

        exit;
    }
}
