<?php

namespace App\Support;

/** Identifiant de la version installée : change tout seul à chaque « git pull ». */
class VersionApp
{
    public static function actuelle(): string
    {
        $git = base_path('.git');
        $tete = trim((string) @file_get_contents("$git/HEAD"));

        if (str_starts_with($tete, 'ref: ')) {
            $ref = substr($tete, 5);
            $tete = trim((string) @file_get_contents("$git/$ref"));
            // Après un « git gc », la référence est rangée dans packed-refs.
            if ($tete === '' && preg_match('#^([0-9a-f]{40}) ' . preg_quote($ref, '#') . '$#m', (string) @file_get_contents("$git/packed-refs"), $m)) {
                $tete = $m[1];
            }
        }

        // Sans git (envoi par FTP) : date des fichiers modifiés à chaque livraison.
        if ($tete === '') {
            $tete = @filemtime(base_path('composer.lock')) . '-' . @filemtime(base_path('routes/web.php')) . '-' . @filemtime(public_path('sw.js'));
        }

        return substr(hash('sha256', $tete), 0, 12);
    }
}
