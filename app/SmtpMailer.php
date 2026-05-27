<?php
declare(strict_types=1);

namespace App;

use RuntimeException;

final class SmtpMailer
{
    private string $host;
    private int $port;
    private string $encryption;
    private string $username;
    private string $password;
    private int $timeout;

    public function __construct(string $host, int $port = 587, string $encryption = 'tls', string $username = '', string $password = '', int $timeout = 10)
    {
        $this->host = $host;
        $this->port = $port;
        $this->encryption = $encryption !== '' ? $encryption : 'tls';
        $this->username = $username;
        $this->password = $password;
        $this->timeout = $timeout;
    }

    public function send(string $fromEmail, string $fromName, string $toEmail, string $toName, string $subject, string $htmlBody): bool
    {
        $socket = $this->connect();
        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO ' . $this->clientName());
            $ehlo = $this->readMultiline($socket, [250]);

            if ($this->encryption === 'tls') {
                $this->command($socket, 'STARTTLS');
                $this->expect($socket, [220]);
                $cryptoOk = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($cryptoOk !== true) {
                    throw new RuntimeException('TLS negotiation failed');
                }
                $this->command($socket, 'EHLO ' . $this->clientName());
                $ehlo = $this->readMultiline($socket, [250]);
            }

            if ($this->username !== '') {
                if (stripos($ehlo, 'AUTH') === false) {
                    $this->command($socket, 'EHLO ' . $this->clientName());
                    $ehlo = $this->readMultiline($socket, [250]);
                }
                $this->authLogin($socket, $this->username, $this->password);
            }

            $from = $this->formatEmail($fromEmail);
            $to = $this->formatEmail($toEmail);

            $this->command($socket, 'MAIL FROM:<' . $from . '>');
            $this->expect($socket, [250]);

            $this->command($socket, 'RCPT TO:<' . $to . '>');
            $this->expect($socket, [250, 251]);

            $this->command($socket, 'DATA');
            $this->expect($socket, [354]);

            $data = $this->buildMessage($fromEmail, $fromName, $toEmail, $toName, $subject, $htmlBody);
            $this->write($socket, $data . "\r\n.\r\n");
            $this->expect($socket, [250]);

            $this->command($socket, 'QUIT');
            $this->readLine($socket);
            fclose($socket);
            return true;
        } catch (\Throwable $throwable) {
            try {
                $this->command($socket, 'RSET');
                $this->readLine($socket);
                $this->command($socket, 'QUIT');
                $this->readLine($socket);
            } catch (\Throwable $ignored) {
            }
            if (is_resource($socket)) {
                fclose($socket);
            }
            throw $throwable;
        }
    }

    private function connect()
    {
        $scheme = '';
        if ($this->encryption === 'ssl') {
            $scheme = 'ssl://';
        }
        $target = $scheme . $this->host . ':' . $this->port;
        $errno = 0;
        $errstr = '';
        $socket = stream_socket_client($target, $errno, $errstr, $this->timeout, STREAM_CLIENT_CONNECT);
        if (!$socket) {
            throw new RuntimeException('SMTP connect failed: ' . $errstr);
        }
        stream_set_timeout($socket, $this->timeout);
        return $socket;
    }

    private function authLogin($socket, string $username, string $password): void
    {
        $this->command($socket, 'AUTH LOGIN');
        $this->expect($socket, [334]);
        $this->command($socket, base64_encode($username));
        $this->expect($socket, [334]);
        $this->command($socket, base64_encode($password));
        $this->expect($socket, [235]);
    }

    private function command($socket, string $command): void
    {
        $this->write($socket, $command . "\r\n");
    }

    private function write($socket, string $data): void
    {
        $len = strlen($data);
        $written = 0;
        while ($written < $len) {
            $n = fwrite($socket, substr($data, $written));
            if ($n === false || $n === 0) {
                throw new RuntimeException('SMTP write failed');
            }
            $written += $n;
        }
    }

    private function expect($socket, array $codes): string
    {
        $line = $this->readLine($socket);
        $code = (int) substr($line, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new RuntimeException('SMTP unexpected response: ' . trim($line));
        }
        return $line;
    }

    private function readLine($socket): string
    {
        $line = fgets($socket, 8192);
        if ($line === false) {
            throw new RuntimeException('SMTP read failed');
        }
        return $line;
    }

    private function readMultiline($socket, array $expectedCodes = []): string
    {
        $out = '';
        $first = true;
        while (true) {
            $line = $this->readLine($socket);
            if ($first && $expectedCodes) {
                $code = (int) substr($line, 0, 3);
                if (!in_array($code, $expectedCodes, true)) {
                    throw new RuntimeException('SMTP unexpected response: ' . trim($line));
                }
                $first = false;
            }
            $out .= $line;
            if (strlen($line) < 4) {
                break;
            }
            if ($line[3] !== '-') {
                break;
            }
        }
        return $out;
    }

    private function buildMessage(string $fromEmail, string $fromName, string $toEmail, string $toName, string $subject, string $htmlBody): string
    {
        $fromHeader = $this->formatAddressHeader($fromEmail, $fromName);
        $toHeader = $this->formatAddressHeader($toEmail, $toName);
        $encodedSubject = $this->encodeHeader($subject);
        $bodyB64 = rtrim(chunk_split(base64_encode($htmlBody), 76, "\r\n"));

        $headers = [];
        $headers[] = 'Date: ' . date('r');
        $headers[] = 'From: ' . $fromHeader;
        $headers[] = 'To: ' . $toHeader;
        $headers[] = 'Subject: ' . $encodedSubject;
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: base64';

        return implode("\r\n", $headers) . "\r\n\r\n" . $bodyB64;
    }

    private function encodeHeader(string $text): string
    {
        $b64 = base64_encode($text);
        return '=?UTF-8?B?' . $b64 . '?=';
    }

    private function formatAddressHeader(string $email, string $name): string
    {
        $email = $this->formatEmail($email);
        $name = trim($name);
        if ($name === '') {
            return '<' . $email . '>';
        }
        return $this->encodeHeader($name) . ' <' . $email . '>';
    }

    private function formatEmail(string $email): string
    {
        return trim($email);
    }

    private function clientName(): string
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = preg_replace('/:.+$/', '', $host);
        return $host === '' ? 'localhost' : $host;
    }
}

