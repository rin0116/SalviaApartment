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
            && $this->config['password'] !== '';
    }

    private function fromEmail()
    {
        return $this->config['from_email'] !== '' ? $this->config['from_email'] : $this->config['username'];
    }

    public function send($to, $name, $subject, $body, $attachment = null)
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid recipient email address.');
        }

        if (!$this->isConfigured()) {
            $this->writeToLog($to, $name, $subject, $body, $attachment);
            return true;
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $this->config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $this->config['username'];
        $mail->Password = $this->config['password'];
        $mail->Port = $this->config['port'];
        $mail->SMTPSecure = $this->encryption();
        $mail->setFrom($this->fromEmail(), $this->config['from_name']);
        $mail->addAddress($to, $name);
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->SMTPDebug = 0;

        if ($attachment !== null && $attachment !== '' && is_file($attachment)) {
            $mail->addAttachment($attachment);
        }

        $mail->send();

        return true;
    }

    private function writeToLog($to, $name, $subject, $body, $attachment)
    {
        $dir = dirname(dirname(__DIR__)) . '/storage';

        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Email is not configured and the mail log could not be written.');
        }

        $entry = '[' . date('c') . ']' . PHP_EOL
            . 'To: ' . preg_replace('/[\r\n]+/', ' ', (string) $to) . ' (' . preg_replace('/[\r\n]+/', ' ', (string) $name) . ')' . PHP_EOL
            . 'Subject: ' . preg_replace('/[\r\n]+/', ' ', (string) $subject) . PHP_EOL
            . 'Body: ' . trim(preg_replace('/\s+/', ' ', strip_tags((string) $body))) . PHP_EOL;

        if ($attachment !== null && $attachment !== '') {
            $entry .= 'Attachment: ' . $attachment . PHP_EOL;
        }

        $entry .= '---' . PHP_EOL;

        if (@file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Email is not configured and the mail log could not be written.');
        }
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
