<?php

namespace App\OpenApi\Schemas\User;

use OpenApi\Attributes as OA;


#[OA\Schema(
    schema: "UserLoginAlertSetting",
    type: "object",
    properties: [
        new OA\Property(property: "id", type: "integer", example: 1),
        new OA\Property(
            property: "login_alerts_email",
            type: "boolean",
            example: true
        ),
        new OA\Property(
            property: "login_alerts_in_app",
            type: "boolean",
            example: true
        ),
    ]
)]

class UserLoginAlertSetting
{
}
