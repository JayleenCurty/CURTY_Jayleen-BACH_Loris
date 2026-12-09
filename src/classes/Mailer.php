<?php
// Envoi d'e-mails avec la bibliothèque PHPMailer (code du cours 10, rangé dans une classe).
// Les réglages du serveur SMTP viennent de config/mail.ini, comme pour la base de données :
// Mailpit en local, le serveur d'Infomaniak en production.

use PHPMailer\PHPMailer\PHPMailer;

class Mailer {
    const MAIL_CONFIGURATION_FILE = __DIR__ . '/../../config/mail.ini';

    private PHPMailer $mail;

    // Prépare PHPMailer avec les réglages du fichier de configuration
    public function __construct() {
        $config = parse_ini_file(self::MAIL_CONFIGURATION_FILE);

        if ($config === false) {
            throw new Exception('Fichier de configuration introuvable : copiez config/mail.example.ini en config/mail.ini');
        }

        // true : PHPMailer lance une exception en cas d'erreur (au lieu de rester silencieux)
        $this->mail = new PHPMailer(true);

        $this->mail->isSMTP();
        $this->mail->Host = $config['host'];
        $this->mail->Port = filter_var($config['port'], FILTER_VALIDATE_INT);

        // Mailpit : pas d'authentification. Infomaniak : identifiant + chiffrement SSL.
        $authentification = filter_var($config['authentication'], FILTER_VALIDATE_BOOLEAN);
        $this->mail->SMTPAuth = $authentification;

        if ($authentification) {
            $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $this->mail->Username   = $config['username'];
            $this->mail->Password   = $config['password'];
        }

        $this->mail->CharSet  = 'UTF-8';
        $this->mail->Encoding = 'base64';

        $this->mail->setFrom($config['from_email'], $config['from_name']);
    }

    // Envoie un e-mail. $html : le message mis en forme ; $texte : la version sans HTML.
    // Lance une exception si l'envoi échoue : c'est la page qui décide quoi faire.
    public function envoyer(string $email, string $nom, string $sujet, string $html, string $texte): void {
        $this->mail->addAddress($email, $nom);

        $this->mail->isHTML(true);
        $this->mail->Subject = $sujet;
        $this->mail->Body    = $html;
        $this->mail->AltBody = $texte;

        $this->mail->send();
    }
}
