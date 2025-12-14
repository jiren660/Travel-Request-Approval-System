<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../phpmailer/src/Exception.php';
require '../phpmailer/src/PHPMailer.php';
require '../phpmailer/src/SMTP.php';

/**
 * Sends an email using PHPMailer via Gmail SMTP.
 *
 * @param string $to Recipient email address
 * @param string $toName Recipient name (optional)
 * @param string $subject Email subject
 * @param string $message HTML message body
 * @return bool True if email sent successfully, false otherwise
 */
function sendEmail($to, $toName, $subject, $message) {
    $mail = new PHPMailer(true);

    try {
        // SMTP settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'travelrequest.noreply@gmail.com'; //Gmail
        $mail->Password = 'lwulpqozujbkrmtm'; //App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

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
