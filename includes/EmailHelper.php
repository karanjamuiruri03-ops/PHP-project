<?php
/**
 * EmailHelper.php - Simple email sender
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailHelper {
    private $config;
    private $mail;
    
    public function __construct() {
        $this->config = include(__DIR__ . '/../config/email_config.php');
        
        require_once(__DIR__ . '/phpmailer/PHPMailer.php');
        require_once(__DIR__ . '/phpmailer/Exception.php');
        require_once(__DIR__ . '/phpmailer/SMTP.php');
        
        $this->mail = new PHPMailer(true);
        $this->setupMailer();
    }
    
    private function setupMailer() {
        try {
            $this->mail->isSMTP();
            $this->mail->Host = $this->config['smtp_host'];
            $this->mail->SMTPAuth = true;
            $this->mail->Username = $this->config['smtp_username'];
            $this->mail->Password = $this->config['smtp_password'];
            $this->mail->SMTPSecure = $this->config['smtp_encryption'];
            $this->mail->Port = $this->config['smtp_port'];
            
            $this->mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mail->addReplyTo($this->config['reply_to']);
            
            $this->mail->isHTML(true);
            $this->mail->CharSet = 'UTF-8';
            
        } catch (Exception $e) {
            error_log("Email setup error: " . $e->getMessage());
        }
    }
    
    /**
     * Send welcome email to new users
     */
    public function sendWelcomeEmail($to, $name) {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($to, $name);
            
            $this->mail->Subject = 'Welcome to CutePets Kenya! 🐾';
            
            $body = "
            <!DOCTYPE html>
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; padding: 40px; text-align: center; border-radius: 10px 10px 0 0; }
                    .content { background: #ffffff; padding: 30px; border: 1px solid #e0e0e0; }
                    .button { display: inline-block; padding: 12px 30px; background: #17a2b8; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                    .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; background: #f8f9fa; border-radius: 0 0 10px 10px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>🐾 Welcome to CutePets Kenya!</h1>
                    </div>
                    <div class='content'>
                        <h3>Hello " . htmlspecialchars($name) . ",</h3>
                        <p>Thank you for joining CutePets Kenya - your trusted platform for pet adoption and care services!</p>
                        
                        <h4>What you can do:</h4>
                        <ul>
                            <li>🐕 Browse and adopt lovely pets</li>
                            <li>🏥 Book veterinary appointments</li>
                            <li>📚 Enroll in pet training sessions</li>
                            <li>❤️ Find trusted pet caregivers</li>
                        </ul>
                        
                        <div style='text-align: center;'>
                            <a href='http://localhost/CP-KENYA/dashboard/' class='button'>Go to Dashboard</a>
                        </div>
                        
                        <p style='margin-top: 30px;'>If you have any questions, feel free to contact our support team.</p>
                    </div>
                    <div class='footer'>
                        <p>&copy; " . date('Y') . " CutePets Kenya. All rights reserved.</p>
                        <p>Email: support@cutepetskenya.com</p>
                    </div>
                </div>
            </body>
            </html>
            ";
            
            $this->mail->Body = $body;
            $this->mail->AltBody = strip_tags($body);
            
            return $this->mail->send();
            
        } catch (Exception $e) {
            error_log("Email failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Send adoption approval email
     */
    public function sendAdoptionApproval($to, $name, $petName) {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($to, $name);
            
            $this->mail->Subject = 'Adoption Application Approved! 🎉';
            
            $body = "
            <!DOCTYPE html>
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(135deg, #28a745 0%, #218838 100%); color: white; padding: 40px; text-align: center; border-radius: 10px 10px 0 0; }
                    .content { background: #ffffff; padding: 30px; border: 1px solid #e0e0e0; }
                    .success-icon { font-size: 64px; text-align: center; margin: 20px 0; }
                    .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; background: #f8f9fa; border-radius: 0 0 10px 10px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>🎉 Congratulations!</h1>
                    </div>
                    <div class='content'>
                        <div class='success-icon'>🐾</div>
                        <h3>Hello " . htmlspecialchars($name) . ",</h3>
                        <p><strong>Great news!</strong> Your adoption application for <strong>" . htmlspecialchars($petName) . "</strong> has been <span style='color: #28a745; font-weight: bold;'>APPROVED</span>!</p>
                        
                        <h4>Next Steps:</h4>
                        <ol>
                            <li>Our team will contact you within 24 hours</li>
                            <li>Schedule a meet & greet with your new pet</li>
                            <li>Complete the adoption paperwork</li>
                            <li>Welcome your new family member home! 🏠</li>
                        </ol>
                        
                        <p style='margin-top: 30px;'>Thank you for choosing to adopt. You're making a wonderful difference in a pet's life!</p>
                    </div>
                    <div class='footer'>
                        <p>&copy; " . date('Y') . " CutePets Kenya. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>
            ";
            
            $this->mail->Body = $body;
            $this->mail->AltBody = strip_tags($body);
            
            return $this->mail->send();
            
        } catch (Exception $e) {
            error_log("Email failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Generic email sender
     */
    public function sendEmail($to, $name, $subject, $message) {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($to, $name);
            
            $this->mail->Subject = $subject;
            $this->mail->Body = $message;
            $this->mail->AltBody = strip_tags($message);
            
            return $this->mail->send();
            
        } catch (Exception $e) {
            error_log("Email failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }
}