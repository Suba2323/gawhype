
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

function sendOTP($email, $otp) {

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPOptions = [
    'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'allow_self_signed' => false,
        'cafile' => 'C:/xampp/php/extras/ssl/cacert.pem'
    ]
];

        $mail->Username   = 'subashsubramani623@gmail.com';
        $mail->Password   = 'qyxz qjvo cmqr vnkh';

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('subashsubramani623@gmail.com', 'Womens Research Portal');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Your Registration OTP';
        $mail->Body = "Your OTP is: <b>$otp</b>. It expires in 5 minutes.";

        $mail->send();
        return true;

   } catch (Exception $e) {
    error_log("Mailer Error: " . $mail->ErrorInfo);
    return false;
}
}
