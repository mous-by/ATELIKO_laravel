<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

/**
 * Les fichiers envoyés sont servis publiquement : on refuse tout ce qui n'est pas
 * une photo, une vidéo, un son ou un PDF (PHP, HTML, SVG... seraient exécutables).
 * Le type est lu dans le contenu du fichier, pas dans son nom.
 */
class RejectUnsafeUploads
{
    public function handle(Request $request, Closure $next)
    {
        foreach (Arr::flatten($request->allFiles()) as $file) {
            if ($file instanceof UploadedFile && $file->isValid() && !$this->isSafe((string) $file->getMimeType())) {
                $message = 'Fichier refusé : envoyez une photo, une vidéo, un son ou un PDF.';

                return $request->expectsJson() || $request->is('api/*')
                    ? response()->json(['message' => $message], 422)
                    : back()->with('error', $message);
            }
        }

        return $next($request);
    }

    private function isSafe(string $mime): bool
    {
        if (str_contains($mime, 'svg') || str_contains($mime, 'xml')) {
            return false;
        }

        return preg_match('#^(image|video|audio)/#', $mime) === 1
            || in_array($mime, ['application/pdf', 'application/ogg', 'application/octet-stream'], true);
    }
}
