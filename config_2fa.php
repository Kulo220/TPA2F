<?php
require __DIR__ . '/vendor/autoload.php';

use RobThree\Auth\TwoFactorAuth;
use RobThree\Auth\Providers\Qr\BaconQrCodeProvider;

// QR code généré en local (SVG) : aucune requête externe, le secret ne sort pas du serveur
function tfa(): TwoFactorAuth
{
    return new TwoFactorAuth(
        qrcodeprovider: new BaconQrCodeProvider(format: 'svg'),
        issuer: 'FitPulse'
    );
}
