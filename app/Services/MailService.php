<?php

require_once dirname(dirname(__DIR__)) . '/vendor/PHPMailer/src/Exception.php';
require_once dirname(dirname(__DIR__)) . '/vendor/PHPMailer/src/PHPMailer.php';
require_once dirname(dirname(__DIR__)) . '/vendor/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

final class MailService
{
    private $config;

    public function __construct(array $config = null)
    {
        if ($config === null) {
            $config = require dirname(dirname(__DIR__)) . '/config/app.php';
        }

        $this->config = $config['mail'];
    }

    public function isConfigured()
    {
        return $this->config['host'] !== ''
            && $this->config['username'] !== ''
            && $this->config['password'] !== ''
            && $this->config['from_email'] !== '';
    }

    public function send($to, $name, $subject, $body, $attachment = null)
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Email is not configured.');
        }

        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid recipient email address.');
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $this->config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $this->config['username'];
        $mail->Password = $this->config['password'];
        $mail->Port = $this->config['port'];
        $mail->SMTPSecure = $this->encryption();
        $mail->setFrom($this->config['from_email'], $this->config['from_name']);
        $mail->addAddress($to, $name);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->SMTPDebug = 0;

        if ($attachment !== null && $attachment !== '' && is_file($attachment)) {
            $mail->addAttachment($attachment);
        }

        $mail->send();

        return true;
    }

    private function encryption()
    {
        $encryption = strtolower($this->config['encryption']);

        if ($encryption === 'ssl') {
            return PHPMailer::ENCRYPTION_SMTPS;
        }

        if ($encryption === 'none' || $encryption === 'false' || $encryption === '0') {
            return '';
        }

        return PHPMailer::ENCRYPTION_STARTTLS;
    }
}
