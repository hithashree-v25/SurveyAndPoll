<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../PHPMailer/Exception.php';
require_once __DIR__ . '/../PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/SMTP.php';

function sendLoginEmail($email, $name, $ip, $time) {
    // Check if SMTP credentials are set, else fallback to logging
    $smtp_host = getenv('SMTP_HOST') ?: '';
    $smtp_user = getenv('SMTP_USER') ?: '';
    $smtp_pass = getenv('SMTP_PASS') ?: '';
    $smtp_port = getenv('SMTP_PORT') ?: 587;

    $subject = "Login notification — SurveyFlow";
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Browser';
    
    $htmlBody = "
    <div style='background-color: #0A0A0F; color: #F8FAFC; padding: 30px; font-family: sans-serif; max-width: 500px; margin: 0 auto; border-radius: 12px; border: 1px solid #1e1e2f;'>
        <div style='text-align: center; margin-bottom: 20px;'>
            <h2 style='color: #7C3AED; margin: 0;'>SurveyFlow</h2>
            <p style='color: #94A3B8; font-size: 14px; margin: 5px 0 0 0;'>Opinions that matter</p>
        </div>
        <div style='background-color: #12121A; padding: 20px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.06);'>
            <p style='margin: 0 0 15px 0;'>Hi <strong>" . htmlspecialchars($name) . "</strong>,</p>
            <p style='margin: 0 0 15px 0;'>You have successfully logged into your account.</p>
            <table style='width: 100%; border-collapse: collapse; margin-bottom: 20px;'>
                <tr>
                    <td style='color: #94A3B8; padding: 5px 0;'>Time:</td>
                    <td style='text-align: right;'>" . htmlspecialchars($time) . "</td>
                </tr>
                <tr>
                    <td style='color: #94A3B8; padding: 5px 0;'>IP Address:</td>
                    <td style='text-align: right;'>" . htmlspecialchars($ip) . "</td>
                </tr>
                <tr>
                    <td style='color: #94A3B8; padding: 5px 0;'>Device:</td>
                    <td style='text-align: right; font-size: 12px;'>" . htmlspecialchars($userAgent) . "</td>
                </tr>
            </table>
            <div style='text-align: center;'>
                <a href='#' style='display: inline-block; background-color: #EF4444; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold;'>If this wasn't you, secure your account immediately</a>
            </div>
        </div>
        <div style='text-align: center; margin-top: 20px; font-size: 11px; color: #94A3B8;'>
            <p>&copy; " . date('Y') . " SurveyFlow. All rights reserved.</p>
            <p><a href='#' style='color: #7C3AED; text-decoration: none;'>Unsubscribe</a></p>
        </div>
    </div>";

    if (empty($smtp_host) || empty($smtp_user)) {
        // Fallback: log email details locally
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }
        $logFile = $logDir . '/mail_log.txt';
        $logContent = "[" . date('Y-m-d H:i:s') . "] Login Email to $name ($email):\nIP: $ip\nTime: $time\nUser Agent: $userAgent\n\n";
        file_put_contents($logFile, $logContent, FILE_APPEND);
        return true;
    }

    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = $smtp_host;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_user;
        $mail->Password   = $smtp_pass;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $smtp_port;

        // Recipients
        $mail->setFrom('no-reply@surveyflow.com', 'SurveyFlow');
        $mail->addAddress($email, $name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = "Hi $name, you've successfully logged in. Time: $time, IP: $ip. If this wasn't you, secure your account.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log error
        error_log("Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>
