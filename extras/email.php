<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../phpmailer/src/Exception.php';
require '../phpmailer/src/PHPMailer.php';
require '../phpmailer/src/SMTP.php';

/**
 * Sends an email using PHPMailer via SendGrid SMTP.
 * SendGrid uses port 2525 which is not blocked by Digital Ocean.
 *
 * @param string $to Recipient email address
 * @param string $toName Recipient name (optional)
 * @param string $subject Email subject
 * @param string $message HTML message body
 * @return bool True if email sent successfully, false otherwise
 */
function sendEmail($to, $toName, $subject, $message)
{
    $mail = new PHPMailer(true);

    try {
        // SendGrid SMTP settings (port 2525 is NOT blocked by Digital Ocean)
        $mail->isSMTP();
        $mail->Host = 'smtp.sendgrid.net';
        $mail->SMTPAuth = true;
        $mail->Username = 'apikey'; // This is always 'apikey' for SendGrid
        $mail->Password = 'YOUR_SENDGRID_API_KEY'; // Replace with your SendGrid API key
        $mail->SMTPSecure = 'tls';
        $mail->Port = 2525; // Alternative ports: 25, 587, or 2525 (2525 recommended for Digital Ocean)

        // Sender
        $mail->setFrom('travelrequest.noreply@gmail.com', 'Travel Request Approval System');

        // Recipient
        if (!empty($toName)) {
            $mail->addAddress($to, $toName);
        } else {
            $mail->addAddress($to);
        }

        // Email content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        return $mail->send();
    } catch (Exception $e) {
        // Log error if needed
        error_log('Mail Error: ' . $mail->ErrorInfo);
        return false;
    }
}
