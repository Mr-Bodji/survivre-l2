<?php
// Envoi de mail via SMTP, écrit à la main (sans librairie) avec des fonctions.

// Lit la réponse du serveur SMTP (peut tenir sur plusieurs lignes)
function smtp_lire($socket) {
    $reponse = '';
    while (($ligne = fgets($socket, 515)) !== false) {
        $reponse .= $ligne;
        if (strlen($ligne) < 4 || $ligne[3] === ' ') {
            break;
        }
    }
    return $reponse;
}

// Envoie une commande et vérifie que la réponse commence par le code attendu
function smtp_commande($socket, $commande, $code_attendu) {
    fwrite($socket, $commande . "\r\n");
    return strpos(smtp_lire($socket), (string) $code_attendu) === 0;
}

// Quand SMTP_ACTIF vaut false : on écrit le mail dans logs/mails.log
function journaliser_mail($destinataire, $sujet, $corps) {
    $dossier = ROOT . '/logs';
    if (!is_dir($dossier)) {
        @mkdir($dossier, 0775, true);
    }
    $texte = '[' . date('Y-m-d H:i:s') . "] A : $destinataire | Sujet : $sujet\n$corps\n---\n";
    @file_put_contents($dossier . '/mails.log', $texte, FILE_APPEND);
}

// Envoie un mail. Renvoie true si tout s'est bien passé.
function envoyer_mail($destinataire, $sujet, $corps) {
    // On retire les retours à la ligne pour empêcher l'injection d'en-têtes
    $destinataire = str_replace(["\r", "\n"], '', $destinataire);
    $sujet = str_replace(["\r", "\n"], '', $sujet);

    if (!SMTP_ACTIF) {
        journaliser_mail($destinataire, $sujet, $corps);
        return true;
    }

    $prefixe = (SMTP_SECURE === 'ssl') ? 'ssl://' : '';
    $socket = @stream_socket_client($prefixe . SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, 10);
    if (!$socket) {
        return false;
    }
    stream_set_timeout($socket, 10);

    $ok = strpos(smtp_lire($socket), '220') === 0;
    $ok = $ok && smtp_commande($socket, 'EHLO localhost', 250);

    // Connexion chiffrée (STARTTLS) sur le port 587
    if ($ok && SMTP_SECURE === 'tls') {
        $ok = smtp_commande($socket, 'STARTTLS', 220)
            && stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)
            && smtp_commande($socket, 'EHLO localhost', 250);
    }

    // Identification
    if ($ok && SMTP_USER !== '') {
        $ok = smtp_commande($socket, 'AUTH LOGIN', 334)
            && smtp_commande($socket, base64_encode(SMTP_USER), 334)
            && smtp_commande($socket, base64_encode(SMTP_PASS), 235);
    }

    $ok = $ok
        && smtp_commande($socket, 'MAIL FROM:<' . SMTP_FROM . '>', 250)
        && smtp_commande($socket, 'RCPT TO:<' . $destinataire . '>', 250)
        && smtp_commande($socket, 'DATA', 354);

    if ($ok) {
        $message = 'From: Survivre en L2 <' . SMTP_FROM . ">\r\n"
            . 'To: <' . $destinataire . ">\r\n"
            . 'Subject: =?UTF-8?B?' . base64_encode($sujet) . "?=\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($corps));
        fwrite($socket, $message . "\r\n.\r\n");
        $ok = strpos(smtp_lire($socket), '250') === 0;
    }

    smtp_commande($socket, 'QUIT', 221);
    fclose($socket);
    return $ok;
}
